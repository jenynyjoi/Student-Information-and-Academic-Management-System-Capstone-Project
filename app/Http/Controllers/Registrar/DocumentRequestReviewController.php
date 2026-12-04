<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DocumentRequest;
use App\Models\DocumentRequestClearance;
use App\Models\SchoolRecordRequest;
use App\Support\DocumentClearance;
use App\Support\DocumentRequestPresenter;
use App\Support\DocumentTimeline;
use App\Support\PortalNotifier;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The Registrar working the Learner Requests queue.
 *
 * Every action re-derives clearance from per-request office rows rather than
 * trusting the status stored on the row. The screen decides which buttons to
 * offer, but a replayed request — a stale tab, a double submit — must not be
 * able to release a document whose clearance position has changed since the
 * page rendered.
 */
class DocumentRequestReviewController extends Controller
{
    /**
     * Clearance satisfied, document prepared, handed over.
     *
     * Refuses anything still held. The one way past a hold is
     * {@see override()}, which demands a reason and records it — releasing
     * silently from here would make that distinction meaningless.
     */
    public function release(Request $request, DocumentRequest $documentRequest): JsonResponse
    {
        $this->assertOpen($documentRequest);

        if ($documentRequest->school_to_school) {
            throw ValidationException::withMessages([
                'request' => 'The permanent record is transferred school-to-school — start an Inbound transfer instead of releasing it here.',
            ]);
        }

        $validated = $request->validate([
            'released_to' => ['required', 'string', Rule::in(DocumentRequest::RELEASE_TARGETS)],
        ]);

        // Re-checked server-side. The queue row already said this was
        // releasable; that was a rendering decision made at some earlier
        // moment, and this is the one that counts.
        if ($documentRequest->overridden_at === null && $documentRequest->isGated()) {
            $evaluation = DocumentClearance::evaluate($documentRequest);

            if ($evaluation['outcome'] !== DocumentClearance::CLEAR) {
                throw ValidationException::withMessages([
                    'clearance' => $evaluation['outcome'] === DocumentClearance::BLOCKED
                        ? 'This document is still held by '.count($evaluation['holds']).' office(s). Use Override & Issue if it must go out anyway.'
                        : 'Not every required office has signed off yet. Use Override & Issue if it must go out anyway.',
                ]);
            }
        }

        $documentRequest->forceFill([
            'status' => DocumentRequest::READY,
            'released_by' => $request->user()->id,
            'released_at' => now(),
            'released_to' => $validated['released_to'],
        ])->save();

        $documentRequest->log(
            'released',
            'Prepared and signed by the Registrar — ready for release to the '.strtolower($validated['released_to']).'.',
            $request->user()
        );

        AuditLog::record(
            'Document released — '.$documentRequest->document_label.' for '.$documentRequest->student->fullName()
                .' ('.$documentRequest->reference.') to '.$validated['released_to'],
            $documentRequest->student->student_no,
            'documents',
            'info'
        );

        PortalNotifier::documentRequestUpdated($documentRequest->fresh('student'));

        return $this->fresh($documentRequest, 'Document marked ready for release, and the family notified.');
    }

    /** Handed over at the counter. Closes the request. */
    public function claim(Request $request, DocumentRequest $documentRequest): JsonResponse
    {
        if ($documentRequest->status !== DocumentRequest::READY) {
            throw ValidationException::withMessages([
                'request' => 'Only a document that is ready for release can be marked claimed.',
            ]);
        }

        $documentRequest->forceFill([
            'status' => DocumentRequest::CLAIMED,
            'claimed_at' => now(),
        ])->save();

        $documentRequest->log('claimed', 'Claimed at the Registrar\'s Office.', $request->user());

        AuditLog::record(
            'Document claimed — '.$documentRequest->reference.' ('.$documentRequest->document_label.')',
            $documentRequest->student->student_no,
            'documents',
            'info'
        );

        return $this->fresh($documentRequest, 'Marked as claimed.');
    }

    /**
     * Issue despite an unresolved hold.
     *
     * An exception process, and treated as one: the reason is required, the
     * holds being bypassed are snapshotted alongside it, and the audit entry
     * is written at warning level. What makes an override acceptable is not
     * that the Registrar had the button — it is that the record afterwards
     * says exactly who authorised what, and against which holds.
     */
    public function override(Request $request, DocumentRequest $documentRequest): JsonResponse
    {
        $this->assertOpen($documentRequest);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'reason.required' => 'An override has to say why — it is the only record of who authorised it.',
            'reason.min' => 'Please give a fuller reason for the override.',
        ]);

        $evaluation = $documentRequest->isGated()
            ? DocumentClearance::evaluate($documentRequest)
            : null;

        $holds = array_map(fn (array $o) => [
            'key' => $o['key'],
            'label' => $o['label'],
            'reason' => $o['reason'],
        ], array_merge($evaluation['holds'] ?? [], $evaluation['waiting'] ?? []));

        $documentRequest->forceFill([
            'status' => DocumentRequest::PROCESSING,
            'overridden_by' => $request->user()->id,
            'overridden_at' => now(),
            'override_reason' => $validated['reason'],
            'override_holds' => $holds,
        ])->save();

        // Family-visible: they are told the document is moving, not the
        // internal authorisation wording, which is Registrar business.
        $documentRequest->log('override', 'Cleared for processing by the Registrar.', $request->user());
        $documentRequest->log(
            'override_reason',
            'Override & Issue — '.$validated['reason'],
            $request->user(),
            visibleToFamily: false
        );

        AuditLog::record(
            'Clearance overridden — '.$documentRequest->document_label.' for '.$documentRequest->student->fullName()
                .' ('.$documentRequest->reference.'): '.$validated['reason'],
            $documentRequest->student->student_no,
            'documents',
            'warning'
        );

        return $this->fresh($documentRequest, 'Override recorded. The request can now be processed.');
    }

    /**
     * Nudge the family about a hold they can actually do something about.
     *
     * Recipients are recomputed here rather than taken from the request body,
     * so a hold settled since the page rendered is not chased anyway.
     */
    public function notify(Request $request, DocumentRequest $documentRequest): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        PortalNotifier::documentRequestReminder($documentRequest, $validated['message'] ?? null);

        $documentRequest->log(
            'notified',
            'The Registrar\'s Office sent a reminder about this request.',
            $request->user()
        );

        AuditLog::record(
            'Family notified about document request '.$documentRequest->reference,
            $documentRequest->student->student_no,
            'documents',
            'info'
        );

        return $this->fresh($documentRequest, 'The family has been notified.');
    }

    /**
     * Start the Registrar's preparation stage after every required office has
     * signed. Both the request and its current office rows are locked and
     * checked again, so a stale page cannot send a false "ready" notification.
     */
    public function ready(Request $request, DocumentRequest $documentRequest): JsonResponse
    {
        $documentRequest = DB::transaction(function () use ($request, $documentRequest) {
            $locked = DocumentRequest::query()
                ->whereKey($documentRequest->id)
                ->lockForUpdate()
                ->firstOrFail();
            $locked->setRelation('clearances', $locked->clearances()->lockForUpdate()->get());
            $locked->load('student');

            $this->assertOpen($locked);

            if ($locked->school_to_school) {
                throw ValidationException::withMessages([
                    'request' => 'School-to-school records follow the transfer workflow, not this preparation step.',
                ]);
            }

            if ($locked->ready_at !== null || $locked->status !== DocumentRequest::PROCESSING) {
                throw ValidationException::withMessages([
                    'request' => 'This request is not ready to enter the Registrar preparation stage.',
                ]);
            }

            $evaluation = DocumentClearance::evaluate($locked);
            if ($evaluation['outcome'] !== DocumentClearance::CLEAR) {
                throw ValidationException::withMessages([
                    'clearance' => 'Every required office must sign this request before preparation can begin.',
                ]);
            }

            $clearanceCompleteAt = $locked->clearance_complete_at ?? now();
            $locked->forceFill([
                'clearance_complete_at' => $clearanceCompleteAt,
                'prepare_due_at' => $locked->prepare_due_at
                    ?? DocumentTimeline::prepareDueAt($locked->document_key, $clearanceCompleteAt),
                'ready_at' => now(),
                'ready_by' => $request->user()->id,
            ])->save();
            $locked->log('ready', 'All required offices signed; the Registrar began preparing the document.', $request->user());

            AuditLog::record(
                'Document request ready for preparation — '.$locked->document_label.' ('.$locked->reference.')',
                $locked->reference,
                'documents',
                'info'
            );

            return $locked;
        });

        PortalNotifier::documentRequestReady($documentRequest->fresh('student'));

        return $this->fresh($documentRequest, 'All required offices have signed. The family has been notified.');
    }

    /** Remind a single office without changing its sign-off. */
    public function remindOffice(Request $request, DocumentRequestClearance $clearance): JsonResponse
    {
        [$documentRequest, $department] = DB::transaction(function () use ($request, $clearance) {
            $row = DocumentRequestClearance::query()
                ->whereKey($clearance->id)
                ->lockForUpdate()
                ->firstOrFail();
            $documentRequest = DocumentRequest::query()
                ->whereKey($row->document_request_id)
                ->lockForUpdate()
                ->with('student')
                ->firstOrFail();

            if (! $documentRequest->isOpen() || $row->closed_at !== null
                || $row->status === DocumentRequestClearance::CLEARED) {
                throw ValidationException::withMessages([
                    'clearance' => 'Only an open, unsigned office row can be reminded.',
                ]);
            }

            $row->forceFill(['last_reminded_at' => now()])->save();
            $departmentLabel = config('mmsc.clearance.departments.'.$row->department, $row->department);
            $documentRequest->log(
                'office_reminded',
                'The Registrar reminded '.$departmentLabel.'.',
                $request->user(),
                visibleToFamily: false
            );
            AuditLog::record(
                'Document request office reminded — '.$documentRequest->reference.' / '.$row->department,
                $documentRequest->reference,
                'documents',
                'info'
            );

            return [$documentRequest, $row->department];
        });

        RealtimeSync::documentOffice($department, $documentRequest);

        return $this->fresh($documentRequest, 'The office inbox has been refreshed.');
    }

    /**
     * Turn a family's SF10 request into a real Inbound transfer.
     *
     * The family named the receiving school; this is where that becomes a
     * tracked school-to-school case with its own reference and timeline. The
     * two rows stay linked so neither screen can lose sight of the other.
     */
    public function startTransfer(Request $request, DocumentRequest $documentRequest): JsonResponse
    {
        abort_unless($documentRequest->school_to_school, 404);

        if ($documentRequest->record_request_id !== null) {
            throw ValidationException::withMessages([
                'request' => 'A transfer has already been started for this request.',
            ]);
        }

        $student = $documentRequest->student;

        $transfer = SchoolRecordRequest::create([
            'reference' => SchoolRecordRequest::generateReference(SchoolRecordRequest::INBOUND),
            'direction' => SchoolRecordRequest::INBOUND,
            'student_id' => $student->id,
            'learner_name' => $student->fullName(),
            'learner_level' => $student->grade_level,
            'school_name' => $documentRequest->receiving_school,
            'contact_person' => $documentRequest->receiving_contact,
            'contact_email' => $documentRequest->receiving_email,
            'documents' => ['sf10'],
            'reason' => $documentRequest->transfer_reason,
            'method' => $documentRequest->preferred_method,
            'notes' => $documentRequest->note,
            'status' => SchoolRecordRequest::LOGGED,
            'received_at' => now(),
            'created_by' => $request->user()->id,
        ]);

        $transfer->log(
            'logged',
            'Raised from the family\'s portal request '.$documentRequest->reference.'.',
            $request->user()
        );

        $documentRequest->forceFill([
            'record_request_id' => $transfer->id,
            'status' => DocumentRequest::PROCESSING,
        ])->save();

        $documentRequest->log(
            'transfer_started',
            'School-to-school transfer opened with '.$transfer->school_name.' ('.$transfer->reference.').',
            $request->user()
        );

        AuditLog::record(
            'Inbound record transfer opened from portal request '.$documentRequest->reference.' — '.$transfer->reference,
            $student->student_no,
            'documents',
            'info'
        );

        RealtimeSync::registrar([RealtimeSync::RECORD_TRANSFERS]);

        return $this->fresh($documentRequest, 'Inbound transfer '.$transfer->reference.' opened.');
    }

    private function assertOpen(DocumentRequest $documentRequest): void
    {
        if (! $documentRequest->isOpen()) {
            throw ValidationException::withMessages([
                'request' => 'This request is already '.strtolower($documentRequest->statusLabel()).'.',
            ]);
        }
    }

    /**
     * Every mutation answers with the whole re-derived queue, the same
     * convention the other Registrar controllers follow — and the one place
     * the broadcast is fired, so a new action inherits it automatically.
     */
    private function fresh(DocumentRequest $documentRequest, string $message): JsonResponse
    {
        RealtimeSync::documentRequest($documentRequest);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'queue' => DocumentRequestPresenter::registrarQueue(),
        ]);
    }
}
