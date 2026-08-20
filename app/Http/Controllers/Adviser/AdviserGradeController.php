<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentReportCard;
use App\Models\StudentSubjectGrade;
use App\Support\AcademicTerm;
use App\Support\AdviserPortalPresenter;
use App\Support\Curriculum;
use App\Support\GradeImportParser;
use App\Support\GradeImportTemplate;
use App\Support\GradeSheet;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Final subject grades — the layer the general average is computed from.
 *
 * THIS IS NOT A GRADEBOOK AND MUST NOT BECOME ONE. What is recorded here is the
 * *final rating* a subject teacher arrived at in their own class record. There
 * are no quizzes, no activities, no component weights and no attendance, and
 * no endpoint here computes a subject grade from parts. MMSC's system keeps an
 * academic record and makes a promotion decision; the classroom work behind a
 * rating belongs to the teacher who did it.
 *
 * Two ways in, one set of rules. The adviser types a learner's grades at the
 * counter, or imports the whole class from a sheet — and both land in the same
 * table through the same validation, so a batch can never write something the
 * form would have refused.
 *
 * THE CARD'S LOCK IS THE GRADES' LOCK. A cycle whose report card has left the
 * adviser's hands is closed to grade edits too. A general average that can
 * still move after the card was submitted is not a submission, and letting the
 * marks change underneath a card sitting in an approver's queue would be the
 * quietest possible way to corrupt a permanent record.
 *
 * EVERY IMPORT STEP RE-READS THE FILE AND RE-VALIDATES AGAINST THE LIVE
 * DATABASE. The preview is advice; the commit is the decision, and it re-derives
 * everything rather than trusting what the preview computed — the same rule the
 * learner batch import follows, for the same reason.
 */
class AdviserGradeController extends Controller
{
    /* ------------------------------------------------------------------
     | Encoding by hand
     |----------------------------------------------------------------- */

    /**
     * Record one learner's final grades for a cycle.
     *
     * Takes the whole set at once rather than a subject at a time: the adviser
     * is reading a grade sheet across, and a save per cell would leave a
     * half-entered learner behind on a dropped connection.
     */
    public function save(Request $request, Student $student): JsonResponse
    {
        $student = AdviserPortalController::ownedStudent($request, $student);
        $term = self::term($request, $student);

        self::assertCycleOpen($student, $term);

        $catalog = collect(Curriculum::subjects($student->grade_level, $student->strand, $term))
            ->keyBy('code');

        if ($catalog->isEmpty()) {
            throw ValidationException::withMessages([
                'grades' => Curriculum::unconfiguredNotice($student->grade_level, $student->strand, $term),
            ]);
        }

        $request->validate([
            'grades' => ['required', 'array'],
            'grades.*.code' => ['required', 'string'],
            'grades.*.grade' => ['nullable', 'numeric', 'min:'.Curriculum::minGrade(), 'max:'.Curriculum::maxGrade()],
            'grades.*.remarks' => ['nullable', 'string', 'max:120'],
        ], [
            'grades.*.grade.min' => 'A final rating must be between '.(int) Curriculum::minGrade()
                .' and '.(int) Curriculum::maxGrade().'.',
            'grades.*.grade.max' => 'A final rating must be between '.(int) Curriculum::minGrade()
                .' and '.(int) Curriculum::maxGrade().'.',
        ]);

        $written = 0;

        DB::transaction(function () use ($request, $student, $term, $catalog, &$written) {
            foreach ((array) $request->input('grades', []) as $row) {
                $code = strtoupper(trim((string) ($row['code'] ?? '')));

                // A learning area not in this cycle's curriculum is refused
                // rather than filed: it would sit in the table counting toward
                // nothing, and the adviser would never see it again to fix it.
                if (! $catalog->has($code)) {
                    throw ValidationException::withMessages([
                        'grades' => $code.' is not one of this learner\'s learning areas for '
                            .AcademicTerm::label($term).'.',
                    ]);
                }

                self::write($student, $term, $catalog->get($code), $row, $request->user()->id, StudentSubjectGrade::SOURCE_MANUAL);
                $written++;
            }
        });

        self::refreshCard($student, $term);

        return $this->fresh(
            $request,
            $student->fullName().' — '.$written.' final grade'.($written === 1 ? '' : 's')
                .' saved for '.AcademicTerm::label($term).'.'
        );
    }

    /* ------------------------------------------------------------------
     | Import
     |----------------------------------------------------------------- */

    /**
     * The blank sheet, pre-filled with this class's learners and subjects.
     *
     * Handing out an empty grid and asking the adviser to type forty names back
     * in is how an import picks up the errors it then reports. The learners are
     * already down the side, keyed by LRN, and the learning areas are already
     * across the top — the adviser fills in grades and nothing else.
     */
    public function template(Request $request, Section $section): Response
    {
        AdviserPortalController::assertOwnSection($request, $section);

        $term = self::sectionTerm($request, $section);
        $format = $request->query('format') === 'csv' ? 'csv' : 'xlsx';

        try {
            [$bytes, $filename, $mime] = $format === 'csv'
                ? GradeImportTemplate::csv($section, $term)
                : GradeImportTemplate::workbook($section, $term);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['template' => $e->getMessage()]);
        }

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
        $grades = 0;

        DB::transaction(function () use ($parsed, $request, $term, &$learners, &$grades) {
            foreach ($parsed->importable() as $row) {
                $student = $row['student'];

                foreach ($row['grades'] as $grade) {
                    self::write(
                        $student,
                        $term,
                        ['code' => $grade['code'], 'name' => $grade['name']],
                        ['grade' => $grade['value'], 'remarks' => null],
                        $request->user()->id,
                        StudentSubjectGrade::SOURCE_IMPORT,
                    );
                    $grades++;
                }

                $learners++;
            }
        });

        foreach ($parsed->importable() as $row) {
            self::refreshCard($row['student'], $term);
        }

        AuditLog::record(
            'Imported '.$grades.' final grade(s) for '.$learners.' learner(s) — '
                .$section->displayName().', '.AcademicTerm::label($term),
            $section->displayName(),
            'adviser',
        );

        return $this->fresh(
            $request,
            $grades.' final grade'.($grades === 1 ? '' : 's').' imported for '.$learners
                .' learner'.($learners === 1 ? '' : 's').'.',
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
                'max:'.(int) config('mmsc.curriculum.import.max_upload_kb', 5120),
            ],
        ]);

        try {
            return GradeImportParser::read($request->file('file'), $section, $term);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
    }

    /**
     * Write one learning area's rating.
     *
     * `subject_name` is stored alongside the code because the catalog is config
     * and a school renames a learning area between years — a grade that read its
     * name live would silently restate what it was awarded for.
     *
     * @param  array{code: string, name: string}  $subject
     * @param  array<string, mixed>  $row
     */
    private static function write(Student $student, string $term, array $subject, array $row, int $userId, string $source): void
    {
        $value = $row['grade'] ?? null;

        StudentSubjectGrade::updateOrCreate(
            [
                'student_id' => $student->id,
                'academic_year' => $student->academic_year,
                'term' => $term,
                'subject_code' => $subject['code'],
            ],
            [
                'subject_name' => $subject['name'],
                'final_grade' => $value === '' || $value === null ? null : round((float) $value, 2),
                'remarks' => $row['remarks'] ?? null,
                'source' => $source,
                'encoded_by' => $userId,
                'encoded_at' => now(),
            ],
        );
    }

    /**
     * Re-derive the card's general average from the grades just written.
     *
     * The average is never typed, so it has to be recomputed at the one moment
     * it can change. Only ever touches a draft — a submitted card is closed, and
     * `assertCycleOpen()` has already refused a write against one.
     */
    private static function refreshCard(Student $student, string $term): void
    {
        $card = StudentReportCard::query()
            ->where('student_id', $student->id)
            ->where('academic_year', $student->academic_year)
            ->where('term', $term)
            ->first();

        if ($card === null || ! $card->isEditable()) {
            return;
        }

        $sheet = GradeSheet::for($student, $card->academic_year, $term);

        $card->forceFill([
            'general_average' => $sheet->generalAverage(),
            'back_subjects' => StudentReportCard::resultNeedsBackSubjects($card->eosy_result)
                ? $sheet->backSubjectsLine()
                : null,
            'honors_eligibility' => ($h = StudentReportCard::evaluateHonors(
                $card->honors, $card->eosy_result, $sheet->generalAverage()
            ))['eligibility'],
            'honors_note' => $h['note'],
        ])->save();
    }

    /**
     * Refuse a grade edit once the cycle's card has left the adviser.
     *
     * A report card sitting in an approver's queue is a statement about marks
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
                'grades' => 'The '.strtolower($card->termLabel()).' entry for '.$student->fullName()
                    .' has already been submitted, so its grades can no longer be changed. '
                    .'Ask the Registrar or School Head to return it if a rating is wrong.',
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
