<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SchoolRecordRequest;
use App\Models\Student;
use App\Support\RealtimeSync;
use App\Support\RecordTransferPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * School-to-school record transfers, both directions.
 *
 * OUTBOUND is MMSC asking another school for a joining learner's records —
 * the work that keeps a transferee on Temporarily Enrolled until the record
 * arrives, which is why the follow-up clock and its log are the substance of
 * that half rather than decoration.
 *
 * INBOUND is another school asking MMSC for a departing learner's records.
 * Release may be held under MMSC's own policy (Art. XIII of the Manual of
 * Regulations for Private Schools lets a private school withhold transfer
 * credentials for an unpaid financial or property obligation) — and the screen
 * says exactly that, rather than attributing the hold to DepEd, which imposes
 * no such condition on the transfer procedure itself.
 *
 * One controller for both because the actions differ but the record does not:
 * splitting them would mean two copies of the timeline, attachment and
 * closure logic.
 */
class RecordTransferController extends Controller
{
    /* ------------------------------------------------------------------
     | Outbound — MMSC requesting FROM another school
     ------------------------------------------------------------------ */

    public function storeOutbound(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'reason' => ['required', 'string', Rule::in(config('mmsc.documents.outbound_reasons', []))],
            'school_name' => ['required', 'string', 'max:255'],
            'school_address' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => [Rule::in(array_keys(config('mmsc.documents.transfer_documents', [])))],
            'method' => ['required', 'string', Rule::in(array_keys(config('mmsc.documents.transfer_methods', [])))],
            'notes' => ['nullable', 'string', 'max:1000'],
            'send_now' => ['nullable', 'boolean'],
        ], [
            'documents.required' => 'Name at least one record to request.',
        ]);

        $student = Student::findOrFail($validated['student_id']);

        // A request that was prepared but not yet sent is a Draft, and saying
        // so matters: the follow-up clock starts from despatch, and starting
        // it on a letter still sitting in the Registrar's drafts would have
        // the system chase a school nobody has written to.
        $sendNow = $request->boolean('send_now', true);

        $transfer = SchoolRecordRequest::create([
            'reference' => SchoolRecordRequest::generateReference(SchoolRecordRequest::OUTBOUND),
            'direction' => SchoolRecordRequest::OUTBOUND,
            'student_id' => $student->id,
            'learner_name' => $student->fullName(),
            'learner_level' => $student->grade_level,
            'school_name' => $validated['school_name'],
            'school_address' => $validated['school_address'] ?? null,
            'contact_person' => $validated['contact_person'] ?? null,
            'contact_email' => $validated['contact_email'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'documents' => $validated['documents'],
            'reason' => $validated['reason'],
            'method' => $validated['method'],
            'notes' => $validated['notes'] ?? null,
            'status' => $sendNow ? SchoolRecordRequest::SENT : SchoolRecordRequest::DRAFT,
            'sent_at' => $sendNow ? now() : null,
            'next_followup_at' => $sendNow ? now()->addDays((int) config('mmsc.documents.followup_days', 7)) : null,
            'created_by' => $request->user()->id,
        ]);

        $transfer->log(
            $sendNow ? 'sent' : 'draft',
            $sendNow
                ? 'Request sent to '.$transfer->school_name.'.'
                : 'Request prepared as a draft.',
            $request->user(),
            $sendNow ? $transfer->methodLabel() : null
        );

        // The SF10 requirement in Documents & Compliance reads sf10_status —
        // a request now exists for it, so the field the Registrar's manual
        // dropdown also writes should say so too, rather than the two
        // silently disagreeing until someone remembers to flip it by hand.
        // Never downgrades a record already on file.
        if (in_array('sf10', $validated['documents'], true) && $student->sf10_status === Student::SF10_NOT_ON_FILE) {
            $student->forceFill(['sf10_status' => Student::SF10_REQUESTED])->save();
        }

        AuditLog::record(
            'Outbound record request '.($sendNow ? 'sent' : 'drafted').' — '.$transfer->reference
                .' to '.$transfer->school_name.' for '.$student->fullName(),
            $student->student_no,
            'records',
            'info'
        );

        return $this->fresh('Outbound request '.$transfer->reference.($sendNow ? ' sent.' : ' saved as a draft.'));
    }

    /** A draft finally going out — this is what starts the follow-up clock. */
    public function send(Request $request, SchoolRecordRequest $transfer): JsonResponse
    {
        $this->assertOutbound($transfer);

        if ($transfer->status !== SchoolRecordRequest::DRAFT) {
            throw ValidationException::withMessages(['request' => 'This request has already been sent.']);
        }

        $transfer->forceFill([
            'status' => SchoolRecordRequest::SENT,
            'sent_at' => now(),
            'next_followup_at' => now()->addDays((int) config('mmsc.documents.followup_days', 7)),
        ])->save();

        $transfer->log('sent', 'Request sent to '.$transfer->school_name.'.', $request->user(), $transfer->methodLabel());

        AuditLog::record('Outbound record request sent — '.$transfer->reference, $transfer->learner_name, 'records', 'info');

        return $this->fresh('Request sent.');
    }

    /**
     * Log a chase.
     *
     * Every follow-up is recorded with its channel and what came of it,
     * because that log is the only evidence the work happened — and the thing
     * a Registrar shows a parent asking why their child is still Temporarily
     * Enrolled three weeks in.
     */
    public function followUp(Request $request, SchoolRecordRequest $transfer): JsonResponse
    {
        $this->assertOutbound($transfer);

        $validated = $request->validate([
            'channel' => ['nullable', 'string', 'max:100'],
            'outcome' => ['nullable', 'string', 'max:255'],
            'note' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'note.required' => 'Say what happened, so the next person picking this up knows where it stands.',
        ]);

        $count = $transfer->followup_count + 1;
        $escalate = $transfer->sent_at !== null
            && $transfer->sent_at->diffInDays(now()) >= (int) config('mmsc.documents.escalate_after_days', 30);

        $transfer->forceFill([
            'followup_count' => $count,
            'last_followup_at' => now(),
            'next_followup_at' => now()->addDays((int) config('mmsc.documents.followup_days', 7)),
            'status' => $escalate ? SchoolRecordRequest::ESCALATED : SchoolRecordRequest::AWAITING,
        ])->save();

        $transfer->log(
            'followup',
            'Follow-up #'.$count.' — '.$validated['note'],
            $request->user(),
            $validated['channel'] ?? null,
            $validated['outcome'] ?? null
        );

        return $this->fresh('Follow-up logged.');
    }

    /**
     * The record arrived. Optionally with the file itself, on the private disk.
     *
     * Receiving and verifying are two acts, not one — a record can arrive
     * incomplete or for the wrong learner, and collapsing the two would have
     * the system treat "an envelope turned up" as "the academic history is
     * confirmed".
     */
    public function markReceived(Request $request, SchoolRecordRequest $transfer): JsonResponse
    {
        $this->assertOutbound($transfer);

        $request->validate([
            'attachment' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
        ]);

        $attributes = [
            'status' => SchoolRecordRequest::RECEIVED,
            'record_received_at' => now(),
            'next_followup_at' => null,
        ];

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attributes['attachment_path'] = $file->store('record-transfers/'.$transfer->id, 'local');
            $attributes['attachment_name'] = $file->getClientOriginalName();
        }

        $transfer->forceFill($attributes)->save();

        $transfer->log('received', 'Record received from '.$transfer->school_name.'.', $request->user());

        AuditLog::record(
            'Record received — '.$transfer->reference.' from '.$transfer->school_name,
            $transfer->learner_name,
            'records',
            'info'
        );

        return $this->fresh('Marked as received.');
    }

    /** The Registrar has read the record and it is what it should be. */
    public function verify(Request $request, SchoolRecordRequest $transfer): JsonResponse
    {
        $this->assertOutbound($transfer);

        if ($transfer->record_received_at === null) {
            throw ValidationException::withMessages([
                'request' => 'Mark the record received before verifying it.',
            ]);
        }

        $transfer->forceFill([
            'status' => SchoolRecordRequest::VERIFIED,
            'verified_at' => now(),
        ])->save();

        $transfer->log('verified', 'Record verified against the learner\'s file.', $request->user());

        // The record arriving and being read against the learner's file is
        // exactly what "SF10 on file" means — the same fact Documents &
        // Compliance and the Basic Information dropdown both read.
        if (in_array('sf10', (array) $transfer->documents, true)) {
            $transfer->student?->forceFill(['sf10_status' => Student::SF10_ON_FILE])->save();
        }

        return $this->fresh('Record verified.');
    }

    /* ------------------------------------------------------------------
     | Inbound — another school requesting FROM MMSC
     ------------------------------------------------------------------ */

    public function storeInbound(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'school_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => [Rule::in(array_keys(config('mmsc.documents.transfer_documents', [])))],
            'received_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            // The receiving school's official request is what authorises the
            // transfer, so it is required rather than optional — releasing a
            // permanent record on a phone call leaves nothing on file to show
            // why it went out.
            'attachment' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
        ], [
            'attachment.required' => "Attach the receiving school's official request letter.",
            'documents.required' => 'Name at least one record being requested.',
        ]);

        $student = Student::findOrFail($validated['student_id']);
        $file = $request->file('attachment');

        $transfer = SchoolRecordRequest::create([
            'reference' => SchoolRecordRequest::generateReference(SchoolRecordRequest::INBOUND),
            'direction' => SchoolRecordRequest::INBOUND,
            'student_id' => $student->id,
            'learner_name' => $student->fullName(),
            'learner_level' => $student->grade_level,
            'school_name' => $validated['school_name'],
            'contact_person' => $validated['contact_person'] ?? null,
            'contact_email' => $validated['contact_email'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'documents' => $validated['documents'],
            'notes' => $validated['notes'] ?? null,
            'status' => SchoolRecordRequest::LOGGED,
            'received_at' => $validated['received_at'],
            'attachment_path' => $file->store('record-transfers/inbound', 'local'),
            'attachment_name' => $file->getClientOriginalName(),
            'created_by' => $request->user()->id,
        ]);

        $transfer->log('logged', 'Request letter received from '.$transfer->school_name.'.', $request->user());

        AuditLog::record(
            'Inbound record request logged — '.$transfer->reference.' from '.$transfer->school_name
                .' for '.$student->fullName(),
            $student->student_no,
            'records',
            'info'
        );

        return $this->fresh('Inbound request '.$transfer->reference.' logged.');
    }

    /**
     * Preparing the record for transmittal.
     *
     * Blocked when MMSC's own release-hold policy applies. That check is live,
     * so a balance settled this morning stops blocking this afternoon without
     * anyone clearing a flag.
     */
    public function prepare(Request $request, SchoolRecordRequest $transfer): JsonResponse
    {
        $this->assertInbound($transfer);

        if ($transfer->student?->sf10ReleaseOnHold()) {
            $transfer->forceFill(['status' => SchoolRecordRequest::BLOCKED])->save();

            throw ValidationException::withMessages([
                'clearance' => 'Release is on hold under MMSC policy while the learner has an unsettled financial or property obligation.',
            ]);
        }

        $transfer->forceFill(['status' => SchoolRecordRequest::PREPARING])->save();
        $transfer->log('preparing', 'Record being prepared for transmittal.', $request->user());

        return $this->fresh('Marked as preparing.');
    }

    /** Sent to the receiving school, with how and to whom on the record. */
    public function logRelease(Request $request, SchoolRecordRequest $transfer): JsonResponse
    {
        $this->assertInbound($transfer);

        $validated = $request->validate([
            'release_method' => ['required', 'string', Rule::in(array_keys(config('mmsc.documents.transfer_methods', [])))],
            'released_to' => ['required', 'string', 'max:255'],
            'release_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'released_to.required' => 'Record who it went to — a name, or a courier tracking number.',
        ]);

        // Re-checked at the moment of release, not merely when Prepare was
        // pressed: a hold raised in between must still stop the record going
        // out, and the two actions can be minutes or days apart.
        if ($transfer->student?->sf10ReleaseOnHold()) {
            throw ValidationException::withMessages([
                'clearance' => 'Release is on hold under MMSC policy — settle the obligation or record an authorised exception first.',
            ]);
        }

        $transfer->forceFill([
            'status' => SchoolRecordRequest::TRANSMITTED,
            'transmitted_at' => now(),
            'release_method' => $validated['release_method'],
            'released_to' => $validated['released_to'],
            'release_note' => $validated['release_note'] ?? null,
        ])->save();

        $transfer->log(
            'transmitted',
            'Records transmitted to '.$transfer->school_name.' — '.$validated['released_to'].'.',
            $request->user(),
            $transfer->methodLabel()
        );

        AuditLog::record(
            'Records released — '.$transfer->reference.' ('.implode(', ', $transfer->documentLabels()).') to '
                .$transfer->school_name.' via '.$transfer->methodLabel(),
            $transfer->learner_name,
            'records',
            'warning'
        );

        return $this->fresh('Release logged.');
    }

    /** The receiving school confirmed the records arrived. */
    public function acknowledge(Request $request, SchoolRecordRequest $transfer): JsonResponse
    {
        $this->assertInbound($transfer);

        if ($transfer->transmitted_at === null) {
            throw ValidationException::withMessages([
                'request' => 'Log the release before recording an acknowledgment.',
            ]);
        }

        $transfer->forceFill([
            'status' => SchoolRecordRequest::ACKNOWLEDGED,
            'acknowledged_at' => now(),
        ])->save();

        $transfer->log('acknowledged', 'Receipt acknowledged by '.$transfer->school_name.'.', $request->user());

        return $this->fresh('Acknowledgment recorded.');
    }

    /* ------------------------------------------------------------------
     | Both directions
     ------------------------------------------------------------------ */

    public function close(Request $request, SchoolRecordRequest $transfer): JsonResponse
    {
        if ($transfer->isClosed()) {
            throw ValidationException::withMessages(['request' => 'This request is already closed.']);
        }

        $transfer->forceFill([
            'status' => SchoolRecordRequest::CLOSED,
            'closed_at' => now(),
            'next_followup_at' => null,
        ])->save();

        $transfer->log('closed', 'Request closed.', $request->user());

        return $this->fresh('Request closed.');
    }

    /** The request letter or the received record, for the Registrar's viewer. */
    public function attachment(SchoolRecordRequest $transfer)
    {
        abort_if($transfer->attachment_path === null, 404);
        abort_unless(Storage::disk('local')->exists($transfer->attachment_path), 404);

        return response()->file(Storage::disk('local')->path($transfer->attachment_path));
    }

    private function assertOutbound(SchoolRecordRequest $transfer): void
    {
        abort_unless($transfer->isOutbound(), 404);
    }

    private function assertInbound(SchoolRecordRequest $transfer): void
    {
        abort_if($transfer->isOutbound(), 404);
    }

    private function fresh(string $message): JsonResponse
    {
        // A record's own SF10 status can change from here (storeOutbound,
        // verify), so an open Student Records drawer needs the same signal
        // Sectioning/Enrollment Status already give it — cheap to include on
        // every action rather than tracking exactly which ones touched it.
        RealtimeSync::registrar([RealtimeSync::RECORD_TRANSFERS, RealtimeSync::STUDENT_RECORDS]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'transfers' => RecordTransferPresenter::payload(),
        ]);
    }
}
