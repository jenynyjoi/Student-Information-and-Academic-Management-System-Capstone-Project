<?php

namespace App\Support;

use App\Models\AccountingCharge;
use App\Models\AccountingChargePayment;
use App\Models\AdmissionPayment;
use App\Models\CashierDrawerSession;
use App\Models\StudentPayment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The cashier's daily collection: open, take money, count, close, submit.
 *
 * Knows the arithmetic and none of the money — the same split every other
 * Support class in this codebase follows. What a drawer opens with and how far
 * a count may drift before it needs explaining are both `mmsc.accounting.drawer`.
 *
 * **NOTHING HERE CAN REFUSE A PAYMENT.** A closed drawer, an unopened drawer, a
 * drawer belonging to another cashier — none of them stop a parent at the window
 * paying their child's fees. Reconciliation is a control over the day's cash,
 * and a school that turned it into a gate on collection would be sending
 * families home over its own bookkeeping.
 *
 * EXPECTED CASH COUNTS CASH ONLY. A GCash or bank-transfer receipt is real money
 * the school received and no money in the till; folding it into the expected
 * figure would report a shortage every day the school took a transfer, and
 * cashiers would learn to ignore the variance — which is the one number the
 * whole exercise exists to surface.
 */
final class CashierDrawer
{
    /**
     * The cashier's drawer for a given day, or null if they never opened one.
     *
     * Deliberately not `firstOrCreate` — an unopened drawer is a real and
     * ordinary state (a cashier who took no money, or has not started yet), and
     * materialising an empty session on read would put a phantom drawer in the
     * supervisor's list for every day nobody worked.
     */
    public static function sessionFor(User $cashier, ?CarbonInterface $date = null): ?CashierDrawerSession
    {
        $date ??= now();

        return CashierDrawerSession::query()
            ->where('user_id', $cashier->id)
            ->whereDate('business_date', $date->toDateString())
            ->latest('id')
            ->first();
    }

    /** The cashier's currently open drawer, if any. */
    public static function openSessionFor(User $cashier): ?CashierDrawerSession
    {
        return CashierDrawerSession::query()
            ->where('user_id', $cashier->id)
            ->where('status', CashierDrawerSession::OPEN)
            ->latest('id')
            ->first();
    }

    /**
     * Everything the Daily Collection screen shows.
     *
     * @return array<string, mixed>
     */
    public static function payload(User $cashier, ?string $date = null): array
    {
        $businessDate = $date ? Carbon::parse($date) : now();

        $session = self::sessionFor($cashier, $businessDate);
        $session?->loadMissing(['payments.receivedBy', 'payments.student', 'cashier', 'reviewedBy']);

        return [
            'business_date' => $businessDate->toDateString(),
            'business_date_label' => $businessDate->format('l, F j, Y'),
            'default_float' => (int) config('mmsc.accounting.drawer.default_opening_float', 0),
            'variance_tolerance' => (int) config('mmsc.accounting.drawer.variance_tolerance', 0),

            'session' => $session === null ? null : self::session($session),

            // Every receipt taken on the day by anybody, whether or not it was
            // bound to a session. A payment recorded with no drawer open still
            // happened, and a day's collection report that silently omitted it
            // would be the one report nobody could reconcile against the bank.
            'transactions' => self::transactionsFor($businessDate),
            'totals' => self::totalsFor($businessDate),
        ];
    }

    /** @return array<string, mixed> */
    public static function session(CashierDrawerSession $session): array
    {
        $color = $session->statusColor();
        $variance = $session->variance();

        return [
            'id' => $session->id,
            'cashier' => $session->cashier?->name,
            'business_date' => $session->business_date?->toDateString(),

            'status' => $session->status,
            'status_label' => $session->statusLabel(),
            'status_bg' => $color['bg'],
            'status_fg' => $color['fg'],
            'is_open' => $session->isOpen(),

            'opening_float' => $session->opening_float,
            'opening_float_label' => AdmissionPaymentPresenter::peso($session->opening_float),
            'opened_at' => $session->opened_at?->format('g:i A'),

            'collected' => $session->collected(),
            'collected_label' => AdmissionPaymentPresenter::peso($session->collected()),
            'expected_cash' => $session->expectedCash(),
            'expected_cash_label' => AdmissionPaymentPresenter::peso($session->expectedCash()),

            'counted_cash' => $session->counted_cash,
            'counted_cash_label' => $session->counted_cash === null
                ? null
                : AdmissionPaymentPresenter::peso($session->counted_cash),

            'variance' => $variance,
            'variance_label' => $variance === null
                ? null
                : ($variance > 0 ? '+' : ($variance < 0 ? '−' : '')).AdmissionPaymentPresenter::peso(abs($variance)),
            'variance_kind' => match (true) {
                $variance === null => null,
                $variance > 0 => 'overage',
                $variance < 0 => 'shortage',
                default => 'balanced',
            },
            'variance_needs_explanation' => $session->varianceNeedsExplanation(),

            'closed_at' => $session->closed_at?->format('g:i A'),
            'closing_notes' => $session->closing_notes,
            'submitted_at' => $session->submitted_at?->format('M d, Y g:i A'),
            'reviewed_by' => $session->reviewedBy?->name,
            'reviewed_at' => $session->reviewed_at?->format('M d, Y g:i A'),
            'review_notes' => $session->review_notes,

            'receipt_count' => $session->livePayments()->count(),
        ];
    }

    /**
     * Every receipt issued on a date, from all three books — assessment
     * receipts, admission receipts and non-tuition charge receipts.
     *
     * Three sources rather than one because three tables legitimately own them,
     * and a collection report that showed only one of the three would be
     * telling the school it collected less than it did.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function transactionsFor(CarbonInterface $date): array
    {
        $day = $date->toDateString();

        $assessment = StudentPayment::query()
            ->with(['student', 'receivedBy', 'allocations.item'])
            ->whereDate('paid_at', $day)
            ->get()
            ->map(fn (StudentPayment $p) => [
                'book' => 'assessment',
                'or_number' => $p->or_number,
                'payer' => $p->student?->fullName(),
                'student_no' => $p->student?->student_no,
                'particular' => $p->allocations->map(fn ($a) => $a->item?->label)->filter()->implode(', ')
                    ?: 'School fees',
                'method' => $p->method,
                'method_label' => $p->methodLabel(),
                'amount' => $p->amount,
                'amount_label' => AdmissionPaymentPresenter::peso($p->amount),
                'received_by' => $p->receivedBy?->name,
                'paid_at' => $p->paid_at?->format('g:i A'),
                'paid_at_sort' => $p->paid_at?->timestamp ?? 0,
                'voided' => $p->isVoided(),
            ]);

        $charges = AccountingChargePayment::query()
            ->with(['charge.student', 'receivedBy'])
            ->whereDate('paid_at', $day)
            ->get()
            ->map(fn (AccountingChargePayment $p) => [
                'book' => 'charge',
                'or_number' => $p->or_number,
                'payer' => $p->charge?->student?->fullName(),
                'student_no' => $p->charge?->student?->student_no,
                'particular' => $p->charge?->description ?? 'Other charge',
                'method' => $p->method,
                'method_label' => AccountingCharge::methods()[$p->method] ?? $p->method,
                'amount' => $p->amount,
                'amount_label' => AdmissionPaymentPresenter::peso($p->amount),
                'received_by' => $p->receivedBy?->name,
                'paid_at' => $p->paid_at?->format('g:i A'),
                'paid_at_sort' => $p->paid_at?->timestamp ?? 0,
                'voided' => $p->isVoided(),
            ]);

        // `recordedBy`, not `receivedBy` — the admission book named its column
        // before this one existed, and the two are the same fact.
        $admission = AdmissionPayment::query()
            ->with(['application', 'recordedBy'])
            ->whereDate('paid_at', $day)
            ->get()
            ->map(fn ($p) => [
                'book' => 'admission',
                'or_number' => $p->or_number,
                'payer' => trim(($p->application?->first_name ?? '').' '.($p->application?->last_name ?? '')) ?: null,
                'student_no' => $p->application?->reference_code,
                'particular' => 'Admission / enrollment payment',
                'method' => $p->method,
                'method_label' => AdmissionPayment::METHODS[$p->method] ?? $p->method,
                'amount' => $p->amount,
                'amount_label' => AdmissionPaymentPresenter::peso($p->amount),
                'received_by' => $p->recordedBy?->name,
                'paid_at' => $p->paid_at?->format('g:i A'),
                'paid_at_sort' => $p->paid_at?->timestamp ?? 0,
                'voided' => $p->voided_at !== null,
            ]);

        return $assessment
            ->concat($charges)
            ->concat($admission)
            ->sortByDesc('paid_at_sort')
            ->values()
            ->all();
    }

    /**
     * The day's totals, split by payment method — which is what a
     * reconciliation is actually done against.
     *
     * @return array<string, mixed>
     */
    public static function totalsFor(CarbonInterface $date): array
    {
        $rows = collect(self::transactionsFor($date))->where('voided', false);

        $byMethod = collect(AccountingCharge::methods())
            ->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'amount' => (int) $rows->where('method', $key)->sum('amount'),
                'amount_label' => AdmissionPaymentPresenter::peso((int) $rows->where('method', $key)->sum('amount')),
                'count' => $rows->where('method', $key)->count(),
            ])
            ->values()
            ->all();

        $total = (int) $rows->sum('amount');
        $cash = (int) $rows->where('method', 'cash')->sum('amount');

        return [
            'count' => $rows->count(),
            'total' => $total,
            'total_label' => AdmissionPaymentPresenter::peso($total),
            'cash' => $cash,
            'cash_label' => AdmissionPaymentPresenter::peso($cash),
            'non_cash' => $total - $cash,
            'non_cash_label' => AdmissionPaymentPresenter::peso($total - $cash),
            'by_method' => $byMethod,
        ];
    }
}
