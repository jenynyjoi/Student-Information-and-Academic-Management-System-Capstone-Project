<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingCharge;
use App\Models\AccountingChargePayment;
use App\Models\AuditLog;
use App\Models\CanteenAccount;
use App\Models\CanteenTransaction;
use App\Models\Student;
use App\Support\AccountingClearance;
use App\Support\AccountingPortalPresenter;
use App\Support\AdmissionPaymentPresenter;
use App\Support\CanteenClearance;
use App\Support\ChargeLedgerPresenter;
use App\Support\LibraryClearance;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The money half of the Library connection — and the only half that exists.
 *
 * **This controller is the sole route by which a library assessment is
 * settled.** The Library raises the obligation and states an amount; nothing in
 * `App\Http\Controllers\Library` can reach `accounting_charge_payments`, and
 * the librarian's own "resolve" endpoint refuses outright once a charge
 * stands. That is not a UI convention — it is the arrangement the module was
 * built to enforce, because a school where two offices can both mark a debt
 * settled holds two answers to whether the money arrived.
 *
 * THE LOOP CLOSES HERE. Every action below ends by re-syncing the Library's
 * clearance row, so the moment a receipt is written the librarian's board moves
 * from "₱500 unpaid" to "₱500 paid" and — if nothing else is owed — the learner
 * becomes clearable. The librarian ticks nothing. That is the spec's
 * "payment recorded → Library clearance updates" rule, and it is one call
 * rather than a synchronisation job that can fall behind.
 */
class ChargeController extends Controller
{
    /**
     * The second office that posts into this ledger.
     *
     * Named here rather than on the model beside `ORIGIN_LIBRARY` because the
     * Canteen's relationship differs: a library charge is the whole obligation,
     * where a canteen charge is an *escalated balance* whose home ledger is the
     * canteen's own — so settling it has to be written back there. See
     * {@see reconcileCanteen()}.
     */
    private const ORIGIN_CANTEEN = 'canteen';

    /**
     * Receipt a payment against a charge.
     *
     * Partial payments are accepted and receipted — a family paying ₱300 of
     * ₱500 has genuinely paid ₱300, and refusing it would mean either turning
     * money away at the window or recording it somewhere it does not belong.
     * The accountability simply stays outstanding, which is true.
     */
    public function recordPayment(Request $request, AccountingCharge $charge): JsonResponse
    {
        $charge->load('payments');

        if ($charge->voided_at !== null) {
            throw ValidationException::withMessages([
                'charge' => 'This charge was voided and cannot take a payment.',
            ]);
        }

        if ($charge->waived_at !== null) {
            throw ValidationException::withMessages([
                'charge' => 'This charge was waived. Lift the waiver first if payment is now being taken.',
            ]);
        }

        if ($charge->balance() <= 0) {
            throw ValidationException::withMessages([
                'charge' => 'This charge is already settled in full.',
            ]);
        }

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:'.$charge->balance()],
            'method' => ['required', Rule::in(array_keys(AccountingCharge::methods()))],
            'reference_no' => ['nullable', 'string', 'max:60'],
            'remarks' => ['nullable', 'string', 'max:180'],
        ]);

        /*
         * The O.R. number and the balance check both happen inside the lock.
         * Two cashiers receipting the same charge at the same moment must not
         * be able to take more than is owed between them, and must not be able
         * to draw the same receipt number — the same reason reference codes and
         * admission O.R.s are allocated this way.
         */
        $payment = DB::transaction(function () use ($charge, $data, $request) {
            $locked = AccountingCharge::query()->lockForUpdate()->findOrFail($charge->id);
            $locked->load('payments');

            if ($data['amount'] > $locked->balance()) {
                throw ValidationException::withMessages([
                    'amount' => 'Another payment was recorded a moment ago. The balance is now '
                        .AdmissionPaymentPresenter::peso($locked->balance()).'.',
                ]);
            }

            return AccountingChargePayment::create([
                'or_number' => AccountingChargePayment::generateOrNumber(),
                'accounting_charge_id' => $locked->id,
                'amount' => $data['amount'],
                'method' => $data['method'],
                'reference_no' => $data['reference_no'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'received_by' => $request->user()?->id,
                'paid_at' => now(),
            ]);
        });

        $charge->refresh()->load('payments');

        AuditLog::record(
            'Accounting receipted '.$payment->or_number.' — '
                .AdmissionPaymentPresenter::peso($payment->amount).' against '.$charge->reference
                .' ('.$charge->description.'), balance '.AdmissionPaymentPresenter::peso($charge->balance()),
            $charge->reference,
            'accounting',
        );

        return $this->fresh(
            $request,
            $charge,
            $payment->or_number.' — '.AdmissionPaymentPresenter::peso($payment->amount).' received. Balance '
                .AdmissionPaymentPresenter::peso($charge->balance()).'.',
        );
    }

    /**
     * Void a receipt, same day only.
     *
     * The row is kept. A cancelled receipt is still evidence that a receipt was
     * issued, and deleting it would leave a gap in a numbered series with
     * nothing to explain it. Anything later than the same day is a credit note
     * — a different transaction with its own paper trail, not an edit.
     */
    public function voidPayment(Request $request, AccountingCharge $charge, AccountingChargePayment $payment): JsonResponse
    {
        abort_unless($payment->accounting_charge_id === $charge->id, 404);

        if ($payment->isVoided()) {
            throw ValidationException::withMessages(['payment' => 'This receipt is already voided.']);
        }

        if (! $payment->isVoidable()) {
            throw ValidationException::withMessages([
                'payment' => 'A receipt can only be voided on the day it was issued. Raise a credit note instead.',
            ]);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:180'],
        ]);

        $payment->forceFill([
            'voided_at' => now(),
            'voided_by' => $request->user()?->id,
            'void_reason' => $data['reason'],
        ])->save();

        $charge->refresh()->load('payments');

        AuditLog::record(
            'Accounting voided receipt '.$payment->or_number.' ('
                .AdmissionPaymentPresenter::peso($payment->amount).') against '.$charge->reference
                .' — '.$data['reason'],
            $charge->reference,
            'accounting',
            'warning',
        );

        return $this->fresh($request, $charge, $payment->or_number.' voided.');
    }

    /**
     * Waive a charge on an authorised decision.
     *
     * Records *who authorised it*, not merely who typed it — a waiver is above
     * the Cashier's own authority, and an audit entry naming only the person at
     * the keyboard would misrepresent who made the call.
     *
     * A waiver settles the charge, which lifts the Library's obligation exactly
     * as a payment does. The accountability itself is left standing: the book
     * was still lost, and the record of that is not what was waived.
     */
    public function waive(Request $request, AccountingCharge $charge): JsonResponse
    {
        $charge->load('payments');

        if ($charge->isSettled()) {
            throw ValidationException::withMessages([
                'charge' => 'This charge is already '.strtolower($charge->statusLabel()).'.',
            ]);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:200'],
            'authority' => ['required', 'string', 'max:80'],
        ]);

        $charge->forceFill([
            'waived_at' => now(),
            'waived_by' => $request->user()?->id,
            'waiver_reason' => $data['reason'],
            'waiver_authority' => $data['authority'],
        ])->save();

        AuditLog::record(
            'Accounting waived '.$charge->reference.' ('
                .AdmissionPaymentPresenter::peso($charge->balance()).' outstanding) on the authority of '
                .$data['authority'].' — '.$data['reason'],
            $charge->reference,
            'accounting',
            'warning',
        );

        return $this->fresh($request, $charge, $charge->reference.' waived on '.$data['authority'].' authority.');
    }

    /**
     * Void the charge itself — it should never have been assessed.
     *
     * Distinct from a waiver, and the difference matters on the record: a
     * waiver says the learner owed it and the school chose not to collect; a
     * void says the assessment was wrong. Refused once any money has been
     * taken, because at that point there is a receipt to reconcile and the
     * correct instrument is a refund, not an erasure.
     */
    public function void(Request $request, AccountingCharge $charge): JsonResponse
    {
        $charge->load('payments');

        if ($charge->voided_at !== null) {
            throw ValidationException::withMessages(['charge' => 'This charge is already voided.']);
        }

        if ($charge->amountPaid() > 0) {
            throw ValidationException::withMessages([
                'charge' => 'Payments have been receipted against this charge. Void the receipts first, or refund.',
            ]);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:200'],
        ]);

        $charge->forceFill([
            'voided_at' => now(),
            'voided_by' => $request->user()?->id,
            'void_reason' => $data['reason'],
        ])->save();

        AuditLog::record(
            'Accounting voided charge '.$charge->reference.' ('
                .AdmissionPaymentPresenter::peso($charge->amount).') — '.$data['reason'],
            $charge->reference,
            'accounting',
            'warning',
        );

        return $this->fresh($request, $charge, $charge->reference.' voided.');
    }

    /**
     * The shared response, and where both raising offices' loops close.
     *
     * Re-syncing the raising office's clearance is not a nicety bolted on: it
     * is the mechanism that makes "the raising office must not maintain its own
     * payment status" workable. Each office reads Accounting's answer live and
     * this call updates the shared `student_clearances` row the rest of the
     * school reads, so nobody anywhere has to remember to tick anything.
     */
    private function fresh(Request $request, AccountingCharge $charge, string $message): JsonResponse
    {
        $student = $charge->student;

        if ($student instanceof Student && $charge->origin === AccountingCharge::ORIGIN_LIBRARY) {
            LibraryClearance::sync($student, $request->user());

            RealtimeSync::library([RealtimeSync::LIBRARY_CLEARANCE]);
            $this->notifyRegistrarAndFamily($student);
        }

        if ($student instanceof Student && $charge->origin === self::ORIGIN_CANTEEN) {
            $this->reconcileCanteen($charge, $request);
            CanteenClearance::sync($student->fresh(), $request->user());

            RealtimeSync::canteen([
                RealtimeSync::CANTEEN_ACCOUNTS,
                RealtimeSync::CANTEEN_CLEARANCE,
            ]);
            $this->notifyRegistrarAndFamily($student);
        }

        /*
         * A library or canteen charge is half of the learner's Accounting
         * balance, so settling one can be what finally clears this office too.
         * Syncing here rather than in each action means the loop closes on
         * every path — receipt, waiver and void alike — and a charge paid at
         * the window lifts a BALANCE DUE hold with nobody ticking anything.
         */
        if ($student instanceof Student) {
            AccountingClearance::sync($student->fresh(), $request->user());
        }

        RealtimeSync::accounting([
            RealtimeSync::ACCOUNTING_CHARGES,
            RealtimeSync::ACCOUNTING_LEDGER,
            RealtimeSync::ACCOUNTING_CLEARANCE,
            RealtimeSync::ACCOUNTING_DRAWER,
        ]);

        $year = (string) config('mmsc.academic_year', '2026-2027');

        return response()->json([
            'ok' => true,
            'message' => $message,
            'ledger' => ChargeLedgerPresenter::payload($year),
            // The charge screen and the ledger screen show the same money from
            // two angles; answering with both keeps them from drifting apart
            // between page loads.
            'accounting' => AccountingPortalPresenter::payload($year, $request->user()),
        ]);
    }

    private function notifyRegistrarAndFamily(Student $student): void
    {
        RealtimeSync::registrar([
            RealtimeSync::STUDENT_RECORDS,
            RealtimeSync::DOCUMENT_REQUESTS,
        ]);

        // Settling a charge can open the raising office's clearance, which the
        // seventh signatory is waiting on.
        RealtimeSync::schoolHead([RealtimeSync::SCHOOL_HEAD_CLEARANCE]);
        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);
    }

    /**
     * Write Accounting's answer back onto the canteen tape.
     *
     * This is the module spec's payment-synchronisation flow, and it exists
     * because the Canteen keeps its own operating ledger where the Library does
     * not. A learner's balance lives on the canteen tape, so Accounting
     * settling the escalated charge has to *appear there* — otherwise the
     * canteen screen would show ₱500 owed against a charge marked paid, which
     * is exactly the two-disagreeing-answers problem the escalation exists to
     * avoid.
     *
     * Idempotent in both directions, keyed on `accounting_charge_id`:
     *
     *   - settled and no write-back yet  → post the canteen payment
     *   - unsettled (the receipt was voided) and a write-back exists → void it,
     *     so the balance comes back rather than staying quietly closed against
     *     money the school no longer has
     *
     * The canteen cashier does nothing in either case, which is the point.
     */
    private function reconcileCanteen(AccountingCharge $charge, Request $request): void
    {
        $charge->refresh()->load('payments');

        $account = CanteenAccount::find($charge->origin_id);

        if ($account === null) {
            return;
        }

        $writeBack = CanteenTransaction::query()
            ->where('accounting_charge_id', $charge->id)
            ->first();

        if ($charge->isSettled()) {
            if ($writeBack !== null) {
                // A previously voided write-back is revived rather than
                // duplicated — the ticket number the canteen already saw stays
                // the one on the tape.
                if ($writeBack->isVoided()) {
                    $writeBack->forceFill([
                        'voided_at' => null,
                        'voided_by' => null,
                        'void_reason' => null,
                    ])->save();
                }

                return;
            }

            CanteenTransaction::create([
                'ticket_no' => CanteenTransaction::generateTicketNo(),
                'canteen_account_id' => $account->id,
                'student_id' => $charge->student_id,
                'academic_year' => $charge->academic_year,
                'kind' => CanteenTransaction::PAYMENT,
                'particular' => 'Settled through Accounting — '.$charge->reference
                    .' ('.strtolower($charge->statusLabel()).')',
                'amount' => $charge->amount,
                'payment_mode' => null,
                'posted_by' => $request->user()?->id,
                'transacted_at' => now(),
                'accounting_charge_id' => $charge->id,
                'accounting_reference' => $charge->reference,
            ]);

            return;
        }

        if ($writeBack !== null && ! $writeBack->isVoided()) {
            $writeBack->forceFill([
                'voided_at' => now(),
                'voided_by' => $request->user()?->id,
                'void_reason' => 'Accounting receipt voided — '.$charge->reference.' is unsettled again',
            ])->save();
        }
    }

    /** What a background refetch reads — the same payload `index()` seeds. */
    public function sync(): JsonResponse
    {
        return response()->json([
            'ledger' => ChargeLedgerPresenter::payload(
                (string) config('mmsc.academic_year', '2026-2027')
            ),
        ]);
    }
}
