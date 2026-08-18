<?php

namespace App\Http\Controllers\SchoolHead;

use App\Http\Controllers\Controller;
use App\Models\ClearanceEscalation;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Deciding the exceptions departments raise to School Head authority.
 *
 * **AN APPROVAL AUTHORISES; IT DOES NOT EXECUTE.** Approving a library fine
 * waiver does not waive the charge — Accounting still does that, because
 * Accounting is the office that handles money. Approving a sanction lift does
 * not clear Guidance. What approval does is record, permanently and with a
 * reason, that the School Head has authorised the exception, so the responsible
 * department can complete its own clearance and cite the reference for it.
 *
 * That indirection is the point. The alternative — a School Head button that
 * reaches into the Library's accountabilities and Accounting's ledger — would
 * undo every departmental boundary the rest of this system enforces, and would
 * put the school's most senior signature on figures nobody in that office had
 * checked.
 *
 * **NO DECISION WITHOUT A REASON.** The override rule is explicit: user, School
 * Head, timestamp, learner, department, original balance, decision, reason and
 * request reference all go on the record. `decision_snapshot` carries the
 * obligation as it stood at the moment of the decision, because a balance read
 * back months later will have moved and the reader would be reconstructing what
 * was actually approved.
 */
class SchoolHeadEscalationController extends Controller
{
    public function approve(Request $request, ClearanceEscalation $escalation): JsonResponse
    {
        $student = SchoolHeadPortalController::ownedStudent($request, $escalation->student);
        self::assertPending($escalation);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $escalation->forceFill([
            'status' => ClearanceEscalation::APPROVED,
            'decision_reason' => $data['reason'],
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
            'decision_snapshot' => self::snapshot($escalation),
        ])->save();

        SchoolHeadPortalController::log(
            $student,
            'Exception approved under School Head authority — '.$escalation->reference.' · '
                .$escalation->kindLabel().' ('.$escalation->departmentLabel().')'
                .($escalation->carriesMoney() && $escalation->amount !== null
                    ? ', '.$escalation->amountLabel()
                    : '')
                .' — '.$data['reason'],
            'warning',
        );

        self::notifyDepartment($escalation);

        return SchoolHeadPortalController::fresh(
            $request,
            $escalation->reference.' approved. '.$escalation->departmentLabel()
                .' may now complete its clearance citing this authorisation.',
            $student,
        );
    }

    /**
     * Decline it.
     *
     * A reason of real length, for the same reason a returned report card needs
     * one: "declined" with no explanation leaves the department to guess, and
     * they will simply raise it again.
     */
    public function decline(Request $request, ClearanceEscalation $escalation): JsonResponse
    {
        $student = SchoolHeadPortalController::ownedStudent($request, $escalation->student);
        self::assertPending($escalation);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $escalation->forceFill([
            'status' => ClearanceEscalation::DECLINED,
            'decision_reason' => $data['reason'],
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
            'decision_snapshot' => self::snapshot($escalation),
        ])->save();

        SchoolHeadPortalController::log(
            $student,
            'Exception declined — '.$escalation->reference.' · '.$escalation->kindLabel()
                .' ('.$escalation->departmentLabel().') — '.$data['reason'],
            'warning',
        );

        self::notifyDepartment($escalation);

        return SchoolHeadPortalController::fresh(
            $request,
            $escalation->reference.' declined. '.$escalation->departmentLabel()
                .' has been notified — the obligation stands.',
            $student,
        );
    }

    /**
     * Reopen a decided request for another look.
     *
     * Only while the department has not yet acted on it. Once a waiver has been
     * applied to a real charge, reopening the authorisation would leave the
     * paperwork saying one thing and the ledger another — that is a fresh
     * request, not an undo.
     */
    public function reopen(Request $request, ClearanceEscalation $escalation): JsonResponse
    {
        $student = SchoolHeadPortalController::ownedStudent($request, $escalation->student);

        if ($escalation->isPending()) {
            throw ValidationException::withMessages([
                'escalation' => 'This request is already awaiting your decision.',
            ]);
        }

        if ($escalation->acted_at !== null) {
            throw ValidationException::withMessages([
                'escalation' => $escalation->departmentLabel().' has already acted on this authorisation. '
                    .'Ask the office to raise a fresh request rather than reopening a decision it has used.',
            ]);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $was = $escalation->statusLabel();

        $escalation->forceFill([
            'status' => ClearanceEscalation::PENDING,
            'decision_reason' => null,
            'decided_by' => null,
            'decided_at' => null,
        ])->save();

        SchoolHeadPortalController::log(
            $student,
            'Exception reopened ('.$was.') — '.$escalation->reference.' — '.$data['reason'],
            'warning',
        );

        self::notifyDepartment($escalation);

        return SchoolHeadPortalController::fresh(
            $request,
            $escalation->reference.' reopened for review.',
            $student,
        );
    }

    /**
     * The supporting document, streamed from the private disk.
     *
     * The spec requires the School Head be able to read the evidence before
     * approving, and these name a child and their family's circumstances — they
     * never go near public storage.
     */
    public function attachment(Request $request, ClearanceEscalation $escalation): StreamedResponse
    {
        SchoolHeadPortalController::ownedStudent($request, $escalation->student);

        abort_if(
            blank($escalation->attachment_path) || ! Storage::disk('local')->exists($escalation->attachment_path),
            404,
        );

        return Storage::disk('local')->response(
            $escalation->attachment_path,
            $escalation->attachment_original_name ?: 'supporting-document',
        );
    }

    /* ------------------------------------------------------------------ */

    private static function assertPending(ClearanceEscalation $escalation): void
    {
        if ($escalation->isPending()) {
            return;
        }

        throw ValidationException::withMessages([
            'escalation' => 'This request was already '.strtolower($escalation->statusLabel())
                .' and cannot be decided twice.',
        ]);
    }

    /**
     * What the obligation stood at when the decision was made.
     *
     * @return array<string, mixed>
     */
    private static function snapshot(ClearanceEscalation $escalation): array
    {
        return [
            'department' => $escalation->department,
            'kind' => $escalation->kind,
            'amount' => $escalation->amount,
            'origin' => $escalation->origin,
            'origin_id' => $escalation->origin_id,
            'captured_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Put the decision on the raising office's own queue.
     *
     * A decision the department never sees is a decision nobody acts on, and the
     * whole point of approving is that somebody else then completes the work.
     */
    private static function notifyDepartment(ClearanceEscalation $escalation): void
    {
        match ($escalation->department) {
            'library' => RealtimeSync::library([RealtimeSync::LIBRARY_CLEARANCE]),
            'canteen' => RealtimeSync::canteen([RealtimeSync::CANTEEN_CLEARANCE]),
            'accounting' => RealtimeSync::accounting([
                RealtimeSync::ACCOUNTING_CHARGES,
                RealtimeSync::ACCOUNTING_ADJUSTMENTS,
            ]),
            default => null,
        };
    }
}
