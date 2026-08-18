<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\DocumentReminder;
use App\Models\Student;
use App\Support\AdmissionEnroller;
use App\Support\AdmissionNotifier;
use App\Support\EnrollmentStatusPresenter;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Monitoring Temporarily Enrolled learners through to Officially Enrolled.
 *
 * The rule the whole screen exists to enforce: a learner never becomes
 * Officially Enrolled because a document was uploaded. The document has to be
 * received, the Registrar has to verify it against the requirement on file, and
 * the conversion itself is a separate, explicit act. Each of those three is a
 * distinct endpoint here, and each re-checks the state it is leaving — replaying
 * a request the UI would never have offered still fails.
 */
class EnrollmentStatusController extends Controller
{
    private const MAX_UPLOAD_KB = 5120;

    /* ------------------------------------------------------------------
     | Receiving the missing document
     |----------------------------------------------------------------- */

    /**
     * Record that a deferred document is now in the Registrar's hands.
     *
     * The scanned copy is optional and the verification tick is not, which is
     * the right way round: the Registrar may be holding the original with no
     * scanner to hand, but nothing is settled until somebody confirms the
     * document actually matches the requirement on file.
     */
    public function receiveDocument(Request $request, Student $student, AdmissionDocument $document): JsonResponse
    {
        $this->assertDocumentBelongsTo($student, $document);
        $this->assertTemporary($student);

        if ($document->isVerified()) {
            throw ValidationException::withMessages([
                'document' => 'This document has already been received and verified.',
            ]);
        }

        $validated = $request->validate([
            'verified' => ['required', 'accepted'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.self::MAX_UPLOAD_KB],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'verified.required' => 'Confirm that the document matches the missing requirement before recording it.',
            'verified.accepted' => 'Confirm that the document matches the missing requirement before recording it.',
            'file.max' => 'Maximum file size is 5 MB.',
            'file.mimes' => 'Supported formats are JPG, PNG, and PDF.',
        ]);

        $previous = $document->fulfillmentLabel();
        $file = $request->file('file');

        if ($file !== null) {
            // Same private disk as every other admission upload — these are
            // birth certificates and permanent records, never public storage.
            $path = $file->store("admission-documents/{$document->admission_application_id}", 'local');

            if (filled($document->path)) {
                Storage::disk('local')->delete($document->path);
            }

            $document->forceFill([
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        $document->forceFill([
            // The hard copy was sighted at the counter, which is what
            // "verified_original" means everywhere else in the workflow.
            'status' => AdmissionDocument::VERIFIED_ORIGINAL,
            'to_follow' => false,
            'flag_reason' => null,
            'remarks' => $validated['remarks'] ?? $document->remarks,
            'received_at' => now(),
            'received_by' => $request->user()->id,
            'received_without_copy' => $file === null && blank($document->path),
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ])->save();

        $student->load('application.documents');

        $name = EnrollmentStatusPresenter::documentName($student->application, $document->doc_key);

        AuditLog::record(
            "Received and verified {$name} — {$previous} → Verified / Received"
                .($file === null ? ' (physical copy, no scan on file)' : ' (scan filed)'),
            $student->student_no.' — '.$student->fullName(),
            'enrollment',
        );

        $remaining = $student->outstandingDocuments()->count();

        return $this->fresh($student, $remaining === 0
            // Deliberately not "now officially enrolled": the conversion is a
            // separate act the Registrar still has to take.
            ? $name.' received and verified — this learner can now be made official'
            : $name.' received and verified — '.$remaining.' requirement'.($remaining === 1 ? '' : 's').' still outstanding');
    }

    /* ------------------------------------------------------------------
     | The submission deadline
     |----------------------------------------------------------------- */

    /**
     * Move a submission deadline. Never silently: the previous date, the new
     * one and the reason all go to the audit log, and the reminder cadence
     * restarts so the family is told about the date they are actually held to.
     */
    public function updateDeadline(Request $request, Student $student, AdmissionDocument $document): JsonResponse
    {
        $this->assertDocumentBelongsTo($student, $document);

        if (! $document->isFulfillmentItem()) {
            throw ValidationException::withMessages([
                'document' => 'This document has no submission deadline to change.',
            ]);
        }

        if ($document->isVerified()) {
            throw ValidationException::withMessages([
                'document' => 'This document has already been received — its deadline can no longer be changed.',
            ]);
        }

        $validated = $request->validate([
            'deadline' => ['required', 'date', 'after:today'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'deadline.after' => 'The deadline must be a future date.',
            'reason.required' => 'Give a reason — a moved deadline has to be accountable.',
        ]);

        $previous = $document->to_follow_deadline?->format('M j, Y') ?? 'none';

        $document->forceFill([
            'to_follow_deadline' => $validated['deadline'],
            'to_follow_deadline_set_by' => $request->user()->id,
            'to_follow_deadline_set_at' => now(),
            // A new date is a new schedule — otherwise a deadline pushed back
            // would never be reminded about again.
            'last_reminder_day' => null,
        ])->save();

        $name = EnrollmentStatusPresenter::documentName($student->application, $document->doc_key);
        $new = $document->to_follow_deadline->format('M j, Y');

        AuditLog::record(
            "Submission deadline for {$name} changed: {$previous} → {$new} — {$validated['reason']}",
            $student->student_no.' — '.$student->fullName(),
            'enrollment',
            'warning',
        );

        return $this->fresh($student->fresh(['application.documents', 'section']), "Submission deadline updated to {$new}");
    }

    /* ------------------------------------------------------------------
     | The conversion
     |----------------------------------------------------------------- */

    /**
     * Temporarily Enrolled → Officially Enrolled.
     *
     * Refused while anything is still owed. The gate is re-derived here from
     * the learner's own documents rather than trusted from the request, so a
     * replayed call cannot convert somebody the screen had locked.
     */
    public function makeOfficial(Request $request, Student $student): JsonResponse
    {
        $this->assertTemporary($student);

        if (! $student->canBeMadeOfficial()) {
            $outstanding = $student->outstandingDocuments()
                ->map(fn (AdmissionDocument $doc) => EnrollmentStatusPresenter::documentName($student->application, $doc->doc_key))
                ->implode(', ');

            throw ValidationException::withMessages([
                'student' => $outstanding
                    ? "Still outstanding: {$outstanding}. Every requirement must be received and verified first."
                    // The deferrals are settled but something else on the
                    // checklist is not — a document flagged for resubmission
                    // after enrollment began, most often.
                    : 'A required document on this learner is still unresolved in Admission Review — enrollment cannot be made official.',
            ]);
        }

        $application = $student->application;
        $credentials = [];

        if ($application !== null) {
            // Re-running the enroller is safe: it updates the same student row
            // and never reissues a student number.
            $credentials = AdmissionEnroller::enroll($application, Student::OFFICIALLY_ENROLLED);

            $application->forceFill([
                'review_status' => AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED,
                'enrolled_at' => now(),
                'expires_at' => null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();
        }

        $student->forceFill([
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'officially_enrolled_at' => now(),
            'officialized_by' => $request->user()->id,
        ])->save();

        if ($application !== null) {
            AdmissionNotifier::officiallyEnrolled($application->fresh('documents'), $credentials);
        }

        AuditLog::record(
            'Converted to Officially Enrolled — Temporarily Enrolled → Officially Enrolled, all outstanding documents received and verified',
            $student->student_no.' — '.$student->fullName(),
            'enrollment',
        );

        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return $this->fresh(
            $student,
            $student->fullName().' is now Officially Enrolled',
            [RealtimeSync::STUDENT_RECORDS, RealtimeSync::ADMISSION_QUEUE]
        );
    }

    /* ------------------------------------------------------------------
     | Reminders
     |----------------------------------------------------------------- */

    /**
     * Send the outstanding-document reminder to every applicable family, or to
     * a chosen subset.
     *
     * "Applicable" is recomputed here rather than taken from the request: a
     * document verified since the page loaded must not be reminded about, and
     * an officially enrolled learner must never be.
     */
    public function sendReminders(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document_ids' => ['nullable', 'array'],
            'document_ids.*' => ['integer'],
            'general_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $only = $validated['document_ids'] ?? null;
        $note = $validated['general_note'] ?? null;

        $sent = 0;
        $failed = 0;

        foreach ($this->remindableStudents() as $student) {
            foreach ($student->outstandingDocuments() as $document) {
                if ($only !== null && ! in_array($document->id, $only, true)) {
                    continue;
                }

                $result = AdmissionNotifier::documentReminder(
                    $student->application,
                    $document,
                    $note,
                    $student->fullName(),
                );

                $this->recordReminder($student, $document, $result, DocumentReminder::MANUAL, $note, $request->user()?->id);

                $result['delivered'] ? $sent++ : $failed++;
            }
        }

        if ($sent === 0 && $failed === 0) {
            return $this->fresh(null, 'No reminders to send — nothing is outstanding.');
        }

        AuditLog::record(
            "Sent {$sent} outstanding-document reminder".($sent === 1 ? '' : 's')
                .($failed ? ", {$failed} failed" : ''),
            'Enrollment Status — Pending Document Fulfillment',
            'enrollment',
            $failed ? 'warning' : 'info',
        );

        return $this->fresh(null, $failed
            ? "{$sent} reminder".($sent === 1 ? '' : 's')." sent, {$failed} could not be delivered — see the audit log"
            : "{$sent} reminder".($sent === 1 ? '' : 's').' sent to parents / guardians');
    }

    /**
     * Learners who could be reminded at all. The recipient filter proper lives
     * in {@see Student::outstandingDocuments()} — this only narrows the query.
     *
     * @return Collection<int, Student>
     */
    private function remindableStudents()
    {
        return Student::query()
            ->with(['application.documents', 'section'])
            ->where('academic_year', config('mmsc.academic_year', '2026-2027'))
            ->where('enrollment_status', Student::TEMPORARILY_ENROLLED)
            ->get();
    }

    /**
     * @param  array{delivered: bool, recipient: ?string, error: ?string}  $result
     */
    public static function recordReminder(
        Student $student,
        AdmissionDocument $document,
        array $result,
        string $type,
        ?string $note,
        ?int $senderId,
    ): DocumentReminder {
        return DocumentReminder::create([
            'student_id' => $student->id,
            'admission_application_id' => $document->admission_application_id,
            'admission_document_id' => $document->id,
            'student_name' => $student->fullName(),
            'doc_key' => $document->doc_key,
            'document_name' => EnrollmentStatusPresenter::documentName($student->application, $document->doc_key),
            'deadline_at' => $document->to_follow_deadline,
            'document_status' => $document->fulfillmentLabel(),
            'recipient_name' => $student->guardian_name,
            'recipient_email' => $result['recipient'],
            'reminder_type' => $type,
            'delivery_status' => $result['delivered'] ? DocumentReminder::SENT : DocumentReminder::FAILED,
            'general_note' => $note,
            'failure_reason' => $result['error'],
            'sent_at' => now(),
            'sent_by' => $senderId,
        ]);
    }

    /* ------------------------------------------------------------------
     | Guards and response
     |----------------------------------------------------------------- */

    private function assertDocumentBelongsTo(Student $student, AdmissionDocument $document): void
    {
        if ($document->admission_application_id !== $student->admission_application_id) {
            throw ValidationException::withMessages([
                'document' => 'That document does not belong to this learner.',
            ]);
        }
    }

    private function assertTemporary(Student $student): void
    {
        if (! $student->isTemporary()) {
            throw ValidationException::withMessages([
                'student' => 'This learner is not Temporarily Enrolled.',
            ]);
        }
    }

    /**
     * Every mutation answers with the whole screen — counters, rows and filter
     * counts change together, and re-deriving them server-side is the only way
     * they cannot disagree with each other. Also the one place a real-time
     * sync trigger belongs — see App\Support\RealtimeSync.
     *
     * @param  array<int, string>  $extraTopics
     */
    private function fresh(?Student $student, string $message, array $extraTopics = []): JsonResponse
    {
        $student?->refresh();

        RealtimeSync::registrar([RealtimeSync::ENROLLMENT_STATUS, ...$extraTopics]);

        // The learner's own Class Adviser, if they have a finalized section:
        // verifying a document or converting a learner to Officially Enrolled
        // changes what that adviser's roster and transferee queue say. Exactly
        // one adviser is involved, so this is a single broadcast rather than a
        // fan-out.
        $student?->loadMissing('section.adviser');
        RealtimeSync::adviser(
            $student?->section?->is_finalized ? $student->section->adviser : null,
            [RealtimeSync::ADVISER_ROSTER],
        );

        return response()->json([
            'ok' => true,
            'message' => $message,
            'enrollment' => EnrollmentStatusPresenter::payload(config('mmsc.academic_year', '2026-2027')),
        ]);
    }
}
