<?php

namespace App\Support;

use App\Models\ClearanceEscalation;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\StudentWithdrawal;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The four reports a School Head actually needs, and the data behind them.
 *
 * Four, not fourteen. The original mockup offered a menu of five overlapping
 * exports; the spec cut it to Clearance Summary, Withdrawal / Transfer,
 * Exception / Approval, and Academic Completion. A report list nobody reads is
 * not a feature.
 *
 * **A REPORT WITH NO DATA IS SAID, NOT DRAWN.** Every dataset carries `empty`
 * and an `empty_message` naming what is missing and who would produce it. The
 * school is not running yet — no clearances signed, no withdrawals filed — and
 * an empty PDF with headers and no rows looks like a broken export rather than
 * an honest "there is nothing to report". The endpoint refuses to render one and
 * returns the message instead.
 *
 * Composition only: this class reads what the other offices have already
 * recorded and never derives an academic or financial figure of its own.
 */
final class SchoolHeadReporter
{
    public const CLEARANCE = 'clearance';

    public const WITHDRAWAL = 'withdrawal';

    public const EXCEPTION = 'exception';

    public const ACADEMIC = 'academic';

    /** @return array<int, string> */
    public static function keys(): array
    {
        return array_keys((array) config('mmsc.school_head.reports', []));
    }

    public static function label(string $key): string
    {
        return (string) (config('mmsc.school_head.reports.'.$key.'.label') ?? $key);
    }

    /**
     * Build one report.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public static function build(?User $head, string $key, string $academicYear, array $filters = []): array
    {
        abort_unless($head !== null || $key !== self::EXCEPTION, 404);
        $students = $head === null
            ? Student::query()
                ->with(['section', 'clearances', 'reportCards', 'withdrawals', 'escalations'])
                ->where('academic_year', $academicYear)
                ->orderBy('grade_level')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get()
            : SchoolHeadPortalPresenter::students($head, $academicYear);
        $students = self::filtered($students, $filters);

        $report = match ($key) {
            self::WITHDRAWAL => self::withdrawalReport($students),
            self::EXCEPTION => self::exceptionReport($head, $academicYear, $students),
            self::ACADEMIC => self::academicReport($students),
            default => self::clearanceReport($students),
        };

        return array_merge($report, [
            'key' => $key,
            'title' => self::label($key),
            'note' => (string) config('mmsc.school_head.reports.'.$key.'.note', ''),
            'school' => (string) config('mmsc.school.name', 'My Messiah School of Cavite'),
            'office_label' => 'Office of the School Head',
            'academic_year' => $academicYear,
            'scope_label' => $head === null ? 'Whole school' : SchoolHeadScope::describe($head),
            'prepared_by' => $head?->name ?? '—',
            'prepared_at' => now()->format('F d, Y · g:i A'),
            'filters' => self::describeFilters($filters),
            'registrar_name' => config('mmsc.school.registrar_name'),
            'principal_name' => config('mmsc.school.principal_name'),
        ]);
    }

    /* ------------------------------------------------------------------
     | A. Clearance Summary
     |----------------------------------------------------------------- */

    /**
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    private static function clearanceReport(Collection $students): array
    {
        $current = $students->reject(fn (Student $s) => $s->hasLeft());

        $rows = $current->map(function (Student $student) {
            $state = SchoolHeadClearance::state($student);

            return [
                'name' => $student->fullName(),
                'student_no' => $student->student_no,
                'level' => SchoolHeadPortalPresenter::levelLabel($student),
                'progress' => $state['progress_label'],
                'status' => $state['label'],
                'held_up_at' => $state['held_up_at'],
                'signed_at' => $state['signed_at'],
                'held' => $state['state'] === SchoolHeadClearance::STATE_OFFICES_PENDING,
            ];
        })->values();

        // Which office is holding the most learners — the single most useful
        // line on this report, and the reason a School Head opens it.
        $byOffice = collect(SchoolHeadClearance::precedingOffices())
            ->map(fn (string $label, string $key) => [
                'label' => $label,
                'holding' => $current->filter(
                    fn (Student $s) => $s->clearanceFor($key)?->status !== StudentClearance::CLEARED
                )->count(),
            ])
            ->sortByDesc('holding')
            ->values()
            ->all();

        return [
            'columns' => ['Learner', 'Student No.', 'Grade / Section', 'Offices Cleared', 'Status', 'Held Up At'],
            'rows' => $rows->map(fn (array $r) => [
                $r['name'], $r['student_no'], $r['level'], $r['progress'], $r['status'], $r['held_up_at'],
            ])->all(),

            'summary' => [
                ['label' => 'Total learners', 'value' => (string) $current->count()],
                ['label' => 'Fully cleared', 'value' => (string) $rows->where('status', SchoolHeadClearance::STATE_LABELS[SchoolHeadClearance::STATE_CLEARED])->count()],
                ['label' => 'Awaiting School Head', 'value' => (string) $rows->where('status', SchoolHeadClearance::STATE_LABELS[SchoolHeadClearance::STATE_READY])->count()],
                ['label' => 'Held at an office', 'value' => (string) $rows->where('held', true)->count()],
            ],

            'breakdown' => [
                'title' => 'Learners each office is still holding',
                'rows' => collect($byOffice)->map(fn (array $o) => [$o['label'], (string) $o['holding']])->all(),
                'columns' => ['Office', 'Learners not yet cleared'],
            ],

            'empty' => $current->isEmpty(),
            'empty_message' => 'No learners are enrolled for this school year within your grade-level responsibility, '
                .'so there is no clearance standing to report yet. The Registrar\'s enrollment and sectioning must run first.',
        ];
    }

    /* ------------------------------------------------------------------
     | B. Withdrawal / Transfer
     |----------------------------------------------------------------- */

    /**
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    private static function withdrawalReport(Collection $students): array
    {
        $withdrawals = $students
            ->flatMap(fn (Student $s) => $s->withdrawals->map(fn (StudentWithdrawal $w) => [$s, $w]))
            ->values();

        $rows = $withdrawals->map(function (array $pair) {
            [$student, $withdrawal] = $pair;
            $outstanding = $withdrawal->outstandingOffices();

            return [
                $student->fullName(),
                (string) $student->student_no,
                SchoolHeadPortalPresenter::levelLabel($student),
                (string) $withdrawal->reason,
                $withdrawal->effective_date?->format('M d, Y') ?? '—',
                $outstanding === []
                    ? 'All offices cleared'
                    : count($outstanding).' office(s) outstanding',
                $withdrawal->completed_at?->format('M d, Y') ?? '—',
            ];
        });

        $reasons = $withdrawals
            ->groupBy(fn (array $pair) => (string) $pair[1]->reason)
            ->map(fn (Collection $g, string $reason) => [$reason, (string) $g->count()])
            ->sortByDesc(fn (array $r) => (int) $r[1])
            ->values()
            ->all();

        return [
            'columns' => ['Learner', 'Student No.', 'Grade / Section', 'Reason', 'Effective', 'Clearance', 'Finalized'],
            'rows' => $rows->all(),

            'summary' => [
                ['label' => 'Cases filed', 'value' => (string) $withdrawals->count()],
                ['label' => 'Pending clearance', 'value' => (string) $withdrawals->filter(fn (array $p) => $p[1]->isPending())->count()],
                ['label' => 'Completed', 'value' => (string) $withdrawals->filter(fn (array $p) => $p[1]->status === StudentWithdrawal::COMPLETED)->count()],
            ],

            'breakdown' => [
                'title' => 'Reasons given',
                'columns' => ['Reason', 'Cases'],
                'rows' => $reasons,
            ],

            'empty' => $withdrawals->isEmpty(),
            'empty_message' => 'No withdrawal or transfer has been filed for this school year within your grade-level '
                .'responsibility. Cases appear here once the Registrar files one from Student Records.',
        ];
    }

    /* ------------------------------------------------------------------
     | C. Exception / Approval
     |----------------------------------------------------------------- */

    /**
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    private static function exceptionReport(?User $head, string $academicYear, Collection $students): array
    {
        abort_unless($head !== null, 404);
        $escalations = ClearanceEscalation::query()
            ->with(['student', 'requestedBy', 'decidedBy'])
            ->where('academic_year', $academicYear)
            ->whereIn('student_id', $students->pluck('id'))
            ->orderByDesc('requested_at')
            ->get();

        $rows = $escalations->map(fn (ClearanceEscalation $e) => [
            $e->reference,
            $e->student?->fullName() ?? '—',
            $e->departmentLabel(),
            $e->kindLabel(),
            $e->amountLabel(),
            $e->statusLabel(),
            $e->decidedBy?->name ?? '—',
            $e->decided_at?->format('M d, Y') ?? '—',
            $e->decision_reason ?? '—',
        ]);

        $approved = $escalations->filter(fn (ClearanceEscalation $e) => $e->isApproved());

        return [
            'columns' => ['Ref.', 'Learner', 'Department', 'Request', 'Amount', 'Decision', 'Decided by', 'Date', 'Reason'],
            'rows' => $rows->all(),
            'wide' => true,

            'summary' => [
                ['label' => 'Requests raised', 'value' => (string) $escalations->count()],
                ['label' => 'Approved', 'value' => (string) $approved->count()],
                ['label' => 'Declined', 'value' => (string) $escalations->where('status', ClearanceEscalation::DECLINED)->count()],
                ['label' => 'Value approved', 'value' => '₱'.number_format((int) $approved->sum(fn (ClearanceEscalation $e) => (int) $e->amount))],
            ],

            'empty' => $escalations->isEmpty(),
            'empty_message' => 'No department has raised an exception for School Head authority this school year. '
                .'Fine waivers, promissory arrangements and sanction lifts appear here as soon as an office submits one.',
        ];
    }

    /* ------------------------------------------------------------------
     | D. Academic Completion
     |----------------------------------------------------------------- */

    /**
     * Completion status only — never a grade, never a quarter.
     *
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    private static function academicReport(Collection $students): array
    {
        $current = $students->reject(fn (Student $s) => $s->hasLeft());

        $rows = $current->map(function (Student $student) {
            $cards = $student->reportCardsForYear();
            $expected = AcademicTerm::termsFor($student->grade_level);

            $states = collect($expected)->map(function (string $term) use ($cards) {
                $card = $cards->firstWhere('term', $term);

                return AcademicTerm::shortLabel($term).': '.($card?->statusLabel() ?? 'Not submitted');
            })->implode(' · ');

            $adviser = $student->clearanceFor('adviser')?->status === StudentClearance::CLEARED;

            return [
                $student->fullName(),
                (string) $student->student_no,
                SchoolHeadPortalPresenter::levelLabel($student),
                AcademicTerm::isTermBased($student->grade_level) ? 'Term' : 'School Year',
                $states,
                $adviser ? 'Signed' : 'Pending',
                SchoolHeadClearance::state($student)['progress_label'],
            ];
        });

        return [
            'columns' => ['Learner', 'Student No.', 'Grade / Section', 'Cycle', 'Record status', 'Adviser sign-off', 'Clearance'],
            'rows' => $rows->all(),
            'wide' => true,

            'summary' => [
                ['label' => 'Learners', 'value' => (string) $current->count()],
                ['label' => 'All records submitted', 'value' => (string) $current->filter(function (Student $s) {
                    $cards = $s->reportCardsForYear();

                    return collect(AcademicTerm::termsFor($s->grade_level))->every(
                        fn (string $t) => $cards->firstWhere('term', $t) !== null
                            && $cards->firstWhere('term', $t)->status !== 'draft'
                    );
                })->count()],
                ['label' => 'Adviser sign-off pending', 'value' => (string) $current->reject(
                    fn (Student $s) => $s->clearanceFor('adviser')?->status === StudentClearance::CLEARED
                )->count()],
            ],

            'empty' => $current->isEmpty(),
            'empty_message' => 'No learners are enrolled for this school year within your grade-level responsibility. '
                .'Academic completion appears here once the Registrar enrolls and sections learners and Class Advisers '
                .'begin encoding final grades.',
        ];
    }

    /* ------------------------------------------------------------------
     | Filters
     |----------------------------------------------------------------- */

    /**
     * @param  Collection<int, Student>  $students
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Student>
     */
    private static function filtered(Collection $students, array $filters): Collection
    {
        return $students
            ->when(filled($filters['grade_level'] ?? null),
                fn (Collection $c) => $c->where('grade_level', $filters['grade_level']))
            ->when(filled($filters['strand'] ?? null),
                fn (Collection $c) => $c->filter(
                    fn (Student $s) => Strand::normalise($s->strand) === Strand::normalise($filters['strand'])
                ))
            ->when(filled($filters['section'] ?? null),
                fn (Collection $c) => $c->filter(
                    fn (Student $s) => (string) $s->section_id === (string) $filters['section']
                ))
            ->when(filled($filters['status'] ?? null),
                fn (Collection $c) => $c->where('student_status', $filters['status']))
            ->values();
    }

    /** @param  array<string, mixed>  $filters */
    private static function describeFilters(array $filters): string
    {
        $parts = collect($filters)->filter()->map(
            fn (mixed $value, string $key) => ucfirst(str_replace('_', ' ', $key)).': '.$value
        );

        return $parts->isEmpty() ? 'All learners in scope' : $parts->implode(' · ');
    }
}
