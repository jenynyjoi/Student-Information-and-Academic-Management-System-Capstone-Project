<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\EnrollmentCandidate;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Live enrollment reporting shared by the Registrar and School Head.
 *
 * A null scope means the whole school. A School Head scope is applied to every
 * learner, section and application query; report datasets are never cached.
 */
final class EnrollmentReporter
{
    public const SUMMARY = 'enrollment-summary';

    public const OCCUPANCY = 'section-occupancy';

    public const REQUIREMENTS = 'outstanding-requirements';

    public const PIPELINE = 'admission-pipeline';

    private const GRADES = [
        'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
        'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12',
    ];

    /** @return array<string, array{label: string, note: string}> */
    public static function definitions(): array
    {
        return [
            self::SUMMARY => [
                'label' => 'Enrollment Summary',
                'note' => 'Active-year enrolled learners, left learners, and enrollment type',
            ],
            self::OCCUPANCY => [
                'label' => 'Section Occupancy',
                'note' => 'Current placements, open seats, and section readiness',
            ],
            self::REQUIREMENTS => [
                'label' => 'Outstanding Requirements',
                'note' => 'One row per outstanding document for temporarily enrolled learners',
            ],
            self::PIPELINE => [
                'label' => 'Admission Pipeline',
                'note' => 'Submitted applications by Registrar review stage; not a learner count',
            ],
        ];
    }

    /**
     * Choices are metadata only; no report dataset is seeded into either page.
     *
     * @return array<string, mixed>
     */
    public static function metadata(?User $scope, string $academicYear): array
    {
        $levels = $scope === null ? self::GRADES : array_values(array_intersect(self::GRADES, SchoolHeadScope::levelsFor($scope)));
        $sections = Section::query()
            ->where('academic_year', $academicYear)
            ->whereIn('grade_level', $levels)
            ->when($scope !== null, fn (Builder $query) => $query->where('is_finalized', true))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get()
            ->map(fn (Section $section) => [
                'id' => $section->id,
                'label' => $section->displayName().($scope !== null && ! $section->is_finalized ? ' (Draft)' : ''),
            ])
            ->all();

        return [
            'academic_year' => $academicYear,
            'scope_label' => $scope === null ? 'Whole school' : SchoolHeadScope::describe($scope),
            'reports' => collect(self::definitions())
                ->map(fn (array $definition, string $key) => ['key' => $key, ...$definition])
                ->values()->all(),
            'grade_levels' => $levels,
            'strands' => Strand::codes(),
            'sections' => $sections,
            'statuses' => collect([
                ...Student::STUDENT_STATUS_LABELS,
                Section::DRAFT => 'Draft section',
                Section::FINALIZED => 'Finalized section',
                ...AdmissionApplication::REVIEW_STATUSES,
            ])->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),
            'status_options' => [
                'student' => collect(Student::STUDENT_STATUS_LABELS)
                    ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                    ->values()->all(),
                'section' => [
                    ['key' => Section::DRAFT, 'label' => 'Draft section'],
                    ['key' => Section::FINALIZED, 'label' => 'Finalized section'],
                ],
                'application' => collect(AdmissionApplication::REVIEW_STATUSES)
                    ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                    ->values()->all(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public static function build(?User $scope, string $key, string $academicYear, array $filters = []): array
    {
        abort_unless(array_key_exists($key, self::definitions()), 404);

        $report = match ($key) {
            self::SUMMARY => self::summary($scope, $academicYear, $filters),
            self::OCCUPANCY => self::occupancy($scope, $academicYear, $filters),
            self::REQUIREMENTS => self::requirements($scope, $academicYear, $filters),
            self::PIPELINE => self::pipeline($scope, $academicYear, $filters),
        };

        return array_merge(self::blankDataset(), $report, [
            'key' => $key,
            'title' => self::definitions()[$key]['label'],
            'note' => self::definitions()[$key]['note'],
            'school' => (string) config('mmsc.school.name', 'My Messiah School of Cavite'),
            'office_label' => $scope === null ? 'Office of the Registrar' : 'Office of the School Head',
            'academic_year' => $academicYear,
            'scope_label' => $scope === null ? 'Whole school' : SchoolHeadScope::describe($scope),
            'prepared_by' => auth()->user()?->name ?? '—',
            'prepared_at' => now()->format('F d, Y · g:i A'),
            'counted_at' => now()->format('M d, Y · g:i:s A'),
            'filters' => self::describeFilters($filters),
            'registrar_name' => config('mmsc.school.registrar_name'),
            'principal_name' => config('mmsc.school.principal_name'),
        ]);
    }

    /**
     * Resolve a clickable cell against the same live student scope and filters
     * used to build the report. The response is intentionally limited to the
     * fields the Registrar or School Head needs to audit a count.
     *
     * @param  array<string, mixed>  $filters  Validated report filters + cell filters
     * @return array{count: int, learners: array<int, array<string, mixed>>}
     */
    public static function drilldown(?User $scope, string $academicYear, array $filters): array
    {
        $leftStatuses = [Student::TRANSFERRED_OUT, Student::WITHDRAWN, Student::DROPPED];
        $isLeft = ($filters['population'] ?? null) === 'left'
            || in_array($filters['student_status'] ?? null, $leftStatuses, true);
        $query = $isLeft
            ? self::studentQuery($scope, $academicYear, $filters)
            : self::enrolledQuery($scope, $academicYear, $filters);
        if ($isLeft && ($filters['population'] ?? null) === 'left' && ! in_array($filters['student_status'] ?? null, $leftStatuses, true)) {
            $query->whereIn('students.student_status', $leftStatuses);
        }
        if (filled($filters['student_status'] ?? null)) {
            $query->where('students.student_status', $filters['student_status']);
        }

        if (filled($filters['band'] ?? null)) {
            $band = collect(self::reportBands())->firstWhere('key', $filters['band']);
            abort_unless($band !== null, 422, 'Choose a recognized grade band.');
            $query->whereIn('students.grade_level', $band['levels']);
        }
        if (! $isLeft && in_array($filters['enrollment_status'] ?? null, [
            Student::OFFICIALLY_ENROLLED,
            Student::TEMPORARILY_ENROLLED,
        ], true)) {
            $query->where('students.enrollment_status', $filters['enrollment_status']);
        }
        if (! $isLeft && array_key_exists('gender', $filters)) {
            match ($filters['gender']) {
                'male' => $query->whereRaw("LOWER(COALESCE(students.gender, '')) IN ('male', 'm')"),
                'female' => $query->whereRaw("LOWER(COALESCE(students.gender, '')) IN ('female', 'f')"),
                'unrecorded' => $query->where(function (Builder $builder) {
                    $builder->whereNull('students.gender')
                        ->orWhereNotIn(\Illuminate\Support\Facades\DB::raw('LOWER(students.gender)'), ['male', 'm', 'female', 'f']);
                }),
                default => abort(422, 'Choose a recognized sex group.'),
            };
        }
        if (! $isLeft && array_key_exists('strand_key', $filters)) {
            if ($filters['strand_key'] === '__not_recorded') {
                $knownValues = collect(Strand::codes())
                    ->flatMap(fn (string $code) => self::strandValues($code))
                    ->unique()
                    ->values()
                    ->all();
                $query->where(function (Builder $builder) use ($knownValues) {
                    $builder->whereNull('students.strand')->orWhere('students.strand', '');
                    if ($knownValues !== []) {
                        $builder->orWhereNotIn(\Illuminate\Support\Facades\DB::raw('LOWER(students.strand)'), $knownValues);
                    }
                });
            } elseif (filled($filters['strand_key'])) {
                self::whereStrand($query, (string) $filters['strand_key'], 'students.strand');
            }
        }
        if (! $isLeft && array_key_exists('enrollment_type', $filters)) {
            if ($filters['enrollment_type'] === '__not_classified') {
                $query->where(function (Builder $builder) {
                    $builder->whereNull('students.enrollment_type')
                        ->orWhere('students.enrollment_type', '')
                        ->orWhereNotIn('students.enrollment_type', array_keys(Student::ENROLLMENT_TYPE_LABELS));
                });
            } elseif (array_key_exists($filters['enrollment_type'], Student::ENROLLMENT_TYPE_LABELS)) {
                $query->where('students.enrollment_type', $filters['enrollment_type']);
            } else {
                abort(422, 'Choose a recognized enrollment type.');
            }
        }

        $query->with(['section' => function ($sections) use ($scope) {
            $sections->select('id', 'name', 'grade_level', 'strand', 'is_finalized');
            if ($scope !== null) {
                $sections->where('is_finalized', true);
            }
        }]);

        $learners = $query->orderBy('students.last_name')
            ->orderBy('students.first_name')
            ->get([
                'students.id',
                'students.first_name',
                'students.middle_name',
                'students.last_name',
                'students.suffix',
                'students.student_no',
                'students.grade_level',
                'students.section_id',
                'students.enrollment_status',
                'students.student_status',
                'students.source',
            ])
            ->map(function (Student $student) use ($scope) {
                $section = $student->section;
                $sectionLabel = $section?->displayName();
                if ($section && $scope === null && ! $section->is_finalized) {
                    $sectionLabel .= ' (Draft)';
                }

                return [
                    'name' => trim(implode(' ', array_filter([
                        $student->first_name,
                        $student->middle_name,
                        $student->last_name,
                        $student->suffix,
                    ]))),
                    'student_no' => $student->student_no,
                    'grade_level' => $student->grade_level,
                    'section' => $sectionLabel,
                    'enrollment_status' => $student->statusLabel(),
                    'student_status' => $student->studentStatusLabel(),
                    'source' => Student::SOURCE_LABELS[$student->source] ?? 'Manual Entry',
                ];
            })
            ->values()
            ->all();

        return ['count' => count($learners), 'learners' => $learners];
    }

    /**
     * The common response shape used while a report is being fetched and by
     * every report builder, so Alpine never has to handle missing keys.
     *
     * @return array<string, mixed>
     */
    public static function blankDataset(): array
    {
        return [
            'key' => '',
            'title' => '',
            'note' => '',
            'school' => '',
            'office_label' => '',
            'academic_year' => '',
            'scope_label' => '',
            'prepared_by' => '',
            'prepared_at' => '',
            'counted_at' => '',
            'filters' => '',
            'registrar_name' => null,
            'principal_name' => null,
            'columns' => [],
            'rows' => [],
            'summary_rows' => [],
            'summary_panels' => [],
            'charts' => [],
            'totals' => [],
            'reconciliation' => ['ok' => true, 'message' => '', 'errors' => []],
            'summary' => [],
            'breakdown' => null,
            'panels' => [],
            'empty' => true,
            'empty_message' => '',
            'wide' => false,
            'note_line' => null,
        ];
    }

    /** @param  array<string, mixed>  $filters */
    private static function summary(?User $scope, string $year, array $filters): array
    {
        $enrolledGroups = self::enrolledQuery($scope, $year, $filters)
            ->selectRaw('grade_level, enrollment_status, gender, strand, enrollment_type, count(*) as aggregate')
            ->groupBy('grade_level', 'enrollment_status', 'gender', 'strand', 'enrollment_type')
            ->get();

        $leftGroups = self::studentQuery($scope, $year, $filters)
            ->whereIn('student_status', [Student::TRANSFERRED_OUT, Student::WITHDRAWN, Student::DROPPED])
            ->selectRaw('student_status, count(*) as aggregate')
            ->groupBy('student_status')
            ->get();

        $leftByGradeGroups = self::studentQuery($scope, $year, $filters)
            ->whereIn('student_status', [Student::TRANSFERRED_OUT, Student::WITHDRAWN, Student::DROPPED])
            ->selectRaw('grade_level, count(*) as aggregate')
            ->groupBy('grade_level')
            ->get();

        // These grouped queries independently check the detailed grade table
        // rather than reusing its sum as both sides of the reconciliation.
        $enrolledStatusGroups = self::enrolledQuery($scope, $year, $filters)
            ->selectRaw('enrollment_status, count(*) as aggregate')
            ->groupBy('enrollment_status')
            ->get();
        $registeredStatusGroups = self::studentQuery($scope, $year, $filters)
            ->selectRaw('student_status, count(*) as aggregate')
            ->groupBy('student_status')
            ->get();

        $gradeTotals = [];
        $strandTotals = [];
        $typeCounts = array_fill_keys(array_keys(Student::ENROLLMENT_TYPE_LABELS), 0);
        $typeCounts['not_classified'] = 0;

        foreach ($enrolledGroups as $group) {
            $grade = (string) $group->grade_level;
            if (! in_array($grade, self::GRADES, true)) {
                continue;
            }

            $strand = in_array($grade, ['Grade 11', 'Grade 12'], true)
                ? (Strand::normalise($group->strand) ?? 'Not recorded')
                : null;
            if (filled($filters['strand'] ?? null) && $strand !== $filters['strand']) {
                continue;
            }
            $gradeTotals[$grade][$strand] ??= self::emptyTally();
            $tally = &$gradeTotals[$grade][$strand];
            $statusKey = $group->enrollment_status === Student::OFFICIALLY_ENROLLED ? 'official' : 'temporary';
            $sex = self::sexKey($group->gender);
            $count = (int) $group->aggregate;
            $tally[$statusKey] += $count;
            $tally[$sex] += $count;
            $type = (string) $group->enrollment_type;
            if (array_key_exists($type, $typeCounts)) {
                $typeCounts[$type] += $count;
            } else {
                $typeCounts['not_classified'] += $count;
            }
            unset($tally);
        }

        $gradesByBand = [];
        foreach (self::reportBands() as $band) {
            $gradesByBand[$band['key']] = $band;
        }

        $gradeTallies = [];
        foreach (self::GRADES as $grade) {
            $gradeTallies[$grade] = collect($gradeTotals[$grade] ?? [])
                ->reduce(fn (array $carry, array $value) => self::addTally($carry, $value), self::emptyTally());
            if (in_array($grade, ['Grade 11', 'Grade 12'], true)) {
                $strands = $gradeTotals[$grade] ?? [];
                $codes = collect($strands)->keys()->filter(fn (string $code) => $code !== 'Not recorded')
                    ->sortBy(fn (string $code) => array_search($code, Strand::codes(), true) ?? 999)
                    ->values()->all();
                if (isset($strands['Not recorded'])) {
                    $codes[] = 'Not recorded';
                }
                $strandTotals[$grade] = collect($codes)->mapWithKeys(
                    fn (string $code) => [$code => $strands[$code]],
                )->all();
            }
        }

        $leftByGrade = [];
        foreach ($leftByGradeGroups as $group) {
            $leftByGrade[(string) $group->grade_level] = (int) $group->aggregate;
        }

        $enrolledTotal = (int) $enrolledStatusGroups->sum('aggregate');
        $leftTotal = (int) $leftByGradeGroups->sum('aggregate');
        $registeredTotal = (int) $registeredStatusGroups->sum('aggregate');
        $leftPanelCounts = array_fill_keys([
            Student::TRANSFERRED_OUT, Student::WITHDRAWN, Student::DROPPED,
        ], 0);
        foreach ($leftGroups as $group) {
            $leftPanelCounts[$group->student_status] = (int) $group->aggregate;
        }
        $leftPanelTotal = array_sum($leftPanelCounts);
        $typeTotal = array_sum($typeCounts);
        $grand = collect($gradeTallies)->reduce(
            fn (array $carry, array $value) => self::addTally($carry, $value),
            self::emptyTally(),
        );
        $grandTotal = $grand['official'] + $grand['temporary'];
        $sexTotal = $grand['male'] + $grand['female'] + $grand['unrecorded'];
        $sexRecorded = $grand['unrecorded'] === 0;
        $hideEmptyGrades = self::filterBoolean($filters['hide_empty_grades'] ?? true, true);

        $percentage = static fn (int $count, int $total): float => $total > 0
            ? round(($count / $total) * 100, 1)
            : 0.0;
        $makeRow = static function (
            string $kind,
            string $label,
            array $tally,
            int $left,
            int $enrolledTotal,
            array $drill = [],
        ): array {
            return [
                'kind' => $kind,
                'label' => $label,
                'official' => $tally['official'],
                'temporary' => $tally['temporary'],
                'enrolled' => $tally['official'] + $tally['temporary'],
                'male' => $tally['male'],
                'female' => $tally['female'],
                'unrecorded' => $tally['unrecorded'],
                'left' => $left,
                'percent' => $enrolledTotal > 0
                    ? round((($tally['official'] + $tally['temporary']) / $enrolledTotal) * 100, 1)
                    : 0.0,
                'filter' => $drill,
            ];
        };

        $summaryRows = [];
        $bandTallies = [];
        $bandPercentages = [];
        $gradePercentages = [];
        foreach (self::reportBands() as $band) {
            $summaryRows[] = [
                'kind' => 'band_header',
                'label' => $band['label'],
                'filter' => ['band' => $band['key']],
            ];
            $bandTally = self::emptyTally();
            $bandLeft = 0;
            foreach ($band['levels'] as $grade) {
                $tally = $gradeTallies[$grade] ?? self::emptyTally();
                $left = $leftByGrade[$grade] ?? 0;
                $gradeTotal = $tally['official'] + $tally['temporary'];
                $gradePercentages[$grade] = $percentage($gradeTotal, $enrolledTotal);
                if ($hideEmptyGrades && $gradeTotal === 0 && $left === 0) {
                    $bandTally = self::addTally($bandTally, $tally);
                    $bandLeft += $left;

                    continue;
                }

                $baseFilter = ['grade_level' => $grade];
                $gradeRow = $makeRow('grade', $grade, $tally, $left, $enrolledTotal, $baseFilter);
                $summaryRows[] = $gradeRow;
                if (isset($strandTotals[$grade])) {
                    foreach ($strandTotals[$grade] as $strand => $strandTally) {
                        $strandRow = $makeRow(
                            'strand',
                            $strand,
                            $strandTally,
                            0,
                            $enrolledTotal,
                            ['grade_level' => $grade, 'strand_key' => $strand === 'Not recorded' ? '__not_recorded' : $strand],
                        );
                        $strandRow['grade_level'] = $grade;
                        $summaryRows[] = $strandRow;
                    }
                }
                $bandTally = self::addTally($bandTally, $tally);
                $bandLeft += $left;
            }

            $bandTallies[$band['key']] = $bandTally;
            $bandTotal = $bandTally['official'] + $bandTally['temporary'];
            $bandPercentages[$band['key']] = $percentage($bandTotal, $enrolledTotal);
            $bandRow = $makeRow(
                'band_total',
                $band['label'].' subtotal',
                $bandTally,
                $bandLeft,
                $enrolledTotal,
                ['band' => $band['key']],
            );
            $summaryRows[] = $bandRow;
        }

        $grandRow = $makeRow('grand_total', 'Grand Total', $grand, $leftTotal, $enrolledTotal);
        $summaryRows[] = $grandRow;

        $leftLabels = [
            Student::TRANSFERRED_OUT => 'Transferred Out',
            Student::WITHDRAWN => 'Withdrawn',
            Student::DROPPED => 'Dropped / NLPA',
        ];
        $leftRows = [];
        foreach ($leftLabels as $key => $label) {
            $count = $leftPanelCounts[$key];
            $leftRows[] = [
                'key' => $key,
                'label' => $label,
                'count' => $count,
                'percent' => $percentage($count, $leftTotal),
                'filter' => ['student_status' => $key],
            ];
        }
        $leftRows[] = [
            'key' => 'total',
            'label' => 'Total left',
            'count' => $leftPanelTotal,
            'percent' => $leftTotal > 0 ? 100.0 : 0.0,
            'filter' => ['population' => 'left'],
            'total' => true,
        ];

        $typeRows = [];
        foreach (Student::ENROLLMENT_TYPE_LABELS as $key => $label) {
            $count = $typeCounts[$key];
            $typeRows[] = [
                'key' => $key,
                'label' => $label,
                'count' => $count,
                'percent' => $percentage($count, $enrolledTotal),
                'filter' => ['enrollment_type' => $key],
            ];
        }
        $typeRows[] = [
            'key' => 'not_classified',
            'label' => 'Not classified',
            'count' => $typeCounts['not_classified'],
            'percent' => $percentage($typeCounts['not_classified'], $enrolledTotal),
            'filter' => ['enrollment_type' => '__not_classified'],
        ];
        $typeRows[] = [
            'key' => 'total',
            'label' => 'Total enrolled',
            'count' => $typeTotal,
            'percent' => $enrolledTotal > 0 ? 100.0 : 0.0,
            'filter' => [],
            'total' => true,
        ];

        $checks = [];
        $check = static function (string $label, int|float $actual, int|float $expected) use (&$checks): void {
            if ($actual !== $expected) {
                $checks[] = $label.' ('.$actual.') does not match expected '.$expected.'.';
            }
        };
        $check('Grade table grand total', $grandTotal, $enrolledTotal);
        $check('Sex columns total', $sexTotal, $enrolledTotal);
        $check('Enrollment type panel total', $typeTotal, $enrolledTotal);
        $check('Left panel total', $leftPanelTotal, $leftTotal);
        $check('Enrolled plus left registered total', $enrolledTotal + $leftTotal, $registeredTotal);
        foreach ($bandTallies as $bandKey => $tally) {
            $bandExpected = collect($gradesByBand[$bandKey]['levels'] ?? [])
                ->sum(fn (string $grade) => ($gradeTallies[$grade]['official'] ?? 0) + ($gradeTallies[$grade]['temporary'] ?? 0));
            $check($gradesByBand[$bandKey]['label'].' subtotal', $tally['official'] + $tally['temporary'], $bandExpected);
        }
        foreach ($strandTotals as $grade => $strands) {
            $strandTotal = collect($strands)->sum(fn (array $tally) => $tally['official'] + $tally['temporary']);
            $gradeTotal = ($gradeTallies[$grade]['official'] ?? 0) + ($gradeTallies[$grade]['temporary'] ?? 0);
            $check($grade.' strand subtotal', $strandTotal, $gradeTotal);
        }
        $bandGrandTotal = collect($bandTallies)->sum(fn (array $tally) => $tally['official'] + $tally['temporary']);
        $check('Band subtotals total', $bandGrandTotal, $grandTotal);
        if ($enrolledTotal > 0 && abs(array_sum($gradePercentages) - 100.0) > 0.6) {
            $checks[] = 'Grade percentages sum to '.number_format(array_sum($gradePercentages), 1).'% instead of 100.0%.';
        }
        if ($enrolledTotal > 0 && abs(array_sum($bandPercentages) - 100.0) > 0.2) {
            $checks[] = 'Band percentages sum to '.number_format(array_sum($bandPercentages), 1).'% instead of 100.0%.';
        }
        $reconciliation = [
            'ok' => $checks === [],
            'message' => $enrolledTotal.' enrolled + '.$leftTotal.' left = '.$registeredTotal.' registered this year',
            'errors' => $checks,
        ];
        $tableRows = collect($summaryRows)
            ->filter(fn (array $row) => in_array($row['kind'], ['grade', 'strand', 'grand_total'], true))
            ->map(fn (array $row) => array_map(
                static fn (int|float|string $cell) => is_string($cell) ? $cell : (string) $cell,
                self::summaryCells($row, ! $sexRecorded),
            ))
            ->values()
            ->all();

        return [
            'columns' => [
                'Grade / strand', 'Officially enrolled', 'Temporarily enrolled', 'Total enrolled',
                'Male', 'Female', ...($sexRecorded ? [] : ['Sex not recorded']), '% of school',
            ],
            'rows' => $tableRows,
            'summary_rows' => $summaryRows,
            'summary_panels' => [
                [
                    'key' => 'left',
                    'title' => 'Left this year',
                    'share_label' => '% of left',
                    'rows' => $leftRows,
                ],
                [
                    'key' => 'enrollment_type',
                    'title' => 'Enrollment type',
                    'share_label' => '% of enrolled',
                    'rows' => $typeRows,
                ],
            ],
            'charts' => [
                'enrollment' => [
                    ['label' => 'Officially enrolled', 'count' => (int) $enrolledStatusGroups
                        ->firstWhere('enrollment_status', Student::OFFICIALLY_ENROLLED)?->aggregate],
                    ['label' => 'Temporarily enrolled', 'count' => (int) $enrolledStatusGroups
                        ->firstWhere('enrollment_status', Student::TEMPORARILY_ENROLLED)?->aggregate],
                ],
                'sex' => [
                    ['label' => 'Male', 'count' => $grand['male']],
                    ['label' => 'Female', 'count' => $grand['female']],
                    ...($sexRecorded ? [] : [['label' => 'Sex not recorded', 'count' => $grand['unrecorded']]]),
                ],
                'grades' => collect($gradeTallies)->map(fn (array $tally, string $grade) => [
                    'label' => $grade,
                    'count' => $tally['official'] + $tally['temporary'],
                ])->filter(fn (array $row) => $row['count'] > 0)->values()->all(),
            ],
            'totals' => [
                'enrolled' => $enrolledTotal,
                'left' => $leftTotal,
                'registered' => $registeredTotal,
                'official' => (int) $enrolledStatusGroups->firstWhere('enrollment_status', Student::OFFICIALLY_ENROLLED)?->aggregate,
                'temporary' => (int) $enrolledStatusGroups->firstWhere('enrollment_status', Student::TEMPORARILY_ENROLLED)?->aggregate,
                'male' => $grand['male'],
                'female' => $grand['female'],
                'unrecorded' => $grand['unrecorded'],
            ],
            'reconciliation' => $reconciliation,
            'summary' => [
                ['label' => 'Total enrolled', 'value' => (string) $enrolledTotal],
                ['label' => 'Left this year', 'value' => (string) $leftTotal],
                ['label' => 'Registered this year', 'value' => (string) $registeredTotal],
            ],
            'panels' => [
                [
                    'title' => 'Left this year',
                    'columns' => ['Category', 'Count', '% of left'],
                    'rows' => array_map(fn (array $row) => [
                        $row['label'], (string) $row['count'], number_format($row['percent'], 1).'%',
                    ], $leftRows),
                ],
                [
                    'title' => 'Enrollment type',
                    'columns' => ['Category', 'Count', '% of enrolled'],
                    'rows' => array_map(fn (array $row) => [
                        $row['label'], (string) $row['count'], number_format($row['percent'], 1).'%',
                    ], $typeRows),
                ],
                ...(($candidatePanel = self::candidatePanel($scope, $year, $filters)) !== null ? [$candidatePanel] : []),
            ],
            'wide' => true,
            'empty' => $registeredTotal === 0,
            'empty_message' => 'No learners are registered for this active school year within this report scope. '
                .'The Registrar creates the student records through enrollment or learner import.',
            'sex_recorded' => $sexRecorded,
            'sex_note' => $sexRecorded ? 'Sex recorded for all learners' : null,
            'hide_empty_grades' => $hideEmptyGrades,
        ];
    }

    /** @param  array<string, mixed>  $filters */
    private static function occupancy(?User $scope, string $year, array $filters): array
    {
        $sectionsQuery = Section::query()
            ->with('adviser:id,name')
            ->where('academic_year', $year);
        if ($scope !== null) {
            $sectionsQuery->whereIn('grade_level', SchoolHeadScope::levelsFor($scope))->where('is_finalized', true);
        }
        if (filled($filters['grade_level'] ?? null)) {
            $sectionsQuery->where('grade_level', $filters['grade_level']);
        }
        if (filled($filters['section'] ?? null)) {
            $sectionsQuery->whereKey($filters['section']);
        }
        if (filled($filters['strand'] ?? null)) {
            self::whereStrand($sectionsQuery, (string) $filters['strand'], 'strand');
        }
        if (in_array($filters['status'] ?? null, [Section::DRAFT, Section::FINALIZED], true)) {
            $sectionsQuery->where('is_finalized', $filters['status'] === Section::FINALIZED);
        }
        $sections = $sectionsQuery->orderBy('grade_level')->orderBy('strand')->orderBy('name')->get()
            ->when(filled($filters['strand'] ?? null), fn (Collection $rows) => $rows->filter(
                fn (Section $section) => Strand::normalise($section->strand) === $filters['strand']
            )->values());

        $counts = self::enrolledQuery($scope, $year, [])
            ->whereNotNull('section_id')
            ->selectRaw('section_id, gender, count(*) as aggregate')
            ->groupBy('section_id', 'gender')
            ->get()
            ->groupBy('section_id');

        $placementFilters = array_intersect_key($filters, array_flip(['grade_level', 'strand']));
        $unplaced = self::enrolledQuery($scope, $year, $placementFilters)
            ->leftJoin('sections as report_sections', function ($join) use ($year) {
                $join->on('students.section_id', '=', 'report_sections.id')
                    ->where('report_sections.academic_year', '=', $year);
            })
            ->where(function ($query) {
                $query->whereNull('students.section_id')
                    ->orWhereNull('report_sections.id')
                    ->orWhere('report_sections.is_finalized', false);
            })
            ->count('students.id');

        $rows = $sections->map(function (Section $section) use ($counts) {
            $groups = $counts->get($section->id, collect());
            $male = (int) $groups->filter(fn ($row) => self::sexKey($row->gender) === 'male')->sum('aggregate');
            $female = (int) $groups->filter(fn ($row) => self::sexKey($row->gender) === 'female')->sum('aggregate');
            $assigned = (int) $groups->sum('aggregate');

            return [
                $section->grade_level,
                $section->strandLabel() ?? '—',
                $section->name.($section->is_finalized ? '' : ' (Draft)'),
                $section->adviser?->name ?? '—',
                (string) $section->capacity,
                (string) $assigned,
                (string) max(0, $section->capacity - $assigned),
                (string) $male,
                (string) $female,
                $section->statusLabel(),
                $assigned < $section->minimumStudents() ? 'Below finalize minimum' : ($assigned >= $section->capacity ? 'At capacity' : '—'),
            ];
        })->all();

        return [
            'columns' => ['Grade', 'Strand', 'Section', 'Adviser', 'Capacity', 'Assigned', 'Open seats', 'Male', 'Female', 'State', 'Flag'],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Sections', 'value' => (string) $sections->count()],
                ['label' => 'Enrolled learners without a finalized placement', 'value' => (string) $unplaced],
            ],
            'wide' => true,
            'note_line' => $scope === null ? null : $unplaced.' enrolled learner(s) are unassigned or in draft sections; School Head reports list finalized sections only.',
            'empty' => $sections->isEmpty() && $unplaced === 0,
            'empty_message' => $scope === null
                ? 'No sections exist for this active school year. The Registrar creates sections in Sectioning.'
                : 'No finalized sections exist within this School Head scope yet. The Registrar finalizes the sectioning board.',
        ];
    }

    /** @param  array<string, mixed>  $filters */
    private static function requirements(?User $scope, string $year, array $filters): array
    {
        $students = self::enrolledQuery($scope, $year, $filters)
            ->where('enrollment_status', Student::TEMPORARILY_ENROLLED)
            ->with(['section', 'application.documents', 'directDocuments'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $rows = $students->flatMap(function (Student $student) {
            $documents = $student->application !== null
                ? $student->fulfillmentDocuments()->filter(fn (AdmissionDocument $document) => ! $document->isVerified())
                : $student->directDocuments->filter(fn (AdmissionDocument $document) => ! $document->isVerified());

            return $documents->map(fn (AdmissionDocument $document) => [
                'learner' => $student->fullName(),
                'student_no' => $student->student_no,
                'grade' => $student->grade_level,
                'section' => $student->section?->displayName(),
                'document' => EnrollmentStatusPresenter::documentName($student->application, $document->doc_key),
                'state' => AdmissionDocument::FULFILLMENT_LABELS[$document->fulfillmentState()],
                'deadline' => $document->to_follow_deadline?->format('M j, Y') ?? '—',
                'days' => $document->daysToDeadline(),
                'source' => $student->sourceLabel(),
                'state_key' => $document->fulfillmentState(),
            ]);
        })->sortBy(fn (array $row) => sprintf(
            '%d-%011d-%s',
            match ($row['state_key']) {
                AdmissionDocument::FULFILLMENT_OVERDUE => 0,
                AdmissionDocument::FULFILLMENT_DUE_SOON => 1,
                AdmissionDocument::FULFILLMENT_RECEIVED => 2,
                AdmissionDocument::FULFILLMENT_PENDING => 3,
                default => 4,
            },
            ($row['days'] ?? 99999) + 100000,
            $row['student_no'],
        ))->values();

        return [
            'columns' => ['Learner', 'Student No.', 'Grade', 'Section', 'Requirement', 'Fulfillment state', 'Deadline', 'Source'],
            'rows' => $rows->map(fn (array $row) => [
                $row['learner'], $row['student_no'], $row['grade'], $row['section'], $row['document'],
                $row['state'], $row['deadline'], $row['source'],
            ])->all(),
            'summary' => [['label' => 'Outstanding requirements', 'value' => (string) $rows->count()]],
            'empty' => $rows->isEmpty(),
            'empty_message' => 'No temporarily enrolled learner has an outstanding requirement in this scope. '
                .'The Registrar raises, receives and verifies enrollment documents.',
        ];
    }

    /** @param  array<string, mixed>  $filters */
    private static function pipeline(?User $scope, string $year, array $filters): array
    {
        $query = AdmissionApplication::query()
            ->where('academic_year', $year)
            ->whereNotNull('submitted_at');
        if ($scope !== null) {
            $bands = self::admissionBands(SchoolHeadScope::levelsFor($scope));
            $query->whereIn('grade_level', $bands);
        }
        if (filled($filters['grade_level'] ?? null)) {
            $query->where('grade_level', self::admissionBand($filters['grade_level']));
        }
        if (filled($filters['strand'] ?? null)) {
            self::whereStrand($query, (string) $filters['strand'], 'admission_applications.shs_strand');
        }
        if (array_key_exists($filters['status'] ?? '', AdmissionApplication::REVIEW_STATUSES)) {
            $query->where('review_status', $filters['status']);
        }

        $groups = $query
            ->selectRaw('review_status, is_walk_in, resubmission, count(*) as aggregate, min(submitted_at) as oldest')
            ->groupBy('review_status', 'is_walk_in', 'resubmission')
            ->get();
        $counts = [];
        $oldest = [];
        foreach ($groups as $group) {
            $status = (string) $group->review_status;
            $counts[$status] = ($counts[$status] ?? 0) + (int) $group->aggregate;
            $oldest[$status] = collect([$oldest[$status] ?? null, $group->oldest])->filter()->min();
            $source = (bool) $group->is_walk_in ? 'walk_in' : 'online';
            $counts[$status.'_'.$source] = ($counts[$status.'_'.$source] ?? 0) + (int) $group->aggregate;
            if ($status === AdmissionApplication::REVIEW_PENDING && (bool) $group->resubmission) {
                $counts[$status.'_resubmission'] = ($counts[$status.'_resubmission'] ?? 0) + (int) $group->aggregate;
            }
        }

        $core = [
            AdmissionApplication::REVIEW_PENDING,
            AdmissionApplication::REVIEW_AWAITING_ONSITE,
            AdmissionApplication::REVIEW_AWAITING_PAYMENT,
            AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED,
            AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED,
        ];
        $rows = collect($core)->map(fn (string $status) => [
            AdmissionApplication::REVIEW_STATUSES[$status],
            (string) ($counts[$status] ?? 0),
            (string) ($counts[$status.'_online'] ?? 0),
            (string) ($counts[$status.'_walk_in'] ?? 0),
            isset($oldest[$status]) ? Carbon::parse($oldest[$status])->startOfDay()->diffInDays(now()->startOfDay()).' days' : '—',
        ])->all();

        $apart = [
            AdmissionApplication::REVIEW_FOR_RESUBMISSION,
            AdmissionApplication::REVIEW_REJECTED,
            AdmissionApplication::REVIEW_EXPIRED,
        ];
        $panels = [[
            'title' => 'Separate outcomes',
            'columns' => ['Status', 'Applications'],
            'rows' => collect($apart)->map(fn (string $status) => [
                AdmissionApplication::REVIEW_STATUSES[$status],
                (string) ($counts[$status] ?? 0),
            ])->all(),
        ], [
            'title' => 'Pending Review — Resubmission',
            'columns' => ['Pending Review applications marked for resubmission'],
            'rows' => [[(string) ($counts[AdmissionApplication::REVIEW_PENDING.'_resubmission'] ?? 0)]],
        ]];
        $total = array_sum(array_map(fn (string $status) => $counts[$status] ?? 0, [...$core, ...$apart]));

        return [
            'columns' => ['Review stage', 'Applications', 'Online', 'Walk-in', 'Oldest item age'],
            'rows' => $rows,
            'panels' => $panels,
            'summary' => [
                ['label' => 'Submitted applications', 'value' => (string) $total],
                ['label' => 'Online', 'value' => (string) $groups->filter(fn ($row) => ! (bool) $row->is_walk_in)->sum('aggregate')],
                ['label' => 'Walk-in', 'value' => (string) $groups->filter(fn ($row) => (bool) $row->is_walk_in)->sum('aggregate')],
            ],
            'note_line' => 'This report counts submitted admission applications, never enrolled learners; do not add it to the Enrollment Summary.',
            'empty' => $total === 0,
            'empty_message' => 'No submitted admission applications are in the Registrar pipeline for this scope. '
                .'The Registrar receives online and walk-in applications.',
        ];
    }

    /** @param  array<string, mixed>  $filters */
    private static function candidatePanel(?User $scope, string $year, array $filters): ?array
    {
        $nextYear = PromotionRollover::nextAcademicYear($year);
        $query = EnrollmentCandidate::query()
            ->where('from_academic_year', $year)
            ->where('to_academic_year', $nextYear)
            ->whereIn('status', [
                EnrollmentCandidate::CANDIDATE,
                EnrollmentCandidate::INTENT_CONFIRMED,
                EnrollmentCandidate::DECLINED,
            ]);
        if ($scope !== null) {
            $query->whereHas('student', fn (Builder $students) => $students->whereIn(
                'grade_level',
                SchoolHeadScope::levelsFor($scope),
            ));
        }
        if (filled($filters['grade_level'] ?? null)) {
            $query->whereHas('student', fn (Builder $students) => $students->where('grade_level', $filters['grade_level']));
        }
        if (filled($filters['section'] ?? null)) {
            $query->whereHas('student', fn (Builder $students) => $students->where('section_id', $filters['section']));
        }
        if (filled($filters['strand'] ?? null)) {
            $query->whereHas('student', fn (Builder $students) => self::whereStrand($students, (string) $filters['strand']));
        }
        $counts = $query->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $total = (int) $counts->sum();

        if ($total === 0) {
            return null;
        }

        return [
            'title' => 'Returning next year (intent, not enrollment)',
            'columns' => ['Family intent', 'Learners'],
            'rows' => [
                ['Confirmed', (string) (int) ($counts[EnrollmentCandidate::INTENT_CONFIRMED] ?? 0)],
                ['Declined', (string) (int) ($counts[EnrollmentCandidate::DECLINED] ?? 0)],
                ['Unanswered', (string) (int) ($counts[EnrollmentCandidate::CANDIDATE] ?? 0)],
            ],
        ];
    }

    private static function studentQuery(?User $scope, string $year, array $filters): Builder
    {
        $query = Student::query()->where('students.academic_year', $year);
        if ($scope !== null) {
            $query->whereIn('students.grade_level', SchoolHeadScope::levelsFor($scope));
        }
        if (filled($filters['grade_level'] ?? null)) {
            $query->where('students.grade_level', $filters['grade_level']);
        }
        if (filled($filters['section'] ?? null)) {
            $query->where('students.section_id', $filters['section']);
        }
        if (filled($filters['strand'] ?? null)) {
            self::whereStrand($query, (string) $filters['strand'], 'students.strand');
        }
        if (filled($filters['status'] ?? null) && array_key_exists($filters['status'], Student::STUDENT_STATUS_LABELS)) {
            $query->where('students.student_status', $filters['status']);
        }

        return $query;
    }

    private static function enrolledQuery(?User $scope, string $year, array $filters): Builder
    {
        $query = Student::query()->countsAsEnrolled()->where('students.academic_year', $year);
        if ($scope !== null) {
            $query->whereIn('students.grade_level', SchoolHeadScope::levelsFor($scope));
        }
        if (filled($filters['grade_level'] ?? null)) {
            $query->where('students.grade_level', $filters['grade_level']);
        }
        if (filled($filters['section'] ?? null)) {
            $query->where('students.section_id', $filters['section']);
        }
        if (filled($filters['strand'] ?? null)) {
            self::whereStrand($query, (string) $filters['strand'], 'students.strand');
        }
        if (filled($filters['status'] ?? null) && array_key_exists($filters['status'], Student::STUDENT_STATUS_LABELS)) {
            $query->where('students.student_status', $filters['status']);
        }

        return $query;
    }

    private static function whereStrand(Builder $query, string $strand, string $column = 'strand'): Builder
    {
        return $query->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER('.$column.')'), self::strandValues($strand));
    }

    /** @return array<int, string> */
    private static function strandValues(string $strand): array
    {
        $definition = Strand::find($strand);

        return collect([
            $definition['code'] ?? $strand,
            $definition['full'] ?? null,
            ...((array) ($definition['aliases'] ?? [])),
        ])->filter()->map(fn (string $value) => mb_strtolower($value))->unique()->values()->all();
    }

    /** @return array<string, mixed> */
    private static function emptyTally(): array
    {
        return ['official' => 0, 'temporary' => 0, 'male' => 0, 'female' => 0, 'unrecorded' => 0];
    }

    /**
     * The School Head's configured band keys are the only source for report
     * grouping, keeping Elementary/JHS/SHS assignment aligned across portals.
     *
     * @return array<int, array{key: string, label: string, levels: array<int, string>}>
     */
    private static function reportBands(): array
    {
        return collect((array) config('mmsc.school_head.scopes', []))
            ->map(fn (array $definition, string $key) => [
                'key' => $key,
                'label' => preg_replace('/ School$/', '', (string) ($definition['label'] ?? $key)),
                'levels' => array_values(array_intersect(self::GRADES, (array) ($definition['levels'] ?? []))),
            ])
            ->values()
            ->all();
    }

    /** Convert a controller-validated or query-string boolean without truthy-string surprises. */
    private static function filterBoolean(mixed $value, bool $default): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    /** @param  array<string, mixed>  $row
     *  @return array<int, int|float|string>
     */
    private static function summaryCells(array $row, bool $showUnrecorded): array
    {
        return [
            $row['kind'] === 'strand'
                ? ($row['grade_level'] ?? '').' — '.$row['label']
                : $row['label'],
            $row['official'],
            $row['temporary'],
            $row['enrolled'],
            $row['male'],
            $row['female'],
            ...($showUnrecorded ? [$row['unrecorded']] : []),
            $row['percent'],
        ];
    }

    private static function sexKey(?string $gender): string
    {
        return match (mb_strtolower(trim((string) $gender))) {
            'male', 'm' => 'male',
            'female', 'f' => 'female',
            default => 'unrecorded',
        };
    }

    /** @param  array<string, mixed>  $tally */
    private static function tallyRow(string $label, array $tally): array
    {
        return [
            $label,
            (string) $tally['official'],
            (string) $tally['temporary'],
            (string) ($tally['official'] + $tally['temporary']),
            (string) $tally['male'],
            (string) $tally['female'],
            (string) $tally['unrecorded'],
        ];
    }

    /** @param  array<string, mixed>  $target
     *  @param  array<string, mixed>  $source
     *  @return array<string, mixed>
     */
    private static function addTally(array $target, array $source): array
    {
        foreach ($target as $key => $value) {
            $target[$key] += $source[$key] ?? 0;
        }

        return $target;
    }

    /** @param  array<int, string>  $levels
     *  @return array<int, string>
     */
    private static function admissionBands(array $levels): array
    {
        $bands = [];
        foreach ($levels as $level) {
            $number = (int) filter_var($level, FILTER_SANITIZE_NUMBER_INT);
            $bands[] = $number <= 6 ? 'elem' : ($number <= 10 ? 'jhs' : 'shs');
        }

        return array_values(array_unique($bands));
    }

    private static function admissionBand(string $grade): string
    {
        $number = (int) filter_var($grade, FILTER_SANITIZE_NUMBER_INT);

        return $number <= 6 ? 'elem' : ($number <= 10 ? 'jhs' : 'shs');
    }

    /** @param  array<string, mixed>  $filters */
    private static function describeFilters(array $filters): string
    {
        return collect($filters)->reject(fn (mixed $value) => $value === null || $value === '')
            ->map(fn (mixed $value, string $key) => ucfirst(str_replace('_', ' ', $key)).': '.(
                $key === 'hide_empty_grades'
                    ? (self::filterBoolean($value, true) ? 'Yes' : 'No')
                    : $value
            ))
            ->implode(' · ') ?: 'No filters';
    }
}
