<?php

namespace App\Http\Controllers\Canteen;

use App\Http\Controllers\Controller;
use App\Models\AccountingCharge;
use App\Models\CanteenAccount;
use App\Models\Student;
use App\Support\CanteenClearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Opening and configuring an account, and escalating an unpaid balance to
 * Accounting.
 *
 * **Escalation is the second of the two points where this module meets
 * Accounting's**, and it is the one that makes the spec's payment-sync flow
 * real. A balance the family will settle through the school's ordinary payment
 * process becomes an `accounting_charges` row with `origin = 'canteen'` — the
 * same shared ledger the Library posts into. Accounting receipts it, and the
 * settlement writes a canteen payment back onto the tape carrying the
 * Accounting reference, so the canteen balance closes without a cashier
 * touching anything.
 *
 * The Canteen can raise that charge. It can never settle it.
 */
class CanteenAccountController extends Controller
{
    /** Open an account, or change how an existing one behaves. */
    public function upsert(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'type' => ['required', Rule::in(array_keys(CanteenAccount::types()))],
            'credit_limit' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:180'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $account = CanteenAccount::openFor($student);
        $account->load('transactions');

        $wasType = $account->typeLabel();

        $account->forceFill([
            'type' => $data['type'],
            'credit_limit' => $data['credit_limit'] ?? null,
            'notes' => $data['notes'] ?? null,
        ])->save();

        CanteenPortalController::log(
            $student,
            'Canteen account set to '.$account->fresh()->typeLabel()
                .($wasType !== $account->fresh()->typeLabel() ? ' (was '.$wasType.')' : '')
                .($data['credit_limit'] ?? null ? ', limit '.CanteenAccount::peso((int) $data['credit_limit']) : ', no limit'),
        );

        return CanteenPortalController::fresh(
            $request,
            $student->first_name."'s canteen account updated.",
            $student,
        );
    }

    /**
     * Hand an unpaid balance to Accounting.
     *
     * Refused when nothing is owed, and refused when a charge is already
     * standing — two open charges for one balance would let a family pay twice
     * and leave the canteen unable to say which receipt closed what.
     *
     * Note the amount is re-derived from the account here rather than taken
     * from the request. A replayed call cannot escalate a figure the screen
     * never showed.
     */
    public function escalate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $account = CanteenAccount::openFor($student);
        $account->load(['transactions', 'adjustmentRequests']);

        $outstanding = $account->outstanding();

        if ($outstanding <= 0) {
            throw ValidationException::withMessages([
                'student_id' => 'There is nothing outstanding on this account to escalate.',
            ]);
        }

        if (CanteenClearance::escalatedCharge($student, $account) !== null) {
            throw ValidationException::withMessages([
                'student_id' => 'This balance is already with Accounting and unsettled.',
            ]);
        }

        $charge = AccountingCharge::create([
            'reference' => AccountingCharge::generateReference(),
            'student_id' => $student->id,
            'academic_year' => $student->academic_year,
            'origin' => 'canteen',
            'origin_id' => $account->id,
            'description' => 'Outstanding canteen balance',
            'amount' => $outstanding,
            'posted_by' => $request->user()?->id,
        ]);

        CanteenClearance::sync($student->fresh(), $request->user());

        CanteenPortalController::log(
            $student,
            'Canteen escalated '.CanteenAccount::peso($outstanding).' to Accounting as '.$charge->reference,
            'warning',
        );

        return CanteenPortalController::fresh(
            $request,
            CanteenAccount::peso($outstanding).' escalated to Accounting as '.$charge->reference.'.',
            $student,
            touchedAccounting: true,
        );
    }
}
