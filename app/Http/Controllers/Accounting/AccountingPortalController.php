<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AdmissionPayment;
use App\Support\AccountingPortalPresenter;
use App\Support\AdmissionPaymentPresenter;
use App\Support\CanteenPortalPresenter;
use App\Support\ChargeLedgerPresenter;
use App\Support\DocumentOfficeInbox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The Accounting Portal — every screen now backed by real data.
 *
 * Three presenters compose it, deliberately kept apart because they answer
 * three different questions about money:
 *
 *   {@see AdmissionPaymentPresenter}  an *applicant's* enrollment payment, which
 *                                     gates `payment_cleared` on an application
 *                                     and has no `students` row behind it.
 *   {@see ChargeLedgerPresenter}      non-tuition charges another office raised,
 *                                     ordered by money rather than by learner.
 *   {@see AccountingPortalPresenter}  an *enrolled learner's* annual bill,
 *                                     receipts, balance and financial clearance
 *                                     — plus the cashier's drawer.
 *
 * The third is the piece that did not exist. Until it did, "student ledgers",
 * "record payment", "daily collection" and "financial clearance" were the
 * original static mockups, and `Student::financialClearanceStatus()` read a
 * `student_clearances` row that no code anywhere wrote.
 *
 * **BATCH IMPORT IS CONNECTED TO THIS SCREEN AND WRITES NOTHING TO IT.** An
 * imported learner appears in the assessment queue as *Not Yet Assessed*
 * because they exist for the school year, not because anything created a
 * financial record on their behalf. There is no automatic SOA: an SF1 register
 * carries no financial assessment, and a bill generated from a class list is a
 * figure nobody at the school agreed.
 */
class AccountingPortalController extends Controller
{
    public function index(Request $request): View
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
        $year = (string) config('mmsc.academic_year', '2026-2027');

        return view('portal.accounting', [
            'admissionRowsRaw' => $rows->all(),
            'admissionStatsRaw' => $this->stats($rows),
            'paymentMethodsRaw' => AdmissionPayment::METHODS,
            'chargeLedgerRaw' => ChargeLedgerPresenter::payload($year),

            // Canteen corrections and waivers waiting on a decision. Only the
            // pending ones — this is a work queue, and a decided request
            // belongs in the Canteen's own history rather than here.
            'canteenRequestsRaw' => CanteenPortalPresenter::payload($year)['requests'],

            // Dashboard, Student Ledgers, Record Payment, Financial Clearance
            // and the drawer — one payload out of one roster query, so no two
            // of those screens can disagree about a learner's balance.
            'accountingRaw' => AccountingPortalPresenter::payload($year, $request->user()),
            'documentRequestSummary' => DocumentOfficeInbox::badgeSummary('accounting', $request->user()),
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
