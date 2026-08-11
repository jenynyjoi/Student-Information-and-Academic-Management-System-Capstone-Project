<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AdmissionPayment;
use App\Support\AdmissionPaymentPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/**
 * The Accounting Portal.
 *
 * Only the Admission Payments screen reads real data — student ledgers,
 * the daily collection drawer, vouchers, financial clearance and document
 * fees all still depend on an enrolled-student ledger that doesn't exist yet,
 * and remain the static mockups they were.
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
