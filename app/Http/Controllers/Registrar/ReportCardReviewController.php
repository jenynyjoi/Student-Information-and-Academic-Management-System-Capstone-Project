<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\StudentReportCard;
use App\Support\AcademicTerm;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Accepting and releasing a Class Adviser's end-of-year submission.
 *
 * The adviser encodes; somebody else decides. That separation is the whole
 * reason the review stage exists, so the approver roles come from
 * `mmsc.adviser.report_card_approvers` and `adviser` is deliberately not among
 * them — a teacher cannot approve their own marks.
 *
 * ACCEPTING AND PUBLISHING ARE TWO ACTS.
 *
 *   approve  → finalized.  The academic result is correct. *This* is where the
 *              permanent record is written: `students.eosy_status` and the
 *              learner's `student_academic_records` row for the year.
 *   publish  → published.  The family may now read it.
 *
 * A school settles the first well before it does the second — results are
 * confirmed days ahead of a recognition day. Collapsing them would make
 * releasing to parents an unavoidable side effect of agreeing a grade, and
 * there would be no way to correct a mistake caught in between without the
 * family having already seen it.
 *
 * Returning a card is not a rejection. It goes back to draft with a required
 * reason so the adviser can fix and resubmit; nothing is discarded.
 */
class ReportCardReviewController extends Controller
{
    public function approve(Request $request, StudentReportCard $card): JsonResponse
    {
        self::assertApprover($request);
        self::assertStatus($card, StudentReportCard::FOR_REVIEW, 'accepted');

        $data = $request->validate([
            // The approver confirms or overrides the honors recommendation —
            // the spec's "final approval by authorized personnel". Absent means
            // "as recommended".
            'honors' => ['nullable', 'string'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = $card->student;

        if (array_key_exists('honors', $data)) {
            $allowed = collect(StudentReportCard::honorsBands())->pluck('key')->all();

            if (filled($data['honors']) && ! in_array($data['honors'], $allowed, true)) {
                throw ValidationException::withMessages(['honors' => 'That is not one of the school\'s honors bands.']);
            }

            $evaluation = StudentReportCard::evaluateHonors(
                $data['honors'] ?: null,
                $card->eosy_result,
                $card->general_average,
            );

            $card->forceFill([
                'honors' => $data['honors'] ?: null,
                'honors_eligibility' => $evaluation['eligibility'],
                'honors_note' => $evaluation['note'],
            ]);
        }

        $card->forceFill([
            'status' => StudentReportCard::FINALIZED,
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
            'remarks' => filled($data['note'] ?? null) ? $data['note'] : $card->remarks,
        ])->save();

        self::writePermanentRecord($student, $card);

        AuditLog::record(
            'Report card accepted ('.$card->termLabel().') — '.$card->resultLabel()
                .($card->general_average !== null ? ', GA '.number_format((float) $card->general_average, 2) : '')
                .($card->honors ? ', '.$card->honorsLabel() : ''),
            $student->student_no.' — '.$student->fullName(),
            'records',
            'warning',
        );

        return $this->fresh(
            $card,
            $student->fullName().' — result accepted and written to the permanent record. Publish it when the family may see it.'
        );
    }

    /**
     * Release the card to the Student and Parent portals.
     *
     * Gated on the result already being accepted: publishing a card nobody has
     * checked would make the review stage decorative.
     */
    public function publish(Request $request, StudentReportCard $card): JsonResponse
    {
        self::assertApprover($request);
        self::assertStatus($card, StudentReportCard::FINALIZED, 'published');

        $card->forceFill([
            'status' => StudentReportCard::PUBLISHED,
            'published_at' => now(),
            'published_by' => $request->user()->id,
        ])->save();

        $student = $card->student;

        AuditLog::record(
            'Report card published to the family portals',
            $student->student_no.' — '.$student->fullName(),
            'records',
        );

        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return $this->fresh($card, $student->fullName().' — report card published to the family.');
    }

    /**
     * Send it back for a change. Requires a reason of real length: "returned"
     * with no explanation leaves the adviser to guess and resubmit the same
     * thing, which wastes the review rather than using it.
     */
    public function returnToAdviser(Request $request, StudentReportCard $card): JsonResponse
    {
        self::assertApprover($request);
        self::assertStatus($card, StudentReportCard::FOR_REVIEW, 'returned');

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $card->forceFill([
            'status' => StudentReportCard::DRAFT,
            'returned_reason' => $data['reason'],
            'returned_at' => now(),
            'returned_by' => $request->user()->id,
            'submitted_at' => null,
            'submitted_by' => null,
        ])->save();

        $student = $card->student;

        AuditLog::record(
            'Report card returned to the adviser — '.$data['reason'],
            $student->student_no.' — '.$student->fullName(),
            'records',
            'warning',
        );

        RealtimeSync::adviser($card->adviser, [RealtimeSync::ADVISER_ACADEMICS]);

        return $this->fresh($card, $student->fullName().' — returned to the adviser.');
    }

    /** The adviser's attached scan, streamed from the private disk. */
    public function attachment(Request $request, StudentReportCard $card): StreamedResponse
    {
        self::assertApprover($request);

        abort_if(blank($card->sf9_path) || ! Storage::disk('local')->exists($card->sf9_path), 404);

        return Storage::disk('local')->response(
            $card->sf9_path,
            $card->sf9_original_name ?: 'report-card.pdf',
        );
    }

    /* ------------------------------------------------------------------
     | The queue
     |----------------------------------------------------------------- */

    /**
     * Public and static so `RegistrarSyncController` can reuse it verbatim —
     * a background refetch must return exactly what the page seeded.
     *
     * @return array<string, mixed>
     */
    /**
     * The review queue's shape with nothing in it — what the Promotion & SF9
     * Review card on the Dashboard is seeded with before its own fetch lands.
     * See the note on {@see RegistrarPortalController}.
     *
     * @return array<string, mixed>
     */
    public static function blankPayload(): array
    {
        return [
            'rows' => [],
            'counts' => ['for_review' => 0, 'finalized' => 0],
            'honors' => StudentReportCard::honorsBands(),
        ];
    }

    public static function queuePayload(): array
    {
        $cards = StudentReportCard::query()
            ->with(['student.section', 'adviser', 'reviewedBy'])
            ->whereIn('status', [StudentReportCard::FOR_REVIEW, StudentReportCard::FINALIZED])
            ->orderBy('submitted_at')
            ->get();

        return [
            'rows' => $cards->map(fn (StudentReportCard $c) => self::row($c))->values()->all(),
            'counts' => [
                'for_review' => $cards->where('status', StudentReportCard::FOR_REVIEW)->count(),
                'finalized' => $cards->where('status', StudentReportCard::FINALIZED)->count(),
            ],
            'honors' => StudentReportCard::honorsBands(),
        ];
    }

    /** @return array<string, mixed> */
    private static function row(StudentReportCard $card): array
    {
        $student = $card->student;

        return [
            'id' => $card->id,
            'student_id' => $student?->id,
            'name' => $student?->fullName(),
            'student_no' => $student?->student_no,
            'section' => $student?->section?->displayName(),
            'grade_level' => $student?->grade_level,
            'adviser' => $card->adviser?->name,

            // Which cycle these final grades are for. A Senior High learner
            // appears in this queue twice a year, and a reviewer must never be
            // in doubt about which term they are accepting.
            'term' => $card->term,
            'term_label' => $card->termLabel(),
            'cycle_label' => $card->cycleLabel(),
            'term_based' => $card->isTermBased(),

            'general_average' => $card->general_average === null ? null : (float) $card->general_average,
            'result' => $card->eosy_result,
            'result_label' => $card->resultLabel(),
            'result_bg' => $card->resultColor()['bg'],
            'result_fg' => $card->resultColor()['fg'],
            'back_subjects' => $card->back_subjects,

            'honors' => $card->honors,
            'honors_label' => $card->honorsLabel(),
            'honors_eligibility' => $card->honors_eligibility,
            'honors_eligibility_label' => $card->eligibilityLabel(),
            'honors_note' => $card->honors_note,
            'remarks' => $card->remarks,

            'status' => $card->status,
            'status_label' => $card->statusLabel(),
            'status_bg' => $card->statusColor()['bg'],
            'status_fg' => $card->statusColor()['fg'],

            'has_attachment' => filled($card->sf9_path),
            'attachment_name' => $card->sf9_original_name,

            'submitted_at' => $card->submitted_at?->format('M d, Y'),
            'reviewed_at' => $card->reviewed_at?->format('M d, Y'),
            'reviewed_by' => $card->reviewedBy?->name,

            'can_approve' => $card->status === StudentReportCard::FOR_REVIEW,
            'can_publish' => $card->status === StudentReportCard::FINALIZED,
        ];
    }

    /* ------------------------------------------------------------------ */

    /**
     * The permanent record, written only once a result is accepted — and only
     * by the cycle that actually ends the school year.
     *
     * `students.eosy_status` is the learner's *end-of-school-year* outcome and
     * `student_academic_records` is the year-by-year history. For Elementary and
     * Junior High the single school-year card is that outcome. For Senior High
     * it is the **Term 3** card: accepting a Grade 11 learner's Term 1 result is
     * a real, final decision about that term's grades, but it says nothing yet
     * about whether they are promoted at the end of the year — writing
     * `eosy_status` from it would declare the year over with two terms left in
     * it.
     *
     * A Term 1 or Term 2 acceptance is therefore complete in itself and touches
     * no year-level column; the card carries the term result and the family sees
     * it once published.
     */
    private static function writePermanentRecord(Student $student, StudentReportCard $card): void
    {
        if (! self::endsTheYear($card, $student)) {
            return;
        }

        $student->forceFill([
            'eosy_status' => $card->eosy_result,
            'eosy_recorded_at' => now(),
        ])->save();

        StudentAcademicRecord::updateOrCreate(
            [
                'student_id' => $student->id,
                'school_year' => $card->academic_year,
            ],
            [
                'grade_level' => $student->grade_level,
                'section_name' => $student->section?->displayName(),
                'school' => config('mmsc.school.name'),
                'average' => $card->general_average,
                'eosy_result' => $card->eosy_result,
                'source' => StudentAcademicRecord::SOURCE_MMSC,
            ],
        );
    }

    /** Whether this card is the last cycle of the learner's school year. */
    private static function endsTheYear(StudentReportCard $card, Student $student): bool
    {
        $terms = AcademicTerm::termsFor($student->grade_level);

        return $card->term === end($terms);
    }

    /**
     * Who may decide. Config-driven so the School Head can be given the power
     * the moment that portal is wired, without touching this class.
     */
    private static function assertApprover(Request $request): void
    {
        $allowed = (array) config('mmsc.adviser.report_card_approvers', ['registrar']);

        abort_unless(in_array($request->user()->role, $allowed, true), 403);
    }

    private static function assertStatus(StudentReportCard $card, string $expected, string $verb): void
    {
        if ($card->status === $expected) {
            return;
        }

        throw ValidationException::withMessages([
            'card' => 'This report card is '.strtolower($card->statusLabel()).' and can no longer be '.$verb.'.',
        ]);
    }

    private function fresh(StudentReportCard $card, ?string $message): JsonResponse
    {
        RealtimeSync::registrar([RealtimeSync::REPORT_CARDS, RealtimeSync::STUDENT_RECORDS]);
        RealtimeSync::adviser($card->adviser, [RealtimeSync::ADVISER_ACADEMICS]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'reportCards' => self::queuePayload(),
        ]);
    }
}
