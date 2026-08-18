<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CanteenAccount;
use App\Models\CanteenAdjustmentRequest;
use App\Models\CanteenTransaction;
use App\Support\CanteenClearance;
use App\Support\CanteenPortalPresenter;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Accounting deciding the Canteen's corrections and waivers.
 *
 * **This controller is the only thing that can write an `adjustment` onto a
 * canteen tape**, which is the structural form of the module rule that ordinary
 * canteen personnel must not bypass a balance. A cashier who could write off
 * the money they are responsible for collecting is not a control, and a canteen
 * that can rewrite its own tape has a tape that proves nothing.
 *
 * Approving writes exactly one transaction, on the canteen's own ledger, so the
 * correction is visible in the same place as the mistake — rather than the
 * balance quietly changing with the explanation living in another office's
 * system.
 *
 * A waiver additionally records **who authorised it**. Writing off school money
 * is above the Cashier's own authority, and an audit entry naming only the
 * person at the keyboard would misrepresent who made the call — the same rule
 * an Accounting charge waiver follows.
 */
class CanteenAdjustmentController extends Controller
{
    public function approve(Request $request, CanteenAdjustmentRequest $adjustment): JsonResponse
    {
        if (! $adjustment->isPending()) {
            throw ValidationException::withMessages([
                'adjustment' => 'This request was already '.strtolower($adjustment->statusLabel()).'.',
            ]);
        }

        $rules = [
            'note' => ['nullable', 'string', 'max:300'],
        ];

        // Only a waiver needs an approving authority. A correction is a
        // bookkeeping fix, not a decision to forgo money.
        if ($adjustment->kind === CanteenAdjustmentRequest::WAIVER) {
            $rules['authority'] = ['required', 'string', 'max:80'];
            $rules['authority_reference'] = ['nullable', 'string', 'max:80'];
        }

        $data = $request->validate($rules);

        $account = $adjustment->account;
        $account->load(['transactions', 'adjustmentRequests']);
        $student = $adjustment->student;

        // Re-derived at the moment of approval, not when the request was
        // raised — days may have passed and the family may have paid since.
        if ($adjustment->kind === CanteenAdjustmentRequest::WAIVER
            && $adjustment->amount > $account->outstanding()) {
            throw ValidationException::withMessages([
                'adjustment' => 'The outstanding balance is now '.CanteenAccount::peso($account->outstanding())
                    .', less than the '.CanteenAccount::peso($adjustment->amount)
                    .' requested. Decline this and have the Canteen raise it again for the real figure.',
            ]);
        }

        DB::transaction(function () use ($adjustment, $account, $student, $data, $request) {
            $adjustment->forceFill([
                'status' => CanteenAdjustmentRequest::APPROVED,
                'decided_by' => $request->user()?->id,
                'decided_at' => now(),
                'decision_note' => $data['note'] ?? null,
                'authority' => $data['authority'] ?? null,
                'authority_reference' => $data['authority_reference'] ?? null,
            ])->save();

            CanteenTransaction::create([
                'ticket_no' => CanteenTransaction::generateTicketNo(),
                'canteen_account_id' => $account->id,
                'student_id' => $student->id,
                'academic_year' => $student->academic_year,
                'kind' => CanteenTransaction::ADJUSTMENT,
                'particular' => $adjustment->kindLabel().' approved by Accounting — '.$adjustment->reference
                    .($data['authority'] ?? null ? ' (authorised by '.$data['authority'].')' : ''),
                'amount' => $adjustment->amount,
                'posted_by' => $request->user()?->id,
                'transacted_at' => now(),
            ]);
        });

        CanteenClearance::sync($student->fresh(), $request->user());

        AuditLog::record(
            'Accounting approved canteen '.$adjustment->kind.' '.$adjustment->reference.' — '
                .CanteenAccount::peso($adjustment->amount)
                .($data['authority'] ?? null ? ' on the authority of '.$data['authority'] : '')
                .' — '.$adjustment->reason,
            $student->student_no.' — '.$student->fullName(),
            'accounting',
            'warning',
        );

        return $this->fresh(
            $request,
            $adjustment->reference.' approved — '.CanteenAccount::peso($adjustment->amount).' adjusted on the canteen account.',
        );
    }

    /**
     * Decline it.
     *
     * A reason of real length is required: "declined" with no explanation
     * leaves the canteen to guess, and they will simply file it again.
     */
    public function decline(Request $request, CanteenAdjustmentRequest $adjustment): JsonResponse
    {
        if (! $adjustment->isPending()) {
            throw ValidationException::withMessages([
                'adjustment' => 'This request was already '.strtolower($adjustment->statusLabel()).'.',
            ]);
        }

        $data = $request->validate([
            'note' => ['required', 'string', 'min:10', 'max:300'],
        ]);

        $adjustment->forceFill([
            'status' => CanteenAdjustmentRequest::DECLINED,
            'decided_by' => $request->user()?->id,
            'decided_at' => now(),
            'decision_note' => $data['note'],
        ])->save();

        $student = $adjustment->student;

        // The balance stands, and the pending-request hold lifts — so the
        // learner reads Balance Due again rather than staying blocked on a
        // request nobody is going to act on.
        CanteenClearance::sync($student->fresh(), $request->user());

        AuditLog::record(
            'Accounting declined canteen '.$adjustment->kind.' '.$adjustment->reference.' — '.$data['note'],
            $student->student_no.' — '.$student->fullName(),
            'accounting',
            'warning',
        );

        return $this->fresh($request, $adjustment->reference.' declined.');
    }

    /**
     * The shared response. Tells the Canteen, the Registrar's clearance line
     * and the family, because a decision here moves all three.
     */
    private function fresh(Request $request, string $message): JsonResponse
    {
        RealtimeSync::canteen([
            RealtimeSync::CANTEEN_ACCOUNTS,
            RealtimeSync::CANTEEN_CLEARANCE,
        ]);

        RealtimeSync::accounting([RealtimeSync::ACCOUNTING_ADJUSTMENTS]);

        RealtimeSync::registrar([
            RealtimeSync::STUDENT_RECORDS,
            RealtimeSync::DOCUMENT_REQUESTS,
        ]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'canteen' => CanteenPortalPresenter::payload(
                (string) config('mmsc.academic_year', '2026-2027')
            ),
        ]);
    }
}
