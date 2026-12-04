<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DocumentRequest;
use App\Models\DocumentRequestClearance;
use App\Models\User;
use App\Support\DocumentClearance;
use App\Support\DocumentOfficeInbox;
use App\Support\DocumentRequestPresenter;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Per-request office sign-offs. The route group provides the role boundary;
 * this controller checks the row's department again before every action.
 */
class DocumentOfficeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $department = $this->department($request->user());

        return response()->json(DocumentOfficeInbox::payload($department, $request->user()));
    }

    public function badge(Request $request): JsonResponse
    {
        $department = $this->department($request->user());

        return response()->json([
            'summary' => DocumentOfficeInbox::badgeSummary($department, $request->user()),
        ]);
    }

    public function sign(Request $request, DocumentRequestClearance $clearance): JsonResponse
    {
        $department = $this->ownedRow($request, $clearance);
        $reasonMinimums = DocumentOfficeInbox::reasonMinimums();
        $validated = $request->validate([
            'override_code' => ['nullable', 'string'],
            'override_reason' => ['nullable', 'string', 'min:'.$reasonMinimums['override'], 'max:1000'],
        ]);

        $documentRequest = DB::transaction(function () use ($request, $clearance, $department, $validated) {
            $row = DocumentRequestClearance::query()
                ->whereKey($clearance->id)
                ->lockForUpdate()
                ->firstOrFail();
            $documentRequest = DocumentRequest::query()
                ->whereKey($row->document_request_id)
                ->lockForUpdate()
                ->with('student.section.adviser')
                ->firstOrFail();
            $documentRequest->setRelation('clearances', $documentRequest->clearances()->lockForUpdate()->get());

            $this->assertOpen($documentRequest);
            $this->assertActionable($documentRequest, $department);
            if ($row->status === DocumentRequestClearance::CLEARED || $row->closed_at !== null) {
                throw ValidationException::withMessages(['clearance' => 'This office has already signed this request.']);
            }

            $obligations = DocumentOfficeInbox::obligations($documentRequest->student, $department)['items'];
            $overrideCode = $validated['override_code'] ?? null;
            $overrideReason = $validated['override_reason'] ?? null;
            $allowed = (array) config("mmsc.documents.office_clearance.{$department}.force_clear_reasons", []);

            if ($obligations !== []) {
                if ($this->awaitingAccounting($department, $obligations)) {
                    throw ValidationException::withMessages([
                        'clearance' => 'Awaiting Accounting — this office cannot settle a monetary obligation.',
                    ]);
                }

                if ($overrideCode === null || $overrideReason === null
                    || ! in_array($overrideCode, array_keys($allowed), true)) {
                    throw ValidationException::withMessages([
                        'clearance' => 'An outstanding office obligation must be resolved, or an approved exception reason and explanation must be recorded.',
                    ]);
                }
            }

            $row->forceFill([
                'status' => DocumentRequestClearance::CLEARED,
                'reason' => null,
                'override_reason' => $overrideCode === null
                    ? null
                    : (string) ($allowed[$overrideCode] ?? $overrideCode).': '.$overrideReason,
                'bypassed' => $obligations === [] ? null : $obligations,
                'acted_by' => $request->user()->id,
                'acted_at' => now(),
            ])->save();

            $documentRequest->unsetRelation('clearances');
            $documentRequest->load('clearances');
            $documentRequest->refreshClearance();

            $documentRequest->log(
                'office_signed',
                StudentOfficeLabel::for($department).' signed the document request.',
                $request->user()
            );
            AuditLog::record(
                'Document request sign-off — '.$documentRequest->reference.' by '.StudentOfficeLabel::for($department)
                    .($overrideReason ? ': '.$overrideReason : ''),
                $documentRequest->reference,
                'documents',
                $overrideReason ? 'warning' : 'info'
            );

            return $documentRequest;
        });

        PortalNotifier::documentRequestOfficeSigned($documentRequest->fresh('student'), $department);
        $this->broadcast($documentRequest);

        return $this->response($request, $department, $documentRequest, 'Document request sign-off recorded.');
    }

    public function hold(Request $request, DocumentRequestClearance $clearance): JsonResponse
    {
        $department = $this->ownedRow($request, $clearance);
        $minimum = DocumentOfficeInbox::reasonMinimums()['hold'];
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:'.$minimum, 'max:1000'],
        ]);

        $documentRequest = DB::transaction(function () use ($request, $clearance, $department, $validated) {
            $row = $this->lockedRow($clearance);
            $documentRequest = $this->lockedRequest($row);
            $this->assertOpen($documentRequest);
            $this->assertHoldActionable($documentRequest, $department);
            if ($row->status === DocumentRequestClearance::CLEARED || $row->closed_at !== null) {
                throw ValidationException::withMessages([
                    'clearance' => 'This office has already signed this request.',
                ]);
            }

            $row->forceFill([
                'status' => DocumentRequestClearance::UNCLEARED,
                'reason' => $validated['reason'],
                'override_reason' => null,
                'bypassed' => null,
                'acted_by' => $request->user()->id,
                'acted_at' => now(),
            ])->save();

            $this->refreshRequest($documentRequest);
            $documentRequest->log(
                'office_hold',
                StudentOfficeLabel::for($department).' placed the request on hold: '.$validated['reason'],
                $request->user(),
                visibleToFamily: $department !== 'guidance'
            );
            AuditLog::record(
                'Document request held — '.$documentRequest->reference.' by '.StudentOfficeLabel::for($department)
                    .': '.$validated['reason'],
                $documentRequest->reference,
                'documents',
                'warning'
            );

            return $documentRequest;
        });

        $this->broadcast($documentRequest);

        return $this->response($request, $department, $documentRequest, 'Document request hold recorded.');
    }

    public function withdraw(Request $request, DocumentRequestClearance $clearance): JsonResponse
    {
        $department = $this->ownedRow($request, $clearance);
        $minimum = DocumentOfficeInbox::reasonMinimums()['withdraw'];
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:'.$minimum, 'max:1000'],
        ]);

        $documentRequest = DB::transaction(function () use ($request, $clearance, $department, $validated) {
            $row = $this->lockedRow($clearance);
            $documentRequest = $this->lockedRequest($row);
            $this->assertOpen($documentRequest);

            if ($row->status !== DocumentRequestClearance::CLEARED) {
                throw ValidationException::withMessages([
                    'clearance' => 'Only a recorded sign-off can be withdrawn.',
                ]);
            }

            $row->forceFill([
                'status' => DocumentRequestClearance::PENDING,
                'reason' => null,
                'override_reason' => null,
                'bypassed' => null,
                'acted_by' => null,
                'acted_at' => null,
            ])->save();

            $this->refreshRequest($documentRequest);
            $documentRequest->log(
                'office_signoff_withdrawn',
                StudentOfficeLabel::for($department).' withdrew its sign-off: '.$validated['reason'],
                $request->user(),
                visibleToFamily: $department !== 'guidance'
            );
            AuditLog::record(
                'Document request sign-off withdrawn — '.$documentRequest->reference.' by '.StudentOfficeLabel::for($department)
                    .': '.$validated['reason'],
                $documentRequest->reference,
                'documents',
                'warning'
            );

            return $documentRequest;
        });

        $this->broadcast($documentRequest);

        return $this->response($request, $department, $documentRequest, 'Document request sign-off withdrawn.');
    }

    private function department(User $user): string
    {
        return $user->role;
    }

    private function ownedRow(Request $request, DocumentRequestClearance $clearance): string
    {
        $department = $this->department($request->user());
        abort_unless($clearance->department === $department, 404);

        return $department;
    }

    private function lockedRow(DocumentRequestClearance $clearance): DocumentRequestClearance
    {
        return DocumentRequestClearance::query()->whereKey($clearance->id)->lockForUpdate()->firstOrFail();
    }

    private function lockedRequest(DocumentRequestClearance $row): DocumentRequest
    {
        $request = DocumentRequest::query()
            ->whereKey($row->document_request_id)
            ->lockForUpdate()
            ->with('student.section.adviser')
            ->firstOrFail();
        $request->setRelation('clearances', $request->clearances()->lockForUpdate()->get());

        return $request;
    }

    private function refreshRequest(DocumentRequest $request): void
    {
        $request->unsetRelation('clearances');
        $request->load('clearances');
        $request->refreshClearance();
    }

    private function assertOpen(DocumentRequest $request): void
    {
        if (! $request->isOpen() || $request->school_to_school || $request->ready_at !== null) {
            throw ValidationException::withMessages(['request' => 'This request is not open for office clearance.']);
        }
    }

    private function assertActionable(DocumentRequest $request, string $department): void
    {
        if ($department === 'school_head' && ! DocumentClearance::precedingCleared($request)) {
            throw ValidationException::withMessages([
                'clearance' => 'Ready for your signature only after every other required office has cleared this request.',
            ]);
        }
    }

    private function assertHoldActionable(DocumentRequest $request, string $department): void
    {
        if ($department !== 'school_head') {
            return;
        }

        $hasPrecedingHold = collect(DocumentClearance::offices($request))->contains(
            fn (array $office) => $office['required']
                && $office['key'] !== 'school_head'
                && $office['state'] === DocumentClearance::ON_HOLD
        );

        if (! $hasPrecedingHold) {
            throw ValidationException::withMessages([
                'clearance' => 'A School Head hold requires an outstanding hold from a preceding office.',
            ]);
        }
    }

    /** @param  array<int, array<string, mixed>>  $obligations */
    private function awaitingAccounting(string $department, array $obligations): bool
    {
        if (! in_array($department, ['library', 'canteen'], true)) {
            return false;
        }

        return collect($obligations)->contains(fn (array $item) => $item['monetary'] || $item['awaiting_accounting']);
    }

    private function broadcast(DocumentRequest $request): void
    {
        RealtimeSync::documentRequest($request);
    }

    private function response(Request $request, string $department, DocumentRequest $documentRequest, string $message): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'message' => $message,
            'inbox' => DocumentOfficeInbox::payload($department, $request->user()),
            'request' => DocumentRequestPresenter::familyCard(
                $documentRequest->fresh(['student', 'events', 'clearances'])
            ),
        ]);
    }
}
