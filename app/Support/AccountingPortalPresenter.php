<?php

namespace App\Support;

use App\Models\AccountingCharge;
use App\Models\Student;
use App\Models\StudentAssessment;
use App\Models\StudentAssessmentItem;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The Accounting Portal's own screens: Dashboard, Student Ledgers, Record
 * Payment and Financial Clearance.
 *
 * Deliberately one payload for all four, out of one roster query, for the reason
 * {@see SchoolHeadPortalPresenter} does the same: the dashboard's "Pending
 * Clearance" tile and the clearance screen behind it must be reading the same
 * rows, or a Cashier is told there are nine to chase and finds eleven. Making
 * that structural rather than remembered is cheaper than the bug.
 *
 * ADMISSION PAYMENTS AND OTHER CHARGES ARE NOT IN HERE. They already have real
 * presenters ({@see AdmissionPaymentPresenter}, {@see ChargeLedgerPresenter})
 * that predate this, and they answer different questions — an applicant's
 * enrollment payment and an office's non-tuition assessment are not the same
 * thing as an enrolled learner's annual bill. The controller composes all three.
 */
final class AccountingPortalPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(string $academicYear, ?User $cashier = null): array
    {
        $students = Student::query()
            ->with([
                'section',
                'clearances.updatedBy',
                'assessments.items.allocations.payment',
                'accountingCharges.payments',
                'studentPayments.allocations.item',
                'studentPayments.receivedBy',
            ])
            ->where('academic_year', $academicYear)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $learners = $students->map(fn (Student $s) => self::learner($s))->values()->all();

        return [
            'academic_year' => $academicYear,
            'learners' => $learners,
            'stats' => self::stats($learners),
            'receivables' => self::receivables($learners),

            'grades' => self::grades($students),
            'sections' => self::sections($students),

            'categories' => StudentAssessmentItem::categoryOptions(),
            'plans' => StudentAssessment::planOptions(),
            'methods' => AccountingCharge::methods(),
            'override_reasons' => array_values(
                (array) config('mmsc.accounting.clearance.override_reasons', [])
            ),
            'require_zero_balance' => (bool) config('mmsc.accounting.clearance.require_zero_balance', true),

            'drawer' => $cashier === null ? null : CashierDrawer::payload($cashier),
        ];
    }

    /**
     * One learner's row — ledger totals, assessment state and clearance, all
     * from one place so no two screens can differ about them.
     *
     * @return array<string, mixed>
     */
    public static function learner(Student $s): array
    {
        $ledger = StudentLedger::for($s);
        $clearance = AccountingClearance::state($s);
        $assessment = $ledger['assessment'];

        return [
            'id' => $s->id,
            'student_no' => $s->student_no,
            'name' => $s->fullName(),
            'level_label' => $s->levelLabel(),
            'grade_level' => $s->grade_level,
            'section' => $s->section?->displayName(),
            'enrollment_status' => $s->statusLabel(),
            'has_left' => $s->hasLeft(),

            /*
             * The three-way financial state, which is the whole point of the
             * batch-import connection: a learner with no assessment is not
             * "₱0 owed", they are *not yet assessed*, and the two must never
             * render alike. An import creates the first; only the Cashier
             * creates the second.
             */
            'financial_state' => match (true) {
                $assessment === null => 'not_assessed',
                $assessment['is_draft'] => 'draft',
                default => 'assessed',
            },
            'financial_state_label' => match (true) {
                $assessment === null => 'Not Yet Assessed',
                $assessment['is_draft'] => 'Assessment Draft',
                default => 'Assessed',
            },
            'financial_state_bg' => match (true) {
                $assessment === null => '#f1f5f9',
                $assessment['is_draft'] => '#fef3c7',
                default => '#dbeafe',
            },
            'financial_state_fg' => match (true) {
                $assessment === null => '#475569',
                $assessment['is_draft'] => '#a16207',
                default => '#1d4ed8',
            },

            'assessment' => $assessment,
            'lines' => $ledger['lines'],
            'totals' => $ledger['totals'],
            'payments' => $ledger['payments'],

            'clearance' => $clearance,

            // Whether the Cashier may still assess this learner. A finalized
            // assessment is re-openable only by voiding it, which is a
            // deliberate, audited act rather than an edit.
            'can_assess' => $assessment === null || $assessment['is_draft'],
            'plan_configured' => StudentAssessor::isConfigured($s->grade_level),
            'proposal_total' => AdmissionPaymentPresenter::peso(
                StudentAssessor::totalOf(StudentAssessor::propose($s))
            ),
        ];
    }

    /* ------------------------------------------------------------------
     | Dashboard
     |------------------------------------------------------------------ */

    /**
     * The dashboard tiles.
     *
     * "Financially Cleared" counts learners Accounting has actually signed off
     * — never "active learners with no balance". The mockup's version implied
     * that everybody without a debt had been cleared by somebody, which is the
     * same silence-is-consent mistake `student_clearances` exists to avoid, and
     * it is the correction the whole clearance rewrite turns on.
     *
     * @param  array<int, array<string, mixed>>  $learners
     * @return array<string, mixed>
     */
    private static function stats(array $learners): array
    {
        $rows = collect($learners);
        $active = $rows->where('has_left', false);

        $cleared = $rows->filter(
            fn (array $l) => $l['clearance']['state'] === AccountingClearance::STATE_CLEARED
        );
        $balanceDue = $rows->filter(
            fn (array $l) => $l['clearance']['state'] === AccountingClearance::STATE_BALANCE_DUE
        );
        $hold = $rows->filter(
            fn (array $l) => $l['clearance']['state'] === AccountingClearance::STATE_ACCOUNTING_HOLD
        );
        $pending = $rows->filter(
            fn (array $l) => $l['clearance']['state'] === AccountingClearance::STATE_PENDING_REVIEW
        );

        $outstanding = (int) $rows->sum(fn (array $l) => $l['totals']['balance']);
        $notAssessed = $active->where('financial_state', 'not_assessed');

        $today = CashierDrawer::totalsFor(now());

        return [
            'collected_today' => $today['total'],
            'collected_today_label' => $today['total_label'],
            'transactions_today' => $today['count'],

            'outstanding' => $outstanding,
            'outstanding_label' => AdmissionPaymentPresenter::peso($outstanding),
            'with_balance' => $rows->filter(fn (array $l) => $l['totals']['balance'] > 0)->count(),

            'cleared' => $cleared->count(),
            'balance_due' => $balanceDue->count(),
            'hold' => $hold->count(),
            'pending_review' => $pending->count(),
            'total_learners' => $rows->count(),

            // Newly imported / newly enrolled learners the Cashier has not
            // drawn a bill for yet. This is the batch-import connection made
            // visible: the queue, not an automatic SOA.
            'awaiting_assessment' => $notAssessed->count(),
            'awaiting_assessment_names' => $notAssessed
                ->take(6)
                ->map(fn (array $l) => [
                    'id' => $l['id'],
                    'name' => $l['name'],
                    'level_label' => $l['level_label'],
                    'enrollment_status' => $l['enrollment_status'],
                ])
                ->values()
                ->all(),

            /*
             * Named "Financial Clearance Completion", never "Clearance
             * Completion" — Accounting is one of seven offices and does not
             * decide whether a learner is cleared by the school.
             */
            'completion_percent' => $rows->count() === 0
                ? 0
                : (int) round(($cleared->count() / $rows->count()) * 100),
        ];
    }

    /**
     * Largest outstanding balances — the collection work queue, biggest first.
     *
     * @param  array<int, array<string, mixed>>  $learners
     * @return array<int, array<string, mixed>>
     */
    private static function receivables(array $learners): array
    {
        return collect($learners)
            ->filter(fn (array $l) => $l['totals']['balance'] > 0)
            ->sortByDesc(fn (array $l) => $l['totals']['balance'])
            ->take(10)
            ->map(fn (array $l) => [
                'id' => $l['id'],
                'name' => $l['name'],
                'level_label' => $l['level_label'],
                'balance' => $l['totals']['balance'],
                'balance_label' => $l['totals']['balance_label'],
                // Which half of the ledger the money is in, so a Cashier can
                // see at a glance that this is a library charge rather than
                // unpaid tuition.
                'assessment_balance' => $l['totals']['assessment_balance'],
                'charge_balance' => $l['totals']['charge_balance'],
                'clearance_label' => $l['clearance']['label'],
                'clearance_bg' => $l['clearance']['bg'],
                'clearance_fg' => $l['clearance']['fg'],
            ])
            ->values()
            ->all();
    }

    /* ------------------------------------------------------------------ */

    /**
     * @param  Collection<int, Student>  $students
     * @return array<int, string>
     */
    private static function grades(Collection $students): array
    {
        return collect(['All grade levels'])
            ->merge(
                $students->pluck('grade_level')->filter()->unique()
                    ->sortBy(fn (string $l) => (int) filter_var($l, FILTER_SANITIZE_NUMBER_INT))
            )
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<int, string>
     */
    private static function sections(Collection $students): array
    {
        return collect(['All sections'])
            ->merge($students->map(fn (Student $s) => $s->section?->displayName())->filter()->unique()->sort())
            ->values()
            ->all();
    }
}
