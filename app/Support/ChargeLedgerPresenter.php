<?php

namespace App\Support;

use App\Models\AccountingCharge;
use App\Models\AccountingChargePayment;

/**
 * Accounting's non-tuition charge ledger, as the Cashier's screen sees it.
 *
 * Deliberately a separate presenter from {@see LibraryPortalPresenter}, for the
 * same reason {@see AdmissionTracker} is separate from
 * {@see AdmissionReviewPresenter}: the two screens answer different questions.
 * The Library's asks "is this learner's material accountability settled?"; this
 * one asks "what is owed at the window, and what have we receipted?" — and the
 * second is a work queue ordered by money, not by learner.
 */
final class ChargeLedgerPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(string $academicYear): array
    {
        $charges = AccountingCharge::query()
            ->with(['student.section', 'payments.receivedBy', 'postedBy', 'waivedBy'])
            ->where('academic_year', $academicYear)
            ->orderByDesc('id')
            ->get();

        $rows = $charges->map(fn (AccountingCharge $c) => self::charge($c))->values()->all();

        return [
            'academic_year' => $academicYear,
            'charges' => $rows,
            'stats' => self::stats($rows),
            'methods' => AccountingCharge::methods(),
            'origins' => AccountingCharge::origins(),
            'waiver_authorities' => (array) config('mmsc.accounting.charges.waiver_authorities', []),
        ];
    }

    /** @return array<string, mixed> */
    public static function charge(AccountingCharge $charge): array
    {
        $student = $charge->student;
        $color = $charge->statusColor();

        return [
            'id' => $charge->id,
            'reference' => $charge->reference,
            'student_id' => $student?->id,
            'student_no' => $student?->student_no,
            'student_name' => $student?->fullName(),
            'level_label' => $student
                ? trim($student->grade_level.($student->section ? ' — '.$student->section->name : ''))
                : null,

            'origin' => $charge->origin,
            'origin_label' => AccountingCharge::origins()[$charge->origin] ?? ucfirst((string) $charge->origin),
            'origin_id' => $charge->origin_id,
            'description' => $charge->description,

            'amount' => $charge->amount,
            'amount_label' => AdmissionPaymentPresenter::peso($charge->amount),
            'paid' => $charge->amountPaid(),
            'paid_label' => AdmissionPaymentPresenter::peso($charge->amountPaid()),
            'balance' => $charge->balance(),
            'balance_label' => AdmissionPaymentPresenter::peso($charge->balance()),

            'status' => $charge->status(),
            'status_label' => $charge->statusLabel(),
            'status_bg' => $color['bg'],
            'status_fg' => $color['fg'],
            'settled' => $charge->isSettled(),

            'posted_by' => $charge->postedBy?->name,
            'posted_on' => $charge->created_at?->format('M d, Y'),

            'waived_at' => $charge->waived_at?->format('M d, Y'),
            'waived_by' => $charge->waivedBy?->name,
            'waiver_reason' => $charge->waiver_reason,
            'waiver_authority' => $charge->waiver_authority,

            'voided_at' => $charge->voided_at?->format('M d, Y'),
            'void_reason' => $charge->void_reason,

            'payments' => $charge->payments
                ->sortByDesc('paid_at')
                ->map(fn (AccountingChargePayment $p) => [
                    'id' => $p->id,
                    'or_number' => $p->or_number,
                    'amount' => $p->amount,
                    'amount_label' => AdmissionPaymentPresenter::peso($p->amount),
                    'method' => $p->method,
                    'method_label' => AccountingCharge::methods()[$p->method] ?? $p->method,
                    'reference_no' => $p->reference_no,
                    'paid_at' => $p->paid_at?->format('M d, Y g:i A'),
                    'received_by' => $p->receivedBy?->name,
                    'remarks' => $p->remarks,
                    'voided' => $p->isVoided(),
                    'void_reason' => $p->void_reason,

                    // Same-day only, exactly as admission payments. Anything
                    // later is a credit note with its own paper trail.
                    'voidable' => $p->isVoidable(),
                ])
                ->values()
                ->all(),

            /*
             * Whether the Cashier may still take money against this. The
             * endpoint re-checks; this only stops the screen offering a button
             * that would be refused.
             */
            'can_receipt' => ! $charge->isSettled(),
            'can_waive' => ! $charge->isSettled(),
            'can_void' => $charge->voided_at === null && $charge->amountPaid() === 0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, string>>
     */
    private static function stats(array $rows): array
    {
        $open = array_filter($rows, fn (array $r) => ! $r['settled']);
        $outstanding = array_sum(array_map(fn (array $r) => $r['balance'], $open));
        $collected = array_sum(array_map(fn (array $r) => $r['paid'], $rows));

        return [
            [
                'label' => 'Open charges',
                'value' => (string) count($open),
                'sub' => count($rows).' posted this school year',
            ],
            [
                'label' => 'Outstanding',
                'value' => AdmissionPaymentPresenter::peso((int) $outstanding),
                'sub' => 'Assessed by other offices, unpaid',
            ],
            [
                'label' => 'Collected',
                'value' => AdmissionPaymentPresenter::peso((int) $collected),
                'sub' => 'Receipted against these charges',
            ],
        ];
    }
}
