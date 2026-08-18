<?php

namespace App\Http\Controllers\Canteen;

use App\Http\Controllers\Controller;
use App\Models\CanteenAccount;
use App\Models\CanteenAdjustmentRequest;
use App\Models\CanteenTransaction;
use App\Models\Student;
use App\Support\CanteenClearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The counter: posting a transaction, and the two things the counter may not do
 * to one after the fact.
 *
 * THE CANTEEN GENUINELY OPERATES A TILL, and that is why this controller looks
 * different from the Library's. A librarian may never record a payment; a
 * canteen cashier takes money for meals all day, and a till that could not
 * record that would not be a till. Payments and top-ups are posted here.
 *
 * WHAT IS STILL WITHHELD, and the boundary is exactly the Library's:
 *
 *   - **`adjustment` cannot be posted.** `COUNTER_KINDS` excludes it and the
 *     validator enforces the list, so a cashier cannot write a balance down.
 *     An adjustment appears only when Accounting approves a request.
 *   - **A ticket is voidable on its own day only.** Anything older becomes a
 *     correction request Accounting decides. A canteen that can rewrite last
 *     week's tape has a tape that proves nothing.
 *   - **Nothing here settles an escalated charge.** That is Accounting's, and
 *     there is no route from this controller to that table.
 */
class CanteenTransactionController extends Controller
{
    /**
     * Ring up a transaction.
     *
     * The account is opened on first use rather than seeded for every enrollee
     * — a learner who has never bought anything has no canteen account, and a
     * roster of empty accounts buries the ones that matter.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'kind' => ['required', Rule::in(CanteenTransaction::COUNTER_KINDS)],
            'particular' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000'],
            'payment_mode' => ['nullable', Rule::in(array_keys(CanteenTransaction::paymentModes()))],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $account = CanteenAccount::openFor($student);
        $account->load(['transactions', 'adjustmentRequests']);

        // Money taken has to say how it arrived, or the day's collections
        // cannot be reconciled against the drawer at closing.
        if (in_array($data['kind'], [CanteenTransaction::PAYMENT, CanteenTransaction::TOPUP], true)
            && blank($data['payment_mode'] ?? null)) {
            throw ValidationException::withMessages([
                'payment_mode' => 'Say how the money was received — the day\'s collections are reconciled by mode.',
            ]);
        }

        /*
         * Posting against an account whose figures are under dispute is how a
         * dispute becomes unresolvable: the balance the request was raised
         * against no longer exists by the time Accounting looks at it.
         */
        if ($account->adjustmentRequests->contains(fn (CanteenAdjustmentRequest $r) => $r->isPending())) {
            throw ValidationException::withMessages([
                'student_id' => 'This account has a correction or waiver awaiting Accounting. '
                    .'Wait for that decision before posting anything further against it.',
            ]);
        }

        if ($data['kind'] === CanteenTransaction::CHARGE) {
            $check = $account->canCharge($data['amount']);

            if (! $check['allowed']) {
                throw ValidationException::withMessages(['amount' => $check['reason']]);
            }
        }

        // A refund hands back credit the school is holding. It cannot hand back
        // more than it holds, or the "refund" is really a loan.
        if ($data['kind'] === CanteenTransaction::REFUND && $data['amount'] > $account->credit()) {
            throw ValidationException::withMessages([
                'amount' => 'This account holds only '.CanteenAccount::peso($account->credit())
                    .' in credit. A refund cannot exceed it.',
            ]);
        }

        $transaction = DB::transaction(fn () => CanteenTransaction::create([
            'ticket_no' => CanteenTransaction::generateTicketNo(),
            'canteen_account_id' => $account->id,
            'student_id' => $student->id,
            'academic_year' => $student->academic_year,
            'kind' => $data['kind'],
            'particular' => $data['particular'],
            'amount' => $data['amount'],
            'payment_mode' => $data['payment_mode'] ?? null,
            'posted_by' => $request->user()?->id,
            'transacted_at' => now(),
        ]));

        CanteenClearance::sync($student->fresh(), $request->user());

        $after = $account->fresh(['transactions'])->balance();

        CanteenPortalController::log(
            $student,
            'Canteen posted '.$transaction->ticket_no.' — '.$transaction->kindLabel().' '
                .CanteenAccount::peso($transaction->amount).' ('.$transaction->particular.'), balance now '
                .CanteenAccount::peso($after),
        );

        return CanteenPortalController::fresh(
            $request,
            $transaction->ticket_no.' posted — balance now '.CanteenAccount::peso($after).'.',
            $student,
        );
    }

    /**
     * Void a ticket rung up in error, same day only.
     *
     * The row is kept: a cancelled ticket is still evidence a ticket was
     * issued, and deleting it leaves a gap in a numbered series with nothing to
     * explain it. Older mistakes go through `requestAdjustment()`.
     */
    public function void(Request $request, CanteenTransaction $transaction): JsonResponse
    {
        if ($transaction->isVoided()) {
            throw ValidationException::withMessages(['transaction' => 'This ticket is already voided.']);
        }

        if ($transaction->kind === CanteenTransaction::ADJUSTMENT) {
            throw ValidationException::withMessages([
                'transaction' => 'This adjustment was approved by Accounting. Raise a correction request instead.',
            ]);
        }

        if (! $transaction->isVoidable()) {
            throw ValidationException::withMessages([
                'transaction' => 'A ticket can only be voided on the day it was rung up. '
                    .'Raise a correction request for Accounting to decide.',
            ]);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:180'],
        ]);

        $transaction->forceFill([
            'voided_at' => now(),
            'voided_by' => $request->user()?->id,
            'void_reason' => $data['reason'],
        ])->save();

        $student = $transaction->student;
        CanteenClearance::sync($student->fresh(), $request->user());

        CanteenPortalController::log(
            $student,
            'Canteen voided '.$transaction->ticket_no.' ('.CanteenAccount::peso($transaction->amount).') — '.$data['reason'],
            'warning',
        );

        return CanteenPortalController::fresh($request, $transaction->ticket_no.' voided.', $student);
    }

    /**
     * Ask Accounting to correct a posted transaction, or to write off a
     * balance.
     *
     * **This is the whole of the Canteen's reach over a figure it has already
     * posted.** Ordinary canteen personnel cannot bypass a balance — the module
     * spec is explicit — so both roads out lead here, and Accounting decides.
     * Approving writes a single `adjustment` onto the canteen tape, so the
     * correction is visible in the same place as the mistake.
     */
    public function requestAdjustment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'kind' => ['required', Rule::in([CanteenAdjustmentRequest::CORRECTION, CanteenAdjustmentRequest::WAIVER])],
            'canteen_transaction_id' => ['nullable', 'integer', 'exists:canteen_transactions,id'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000'],
            'reason' => ['required', 'string', 'min:10', 'max:400'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $account = CanteenAccount::openFor($student);
        $account->load(['transactions', 'adjustmentRequests']);

        if ($account->adjustmentRequests->contains(fn (CanteenAdjustmentRequest $r) => $r->isPending())) {
            throw ValidationException::withMessages([
                'reason' => 'This account already has a request awaiting Accounting. '
                    .'Filing a second one would have two people deciding the same balance.',
            ]);
        }

        if ($data['kind'] === CanteenAdjustmentRequest::WAIVER && $account->outstanding() <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'There is nothing outstanding on this account to waive.',
            ]);
        }

        if ($data['kind'] === CanteenAdjustmentRequest::WAIVER && $data['amount'] > $account->outstanding()) {
            throw ValidationException::withMessages([
                'amount' => 'The outstanding balance is '.CanteenAccount::peso($account->outstanding())
                    .'. A waiver cannot exceed it.',
            ]);
        }

        $req = CanteenAdjustmentRequest::create([
            'reference' => CanteenAdjustmentRequest::generateReference(),
            'canteen_account_id' => $account->id,
            'student_id' => $student->id,
            'canteen_transaction_id' => $data['canteen_transaction_id'] ?? null,
            'academic_year' => $student->academic_year,
            'kind' => $data['kind'],
            'amount' => $data['amount'],
            'reason' => $data['reason'],
            'requested_by' => $request->user()?->id,
            'status' => CanteenAdjustmentRequest::PENDING,
        ]);

        // A pending request is itself an unresolved transaction, so the
        // clearance reflects it immediately rather than reading Ready while
        // the figures are in dispute.
        CanteenClearance::sync($student->fresh(), $request->user());

        CanteenPortalController::log(
            $student,
            'Canteen raised '.$req->reference.' — '.$req->kindLabel().' '
                .CanteenAccount::peso($req->amount).' for Accounting to decide',
            'warning',
        );

        return CanteenPortalController::fresh(
            $request,
            $req->reference.' sent to Accounting for a decision.',
            $student,
            touchedAccounting: true,
        );
    }
}
