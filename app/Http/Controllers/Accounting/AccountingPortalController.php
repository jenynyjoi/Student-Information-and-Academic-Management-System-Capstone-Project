<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AdmissionPayment;
use App\Support\AdmissionPaymentPresenter;
use App\Support\CanteenPortalPresenter;
use App\Support\ChargeLedgerPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/**
 * The Accounting Portal.
 *
 * Two screens read real data: **Admission Payments** (the Cashier's admission
 * window) and **Other Charges** — the non-tuition ledger other offices post
 * assessments into, which today means the Library's lost and damaged materials.
 *
 * The rest — student tuition ledgers, the daily collection drawer, vouchers,
 * financial clearance and document fees — still depend on a full
 * enrolled-student ledger that does not exist yet, and remain the static
 * mockups they were. `accounting_charges` is the first real piece of it.
 */
class AccountingPortalController extends Controller
{
    public function index(): View
    {
        $applications = AdmissionApplication::query()
            ->with(['assessment', 'payments'])
            ->whereIn('review_status', [
                AdmissionApplication::REVIEW_AWAITING_PAYMENT,
                AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            ])
            ->orderBy('onsite_verified_at')
            ->get();

        $rows = $applications->map(fn (AdmissionApplication $a) => AdmissionPaymentPresenter::application($a));

        return view('portal.accounting', [
            'admissionRowsRaw' => $rows->all(),
            'admissionStatsRaw' => $this->stats($rows),
            'paymentMethodsRaw' => AdmissionPayment::METHODS,
            'chargeLedgerRaw' => ChargeLedgerPresenter::payload(
                (string) config('mmsc.academic_year', '2026-2027')
            ),

            // Canteen corrections and waivers waiting on a decision. Only the
            // pending ones — this is a work queue, and a decided request
            // belongs in the Canteen's own history rather than here.
            'canteenRequestsRaw' => CanteenPortalPresenter::payload(
                (string) config('mmsc.academic_year', '2026-2027')
            )['requests'],
        ]);
    }

    /**
     * The three cards above the queue. Deliberately counts of *money at the
     * window today*, not lifetime totals — this screen is a work queue.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<int, array<string, string>>
     */
    private function stats(Collection $rows): array
    {
        $awaiting = $rows->where('review_status', AdmissionApplication::REVIEW_AWAITING_PAYMENT);

        $expected = $awaiting->sum(fn (array $r) => $r['assessment']['shortfall'] ?? 0);
        $unassessed = $awaiting->whereNull('assessment')->count();
        $collected = $rows->sum('total_paid');

        return [
            [
                'label' => 'Awaiting payment',
                'value' => (string) $awaiting->count(),
                'sub' => $unassessed ? $unassessed.' still to be assessed' : 'All assessed',
            ],
            [
                'label' => 'Expected at the window',
                'value' => AdmissionPaymentPresenter::peso((int) $expected),
                'sub' => 'Outstanding enrollment payments',
            ],
            [
                'label' => 'Collected this intake',
                'value' => AdmissionPaymentPresenter::peso((int) $collected),
                'sub' => $rows->where('cleared', true)->count().' cleared to the Registrar',
            ],
        ];
    }
}
