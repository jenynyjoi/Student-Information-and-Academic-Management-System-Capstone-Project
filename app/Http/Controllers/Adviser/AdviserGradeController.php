<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentReportCard;
use App\Support\AcademicTerm;
use App\Support\AdviserPortalPresenter;
use App\Support\GradeImportParser;
use App\Support\GradeImportTemplate;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Term results — the general average a learner earned for one cycle.
 *
 * THIS IS NOT A GRADEBOOK AND MUST NOT BECOME ONE. MMSC has no Subject Teacher
 * role: each subject teacher computes their own final ratings off-system and
 * reports a *term result* to the Class Adviser, who records that one figure
 * here. There are no quizzes, no activities, no component weights, no attendance
 * and no learning-area breakdown — the classroom work behind a result belongs to
 * the teacher who did it.
 *
 * THE AVERAGE IS THE FIGURE OF RECORD, AND NOTHING CHECKS ITS ARITHMETIC. It is
 * typed or imported, not derived, which is a deliberate trade the school made
 * when it decided the adviser should not be re-keying a breakdown their teachers
 * had already reduced to one number. What is still enforced is the range, so a
 * mistyped 9 or 910 cannot reach a permanent record, and a contradiction between
 * the average and the action taken beside it asks for a written reason.
 *
 * Two ways in, one set of rules. The adviser types a learner's result at the
 * counter, or imports the whole class from a sheet — and both land on the same
 * `student_report_cards` row through the same validation, so a batch can never
 * write something the form would have refused.
 *
 * THE CARD'S LOCK IS THE RESULT'S LOCK. A cycle whose card has left the
 * adviser's hands is closed to edits. A general average that can still move
 * after the card was submitted is not a submission, and letting it change
 * underneath a card sitting in an approver's queue would be the quietest
 * possible way to corrupt a permanent record.
 *
 * EVERY IMPORT STEP RE-READS THE FILE AND RE-VALIDATES AGAINST THE LIVE
 * DATABASE. The preview is advice; the commit is the decision, and it re-derives
 * everything rather than trusting what the preview computed — the same rule the
 * learner batch import follows, for the same reason.
 */
class AdviserGradeController extends Controller
{
    /* ------------------------------------------------------------------
     | Recording by hand
     |----------------------------------------------------------------- */

    /**
     * Record one learner's term result.
     *
     * Creates the cycle's card if it does not exist yet: the result *is* the
     * card, so there is nothing to open separately first.
     */
    public function save(Request $request, Student $student): JsonResponse
    {
        $student = AdviserPortalController::ownedStudent($request, $student);
        $term = self::term($request, $student);

        self::assertCycleOpen($student, $term);

        $min = (float) config('mmsc.term_results.min_average', 60);
        $max = (float) config('mmsc.term_results.max_average', 100);

        $data = $request->validate([
            // Nullable: clearing a figure entered in error is a legitimate act,
            // and a blank reads as "not yet recorded" rather than as a zero.
            'general_average' => ['nullable', 'numeric', 'min:'.$min, 'max:'.$max],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ], [
            'general_average.min' => 'A general average must be between '
                .self::trim($min).' and '.self::trim($max).'.',
            'general_average.max' => 'A general average must be between '
                .self::trim($min).' and '.self::trim($max).'.',
        ]);

        $raw = $data['general_average'] ?? null;

        $average = ($raw === null || $raw === '')
            ? null
            : round((float) $raw, (int) config('mmsc.term_results.decimals', 2));

        $card = self::cardFor($student, $term);

        $card->forceFill([
            'general_average' => $average,
            // Absent from the request leaves what is already there; an empty
            // string is the adviser deliberately clearing the note.
            'remarks' => $request->exists('remarks') ? ($data['remarks'] ?? null) : $card->remarks,
        ])->save();

        self::syncHonors($card);

        AuditLog::record(
            'Term result recorded — '.AcademicTerm::label($term).': '
                .($average === null ? 'cleared' : self::trim($average)),
            $student->student_no.' — '.$student->fullName(),
            'adviser',
        );

        return $this->fresh(
            $request,
            $student->fullName().' — '.AcademicTerm::label($term).' result saved.'
        );
    }

    /* ------------------------------------------------------------------
     | Import
     |----------------------------------------------------------------- */

    /**
     * The blank sheet, pre-filled with this class's learners.
     *
     * Handing out an empty grid and asking the adviser to type forty names back
     * in is how an import picks up the errors it then reports. The learners are
     * already down the page, keyed by LRN, with the term already stated — the
     * adviser fills in the average and remarks and nothing else.
     */
    public function template(Request $request, Section $section): Response
    {
        AdviserPortalController::assertOwnSection($request, $section);

        $term = self::sectionTerm($request, $section);
        $format = $request->query('format') === 'csv' ? 'csv' : 'xlsx';

        [$bytes, $filename, $mime] = $format === 'csv'
            ? GradeImportTemplate::csv($section, $term)
            : GradeImportTemplate::workbook($section, $term);

        return response($bytes, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** Read the file and report what would happen. Writes nothing. */
    public function preview(Request $request, Section $section): JsonResponse
    {
        AdviserPortalController::assertOwnSection($request, $section);

        return response()->json([
            'ok' => true,
            'preview' => self::parse($request, $section)->payload(),
        ]);
    }

    /**
     * Read the file again and write what is valid.
     *
     * Deliberately re-parses rather than trusting the preview: a learner whose
     * card was submitted while the preview sat on screen must be caught here,
     * and the only way to catch it is to ask the database again.
     */
    public function commit(Request $request, Section $section): JsonResponse
    {
        AdviserPortalController::assertOwnSection($request, $section);

        $parsed = self::parse($request, $section);
        $term = $parsed->term;

        if ($parsed->validCount() === 0) {
            throw ValidationException::withMessages([
                'file' => 'Nothing in this sheet can be imported. '
                    .'Fix the rows listed in the preview and upload it again.',
            ]);
        }

        $learners = 0;

        DB::transaction(function () use ($parsed, $term, &$learners) {
            foreach ($parsed->importable() as $row) {
                /** @var Student $student */
                $student = $row['student'];

                $card = self::cardFor($student, $term);

                $card->forceFill([
                    'general_average' => $row['average'],
                    // A blank remarks column leaves whatever the adviser already
                    // typed alone — an import supplies figures, and silently
                    // erasing a note nobody re-entered would be a surprise.
                    'remarks' => $row['remarks'] ?? $card->remarks,
                ])->save();

                self::syncHonors($card);
                $learners++;
            }
        });

        AuditLog::record(
            'Imported '.$learners.' term result(s) — '
                .$section->displayName().', '.AcademicTerm::label($term),
            $section->displayName(),
            'adviser',
        );

        return $this->fresh(
            $request,
            $learners.' term result'.($learners === 1 ? '' : 's').' imported for '
                .$section->displayName().'.',
            $parsed->payload(),
        );
    }

    /* ------------------------------------------------------------------ */

    private static function parse(Request $request, Section $section): GradeImportParser
    {
        $term = self::sectionTerm($request, $section);

        $request->validate([
            'file' => [
                'required', 'file', 'mimes:xlsx,xls,csv,txt',
                'max:'.(int) config('mmsc.term_results.import.max_upload_kb', 5120),
            ],
        ]);

        try {
            return GradeImportParser::read($request->file('file'), $section, $term);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
    }

    /**
     * The cycle's card, created on first touch.
     *
     * The term result *is* the card — there is no separate record underneath it
     * any more — so recording a figure for a cycle nobody has opened yet simply
     * opens it, as a draft.
     */
    private static function cardFor(Student $student, string $term): StudentReportCard
    {
        return StudentReportCard::firstOrCreate(
            [
                'student_id' => $student->id,
                'academic_year' => $student->academic_year,
                'term' => $term,
            ],
            ['status' => StudentReportCard::DRAFT],
        );
    }

    /**
     * Re-check a recommended honor against the new average.
     *
     * Honors eligibility is derived from the average and the action taken, so a
     * corrected figure has to re-run it — otherwise a card keeps an eligibility
     * decided against a number that has since moved.
     */
    private static function syncHonors(StudentReportCard $card): void
    {
        if (blank($card->honors)) {
            return;
        }

        $evaluated = StudentReportCard::evaluateHonors(
            $card->honors,
            $card->eosy_result,
            $card->general_average,
        );

        $card->forceFill([
            'honors_eligibility' => $evaluated['eligibility'],
            'honors_note' => $evaluated['note'],
        ])->save();
    }

    /**
     * Refuse an edit once the cycle's card has left the adviser.
     *
     * A report card sitting in an approver's queue is a statement about a result
     * that must not move underneath it.
     */
    private static function assertCycleOpen(Student $student, string $term): void
    {
        $card = StudentReportCard::query()
            ->where('student_id', $student->id)
            ->where('academic_year', $student->academic_year)
            ->where('term', $term)
            ->first();

        if ($card !== null && ! $card->isEditable()) {
            throw ValidationException::withMessages([
                'general_average' => 'The '.strtolower($card->termLabel()).' entry for '.$student->fullName()
                    .' has already been submitted, so its result can no longer be changed. '
                    .'Ask the Registrar or School Head to return it if the figure is wrong.',
            ]);
        }
    }

    /** Which cycle a per-learner request is about — validated against the learner's own. */
    private static function term(Request $request, Student $student): string
    {
        $allowed = AcademicTerm::termsFor($student->grade_level);
        $requested = $request->input('term');

        if (blank($requested)) {
            return AcademicTerm::currentFor($student->grade_level);
        }

        if (! in_array($requested, $allowed, true)) {
            throw ValidationException::withMessages([
                'term' => AcademicTerm::isTermBased($student->grade_level)
                    ? 'That is not one of this learner\'s terms.'
                    : $student->grade_level.' finalizes once, at the end of the school year — it has no terms.',
            ]);
        }

        return $requested;
    }

    /** The same question for a whole section, which shares one grade level. */
    private static function sectionTerm(Request $request, Section $section): string
    {
        $allowed = AcademicTerm::termsFor($section->grade_level);
        $requested = $request->input('term', $request->query('term'));

        if (blank($requested)) {
            return AcademicTerm::currentFor($section->grade_level);
        }

        if (! in_array($requested, $allowed, true)) {
            throw ValidationException::withMessages([
                'term' => AcademicTerm::isTermBased($section->grade_level)
                    ? 'That is not one of this class\'s terms.'
                    : $section->grade_level.' finalizes once, at the end of the school year — it has no terms.',
            ]);
        }

        return $requested;
    }

    /** 75.00 reads as 75; 84.50 reads as 84.5. */
    private static function trim(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /** @param  array<string, mixed>|null  $preview */
    private function fresh(Request $request, ?string $message, ?array $preview = null): JsonResponse
    {
        RealtimeSync::adviser($request->user(), [RealtimeSync::ADVISER_ACADEMICS]);

        return response()->json(array_filter([
            'ok' => true,
            'message' => $message,
            'preview' => $preview,
            'portal' => AdviserPortalPresenter::payload($request->user(), AdviserPortalController::academicYear()),
        ], fn ($v) => $v !== null));
    }
}
