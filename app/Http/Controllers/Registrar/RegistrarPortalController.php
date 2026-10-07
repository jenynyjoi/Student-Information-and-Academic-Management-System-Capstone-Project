<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Support\AdmissionReviewPresenter;
use App\Support\DocumentRequestPresenter;
use App\Support\EnrollmentStatusPresenter;
use App\Support\LearnerImportPresenter;
use App\Support\OnsiteScheduler;
use App\Support\RecordTransferPresenter;
use App\Support\RegistrarClearancePresenter;
use App\Support\SectioningPresenter;
use App\Support\SettingsPresenter;
use App\Support\StudentRecordsPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/**
 * The Registrar Portal's real data.
 *
 * Wired to real data: the dashboard's statistic cards, review queue, "Needs
 * Attention" list and status overview, the whole Admission Review screen,
 * Sectioning, Enrollment Status, Student Records, the correction and transfer
 * queues, all three Document Request workflows, and the report cards Class
 * Advisers submit for approval.
 *
 * **ONLY THE DASHBOARD IS SEEDED INTO THE PAGE; EVERY OTHER TAB IS FETCHED
 * WHEN IT IS FIRST OPENED.** This is the one thing to understand before adding
 * anything to `index()`.
 *
 * The database is remote, and the cost of a page is almost entirely the number
 * of round trips it makes: roughly 870ms to open the connection, then ~270ms
 * for each query regardless of how little it returns. Seeding all eleven
 * payloads was 47 queries — around thirty seconds before the Registrar saw
 * anything — to render one tab out of ten. Six of them are now `blank()`
 * skeletons at page load and are filled by {@see RegistrarSyncController} on
 * first open, which is the same treatment Year-End & Rollover already had.
 *
 * So: a payload belongs in `index()` only if the **Dashboard** renders it. If
 * a tab needs it, give that tab a `blank()` skeleton of the identical shape
 * (an absent key is a runtime error in Alpine, an empty one is an empty
 * screen), a sync endpoint, and an entry in the view's `tabSources` map.
 */
class RegistrarPortalController extends Controller
{
    public function index(): View
    {
        $year = config('mmsc.academic_year', '2026-2027');

        /*
         * The admission queue and everything computed from it — the five
         * statistic cards, the review list, "Needs Attention" and the filter
         * chips. This is the Registrar's first useful view, so it is the one
         * thing worth waiting for.
         */
        return view('portal.registrar', array_merge(self::queuePayload(), [
            'genderByLevelRaw' => StudentRecordsPresenter::genderDistribution($year),

            /* -------- The Dashboard's second wave --------
             *
             * Fetched by the page as soon as it has painted, not before it.
             * These three fill the two status donuts, the Data Correction
             * Queue and Promotion & SF9 Review — cards below the fold that
             * cost ten round trips between them. Seeding them meant the
             * Registrar waited on data they had not scrolled to yet.
             *
             * Student Records is among them rather than in its own tab's
             * lazy set because the Dashboard's donuts read exactly that
             * dataset, which is what stops the two screens disagreeing.
             */
            'recordsRaw' => StudentRecordsPresenter::blank(),
            'correctionsRaw' => ['rows' => [], 'count' => 0],
            'reportCardsRaw' => ReportCardReviewController::blankPayload(),

            /* -------- Fetched on first open. See the class note above. -------- */

            'sectioningRaw' => SectioningPresenter::blank($year),
            'transfersRaw' => ['rows' => [], 'count' => 0],
            'enrollmentRaw' => EnrollmentStatusPresenter::blank(),

            // The three document workflows. Learner Requests comes from the
            // family portals; the other two are school-to-school, named from
            // MMSC's own position (Outbound = we are the ones asking).
            'docRequestsRaw' => DocumentRequestPresenter::blank(),
            'recordTransfersRaw' => RecordTransferPresenter::blank(),

            // The seven-office clearance, consolidated. Monitoring only — the
            // Registrar signs its own row like any other office and reads the
            // rest; nothing on that screen can move another department.
            'clearanceRaw' => RegistrarClearancePresenter::blank($year),

            // The batch-import wizard's chrome, minus its section list and
            // recent-batch log. The modal is one most page loads never open.
            'importOptionsRaw' => LearnerImportPresenter::blank($year),

            // School-wide rules. Fetched on first open like any other tab —
            // Settings is somewhere a Registrar goes deliberately, not the
            // screen they land on.
            'settingsRaw' => SettingsPresenter::blank(),
        ]));
    }

    /**
     * The Admission Review queue and everything computed from it — the five
     * statistic cards, "Needs Attention", the status donut and the filter
     * chips. Pulled out of {@see index()} so `RegistrarSyncController` can
     * serve the identical payload on a background refetch without the two
     * ever drifting apart.
     *
     * @return array<string, mixed>
     */
    public static function queuePayload(): array
    {
        // `student` is loaded for `AdmissionEnroller::accountTypesFor()`, which
        // asks whether the family declined the parent portal. Left lazy it is
        // one keyed query per enrolled application — four round trips on this
        // queue, and one per row as the school's intake grows.
        $applications = AdmissionApplication::query()
            ->with(['documents', 'student'])
            ->whereNotNull('submitted_at')
            ->where(fn ($q) => $q->whereNull('source')->orWhere('source', '!=', 'balik_aral'))
            ->orderByDesc('submitted_at')
            ->get();

        // Computed once per page load, not per row — OnsiteScheduler runs
        // several count queries to find the earliest open day, and doing
        // that for every application in the queue would be an N+1. Every
        // row shares the same recommendation; AdmissionReviewPresenter only
        // attaches it to rows actually eligible for scheduling.
        $onsiteRecommendation = OnsiteScheduler::recommendation();

        $rows = $applications->map(fn (AdmissionApplication $a) => AdmissionReviewPresenter::application($a, $onsiteRecommendation));

        return [
            'applicationsRaw' => $rows->all(),
            'statsRaw' => self::stats($applications, $rows),
            'alertsRaw' => self::alerts($applications),
            'statusOverviewRaw' => self::statusOverview($rows),
            'queueFiltersRaw' => self::queueFilters($rows),
            'gradeFiltersRaw' => self::gradeFilters($rows),
        ];
    }

    /**
     * The five statistic cards. Counts come from the review pipeline, so a card
     * and the queue behind it can never disagree.
     *
     * @param  Collection<int, AdmissionApplication>  $applications
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private static function stats(Collection $applications, Collection $rows): array
    {
        $byStatus = fn (string $status) => $rows->where('review_status', $status)->count();

        $pending = $byStatus(AdmissionApplication::REVIEW_PENDING);
        $stale = $rows->where('review_status', AdmissionApplication::REVIEW_PENDING)
            ->where('age_days', '>=', 7)->count();

        $enrolled = $byStatus(AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED);
        $temporary = $byStatus(AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED);
        $resubmission = $byStatus(AdmissionApplication::REVIEW_FOR_RESUBMISSION);
        $awaitingOnsite = $byStatus(AdmissionApplication::REVIEW_AWAITING_ONSITE);

        $overdueDeferrals = $applications->sum(
            fn (AdmissionApplication $a) => $a->outstandingToFollow()
                ->filter(fn (AdmissionDocument $doc) => $doc->isOverdue())->count()
        );

        return [
            [
                'icon' => 'solar:users-group-rounded-bold', 'tileBg' => '#eef2ff', 'tileFg' => '#6366f1',
                'value' => $enrolled + $temporary, 'label' => 'Total Enrolled', 'sub' => 'Officially and temporarily enrolled',
                'delta' => $temporary.' still temporary', 'deltaColor' => $temporary ? '#f29c35' : '#22c55e',
                'deltaIcon' => $temporary ? 'solar:lock-keyhole-minimalistic-linear' : 'solar:check-circle-linear',
            ],
            [
                'icon' => 'solar:document-add-linear', 'tileBg' => '#eff6ff', 'tileFg' => '#3b82f6',
                'value' => $pending, 'label' => 'Pending Review', 'sub' => 'Awaiting registrar action',
                'delta' => $stale ? $stale.' waiting over 7 days' : 'Nothing overdue', 'deltaColor' => $stale ? '#ef4444' : '#22c55e',
                'deltaIcon' => $stale ? 'solar:danger-triangle-bold' : 'solar:check-circle-linear',
            ],
            [
                'icon' => 'solar:refresh-linear', 'tileBg' => '#fefce8', 'tileFg' => '#eab308',
                'value' => $resubmission, 'label' => 'For Resubmission', 'sub' => 'Flagged documents',
                'delta' => $resubmission ? 'Applicants notified by email' : 'No flagged documents',
                'deltaColor' => '#94a3b8', 'deltaIcon' => 'solar:letter-bold',
            ],
            [
                'icon' => 'solar:documents-linear', 'tileBg' => '#f0fdf4', 'tileFg' => '#22c55e',
                'value' => $awaitingOnsite, 'label' => 'Hard Copy Pending', 'sub' => 'Approved, awaiting onsite',
                'delta' => $byStatus(AdmissionApplication::REVIEW_AWAITING_PAYMENT).' now at the cashier',
                'deltaColor' => '#22c55e', 'deltaIcon' => 'solar:arrow-right-linear',
            ],
            [
                'icon' => 'solar:lock-keyhole-minimalistic-linear', 'tileBg' => '#faf5ff', 'tileFg' => '#a855f7',
                'value' => $temporary, 'label' => 'Temporarily Enrolled', 'sub' => 'Outstanding document on file',
                'delta' => $overdueDeferrals ? $overdueDeferrals.' past deadline' : 'All within deadline',
                'deltaColor' => $overdueDeferrals ? '#ef4444' : '#22c55e',
                'deltaIcon' => $overdueDeferrals ? 'solar:calendar-bold' : 'solar:check-circle-linear',
            ],
        ];
    }

    /**
     * "Needs Attention" — only rows with a real count are shown, so an empty
     * desk reads as empty rather than as five zeroes.
     *
     * @param  Collection<int, AdmissionApplication>  $applications
     * @return array<int, array<string, mixed>>
     */
    private static function alerts(Collection $applications): array
    {
        $stale = $applications->filter(
            fn (AdmissionApplication $a) => $a->review_status === AdmissionApplication::REVIEW_PENDING
                && $a->submitted_at?->diffInDays(now()) >= 7
        )->count();

        $flagged = $applications->where('review_status', AdmissionApplication::REVIEW_FOR_RESUBMISSION)->count();

        $pendingToFollow = $applications->filter(
            fn (AdmissionApplication $a) => $a->hasPendingToFollow()
        )->count();

        $affidavits = $applications->sum(
            fn (AdmissionApplication $a) => $a->documents
                ->where('affidavit_status', AdmissionDocument::AFFIDAVIT_SUBMITTED)->count()
        );

        $overdue = $applications->sum(
            fn (AdmissionApplication $a) => $a->outstandingToFollow()
                ->filter(fn (AdmissionDocument $doc) => $doc->isOverdue())->count()
        );

        $expiring = $applications->filter(
            fn (AdmissionApplication $a) => in_array($a->review_status, AdmissionApplication::EXPIRABLE_REVIEW_STATUSES, true)
                && $a->expires_at !== null
                && $a->expires_at->isFuture()
                && now()->diffInDays($a->expires_at) <= 7
        )->count();

        return collect([
            ['icon' => 'solar:clock-circle-linear', 'text' => 'Applications pending over 7 days', 'count' => $stale, 'filter' => 'Pending Review', 'bg' => '#fef2f2', 'border' => '#fecaca', 'fg' => '#dc2626'],
            ['icon' => 'solar:danger-triangle-bold', 'text' => 'Flagged scans awaiting resubmission', 'count' => $flagged, 'filter' => 'For Resubmission', 'bg' => '#fffbeb', 'border' => '#fde68a', 'fg' => '#d97706'],
            ['icon' => 'solar:hourglass-line-bold', 'text' => '"To Follow" requests to decide', 'count' => $pendingToFollow, 'filter' => 'All', 'bg' => '#fff7ed', 'border' => '#fed7aa', 'fg' => '#c2410c'],
            ['icon' => 'solar:document-text-bold', 'text' => 'Affidavits waiting for review', 'count' => $affidavits, 'filter' => 'All', 'bg' => '#eff6ff', 'border' => '#bfdbfe', 'fg' => '#2563eb'],
            ['icon' => 'solar:calendar-bold', 'text' => 'Outstanding documents past deadline', 'count' => $overdue, 'filter' => 'Temporarily Enrolled', 'bg' => '#fef2f2', 'border' => '#fecaca', 'fg' => '#dc2626'],
            ['icon' => 'solar:bell-bing-linear', 'text' => 'Applications expiring within 7 days', 'count' => $expiring, 'filter' => 'All', 'bg' => '#faf5ff', 'border' => '#e9d5ff', 'fg' => '#9333ea'],
        ])->filter(fn (array $row) => $row['count'] > 0)->values()->all();
    }

    /**
     * The donut. Slice percentages are pre-computed here because the chart is a
     * CSS conic-gradient — it needs cumulative stops, not raw counts.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private static function statusOverview(Collection $rows): array
    {
        $palette = [
            AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED => '#22c55e',
            AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED => '#f29c35',
            AdmissionApplication::REVIEW_PENDING => '#3b82f6',
            AdmissionApplication::REVIEW_FOR_RESUBMISSION => '#a855f7',
            AdmissionApplication::REVIEW_AWAITING_ONSITE => '#6366f1',
            AdmissionApplication::REVIEW_AWAITING_PAYMENT => '#eab308',
            AdmissionApplication::REVIEW_REJECTED => '#dc2626',
            AdmissionApplication::REVIEW_EXPIRED => '#94a3b8',
        ];

        $total = $rows->count();
        $cursor = 0.0;
        $slices = [];
        $stops = [];

        foreach ($palette as $status => $color) {
            $count = $rows->where('review_status', $status)->count();

            if ($count === 0) {
                continue;
            }

            $pct = $total ? round($count / $total * 100, 1) : 0.0;
            $slices[] = [
                'color' => $color,
                'label' => AdmissionApplication::REVIEW_STATUSES[$status],
                'value' => $count,
                'pct' => $pct.'%',
            ];

            $stops[] = "{$color} {$cursor}% ".($cursor + $pct).'%';
            $cursor += $pct;
        }

        return [
            'total' => $total,
            'slices' => $slices,
            // An empty pipeline still needs a ring to draw, hence the grey fallback.
            'gradient' => $stops === [] ? '#e2e8f0 0 100%' : implode(', ', $stops),
        ];
    }

    /**
     * Queue filter chips — every workflow state, each carrying its live count.
     * "Pending Review — Resubmission" is a filter but not a status: it selects
     * pending rows that carry the resubmission flag.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private static function queueFilters(Collection $rows): array
    {
        $filters = [['label' => 'All', 'status' => null, 'resubmission' => null, 'count' => $rows->count()]];

        foreach (AdmissionApplication::REVIEW_STATUSES as $status => $label) {
            $filters[] = [
                'label' => $label,
                'status' => $status,
                'resubmission' => null,
                'count' => $rows->where('review_status', $status)->count(),
            ];

            // Slotted straight after its parent so the pair reads as one idea.
            if ($status === AdmissionApplication::REVIEW_PENDING) {
                $filters[] = [
                    'label' => $label.' — Resubmission',
                    'status' => $status,
                    'resubmission' => true,
                    'count' => $rows->where('review_status', $status)->where('resubmission', true)->count(),
                ];
            }
        }

        return $filters;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<int, string>
     */
    private static function gradeFilters(Collection $rows): array
    {
        return collect(['All grade levels'])
            ->merge($rows->pluck('grade_filter')->unique()->filter()->sort()->values())
            ->values()
            ->all();
    }
}
