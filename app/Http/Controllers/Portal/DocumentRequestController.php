<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DocumentRequest;
use App\Models\DocumentRequestClearance;
use App\Models\Student;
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
 * A family filing a document request from their own portal.
 *
 * Serves both the Student and Parent portals, like every other family-side
 * controller here: the ticket is identical and only the way the learner is
 * resolved differs — a student to themselves, a parent to a child checked
 * against their own linkage.
 *
 * The request is always **logged first and gated second**. A clearance hold
 * means the document cannot be released yet, not that the family failed to
 * ask, so `store()` creates the row and then computes where it rests. The
 * alternative — refusing submission outright — leaves the Registrar with no
 * record that anybody wanted the certificate and the family with nothing to
 * point at when they come to settle the hold.
 */
class DocumentRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $keys = array_keys(config('mmsc.documents.catalog', []));

        $validated = $request->validate([
            'document_key' => ['required', 'string', Rule::in($keys)],
            'purpose' => ['required', 'string', Rule::in(config('mmsc.documents.purposes', []))],
            'copies' => ['nullable', 'integer', 'min:1', 'max:'.config('mmsc.documents.max_copies', 10)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $key = $validated['document_key'];
        $entry = config("mmsc.documents.catalog.{$key}");

        // SF10 is not an over-the-counter document. It is the learner's
        // permanent academic record and moves school to school under DepEd
        // Order No. 54 s. 2016, so it takes the school-to-school form below
        // rather than a copy count — and this endpoint refuses it outright,
        // because the browser choosing the right form is a convenience and
        // this is the boundary.
        if ($entry['gate'] === 'school_to_school') {
            throw ValidationException::withMessages([
                'document_key' => 'The permanent record is transferred school-to-school. Use the school-to-school request form instead.',
            ]);
        }

        $documentRequest = $this->create($student, $request, $key, $entry, [
            'purpose' => $validated['purpose'],
            'copies' => $validated['copies'] ?? 1,
            'note' => $validated['note'] ?? null,
        ]);

        return $this->responseFor($student, $documentRequest, 'Your request has been logged with the Registrar\'s Office.');
    }

    /**
     * SF10 / Form 137 — a record transfer, not a counter request.
     *
     * Collects the receiving school rather than a number of copies, because
     * that is what the transfer actually needs. The Registrar turns this into
     * a real Inbound transfer; until they do, it sits in the Learner Requests
     * queue flagged as school-to-school so it cannot be quietly lost between
     * the two screens.
     */
    public function storeSchoolToSchool(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $validated = $request->validate([
            'receiving_school' => ['required', 'string', 'max:255'],
            'receiving_contact' => ['nullable', 'string', 'max:255'],
            'receiving_email' => ['nullable', 'email', 'max:255'],
            'transfer_reason' => ['required', 'string', 'max:255'],
            'preferred_method' => ['required', 'string', Rule::in(array_keys(config('mmsc.documents.transfer_methods', [])))],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'receiving_school.required' => 'Name the school the record should be sent to.',
            'transfer_reason.required' => 'Tell the Registrar why the record is being transferred.',
        ]);

        $entry = config('mmsc.documents.catalog.sf10');

        $documentRequest = $this->create($student, $request, 'sf10', $entry, [
            'purpose' => 'Transferring to another school',
            'copies' => 1,
            'note' => $validated['note'] ?? null,
            'school_to_school' => true,
            'receiving_school' => $validated['receiving_school'],
            'receiving_contact' => $validated['receiving_contact'] ?? null,
            'receiving_email' => $validated['receiving_email'] ?? null,
            'transfer_reason' => $validated['transfer_reason'],
            'preferred_method' => $validated['preferred_method'],
        ]);

        return $this->responseFor(
            $student,
            $documentRequest,
            'Recorded. The Registrar will coordinate the transfer with '.$validated['receiving_school'].'.'
        );
    }

    /**
     * Withdrawing a request the family no longer needs.
     *
     * Only before it is released — once the document is printed and signed it
     * has left the queue and cancelling it would misrepresent work already
     * done. The row is never deleted; it closes as Cancelled and stays in the
     * history, because "we asked and then changed our mind" is itself part of
     * the record.
     */
    public function cancel(Request $request, DocumentRequest $documentRequest): JsonResponse
    {
        $student = $this->ownedRequest($request, $documentRequest);

        $documentRequest = DB::transaction(function () use ($documentRequest, $request, $student) {
            $locked = DocumentRequest::query()->whereKey($documentRequest->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->student_id === $student->id, 404);
            if (! in_array($locked->status, [DocumentRequest::SUBMITTED, DocumentRequest::ON_HOLD, DocumentRequest::PROCESSING], true)
                || $locked->released_at !== null) {
                throw ValidationException::withMessages([
                    'request' => 'This request can no longer be cancelled — please speak to the Registrar\'s Office.',
                ]);
            }

            $locked->forceFill([
                'status' => DocumentRequest::CANCELLED,
                'cancelled_at' => now(),
                'cancel_reason' => $request->string('reason')->toString() ?: null,
            ])->save();

            $locked->clearances()->whereNull('closed_at')->update(['closed_at' => now()]);
            $locked->log('cancelled', 'Cancelled by '.$request->user()->name.'.', $request->user());

            AuditLog::record(
                'Document request cancelled by the family — '.$documentRequest->reference.' ('.$documentRequest->document_label.')',
                $student->student_no,
                'documents',
                'info'
            );

            return $locked;
        });

        return $this->responseFor($student, $documentRequest, 'Request cancelled.');
    }

    /**
     * The shared write. Both entry points funnel through here so a reference
     * code, an opening log line, the clearance evaluation and the broadcast
     * can never be applied to one kind of request and forgotten on the other.
     *
     * @param  array<string, mixed>  $entry
     * @param  array<string, mixed>  $attributes
     */
    private function create(Student $student, Request $request, string $key, array $entry, array $attributes): DocumentRequest
    {
        return DB::transaction(function () use ($student, $request, $key, $entry, $attributes) {
            $documentRequest = DocumentRequest::create(array_merge([
                'reference' => DocumentRequest::generateReference(),
                'student_id' => $student->id,
                'requested_by' => $request->user()->id,
                'requester_role' => $request->user()->role,
                'requester_name' => $request->user()->name,
                'document_key' => $key,
                'document_label' => $entry['label'],
                'status' => DocumentRequest::SUBMITTED,
            ], $attributes));

            $documentRequest->setRelation('student', $student);
            foreach (DocumentClearance::requiredOffices($key) as $department) {
                $documentRequest->clearances()->create([
                    'department' => $department,
                    'status' => DocumentRequestClearance::PENDING,
                    'due_at' => DocumentTimeline::dueAt($key),
                ]);
            }

            $documentRequest->load('clearances');
            $documentRequest->log(
                'filed',
                'Request received by the Registrar\'s Office — logged as '.$documentRequest->reference.'.',
                $request->user()
            );

            $this->recordClearanceOutcome($documentRequest);

            AuditLog::record(
                'Document requested — '.$entry['label'].' for '.$student->fullName().' ('.$documentRequest->reference.')',
                $student->student_no,
                'documents',
                'info'
            );

            PortalNotifier::documentRequestFiled($documentRequest);

            return $documentRequest->fresh(['events', 'student', 'clearances']);
        });
    }

    /**
     * Move the new request to wherever clearance says it belongs, and write a
     * log line saying so — the family should be able to read *why* their
     * request is where it is without asking anyone.
     */
    private function recordClearanceOutcome(DocumentRequest $documentRequest): void
    {
        if ($documentRequest->school_to_school) {
            $documentRequest->log(
                'school_to_school',
                'Referred to the school-to-school records transfer process.',
                null
            );

            return;
        }

        if (! $documentRequest->isGated()) {
            $documentRequest->refreshClearance();
            $documentRequest->log('clearance', 'No clearance is required for this document — sent for processing.', null);

            return;
        }

        $evaluation = DocumentClearance::evaluate($documentRequest);
        $documentRequest->refreshClearance();

        $documentRequest->log('clearance', match ($evaluation['outcome']) {
            DocumentClearance::BLOCKED => 'Clearance check found '
                .count($evaluation['holds']).' '.(count($evaluation['holds']) === 1 ? 'hold' : 'holds')
                .'; request tagged On Hold.',
            DocumentClearance::WAITING => DocumentClearance::explain($evaluation),
            default => 'Clearance check passed — all required offices have signed.',
        }, null);
    }

    private function responseFor(Student $student, DocumentRequest $documentRequest, string $message): JsonResponse
    {
        RealtimeSync::documentRequest($documentRequest);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'reference' => $documentRequest->reference,
            'documents' => DocumentRequestPresenter::family($student->fresh(['documentRequests.events', 'clearances'])),
        ]);
    }

    /**
     * The learner this request is about — a student resolves to themselves and
     * any id in the body is ignored; a parent must name a child, checked
     * against their own linkage rather than taken at face value.
     */
    private function resolveStudent(Request $request): Student
    {
        if ($request->user()->role === 'parent') {
            $request->validate(['student_id' => ['required', 'integer']]);

            return ParentPortalController::childFor($request, $request->integer('student_id'));
        }

        $student = StudentPortalController::studentFor($request);

        if ($student === null) {
            throw ValidationException::withMessages([
                'student' => 'Your learner record is not linked to this account yet. Please contact the Registrar\'s Office.',
            ]);
        }

        return $student;
    }

    /**
     * A request belonging to the signed-in family. 404 rather than 403 — a
     * family has no business learning that somebody else's request exists.
     */
    private function ownedRequest(Request $request, DocumentRequest $documentRequest): Student
    {
        $student = $documentRequest->student;

        $owns = $request->user()->role === 'parent'
            ? $student->parent_user_id === $request->user()->id
            : $student->user_id === $request->user()->id;

        abort_unless($owns, 404);

        return $student;
    }
}
