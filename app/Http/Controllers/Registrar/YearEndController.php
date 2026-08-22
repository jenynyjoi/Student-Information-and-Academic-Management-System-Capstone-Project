<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EnrollmentCandidate;
use App\Models\RolloverRun;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Support\PromotionRollover;
use App\Support\RealtimeSync;
use App\Support\Sf5Exporter;
use App\Support\YearEndPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The Registrar's year-end: roll the school forward, then finalize next year's
 * enrollments one learner at a time.
 *
 * **THE ACADEMIC SIDE AND THE ADMINISTRATIVE SIDE MEET HERE AND NOWHERE
 * EARLIER.** {@see PromotionRollover} decides progression from academic results
 * alone and never reads a clearance row. This controller is where clearance
 * finally matters — at `finalize()`, the act that puts a learner on next year's
 * register — and it is read **live** rather than from anything the rollover
 * stored, because a snapshot would be stale the moment the Cashier receipted a
 * payment.
 *
 * That ordering is the whole point. A learner can be Promoted, told so, and see
 * it in their portal while ₱2,400 is outstanding; what the balance holds up is
 * the enrollment, not the promotion, and the family is told which.
 *
 * **NOTHING HERE CREATES A SECTION.** Next year has not been sectioned when the
 * rollover runs, so a candidacy carries a grade and (for Senior High) a strand,
 * and the Registrar's existing Sectioning screen places them once next year's
 * sections exist. A rollover that invented "Grade 9 — same section" would be
 * asserting a placement nobody made, in a year with no board.
 */
class YearEndController extends Controller
{
    /**
     * The whole year-end board, fetched when the tab is first opened.
     *
     * Deliberately NOT seeded into the page load. The payload walks the roster,
     * reads every clearance row and runs a full rollover preview — around three
     * seconds against a remote database, on every Registrar page load, for a
     * tab most loads never open. The batch-import wizard is lazy for the same
     * reason.
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'yearend' => YearEndPresenter::payload(self::academicYear()),
        ]);
    }

    /** Preview the rollover. Writes nothing. */
    public function preview(Request $request): JsonResponse
    {
        $year = self::academicYear();

        return response()->json([
            'ok' => true,
            'rollover' => PromotionRollover::run(self::roster($year), $year, $request->user(), commit: false),
        ]);
    }

    /**
     * Create the candidacies.
     *
     * Idempotent: a Registrar who reruns this after fixing three results gets
     * three new candidacies, not thirty-seven duplicates.
     */
    public function rollover(Request $request): JsonResponse
    {
        $year = self::academicYear();

        $result = DB::transaction(
            fn () => PromotionRollover::run(self::roster($year), $year, $request->user(), commit: true)
        );

        /*
         * Record what this run created.
         *
         * Not for the Registrar — their own screen cancels a candidacy inside
         * the normal window. This is so a run that goes wrong TECHNICALLY, or
         * one discovered after the window closed, can be reversed precisely as
         * data by the Super Administrator: the exact rows this run made, and
         * nothing else. See App\Http\Controllers\SuperAdmin\RolloverRecoveryController.
         */
        RolloverRun::create([
            'reference' => RolloverRun::generateReference(),
            'from_academic_year' => $year,
            'to_academic_year' => $result['to_academic_year'],
            'created_count' => $result['created_count'],
            'skipped_count' => $result['skipped_count'],
            'candidate_ids' => collect($result['created'])->pluck('candidate_id')->filter()->values()->all(),
            'run_by' => $request->user()->id,
        ]);

        AuditLog::record(
            'Year-end rollover run for '.$year.' → '.$result['to_academic_year']
                .' — '.$result['created_count'].' candidate(s) created, '
                .$result['skipped_count'].' skipped',
            'Year-End & Rollover',
            'enrollment',
            'warning',
        );

        RealtimeSync::registrar([RealtimeSync::STUDENT_RECORDS]);

        return $this->fresh(
            $result['created_count'].' next-year candidate(s) created for '.$result['to_academic_year'].'.',
            $result,
        );
    }

    /**
     * Put the learner on next year's register.
     *
     * The one place clearance is a gate, and it is re-read live here rather
     * than trusted from the screen — a hold raised since the page loaded still
     * stops the enrollment, and one settled since then no longer does.
     */
    public function finalize(Request $request, EnrollmentCandidate $candidate): JsonResponse
    {
        $student = $candidate->student;

        if ($candidate->status === EnrollmentCandidate::ENROLLED) {
            throw ValidationException::withMessages([
                'candidate' => 'This learner is already enrolled for '.$candidate->to_academic_year.'.',
            ]);
        }

        if (! $candidate->isOpen()) {
            throw ValidationException::withMessages([
                'candidate' => 'This candidacy is '.strtolower($candidate->statusLabel()).' and cannot be finalized.',
            ]);
        }

        // Academic and family-side readiness: next grade known, strand chosen
        // where Senior High needs one, and the family has said they are coming.
        if (! $candidate->isReady()) {
            throw ValidationException::withMessages([
                'candidate' => 'Not ready yet — '.implode('; ', $candidate->blockers()).'.',
            ]);
        }

        // Clearance, read live. Deliberately checked *after* the academic
        // readiness above so the message names the academic gap first when
        // both are open — that is the one the school can act on itself.
        $holds = $student->clearances
            ->where('academic_year', $student->academic_year)
            ->where('status', StudentClearance::UNCLEARED);

        $override = $request->boolean('override');

        if ($holds->isNotEmpty() && ! $override) {
            $offices = $holds
                ->map(fn ($row) => StudentClearance::departments()[$row->department] ?? $row->department)
                ->implode(', ');

            throw ValidationException::withMessages([
                'clearance' => 'Clearance is still outstanding with: '.$offices
                    .'. Settle those, or finalize with an override and a reason.',
            ]);
        }

        $validated = $request->validate([
            'section_id' => ['nullable', 'integer'],
            'override_reason' => [$override && $holds->isNotEmpty() ? 'required' : 'nullable', 'string', 'min:10', 'max:500'],
        ], [
            'override_reason.required' => 'Give a reason for enrolling this learner over an outstanding clearance.',
        ]);

        $section = null;

        if (filled($validated['section_id'] ?? null)) {
            $section = Section::find($validated['section_id']);

            // Next year's board, not this year's — and it still has to be a
            // room this learner can legally sit in.
            if ($section === null
                || $section->academic_year !== $candidate->to_academic_year
                || $section->grade_level !== $candidate->to_grade_level) {
                throw ValidationException::withMessages([
                    'section_id' => 'That section is not a '.$candidate->to_grade_level
                        .' section for '.$candidate->to_academic_year.'.',
                ]);
            }
        }

        DB::transaction(function () use ($candidate, $student, $section, $request, $validated, $override, $holds) {
            $candidate->forceFill([
                'status' => EnrollmentCandidate::ENROLLED,
                'section_id' => $section?->id,
                'finalized_at' => now(),
                'finalized_by' => $request->user()->id,
                'notes' => $override && $holds->isNotEmpty()
                    ? 'Enrolled over outstanding clearance — '.$validated['override_reason']
                    : $candidate->notes,
            ])->save();

            /*
             * The learner's own record moves to next year. This is the moment
             * the rollover deliberately did not perform: it happens per learner,
             * after the family confirmed and the offices were checked, rather
             * than to a whole roster on the strength of grades.
             */
            $student->forceFill([
                'academic_year' => $candidate->to_academic_year,
                'grade_level' => $candidate->to_grade_level,
                'strand' => $candidate->strand,
                'track' => $candidate->track,
                'section_id' => $section?->id,
                'enrollment_status' => Student::OFFICIALLY_ENROLLED,
                'enrollment_type' => Student::TYPE_CONTINUING,

                // Last year's result belongs to last year. Carrying it forward
                // would have every learner start the new year already promoted,
                // and the next rollover would read a result nobody recorded.
                // The permanent copy is safe in `student_academic_records`.
                'eosy_status' => null,
                'eosy_recorded_at' => null,
                'eosy_recorded_by' => null,
            ])->save();
        });

        AuditLog::record(
            'Enrolled for '.$candidate->to_academic_year.' — '.$candidate->from_grade_level
                .' → '.$candidate->destinationLabel()
                .($section ? ' ('.$section->displayName().')' : ' (not yet sectioned)')
                .($override && $holds->isNotEmpty() ? ' — OVER outstanding clearance: '.$validated['override_reason'] : ''),
            $student->student_no.' — '.$student->fullName(),
            'enrollment',
            $override && $holds->isNotEmpty() ? 'warning' : 'info',
        );

        RealtimeSync::registrar([RealtimeSync::STUDENT_RECORDS, RealtimeSync::SECTIONING]);
        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return $this->fresh($student->fullName().' is enrolled for '.$candidate->to_academic_year.'.');
    }

    /**
     * DepEd SF5 for one section — the Report on Promotion and Learning
     * Progress & Achievement.
     *
     * **Generated from the approved report cards, never retyped.** SF5's own
     * guideline says the adviser supplies the general average from the
     * learner's Form 138, which is exactly `student_report_cards`; asking the
     * Registrar to key it a second time would invite the form and the record to
     * disagree.
     *
     * Deliberately lives on the year-end controller rather than in an "SF5
     * module": the form is the *output* of the promotion review, and giving it
     * a home of its own would invite it to be produced from results nobody
     * approved.
     */
    public function sf5(Section $section): Response
    {
        try {
            $bytes = Sf5Exporter::render($section);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['export' => $e->getMessage()]);
        }

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.Sf5Exporter::filename($section).'"',
        ]);
    }

    /** Withdraw a candidacy — a duplicate, or one created in error. */
    public function cancel(Request $request, EnrollmentCandidate $candidate): JsonResponse
    {
        if ($candidate->status === EnrollmentCandidate::ENROLLED) {
            throw ValidationException::withMessages([
                'candidate' => 'This learner is already enrolled. Use the Student Record to change their enrollment.',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Give a reason — a family may already have been told about this.',
        ]);

        $candidate->forceFill([
            'status' => EnrollmentCandidate::CANCELLED,
            'cancel_reason' => $validated['reason'],
        ])->save();

        AuditLog::record(
            'Next-year candidacy cancelled for '.$candidate->to_academic_year.' — '.$validated['reason'],
            $candidate->student?->student_no.' — '.$candidate->student?->fullName(),
            'enrollment',
            'warning',
        );

        return $this->fresh('Candidacy cancelled.');
    }

    /* ------------------------------------------------------------------ */

    public static function academicYear(): string
    {
        return (string) config('mmsc.academic_year', '2026-2027');
    }

    /** @return Collection<int, Student> */
    private static function roster(string $year)
    {
        return Student::query()
            ->with(['clearances'])
            ->where('academic_year', $year)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    /** @param  array<string, mixed>|null  $rollover */
    private function fresh(string $message, ?array $rollover = null): JsonResponse
    {
        return response()->json(array_filter([
            'ok' => true,
            'message' => $message,
            'rollover' => $rollover,
            'yearend' => YearEndPresenter::payload(self::academicYear()),
        ], fn ($v) => $v !== null));
    }
}
