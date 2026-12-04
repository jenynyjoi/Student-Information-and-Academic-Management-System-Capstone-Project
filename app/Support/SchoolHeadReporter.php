<?php

namespace App\Support;

use App\Models\ClearanceEscalation;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\StudentReportCard;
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

    /** @return array<int, string> */
    public static function filtersFor(string $key): array
    {
        return match ($key) {
            self::CLEARANCE => ['grade_level', 'strand', 'section', 'status', 'only_holds', 'show_all'],
            self::WITHDRAWAL => ['grade_level', 'strand', 'section', 'status'],
            self::ACADEMIC => ['grade_level', 'strand', 'section', 'show_all'],
            self::EXCEPTION => ['grade_level', 'strand'],
            default => [],
        };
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
                ->with(['section.adviser', 'clearances', 'reportCards', 'withdrawals', 'escalations'])
                ->where('academic_year', $academicYear)
                ->orderBy('grade_level')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get()
            : SchoolHeadPortalPresenter::students($head, $academicYear);
        $students = ReportOrdering::students(self::filtered($students, $filters, $key));

        $report = match ($key) {
            self::WITHDRAWAL => self::withdrawalReport($students, $filters),
            self::EXCEPTION => self::exceptionReport($head, $academicYear, $students),
            self::ACADEMIC => self::academicReport($students, $filters),
            default => self::clearanceReport($students, $filters),
        };

        return array_merge($report, [
            'key' => $key,
            'title' => self::label($key),
            'note' => (string) config('mmsc.school_head.reports.'.$key.'.note', ''),
            'school' => (string) config('mmsc.school.name', 'My Messiah School of Cavite'),
            'office_label' => 'Office of the School Head',
            'academic_year' => $academicYear,
            'scope_label' => $head === null ? 'Whole school' : SchoolHeadScope::describe($head),
            'scope_key' => ReportTimezone::scopeKey($head),
            'prepared_by' => auth()->user()?->name ?? $head?->name ?? '',
            'prepared_at' => ReportTimezone::format($countedAt = ReportTimezone::now(), 'F d, Y · g:i A T'),
            'counted_at' => ReportTimezone::format($countedAt),
            'created_at_timestamp' => $countedAt->getTimestamp(),
            'filters' => self::describeFilters($filters, $key),
            'filters_applied' => $filters,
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
    private static function clearanceReport(Collection $students, array $filters): array
    {
        $current = $students->filter(fn (Student $student) => self::countsAsEnrolled($student));

        $officeDefinitions = SchoolHeadClearance::precedingOffices();
        $rows = $current->map(function (Student $student) use ($officeDefinitions) {
            $state = SchoolHeadClearance::state($student);
            $headStatus = self::currentHeadStatus($student);
            $holds = [];
            $awaiting = [];
            foreach ($officeDefinitions as $key => $label) {
                $status = $student->clearanceFor($key)?->status ?? StudentClearance::PENDING;
                if ($status === StudentClearance::UNCLEARED) {
                    $reason = $student->clearanceFor($key)?->reason;
                    $holds[] = 'On hold: '.$label.' - '.(filled($reason) ? $reason : 'no reason recorded');
                } elseif ($status !== StudentClearance::CLEARED) {
                    $awaiting[] = $label;
                }
            }
            if (count($awaiting) === count($officeDefinitions)) {
                $awaitingText = 'Awaiting: All '.count($officeDefinitions).' offices pending';
            } elseif ($awaiting !== []) {
                $awaitingText = 'Awaiting: '.implode(', ', $awaiting);
            } else {
                $awaitingText = '';
            }
            if ($headStatus === StudentClearance::UNCLEARED) {
                $headReason = $student->clearanceFor(SchoolHeadClearance::DEPARTMENT)?->reason;
                $holds[] = 'On hold: School Head - '.(filled($headReason) ? $headReason : 'no reason recorded');
            }
            $bucket = self::clearanceBucket($student);
            $outstanding = [...$holds, ...($awaitingText === '' ? [] : [$awaitingText])];
            if ($bucket === 'ready') {
                $outstanding[] = 'Awaiting: School Head';
            }

            return [
                'name' => $student->fullName(),
                'sort_name' => $student->last_name,
                'student_no' => $student->student_no,
                'level' => SchoolHeadPortalPresenter::levelLabel($student),
                'grade' => $student->grade_level,
                'strand' => Strand::normalise($student->strand) ?? '',
                'section' => $student->section?->name ?? '',
                'cycle' => self::cycleLabelForRow(['grade' => $student->grade_level]),
                'progress' => $state['progress_label'],
                'bucket' => $bucket,
                'status' => match ($bucket) {
                    'cleared' => 'Fully cleared',
                    'ready' => 'Ready for School Head sign-off',
                    'on_hold' => 'On hold',
                    default => 'Awaiting offices',
                },
                'outstanding' => $outstanding === [] ? '—' : implode(' · ', $outstanding),
                'signed_at' => $state['signed_at'],
                'held' => $bucket === 'on_hold',
                'office_statuses' => collect($officeDefinitions)->mapWithKeys(fn (string $label, string $key) => [
                    $key => $student->clearanceFor($key)?->status ?? StudentClearance::PENDING,
                ])->all(),
                'final_status' => $headStatus,
            ];
        })->sortBy(fn (array $row) => sprintf(
            '%d-',
            match ($row['bucket']) {
                'on_hold' => 0,
                'ready' => 1,
                'awaiting' => 2,
                default => 3,
            }
        ).ReportOrdering::keyForValues(
            $row['grade'],
            $row['strand'],
            $row['section'],
            $row['sort_name'],
        ))->values();

        $displayRows = $rows
            ->when(filter_var($filters['only_holds'] ?? false, FILTER_VALIDATE_BOOLEAN),
                fn (Collection $learners) => $learners->where('bucket', 'on_hold'))
            ->when(! filter_var($filters['show_all'] ?? false, FILTER_VALIDATE_BOOLEAN),
                fn (Collection $learners) => $learners->reject(fn (array $row) => $row['bucket'] === 'cleared'))
            ->values();
        $sectionGroups = $displayRows->groupBy(fn (array $row) => implode('|', [
            $row['grade'],
            $row['strand'],
            $row['section'] ?: 'Unassigned',
        ]))->map(function (Collection $learners, string $key) {
            [$grade, $strand, $section] = explode('|', $key, 3);

            return [
                'grade' => $grade,
                'strand' => $strand,
                'section' => $section,
                'learners' => $learners->all(),
                'count' => $learners->count(),
                'priority' => $learners->min(fn (array $row) => match ($row['bucket']) {
                    'on_hold' => 0,
                    'ready' => 1,
                    'awaiting' => 2,
                    default => 3,
                }),
                'on_hold' => $learners->where('bucket', 'on_hold')->count(),
                'ready' => $learners->where('bucket', 'ready')->count(),
                'awaiting' => $learners->where('bucket', 'awaiting')->count(),
                'cleared' => $learners->where('bucket', 'cleared')->count(),
            ];
        })->sortBy(fn (array $group) => $group['priority'].'-'.ReportOrdering::keyForValues(
            $group['grade'],
            $group['strand'],
            $group['section'],
            '',
        ))->values();

        $countsFor = fn (Collection $learners, string $key, bool $isFinal = false) => [
            'cleared' => $learners->filter(fn (Student $student) => ($isFinal
                ? self::currentHeadStatus($student)
                : ($student->clearanceFor($key)?->status ?? StudentClearance::PENDING)) === StudentClearance::CLEARED)->count(),
            'on_hold' => $learners->filter(fn (Student $student) => ($isFinal
                ? self::currentHeadStatus($student)
                : ($student->clearanceFor($key)?->status ?? StudentClearance::PENDING)) === StudentClearance::UNCLEARED)->count(),
            'pending' => $learners->filter(fn (Student $student) => ($isFinal
                ? self::currentHeadStatus($student)
                : ($student->clearanceFor($key)?->status ?? StudentClearance::PENDING)) === StudentClearance::PENDING)->count(),
        ];
        $byOffice = collect($officeDefinitions)
            ->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                ...$countsFor($current, $key),
            ])
            ->values()
            ->all();
        $finalOffice = [
            'key' => SchoolHeadClearance::DEPARTMENT,
            'label' => (string) config('mmsc.clearance.departments.'.SchoolHeadClearance::DEPARTMENT, 'School Head'),
            ...$countsFor($current, SchoolHeadClearance::DEPARTMENT, true),
        ];
        $bucketCounts = [
            'cleared' => $rows->where('bucket', 'cleared')->count(),
            'ready' => $rows->where('bucket', 'ready')->count(),
            'on_hold' => $rows->where('bucket', 'on_hold')->count(),
            'awaiting' => $rows->where('bucket', 'awaiting')->count(),
        ];
        $checks = [];
        if (array_sum($bucketCounts) !== $current->count()) {
            $checks[] = 'Clearance buckets do not sum to enrolled learners.';
        }
        foreach ([...$byOffice, $finalOffice] as $office) {
            if ($current->count() !== $office['cleared'] + $office['on_hold'] + $office['pending']) {
                $checks[] = $office['label'].' counts do not reconcile to total learners.';
            }
        }
        $checksResult = [
            'ok' => $checks === [],
            'message' => 'Fully cleared '.$bucketCounts['cleared'].' + ready '.$bucketCounts['ready']
                .' + on hold '.$bucketCounts['on_hold'].' + awaiting '.$bucketCounts['awaiting']
                .' = '.$current->count().' enrolled learners',
            'errors' => $checks,
        ];

        return [
            'columns' => ['Learner', 'Student No.', 'Grade / Section', 'Cycle', 'Status', 'Outstanding at'],
            'rows' => $displayRows->map(fn (array $r) => [
                $r['name'], $r['student_no'], $r['level'], self::cycleLabelForRow($r), $r['status'], $r['outstanding'],
            ])->all(),
            'learner_rows' => $displayRows->map(fn (array $r) => [
                'name' => $r['name'], 'student_no' => $r['student_no'], 'level' => $r['level'],
                'grade' => $r['grade'], 'strand' => $r['strand'], 'section' => $r['section'],
                'cycle' => self::cycleLabelForRow($r), 'status' => $r['status'], 'bucket' => $r['bucket'],
                'outstanding' => $r['outstanding'], 'office_statuses' => $r['office_statuses'],
                'final_status' => $r['final_status'],
            ])->all(),
            'learner_rows_all' => $rows->map(fn (array $r) => [
                'name' => $r['name'], 'student_no' => $r['student_no'], 'level' => $r['level'],
                'grade' => $r['grade'], 'strand' => $r['strand'], 'section' => $r['section'],
                'cycle' => self::cycleLabelForRow($r), 'status' => $r['status'], 'bucket' => $r['bucket'],
                'outstanding' => $r['outstanding'], 'office_statuses' => $r['office_statuses'],
                'final_status' => $r['final_status'],
            ])->all(),
            'section_groups' => $sectionGroups->all(),

            'summary' => [
                ['label' => 'Fully cleared', 'value' => (string) $bucketCounts['cleared']],
                ['label' => 'Ready for School Head sign-off', 'value' => (string) $bucketCounts['ready']],
                ['label' => 'On hold', 'value' => (string) $bucketCounts['on_hold']],
                ['label' => 'Awaiting offices', 'value' => (string) $bucketCounts['awaiting']],
            ],
            'totals' => ['learners' => $current->count(), ...$bucketCounts],
            'by_office' => [
                'preceding' => $byOffice,
                'final' => $finalOffice,
            ],
            'totals' => ['learners' => $current->count(), ...$bucketCounts],
            'reconciliation' => $checksResult,
            'population_label' => 'Enrolled learners only. Withdrawn, transferred-out and dropped learners are excluded; their clearance cases are covered by Withdrawal / Transfer.',
            'empty' => $current->isEmpty(),
            'empty_message' => 'No learners are enrolled for this school year within your grade-level responsibility, '
                .'so there is no clearance standing to report yet. The Registrar\'s enrollment and sectioning must run first.',
        ];
    }

    private static function cycleLabelForRow(array $row): string
    {
        $grade = $row['grade'] ?? '';
        if (! AcademicTerm::isTermBased($grade)) {
            return 'School Year';
        }

        $term = AcademicTerm::currentTerm();
        $assumed = $term === null;
        $term ??= AcademicTerm::TERM_1;
        $number = (int) substr($term, -1);

        return 'Term '.$number.($assumed ? ' (assumed: term dates not set)' : '');
    }

    private static function currentHeadStatus(Student $student): string
    {
        $row = $student->clearanceFor(SchoolHeadClearance::DEPARTMENT);
        if (SchoolHeadClearance::state($student)['state'] === SchoolHeadClearance::STATE_CLEARED) {
            return StudentClearance::CLEARED;
        }

        return $row?->status === StudentClearance::UNCLEARED
            ? StudentClearance::UNCLEARED
            : StudentClearance::PENDING;
    }

    private static function clearanceBucket(Student $student): string
    {
        $statuses = collect(SchoolHeadClearance::precedingOffices())
            ->map(fn (string $label, string $key) => $student->clearanceFor($key)?->status ?? StudentClearance::PENDING);
        $headStatus = self::currentHeadStatus($student);

        return match (true) {
            $statuses->contains(StudentClearance::UNCLEARED) || $headStatus === StudentClearance::UNCLEARED => 'on_hold',
            $statuses->contains(StudentClearance::PENDING) => 'awaiting',
            $headStatus === StudentClearance::CLEARED => 'cleared',
            default => 'ready',
        };
    }

    private static function countsAsEnrolled(Student $student): bool
    {
        return in_array($student->enrollment_status, [
            Student::TEMPORARILY_ENROLLED,
            Student::OFFICIALLY_ENROLLED,
        ], true) && in_array($student->student_status, [
            Student::ACTIVE,
            Student::SUSPENDED,
        ], true);
    }

    /* ------------------------------------------------------------------
     | B. Withdrawal / Transfer
     |----------------------------------------------------------------- */

    /**
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    private static function withdrawalReport(Collection $students, array $filters): array
    {
        $withdrawals = $students
            ->flatMap(fn (Student $s) => $s->withdrawals->map(fn (StudentWithdrawal $w) => [$s, $w]))
            ->filter(function (array $pair) use ($filters) {
                [$student, $withdrawal] = $pair;

                return ! filled($filters['status'] ?? null)
                    || $student->student_status === $filters['status'];
            })
            ->sortBy(fn (array $pair) => ReportOrdering::studentKey($pair[0]))
            ->values();

        $rows = $withdrawals->map(function (array $pair) {
            [$student, $withdrawal] = $pair;
            $offices = SchoolHeadClearance::precedingOffices();
            $signed = collect($offices)->filter(fn (string $label, string $key) => $student->clearanceFor($key)?->status === StudentClearance::CLEARED)->count();
            $headSigned = self::currentHeadStatus($student) === StudentClearance::CLEARED;
            $transfer = $student->student_status === Student::TRANSFERRED_OUT;
            $type = $transfer ? 'Transferred Out' : 'Withdrawn';

            return [
                'name' => $student->fullName(),
                'student_no' => (string) $student->student_no,
                'level' => SchoolHeadPortalPresenter::levelLabel($student),
                'grade' => $student->grade_level,
                'strand' => Strand::normalise($student->strand) ?? '',
                'section' => $student->section?->name ?? '',
                'type' => $type,
                'reason' => (string) $withdrawal->reason,
                'effective' => $withdrawal->effective_date?->format('M d, Y') ?? '—',
                'preceding_signed' => $signed,
                'preceding_total' => count($offices),
                'head_status' => $headSigned ? 'Signed' : 'Pending',
                'registrar_status' => $withdrawal->status === StudentWithdrawal::COMPLETED ? 'Completed' : 'Completion pending',
                'finalized' => ReportTimezone::format($withdrawal->completed_at, 'M d, Y') ?? '—',
                'withdrawal_status' => $withdrawal->statusLabel(),
            ];
        });

        $reasons = $withdrawals
            ->groupBy(fn (array $pair) => (string) $pair[1]->reason)
            ->map(fn (Collection $g, string $reason) => [$reason, (string) $g->count()])
            ->sortByDesc(fn (array $r) => (int) $r[1])
            ->values()
            ->all();
        $transferred = $rows->where('type', 'Transferred Out')->count();
        $withdrawn = $rows->where('type', 'Withdrawn')->count();
        $checks = [];
        if ($transferred + $withdrawn !== $rows->count()) {
            $checks[] = 'Transferred Out and Withdrawn cases do not reconcile to cases filed.';
        }
        $pending = $rows->where('withdrawal_status', StudentWithdrawal::STATUS_LABELS[StudentWithdrawal::PENDING])->count();
        $completed = $rows->where('withdrawal_status', StudentWithdrawal::STATUS_LABELS[StudentWithdrawal::COMPLETED])->count();
        $cancelled = $rows->where('withdrawal_status', StudentWithdrawal::STATUS_LABELS[StudentWithdrawal::CANCELLED])->count();
        if ($pending + $completed + $cancelled !== $rows->count()) {
            $checks[] = 'Withdrawal case statuses do not reconcile to cases filed.';
        }

        return [
            'columns' => ['Learner', 'Student No.', 'Grade / Section', 'Type', 'Reason', 'Effective', 'Offices signed', 'School Head', 'Registrar completion', 'Case status'],
            'rows' => $rows->map(fn (array $row) => [
                $row['name'], $row['student_no'], $row['level'], $row['type'], $row['reason'], $row['effective'],
                $row['preceding_signed'].' / '.$row['preceding_total'], $row['head_status'],
                $row['registrar_status'], $row['withdrawal_status'],
            ])->all(),
            'withdrawal_rows' => $rows->all(),

            'summary' => [
                ['label' => 'Cases filed', 'value' => (string) $withdrawals->count()],
                ['label' => 'Transferred Out', 'value' => (string) $transferred],
                ['label' => 'Withdrawn', 'value' => (string) $withdrawn],
                ['label' => 'Pending clearance', 'value' => (string) $pending],
                ['label' => 'Completed', 'value' => (string) $completed],
                ['label' => 'Cancelled', 'value' => (string) $cancelled],
            ],
            'totals' => [
                'cases' => $withdrawals->count(),
                'transferred_out' => $transferred,
                'withdrawn' => $withdrawn,
                'pending' => $pending,
                'completed' => $completed,
                'cancelled' => $cancelled,
            ],
            'reconciliation' => [
                'ok' => $checks === [],
                'message' => $transferred.' transferred out + '.$withdrawn.' withdrawn = '.$withdrawals->count().' cases filed',
                'errors' => $checks,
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
            ReportTimezone::format($e->decided_at, 'M d, Y') ?? '—',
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
    private static function academicReport(Collection $students, array $filters): array
    {
        $current = $students->filter(fn (Student $student) => self::countsAsEnrolled($student));
        $termNow = AcademicTerm::currentTerm();
        $assumedTerm = $termNow === null;
        $termNow ??= AcademicTerm::TERM_1;
        $termOrder = [AcademicTerm::TERM_1, AcademicTerm::TERM_2, AcademicTerm::TERM_3];
        $showAll = filter_var($filters['show_all'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $statusLabel = static function (?StudentReportCard $card, bool $future): string {
            if ($future) {
                return 'Not yet open';
            }

            return match ($card?->status) {
                StudentReportCard::DRAFT => 'Draft',
                StudentReportCard::FOR_REVIEW => 'For review',
                StudentReportCard::FINALIZED => 'Accepted',
                StudentReportCard::PUBLISHED => 'Published',
                default => 'Not started',
            };
        };
        $rows = collect();
        $rollupGroups = [];
        foreach ($current as $student) {
            $section = $student->section;
            $sectionKey = $section?->id ?? 'unassigned';
            $group = $rollupGroups[$sectionKey] ?? [
                'grade' => $student->grade_level,
                'strand' => Strand::normalise($student->strand) ?? '',
                'section' => $section?->name ?? 'Unassigned',
                'adviser' => $section?->adviser?->name ?? '—',
                'learners' => 0,
                'records_started' => 0,
                'for_review' => 0,
                'accepted' => 0,
                'published' => 0,
                'adviser_signed' => 0,
                'adviser_signoff' => '0 / 0',
                'promoted' => 0,
                'conditionally_promoted' => 0,
                'retained' => 0,
                'completer' => 0,
            ];
            $group['learners']++;
            $cycle = AcademicTerm::isTermBased($student->grade_level) ? $termNow : AcademicTerm::FULL_YEAR;
            $cards = $student->reportCardsForYear();
            $card = $cards->firstWhere('term', $cycle);
            $currentState = $statusLabel($card, false);
            if ($card !== null) {
                $group['records_started']++;
            }
            if ($card?->status === StudentReportCard::FOR_REVIEW) {
                $group['for_review']++;
            }
            if ($card?->isAccepted()) {
                $group['accepted']++;
                $resultCountKey = match ($card->eosy_result) {
                    Student::EOSY_PROMOTED => 'promoted',
                    Student::EOSY_CONDITIONALLY_PROMOTED => 'conditionally_promoted',
                    Student::EOSY_RETAINED => 'retained',
                    Student::EOSY_COMPLETER => 'completer',
                    default => null,
                };
                if ($resultCountKey !== null) {
                    $group[$resultCountKey]++;
                }
            }
            if ($card?->isPublished()) {
                $group['published']++;
            }
            $adviserSigned = $student->clearanceFor('adviser')?->status === StudentClearance::CLEARED;
            if ($adviserSigned) {
                $group['adviser_signed']++;
            }
            $group['adviser_signoff'] = $group['adviser_signed'].' / '.$group['learners'];

            foreach (AcademicTerm::termsFor($student->grade_level) as $term) {
                $future = AcademicTerm::isTermBased($student->grade_level)
                    && array_search($term, $termOrder, true) > array_search($termNow, $termOrder, true);
                $termCard = $cards->firstWhere('term', $term);
                $recordState = $statusLabel($termCard, $future);
                if (! $showAll && $recordState === 'Published') {
                    continue;
                }
                $cycleLabel = AcademicTerm::isTermBased($student->grade_level)
                    ? 'Term '.(int) substr($term, -1).($term === AcademicTerm::TERM_1 && $assumedTerm
                        ? ' (assumed: term dates not set)' : '')
                    : 'School Year';
                $rows->push([
                    'name' => $student->fullName(),
                    'student_no' => (string) $student->student_no,
                    'level' => SchoolHeadPortalPresenter::levelLabel($student),
                    'grade' => $student->grade_level,
                    'strand' => Strand::normalise($student->strand) ?? '',
                    'section' => $section?->name ?? 'Unassigned',
                    'cycle' => $cycleLabel,
                    'record_status' => $recordState,
                    'adviser_signoff' => $adviserSigned ? 'Signed' : 'Pending',
                    'eosy_status' => $termCard?->isAccepted() ? ($termCard->resultLabel() ?? '—') : '—',
                    'sort_name' => $student->last_name,
                    'term_key' => $term,
                ]);
            }
            $rollupGroups[$sectionKey] = $group;
        }
        $rollups = collect($rollupGroups)->sortBy(fn (array $row) => ReportOrdering::keyForValues(
            $row['grade'], $row['strand'], $row['section'], $row['section'],
        ))->values();
        $rows = $rows->sortBy(fn (array $row) => ReportOrdering::keyForValues(
            $row['grade'], $row['strand'], $row['section'], $row['sort_name'].' '.$row['term_key'],
        ))->values();
        $checks = [];
        if ($rollups->sum('learners') !== $current->count()) {
            $checks[] = 'Section rollup learner totals do not reconcile to enrolled learners.';
        }
        $reconciliation = [
            'ok' => $checks === [],
            'message' => $rollups->sum('learners').' learners across sections = '.$current->count().' enrolled learners',
            'errors' => $checks,
        ];
        $allCycles = $current->sum(fn (Student $student) => count(AcademicTerm::termsFor($student->grade_level)));
        $startedCycles = $rollups->sum('records_started');

        return [
            'columns' => ['Learner', 'Student No.', 'Grade / Section', 'Cycle', 'Record status', 'Adviser sign-off', 'EOSY status'],
            'rows' => $rows->map(fn (array $row) => [
                $row['name'], $row['student_no'], $row['level'], $row['cycle'], $row['record_status'],
                $row['adviser_signoff'], $row['eosy_status'],
            ])->all(),
            'learner_rows' => $rows->all(),
            'section_rollup' => $rollups->all(),
            'rollup_columns' => [
                'Section', 'Adviser', 'Learners', 'Records started', 'For review', 'Accepted', 'Published',
                'Adviser sign-off', 'Promoted', 'Conditionally Promoted', 'Retained', 'Completer',
            ],
            'wide' => false,
            'term_warning' => $assumedTerm && $current->contains(fn (Student $student) => AcademicTerm::isTermBased($student->grade_level))
                ? 'Term dates are not configured. Term 1 is assumed for this report.'
                : null,
            'population_label' => 'Enrolled learners only. Withdrawn, transferred-out and dropped learners are excluded.',
            'filters_applied' => ['show_all' => $showAll],

            'summary' => [
                ['label' => 'Learners', 'value' => (string) $current->count()],
                ['label' => 'Current-cycle records started', 'value' => (string) $startedCycles],
                ['label' => 'Current-cycle records not started', 'value' => (string) max(0, $current->count() - $startedCycles)],
                ['label' => 'Adviser sign-off pending', 'value' => (string) ($current->count() - $rollups->sum('adviser_signed'))],
            ],
            'reconciliation' => $reconciliation,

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
    private static function filtered(Collection $students, array $filters, string $report): Collection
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
            ->when($report === self::WITHDRAWAL && filled($filters['status'] ?? null),
                fn (Collection $c) => $c->where('student_status', $filters['status']))
            ->when($report === self::CLEARANCE && filled($filters['status'] ?? null),
                fn (Collection $c) => $c->filter(function (Student $student) use ($filters) {
                    return self::clearanceBucket($student) === $filters['status'];
                }))
            ->values();
    }

    /** @param  array<string, mixed>  $filters */
    private static function describeFilters(array $filters, string $report): string
    {
        $parts = collect($filters)->reject(fn (mixed $value) => $value === null || $value === '' || $value === false || $value === '0')
            ->map(fn (mixed $value, string $key) => match ($key) {
                'only_holds' => 'Only learners with a hold',
                'show_all' => 'Show all learners',
                'grade_level' => $value,
                'strand' => $value,
                'section' => 'Section '.$value,
                'status' => match ($report) {
                    self::CLEARANCE => [
                        'on_hold' => 'On hold',
                        'ready' => 'Ready for School Head sign-off',
                        'awaiting' => 'Awaiting offices',
                        'cleared' => 'Fully cleared',
                    ][$value] ?? $value,
                    self::WITHDRAWAL => Student::STUDENT_STATUS_LABELS[$value] ?? $value,
                    default => $value,
                },
                default => ucfirst(str_replace('_', ' ', $key)).': '.$value,
            });

        return $parts->isEmpty() ? 'All learners in scope' : $parts->implode(' · ');
    }
}
