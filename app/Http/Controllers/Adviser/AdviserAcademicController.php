<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\StudentReportCard;
use App\Support\AcademicTerm;
use App\Support\AdviserPortalPresenter;
use App\Support\GradeSheet;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Final-grade encoding — the adviser's half of the report card.
 *
 * **THERE IS NO QUARTERLY ENCODING HERE, AND THERE MUST NOT BE.** The adviser
 * encodes the learner's *final* grades once per academic cycle. For Elementary
 * and Junior High that cycle is the school year; for Senior High it is the
 * term, so a Grade 11 adviser encodes three times — Term 1, Term 2 and Term 3
 * — and each is finalized on its own. Which cycles a learner
 * has comes from {@see AcademicTerm}, derived from their grade
 * level rather than chosen on the form.
 *
 * The adviser owns a card only while it is a draft. Submitting hands it to an
 * approver, and from that moment the adviser cannot alter the result: a figure
 * that can still move after it was sent for review is not a submission.
 *
 * Three rules worth stating outright, because each of them is a place the
 * obvious implementation would be wrong:
 *
 * TEMPORARY ENROLLMENT NEVER BLOCKS ENCODING. A learner who owes the Registrar
 * a document is still in class, still sitting the same tests, and still has a
 * result. Freezing their academics over an administrative gap would punish a
 * child for their guardian's paperwork, and would leave the adviser unable to
 * complete a form the school needs regardless.
 *
 * HONORS ARE RECOMPUTED, NOT ACCEPTED. What the form posts is a recommendation;
 * eligibility comes from {@see StudentReportCard::evaluateHonors()} reading the
 * school's configured criteria. A near miss is referred For Review rather than
 * refused, because the honors policy weighs more than an average.
 *
 * THE RESULT SET DEPENDS ON THE GRADE. "Completer / Graduated" only exists
 * where a learner finishes a level, so it is refused elsewhere rather than
 * offered to every band alike.
 */
class AdviserAcademicController extends Controller
{
    /**
     * Save without submitting. Draft-tolerant on purpose — an adviser working
     * through a class of forty must be able to put a partial entry down and
     * come back to it, exactly as the admission form lets an applicant save an
     * unfinished step.
     */
    public function saveDraft(Request $request, Student $student): JsonResponse
    {
        $student = AdviserPortalController::ownedStudent($request, $student);
        $card = self::draftCard($request, $student);
        $sheet = GradeSheet::for($student, $card->academic_year, $card->term);

        $card->forceFill(self::validated($request, $student, $sheet))->save();

        return $this->fresh($request, $student, 'Draft saved for '.$student->fullName().'.');
    }

    /**
     * Hand the card to an approver.
     *
     * Completeness is re-derived from the saved row rather than trusted from
     * the request, so a client that skipped the disabled-button check still
     * cannot submit a half-filled card.
     */
    public function submit(Request $request, Student $student): JsonResponse
    {
        $student = AdviserPortalController::ownedStudent($request, $student);
        $card = self::draftCard($request, $student);
        $sheet = GradeSheet::for($student, $card->academic_year, $card->term);

        $card->forceFill(self::validated($request, $student, $sheet))->save();

        // Re-derived from the saved row and the live grades, not from what the
        // request said — a client that skipped the disabled button still cannot
        // submit a cycle with a learning area outstanding.
        $issues = $card->submissionIssues($sheet);

        if ($issues !== []) {
            throw ValidationException::withMessages(['card' => implode(' ', $issues)]);
        }

        $card->forceFill([
            'status' => StudentReportCard::FOR_REVIEW,
            'submitted_at' => now(),
            'submitted_by' => $request->user()->id,

            // A resubmission answers whatever sent it back, so the old note
            // must not linger and read as an outstanding objection.
            'returned_reason' => null,
            'returned_at' => null,
            'returned_by' => null,
        ])->save();

        AuditLog::record(
            'Final grades submitted for review ('.$card->termLabel().') — '.$card->resultLabel()
                .($card->general_average !== null ? ', GA '.number_format((float) $card->general_average, 2) : ''),
            $student->student_no.' — '.$student->fullName(),
            'adviser',
        );

        RealtimeSync::registrar([RealtimeSync::REPORT_CARDS]);

        return $this->fresh(
            $request,
            $student,
            $student->fullName().' — '.$card->termLabel().' final grades submitted for review.'
        );
    }

    public function uploadSf9(Request $request, Student $student): JsonResponse
    {
        $student = AdviserPortalController::ownedStudent($request, $student);
        $card = self::draftCard($request, $student);

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.(int) config('mmsc.adviser.sf9_max_upload_kb', 5120)],
        ]);

        $file = $request->file('file');

        if (filled($card->sf9_path)) {
            Storage::disk('local')->delete($card->sf9_path);
        }

        // Private disk. A report card names a child and carries their marks —
        // it never goes to public storage.
        $path = $file->store('report-cards/'.$student->id, 'local');

        $card->forceFill([
            'sf9_path' => $path,
            'sf9_original_name' => $file->getClientOriginalName(),
        ])->save();

        return $this->fresh($request, $student, 'Report card scan attached.');
    }

    public function removeSf9(Request $request, Student $student): JsonResponse
    {
        $student = AdviserPortalController::ownedStudent($request, $student);
        $card = self::draftCard($request, $student);

        if (filled($card->sf9_path)) {
            Storage::disk('local')->delete($card->sf9_path);
        }

        $card->forceFill(['sf9_path' => null, 'sf9_original_name' => null])->save();

        return $this->fresh($request, $student, 'Attachment removed.');
    }

    /* ------------------------------------------------------------------ */

    /**
     * The learner's card for the requested cycle, editable.
     *
     * The cycle comes from the request when the adviser is working a Senior High
     * class — they may legitimately be encoding Term 1 while the school has
     * moved into Term 2 — and is validated against the cycles that
     * learner's grade actually has. Anything else defaults to the current one,
     * which for Elementary and Junior High is the only one there is.
     *
     * Refuses once the card has left the adviser's hands. A returned card is
     * back in draft and editable again, which is the whole point of returning
     * one rather than rejecting it.
     */
    private static function draftCard(Request $request, Student $student): StudentReportCard
    {
        $term = self::term($request, $student);

        $card = StudentReportCard::firstOrCreate(
            [
                'student_id' => $student->id,
                'academic_year' => $student->academic_year,
                'term' => $term,
            ],
            [
                'section_id' => $student->section_id,
                'adviser_id' => $request->user()->id,
                'status' => StudentReportCard::DRAFT,
            ],
        );

        if (! $card->isEditable()) {
            throw ValidationException::withMessages([
                'card' => match ($card->status) {
                    StudentReportCard::FOR_REVIEW => 'This '.strtolower($card->termLabel())
                        .' entry is awaiting review and can no longer be edited. Ask the Registrar or School Head '
                        .'to return it if it needs a change.',
                    default => 'This '.strtolower($card->termLabel())
                        .' entry has already been finalized and can no longer be edited.',
                },
            ]);
        }

        return $card;
    }

    /**
     * Which cycle this request is about.
     *
     * Refused rather than silently corrected when it names a cycle the learner
     * does not have: an adviser posting `sem1` for a Grade 4 learner is a client
     * that has the wrong idea about the school, and quietly filing it under
     * `full_year` would hide that until somebody wondered why a Grade 4 card had
     * a term on it.
     */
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

    /**
     * @return array<string, mixed>
     */
    private static function validated(Request $request, Student $student, GradeSheet $sheet): array
    {
        $allowedResults = array_keys(StudentReportCard::resultOptionsFor($student->grade_level));
        $allowedHonors = collect(StudentReportCard::honorsBands())->pluck('key')->all();

        /*
         * `general_average` and `back_subjects` are deliberately absent from
         * this list, and posting them does nothing. Both are facts the subject
         * grades already state, and a form that let either be typed would let
         * the summary disagree with the marks underneath it — which is exactly
         * the state this whole grade layer exists to make impossible. To change
         * an average, change the subject grade that is wrong.
         */
        $data = $request->validate([
            // Nullable throughout: this is the draft-tolerant tier. Presence is
            // enforced at submit, format is enforced here.
            'eosy_result' => ['nullable', 'string', 'in:'.implode(',', $allowedResults)],
            'honors' => ['nullable', 'string', 'in:'.implode(',', $allowedHonors)],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ], [
            'eosy_result.in' => StudentReportCard::isCompleterGrade($student->grade_level)
                ? 'That is not a valid end-of-year result.'
                : 'That is not a valid result for '.$student->grade_level
                    .'. Completer / Graduated only applies where a learner finishes a level.',
        ]);

        // Computed from the encoded learning areas, and null until every one of
        // them is in. A partial average is a plausible wrong number, which is
        // worse than a blank — it is the one that gets accepted without looking.
        $average = $sheet->generalAverage();
        $result = $data['eosy_result'] ?? null;

        $honors = StudentReportCard::evaluateHonors($data['honors'] ?? null, $result, $average);

        return [
            'general_average' => $average,
            'eosy_result' => $result,

            // The deficient learning areas, read off the grades. Cleared once
            // the learner is promoted outright, or a stale list would have the
            // card contradict itself.
            'back_subjects' => StudentReportCard::resultNeedsBackSubjects($result)
                ? $sheet->backSubjectsLine()
                : null,

            'honors' => $data['honors'] ?? null,
            'honors_eligibility' => $honors['eligibility'],
            'honors_note' => $honors['note'],
            'remarks' => $data['remarks'] ?? null,

            // Kept current while the card is a draft so a mid-year adviser
            // change or a section transfer is reflected; frozen once submitted.
            'section_id' => $student->section_id,
            'adviser_id' => $request->user()->id,
        ];
    }

    private function fresh(Request $request, Student $student, ?string $message): JsonResponse
    {
        RealtimeSync::adviser($request->user(), [RealtimeSync::ADVISER_ACADEMICS]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'portal' => AdviserPortalPresenter::payload($request->user(), AdviserPortalController::academicYear()),
        ]);
    }
}
