<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingCharge;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\StudentAssessmentItem;
use App\Models\StudentPayment;
use App\Support\AccountingClearance;
use App\Support\AccountingPortalPresenter;
use App\Support\AdmissionPaymentPresenter;
use App\Support\CashierDrawer;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Taking money at the window, against a named liability.
 *
 * **A PAYMENT IS ALWAYS ALLOCATED, NEVER JUST RECEIVED.** The Cashier does not
 * type "Tuition" beside an amount and post it; they pick the outstanding lines
 * it settles and how much goes against each. That is what makes assessment →
 * payment → receipt → remaining balance a chain somebody can follow backwards,
 * and it is why over-allocating against a line is refused rather than absorbed:
 * a ₱5,000 payment against a ₱500 liability is a mistake at the counter, and
 * the moment the system accepts it the ledger stops meaning anything.
 *
 * WHAT THIS ENDPOINT WILL NOT SETTLE. A library or canteen charge has its own
 * settlement path ({@see ChargeController}) on its own receipt series, which
 * the Library and Canteen modules read back live. Letting a second table also
 * pay one down would be the duplicate ledger that whole arrangement exists to
 * prevent. The Record Payment screen offers both kinds of liability and routes
 * each to the endpoint that owns it; this one covers assessment lines.
 *
 * THE DRAWER NEVER BLOCKS A RECEIPT. A payment is bound to the cashier's open
 * session when there is one and stands alone when there is not — reconciliation
 * is a control over the day's cash, not over whether a parent may pay.
 */
class StudentPaymentController extends Controller
{
    /**
     * Record a receipt against one or more of a learner's assessment lines.
     */
    public function store(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'method' => ['required', Rule::in(array_keys(AccountingCharge::methods()))],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'remarks' => ['nullable', 'string', 'max:500'],

            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.item_id' => ['required', 'integer'],
            'allocations.*.amount' => ['required', 'integer', 'min:1'],
        ], [
            'allocations.required' => 'Choose which liability this payment settles — a receipt with nothing allocated cannot be reconciled later.',
            'allocations.min' => 'Choose which liability this payment settles.',
            'allocations.*.amount.min' => 'An allocation of ₱0 settles nothing.',
        ]);

        $assessment = $student->currentAssessment();

        if ($assessment === null || ! $assessment->isLive()) {
            throw ValidationException::withMessages([
                'payment' => $assessment === null
                    ? 'This learner has not been assessed yet. Draw up and issue their assessment before taking a payment against it.'
                    : 'This learner\'s assessment is still a draft. Issue it before taking a payment against it.',
            ]);
        }

        $assessment->load('items.allocations.payment');

        $orNumber = null;
        $total = 0;

        DB::transaction(function () use (&$orNumber, &$total, $request, $student, $assessment, $validated) {
            $lines = [];

            foreach ($validated['allocations'] as $allocation) {
                /** @var StudentAssessmentItem|null $item */
                $item = $assessment->items->firstWhere('id', (int) $allocation['item_id']);

                if ($item === null) {
                    throw ValidationException::withMessages([
                        'allocations' => 'That liability is not on this learner\'s assessment.',
                    ]);
                }

                if (! $item->isPayable()) {
                    throw ValidationException::withMessages([
                        'allocations' => "\"{$item->label}\" is a discount, not a liability — nothing can be paid against it.",
                    ]);
                }

                $amount = (int) $allocation['amount'];

                // Re-derived here, inside the transaction, rather than trusted
                // from whatever the screen showed: a receipt taken by another
                // cashier while this form sat open has already moved it.
                $balance = $item->balance();

                if ($amount > $balance) {
                    throw ValidationException::withMessages([
                        'allocations' => "\"{$item->label}\" has "
                            .AdmissionPaymentPresenter::peso($balance)
                            .' outstanding — '.AdmissionPaymentPresenter::peso($amount)
                            .' is more than is owed against it.',
                    ]);
                }

                $lines[] = ['item' => $item, 'amount' => $amount];
                $total += $amount;
            }

            $orNumber = StudentPayment::generateOrNumber();

            $payment = $student->studentPayments()->create([
                'academic_year' => $student->academic_year,
                'or_number' => $orNumber,
                'amount' => $total,
                'method' => $validated['method'],
                'reference_no' => $validated['reference_no'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                'paid_at' => now(),
                'received_by' => $request->user()->id,
                'cashier_drawer_session_id' => CashierDrawer::openSessionFor($request->user())?->id,
            ]);

            foreach ($lines as $line) {
                $payment->allocations()->create([
                    'student_assessment_item_id' => $line['item']->id,
                    'amount' => $line['amount'],
                ]);
            }
        });

        $this->log(
            $student,
            'Payment received — '.AdmissionPaymentPresenter::peso($total)
                .' ('.$orNumber.') via '.(AccountingCharge::methods()[$validated['method']] ?? $validated['method']),
        );

        return $this->fresh(
            $request,
            $student,
            AdmissionPaymentPresenter::peso($total).' received — O.R. '.$orNumber,
        );
    }

    /**
     * Void a receipt.
     *
     * Same-day only, exactly as admission payments and charge receipts. A
     * receipt cancelled days later is a credit note — a different transaction
     * with its own paper trail — and letting one be erased weeks on would let
     * a day's closed and submitted collection report change behind the
     * supervisor who signed it.
     *
     * The row is kept. A cancelled receipt is evidence a receipt was issued,
     * and deleting it leaves an unexplained gap in a numbered series.
     */
    public function void(Request $request, Student $student, StudentPayment $payment): JsonResponse
    {
        abort_unless((int) $payment->student_id === (int) $student->id, 404);

        if ($payment->isVoided()) {
            throw ValidationException::withMessages([
                'payment' => 'This receipt is already voided.',
            ]);
        }

        if (! $payment->isVoidable()) {
            throw ValidationException::withMessages([
                'payment' => 'A receipt can only be voided on the day it was issued. Raise a credit note instead — '
                    .$payment->or_number.' was issued on '.$payment->paid_at?->format('M d, Y').'.',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Give a reason — a voided receipt has to say why on the record.',
        ]);

        $payment->forceFill([
            'voided_at' => now(),
            'voided_by' => $request->user()->id,
            'void_reason' => $validated['reason'],
        ])->save();

        $this->log(
            $student,
            'Receipt voided — '.$payment->or_number.' '
                .AdmissionPaymentPresenter::peso($payment->amount).' — '.$validated['reason'],
            'warning',
        );

        return $this->fresh($request, $student, 'Receipt '.$payment->or_number.' voided');
    }

    /* ------------------------------------------------------------------ */

    private function log(Student $student, string $action, string $severity = 'info'): void
    {
        AuditLog::record(
            $action,
            $student->student_no.' — '.$student->fullName(),
            'accounting',
            $severity,
        );
    }

    /**
     * The clearance re-sync lives here, in one place per controller, so
     * "payment recorded → clearance updates" is structural rather than
     * something each new action has to remember.
     */
    private function fresh(Request $request, Student $student, string $message): JsonResponse
    {
        AccountingClearance::sync($student->fresh(), $request->user());

        RealtimeSync::accounting([
            RealtimeSync::ACCOUNTING_LEDGER,
            RealtimeSync::ACCOUNTING_CLEARANCE,
            RealtimeSync::ACCOUNTING_DRAWER,
        ]);
        RealtimeSync::registrar([RealtimeSync::STUDENT_RECORDS]);
        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'accounting' => AccountingPortalPresenter::payload(
                (string) config('mmsc.academic_year', '2026-2027'),
                $request->user(),
            ),
        ]);
    }
}
