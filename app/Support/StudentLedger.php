<?php

namespace App\Support;

use App\Models\AccountingCharge;
use App\Models\Student;
use App\Models\StudentAssessment;
use App\Models\StudentAssessmentItem;
use App\Models\StudentPayment;
use App\Models\StudentPaymentAllocation;
use Illuminate\Support\Collection;

/**
 * One enrolled learner's complete financial position, from every source that
 * legitimately owns part of it.
 *
 * A LEARNER'S BALANCE HAS TWO SOURCES AND THIS UNIONS THEM FOR DISPLAY WITHOUT
 * MERGING THEM IN STORAGE:
 *
 *   - the school's own annual assessment (`student_assessments` line items),
 *     settled by `student_payments` allocated per line; and
 *   - non-tuition charges another office raised (`accounting_charges`),
 *     settled by `accounting_charge_payments` on the `MR-` series.
 *
 * Each liability keeps exactly one settlement path. Letting a single payments
 * table pay down both would be the duplicate ledger the whole Library/Canteen
 * arrangement exists to prevent — two records of one debt, disagreeing within a
 * term. So this class reads both and writes neither: it is the *view*, and the
 * two owning modules stay the writers.
 *
 * NOTHING IS STORED. Every figure below is derived on read, the same rule
 * {@see AccountingCharge}, the canteen tape and the Enrollment Status counters
 * follow. A stored running total is the classic ledger bug: void one receipt
 * and the total disagrees with the paper, with nothing to say which is right.
 *
 * "ASSESSMENT PENDING" IS THE ABSENCE OF AN ASSESSMENT, not a stored status.
 * A batch-imported learner therefore lands in the Cashier's assessment queue by
 * existing, with no accounting write performed on their behalf and no peso
 * figure invented — which is exactly what the import must not do.
 */
final class StudentLedger
{
    /**
     * Everything the Student Ledger screen shows for one learner.
     *
     * @return array<string, mixed>
     */
    public static function for(Student $student): array
    {
        $student->loadMissing([
            'section',
            'assessments.items.allocations.payment',
            'accountingCharges.payments',
            'studentPayments.allocations.item',
            'studentPayments.receivedBy',
        ]);

        $assessment = $student->currentAssessment();
        $charges = $student->accountingCharges
            ->reject(fn (AccountingCharge $c) => $c->status() === AccountingCharge::VOIDED)
            ->values();

        $assessmentLines = self::assessmentLines($assessment);
        $chargeLines = self::chargeLines($charges);

        $assessed = $assessment?->isLive() ? $assessment->total() : 0;
        $chargeTotal = (int) $charges
            ->reject(fn (AccountingCharge $c) => $c->status() === AccountingCharge::WAIVED)
            ->sum('amount');

        $assessmentPaid = $assessment?->isLive() ? $assessment->amountPaid() : 0;
        $chargePaid = (int) $charges->sum(fn (AccountingCharge $c) => $c->amountPaid());

        $assessmentBalance = $assessment?->isLive() ? $assessment->balance() : 0;
        $chargeBalance = (int) $charges->sum(fn (AccountingCharge $c) => $c->isSettled() ? 0 : $c->balance());

        return [
            'student_id' => $student->id,
            'student_no' => $student->student_no,
            'name' => $student->fullName(),
            'level_label' => $student->levelLabel(),
            'grade_level' => $student->grade_level,
            'academic_year' => $student->academic_year,

            'assessment' => self::assessmentSummary($assessment),
            'lines' => [...$assessmentLines, ...$chargeLines],

            // The three headline figures, each split by where it came from so
            // the Cashier can see that a ₱1,500 balance is a library charge
            // rather than unpaid tuition without opening anything.
            'totals' => [
                'assessed' => $assessed,
                'assessed_label' => AdmissionPaymentPresenter::peso($assessed),
                'charges' => $chargeTotal,
                'charges_label' => AdmissionPaymentPresenter::peso($chargeTotal),
                'total_due' => $assessed + $chargeTotal,
                'total_due_label' => AdmissionPaymentPresenter::peso($assessed + $chargeTotal),

                'paid' => $assessmentPaid + $chargePaid,
                'paid_label' => AdmissionPaymentPresenter::peso($assessmentPaid + $chargePaid),

                'balance' => $assessmentBalance + $chargeBalance,
                'balance_label' => AdmissionPaymentPresenter::peso($assessmentBalance + $chargeBalance),
                'assessment_balance' => $assessmentBalance,
                'charge_balance' => $chargeBalance,
            ],

            'payments' => self::payments($student),
        ];
    }

    /**
     * Just the balance, for callers that need the number and nothing else —
     * {@see AccountingClearance} and the dashboard's receivables total. Reads
     * exactly the same two sources, so it can never disagree with the screen.
     */
    public static function balanceFor(Student $student): int
    {
        $student->loadMissing([
            'assessments.items.allocations.payment',
            'accountingCharges.payments',
        ]);

        $assessment = $student->currentAssessment();

        $assessmentBalance = $assessment?->isLive() ? $assessment->balance() : 0;

        $chargeBalance = (int) $student->accountingCharges
            ->reject(fn (AccountingCharge $c) => $c->isSettled())
            ->sum(fn (AccountingCharge $c) => $c->balance());

        return $assessmentBalance + $chargeBalance;
    }

    /* ------------------------------------------------------------------
     | Lines
     |------------------------------------------------------------------ */

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function assessmentLines(?StudentAssessment $assessment): array
    {
        if ($assessment === null) {
            return [];
        }

        return $assessment->items
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->map(fn (StudentAssessmentItem $item) => [
                'kind' => 'assessment',
                'id' => $item->id,
                'category' => $item->category,
                'category_label' => $item->categoryLabel(),
                'label' => $item->label,
                'note' => $item->note,

                'sign' => $item->sign(),
                'amount' => $item->amount,
                'amount_label' => ($item->sign() < 0 ? '−' : '').AdmissionPaymentPresenter::peso($item->amount),

                'payable' => $item->isPayable(),
                'paid' => $item->amountPaid(),
                'paid_label' => AdmissionPaymentPresenter::peso($item->amountPaid()),
                'balance' => $item->balance(),
                'balance_label' => AdmissionPaymentPresenter::peso($item->balance()),
                'settled' => $item->isSettled(),

                // Only a payable line on a finalized assessment is something a
                // receipt can be taken against. A discount is not a liability,
                // and a draft is not yet a bill.
                'receiptable' => $item->isPayable()
                    && ! $item->isSettled()
                    && $assessment->isLive(),

                'owner' => 'accounting',
                'settle_via' => 'assessment',
            ])
            ->values()
            ->all();
    }

    /**
     * Charges other offices raised, shown as ledger lines — read-only here.
     *
     * `settle_via` names the endpoint that owns them, so Record Payment can
     * route each liability to the table that settles it rather than this screen
     * quietly growing a second way to pay a library fine.
     *
     * @param  Collection<int, AccountingCharge>  $charges
     * @return array<int, array<string, mixed>>
     */
    private static function chargeLines($charges): array
    {
        return $charges
            ->sortBy('id')
            ->map(fn (AccountingCharge $charge) => [
                'kind' => 'charge',
                'id' => $charge->id,
                'category' => 'other',
                'category_label' => AccountingCharge::origins()[$charge->origin]
                    ?? ucfirst((string) $charge->origin),
                'label' => $charge->description,
                'note' => 'Raised by '.(AccountingCharge::origins()[$charge->origin] ?? $charge->origin)
                    .' · '.$charge->reference,

                'sign' => 1,
                'amount' => $charge->amount,
                'amount_label' => AdmissionPaymentPresenter::peso($charge->amount),

                'payable' => true,
                'paid' => $charge->amountPaid(),
                'paid_label' => AdmissionPaymentPresenter::peso($charge->amountPaid()),
                'balance' => $charge->isSettled() ? 0 : $charge->balance(),
                'balance_label' => AdmissionPaymentPresenter::peso($charge->isSettled() ? 0 : $charge->balance()),
                'settled' => $charge->isSettled(),
                'status_label' => $charge->statusLabel(),

                'receiptable' => ! $charge->isSettled(),

                'owner' => $charge->origin,
                'settle_via' => 'charge',
                'reference' => $charge->reference,
            ])
            ->values()
            ->all();
    }

    /* ------------------------------------------------------------------
     | Summary + history
     |------------------------------------------------------------------ */

    /** @return array<string, mixed>|null */
    private static function assessmentSummary(?StudentAssessment $assessment): ?array
    {
        if ($assessment === null) {
            return null;
        }

        $color = $assessment->statusColor();

        return [
            'id' => $assessment->id,
            'status' => $assessment->status,
            'status_label' => $assessment->statusLabel(),
            'status_bg' => $color['bg'],
            'status_fg' => $color['fg'],
            'is_draft' => $assessment->isDraft(),
            'is_live' => $assessment->isLive(),

            'grade_level' => $assessment->grade_level,
            'payment_plan' => $assessment->payment_plan,
            'plan_label' => $assessment->planLabel(),
            'installments' => $assessment->installmentCount(),

            'subsidy_type' => $assessment->subsidy_type,
            'subsidy_amount' => $assessment->subsidy_amount,
            'subsidy_reference' => $assessment->subsidy_reference,

            'gross_total' => $assessment->grossTotal(),
            'gross_total_label' => AdmissionPaymentPresenter::peso($assessment->grossTotal()),
            'discount_total' => $assessment->discountTotal(),
            'discount_total_label' => AdmissionPaymentPresenter::peso($assessment->discountTotal()),
            'total' => $assessment->total(),
            'total_label' => AdmissionPaymentPresenter::peso($assessment->total()),

            'assessed_by' => $assessment->assessedBy?->name,
            'finalized_at' => $assessment->finalized_at?->format('M d, Y'),
            'notes' => $assessment->notes,
        ];
    }

    /**
     * The receipt history — assessment receipts and charge receipts together,
     * newest first, each naming what it settled.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function payments(Student $student): array
    {
        $assessmentReceipts = $student->studentPayments->map(fn (StudentPayment $p) => [
            'kind' => 'assessment',
            'id' => $p->id,
            'or_number' => $p->or_number,
            'amount' => $p->amount,
            'amount_label' => AdmissionPaymentPresenter::peso($p->amount),
            'method' => $p->method,
            'method_label' => $p->methodLabel(),
            'reference_no' => $p->reference_no,
            'paid_at' => $p->paid_at?->format('M d, Y g:i A'),
            'paid_at_sort' => $p->paid_at?->timestamp ?? 0,
            'received_by' => $p->receivedBy?->name,
            'remarks' => $p->remarks,
            'voided' => $p->isVoided(),
            'void_reason' => $p->void_reason,
            'voidable' => $p->isVoidable(),
            'particulars' => $p->allocations
                ->map(fn (StudentPaymentAllocation $a) => trim(
                    ($a->item?->label ?? 'Unknown liability')
                    .' — '.AdmissionPaymentPresenter::peso($a->amount)
                ))
                ->values()
                ->all(),
        ]);

        $chargeReceipts = $student->accountingCharges
            ->flatMap(fn (AccountingCharge $charge) => $charge->payments->map(fn ($p) => [
                'kind' => 'charge',
                'id' => $p->id,
                'charge_id' => $charge->id,
                'or_number' => $p->or_number,
                'amount' => $p->amount,
                'amount_label' => AdmissionPaymentPresenter::peso($p->amount),
                'method' => $p->method,
                'method_label' => AccountingCharge::methods()[$p->method] ?? $p->method,
                'reference_no' => $p->reference_no,
                'paid_at' => $p->paid_at?->format('M d, Y g:i A'),
                'paid_at_sort' => $p->paid_at?->timestamp ?? 0,
                'received_by' => $p->receivedBy?->name,
                'remarks' => $p->remarks,
                'voided' => $p->isVoided(),
                'void_reason' => $p->void_reason,
                'voidable' => $p->isVoidable(),
                'particulars' => [$charge->description.' — '.AdmissionPaymentPresenter::peso($p->amount)],
            ]));

        return $assessmentReceipts
            ->concat($chargeReceipts)
            ->sortByDesc('paid_at_sort')
            ->values()
            ->all();
    }
}
