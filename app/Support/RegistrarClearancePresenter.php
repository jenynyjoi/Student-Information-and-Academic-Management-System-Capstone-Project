<?php

namespace App\Support;

use App\Models\Student;
use App\Models\StudentClearance;
use Illuminate\Support\Collection;

/**
 * The Registrar's consolidated view of the seven-office clearance.
 *
 * **THIS SCREEN IS MONITORING, NOT A CONTROL PANEL.** The Registrar consolidates;
 * each department signs its own row, and the School Head signs last. There is no
 * payload key here that a Registrar could toggle and no endpoint behind it — the
 * mockup this replaced invited exactly that with a "click to toggle" hint over
 * clickable marks, which would have let one office quietly clear six others.
 *
 * SIX PRECEDING OFFICES PLUS ONE FINAL SIGNATORY, NEVER "SEVEN DEPARTMENTS".
 * Accounting, Registrar, Canteen, Guidance, Library and the Class Adviser clear
 * in any order; the School Head signs only once all six have. Both numbers are
 * derived from `mmsc.clearance.departments` through
 * {@see SchoolHeadClearance::precedingOffices()} rather than written down again,
 * so this screen and the School Head's own can never disagree about how many
 * offices there are.
 *
 * A completed learner reads **7 / 7 Complete — CLEARED**: the six, plus the
 * final sign-off. The distinction matters because "7 of 7 departments" would
 * describe a flat list of seven peers, and the seventh is not a peer — it is the
 * signature the other six are a precondition for.
 *
 * Counted at request time, never stored, like every other clearance surface in
 * this system.
 */
final class RegistrarClearancePresenter
{
    /* ---- The three overall states a learner can be in ---- */

    public const CLEARED = 'CLEARED';

    public const PENDING = 'PENDING';

    public const ON_HOLD = 'ON HOLD';

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATE_COLORS = [
        self::CLEARED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::PENDING => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::ON_HOLD => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ];

    /**
     * Icons and officers per office, for the tally cards. Display only — the
     * office keys themselves come from config.
     *
     * @var array<string, array{icon: string, short: string}>
     */
    private const CHROME = [
        'accounting' => ['icon' => 'solar:wallet-bold', 'short' => 'Acct.'],
        'registrar' => ['icon' => 'solar:folder-bold', 'short' => 'Reg.'],
        'canteen' => ['icon' => 'solar:chef-hat-bold', 'short' => 'Cant.'],
        'guidance' => ['icon' => 'solar:user-heart-bold', 'short' => 'Guid.'],
        'library' => ['icon' => 'solar:book-bold', 'short' => 'Lib.'],
        'adviser' => ['icon' => 'solar:user-id-bold', 'short' => 'Adv.'],
        'school_head' => ['icon' => 'solar:shield-user-bold', 'short' => 'Head'],
    ];

    /** @return array<string, mixed> */
    /**
     * The matrix with no learners in it — the seed for a Clearance Sign-Off
     * tab nobody has opened yet; see {@see SectioningPresenter::blank()}.
     *
     * The office lists are real, because they are derived from config and cost
     * no query, and because the six-plus-one structure is the one thing on this
     * screen that must never be wrong even momentarily.
     *
     * @return array<string, mixed>
     */
    public static function blank(string $academicYear): array
    {
        $preceding = SchoolHeadClearance::precedingOffices();

        return [
            'academic_year' => $academicYear,
            'preceding' => self::officeChrome($preceding),
            'final' => self::finalChrome(),
            'preceding_count' => count($preceding),
            'total_count' => count($preceding) + 1,
            'rows' => [],
            'tally' => [],
            'stats' => [
                'learners' => 0,
                'cleared' => 0,
                'pending' => 0,
                'on_hold' => 0,
                'ready_for_head' => 0,
            ],
            'filters' => [
                'sections' => [],
                'grade_levels' => [],
                'strands' => [],
                'shs_levels' => array_values((array) config('mmsc.academic_terms.term_based_grades', [])),
            ],
        ];
    }

    /**
     * @param  array<string, string>  $preceding
     * @return array<int, array<string, mixed>>
     */
    private static function officeChrome(array $preceding): array
    {
        return collect($preceding)
            ->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'short' => self::CHROME[$key]['short'] ?? $label,
                'icon' => self::CHROME[$key]['icon'] ?? 'solar:check-circle-bold',
            ])
            ->values()->all();
    }

    /** @return array<string, mixed> */
    private static function finalChrome(): array
    {
        return [
            'key' => SchoolHeadClearance::DEPARTMENT,
            'label' => (string) config('mmsc.clearance.departments.school_head', 'School Head'),
            'short' => self::CHROME['school_head']['short'],
            'icon' => self::CHROME['school_head']['icon'],
            'note' => 'Final Sign-Off',
        ];
    }

    public static function payload(string $academicYear): array
    {
        $students = self::students($academicYear);
        $rows = $students->map(fn (Student $s) => self::learner($s))->values();

        $preceding = SchoolHeadClearance::precedingOffices();

        return [
            'academic_year' => $academicYear,

            // The six, then the seventh — kept in separate keys so no view can
            // accidentally render them as one flat list of peers.
            'preceding' => self::officeChrome($preceding),
            'final' => self::finalChrome(),

            'preceding_count' => count($preceding),
            'total_count' => count($preceding) + 1,

            'rows' => $rows->all(),
            'tally' => self::tally($students, $rows),
            'stats' => self::stats($rows),
            'filters' => self::filters($students),
        ];
    }

    /** @return Collection<int, Student> */
    private static function students(string $academicYear): Collection
    {
        return Student::query()
            ->with(['section', 'clearances.updatedBy'])
            ->where('academic_year', $academicYear)
            ->orderBy('grade_level')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    /* ------------------------------------------------------------------
     | Rows
     |----------------------------------------------------------------- */

    /** @return array<string, mixed> */
    private static function learner(Student $student): array
    {
        $offices = self::officeStates($student);
        $preceding = collect($offices)->reject(fn (array $o) => $o['final']);

        $precedingCleared = $preceding->where('cleared', true)->count();
        $allCleared = collect($offices)->every(fn (array $o) => $o['cleared']);
        $holds = collect($offices)->where('held', true)->values();

        $state = match (true) {
            $allCleared => self::CLEARED,
            $holds->isNotEmpty() => self::ON_HOLD,
            default => self::PENDING,
        };

        $total = count($offices);
        $cleared = collect($offices)->where('cleared', true)->count();

        return [
            'id' => $student->id,
            'name' => $student->fullName(),
            'student_no' => $student->student_no,
            'section' => $student->section?->displayName(),
            'grade_level' => $student->grade_level,
            'strand' => $student->strand,
            'level_label' => SchoolHeadPortalPresenter::levelLabel($student),

            'offices' => $offices,

            /*
             * "7 / 7 Complete" — the six preceding offices plus the final
             * sign-off. Written as one string here rather than assembled in the
             * view, so the wording cannot drift between the matrix and the
             * learner drawer.
             */
            'progress' => $cleared.' / '.$total,
            'progress_label' => $cleared === $total
                ? $total.' / '.$total.' Complete'
                : $cleared.' / '.$total.' Complete',
            'percent' => $total === 0 ? 0 : (int) round($cleared / $total * 100),

            'preceding_cleared' => $precedingCleared,
            'preceding_total' => $preceding->count(),
            'preceding_label' => $precedingCleared.' / '.$preceding->count(),

            // Eligibility for the seventh signature — the thing this screen is
            // ultimately monitoring readiness for.
            'ready_for_head' => $precedingCleared === $preceding->count(),

            'state' => $state,
            'state_bg' => self::STATE_COLORS[$state]['bg'],
            'state_fg' => self::STATE_COLORS[$state]['fg'],
            'bar_color' => match ($state) {
                self::CLEARED => '#22c55e',
                self::ON_HOLD => '#dc2626',
                default => '#f29c35',
            },

            /*
             * Which office is holding, and why. Named rather than counted: the
             * spec's whole point is that the Registrar should be able to read
             * "Accounting — Outstanding balance" off the row instead of opening
             * each learner to find out who to chase.
             */
            'holds' => $holds->map(fn (array $o) => [
                'label' => $o['label'],
                'reason' => $o['reason'] ?: 'On hold — no reason recorded',
            ])->all(),

            'held_by' => $holds->isEmpty()
                ? null
                : $holds->map(fn (array $o) => $o['label'].' — '.($o['reason'] ?: 'on hold'))->implode('; '),

            'awaiting' => collect($offices)
                ->filter(fn (array $o) => ! $o['cleared'] && ! $o['held'])
                ->pluck('label')->values()->all(),

            // The applicable cycle — for Senior High a term, everywhere else
            // the school year. Never a quarter: this system does not run them.
            'cycle' => AcademicTerm::cycleFor($student),
        ];
    }

    /**
     * Every office's position, the six first and the School Head last.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function officeStates(Student $student): array
    {
        $final = SchoolHeadClearance::DEPARTMENT;

        return collect(StudentClearance::departments())
            ->map(function (string $label, string $key) use ($student, $final) {
                $row = $student->clearanceFor($key);
                $status = $row?->status ?? StudentClearance::PENDING;

                return [
                    'key' => $key,
                    'label' => $label,
                    'short' => self::CHROME[$key]['short'] ?? $label,
                    'final' => $key === $final,

                    'status' => $status,
                    'status_label' => StudentClearance::STATUS_LABELS[$status] ?? 'Pending',
                    'cleared' => $status === StudentClearance::CLEARED,

                    // Uncleared is "this office has an unresolved obligation";
                    // pending is "this office has not answered yet". Collapsing
                    // them would tell the Registrar a learner is held when
                    // nobody has looked, and send a family to settle nothing.
                    'held' => $status === StudentClearance::UNCLEARED,

                    'mark' => match ($status) {
                        StudentClearance::CLEARED => '●',
                        StudentClearance::UNCLEARED => '⚠',
                        default => '○',
                    },
                    'mark_color' => match ($status) {
                        StudentClearance::CLEARED => '#16a34a',
                        StudentClearance::UNCLEARED => '#dc2626',
                        default => '#cbd5e1',
                    },

                    // The office's own words, passed through untouched.
                    'reason' => $status === StudentClearance::CLEARED ? null : $row?->reason,
                    'remarks' => $status === StudentClearance::CLEARED ? $row?->reason : null,

                    /*
                     * `signed_by` is only ever the person who *cleared* it.
                     * `updated_by` is set by any write to the row — including a
                     * hold, or an office reverting its own sign-off — so
                     * surfacing it as "Signed by" would put a signature against
                     * a clearance nobody has given. The last person to touch a
                     * still-open row is a different, weaker fact, and it is
                     * reported as one.
                     */
                    'signed_by' => $status === StudentClearance::CLEARED ? $row?->updatedBy?->name : null,
                    'signed_at' => $status === StudentClearance::CLEARED
                        ? $row?->updated_at?->format('M d, Y · g:i A')
                        : null,

                    'updated_by' => $status === StudentClearance::CLEARED ? null : $row?->updatedBy?->name,
                    'updated_at' => $row?->updated_at?->format('M d, Y · g:i A'),

                    'title' => $label.' — '.match ($status) {
                        StudentClearance::CLEARED => 'cleared',
                        StudentClearance::UNCLEARED => 'on hold'.($row?->reason ? ': '.$row->reason : ''),
                        default => 'awaiting sign-off',
                    },
                ];
            })
            ->values()
            ->all();
    }

    /* ------------------------------------------------------------------
     | Cards and filters
     |----------------------------------------------------------------- */

    /**
     * Per-office progress. The six preceding offices carry `final => false`;
     * the School Head card carries `final => true` so the view can set it apart
     * rather than rendering seven identical cards.
     *
     * @param  Collection<int, Student>  $students
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private static function tally(Collection $students, Collection $rows): array
    {
        $total = $students->count();

        return collect(StudentClearance::departments())
            ->map(function (string $label, string $key) use ($students, $total, $rows) {
                $cleared = $students->filter(
                    fn (Student $s) => $s->clearanceFor($key)?->status === StudentClearance::CLEARED
                )->count();

                $held = $students->filter(
                    fn (Student $s) => $s->clearanceFor($key)?->status === StudentClearance::UNCLEARED
                )->count();

                $percent = $total === 0 ? 0 : (int) round($cleared / $total * 100);
                $isFinal = $key === SchoolHeadClearance::DEPARTMENT;

                return [
                    'key' => $key,
                    'label' => $label,
                    'icon' => self::CHROME[$key]['icon'] ?? 'solar:check-circle-bold',
                    'final' => $isFinal,

                    // The School Head's card says what it is waiting on rather
                    // than naming an officer, because that is the useful fact:
                    // how many learners have their six and are sitting unsigned.
                    'note' => $isFinal
                        ? $rows->where('ready_for_head', true)->where('state', '!=', self::CLEARED)->count()
                            .' awaiting the final signature'
                        : ($held > 0 ? $held.' on hold' : 'No holds'),

                    'cleared' => $cleared,
                    'held' => $held,
                    'total' => $total,
                    'ratio' => $cleared.' / '.$total,
                    'percent' => $percent,
                    'color' => match (true) {
                        $total === 0 => '#cbd5e1',
                        $percent === 100 => '#16a34a',
                        $percent >= 75 => '#65a30d',
                        $percent >= 40 => '#f29c35',
                        default => '#dc2626',
                    },
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private static function stats(Collection $rows): array
    {
        return [
            'learners' => $rows->count(),
            'cleared' => $rows->where('state', self::CLEARED)->count(),
            'pending' => $rows->where('state', self::PENDING)->count(),
            'on_hold' => $rows->where('state', self::ON_HOLD)->count(),
            'ready_for_head' => $rows->where('ready_for_head', true)->where('state', '!=', self::CLEARED)->count(),
        ];
    }

    /**
     * Only the filters this screen actually needs: section, grade level, and —
     * for Senior High — strand. The spec is explicit about not adding more.
     *
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    private static function filters(Collection $students): array
    {
        return [
            'sections' => $students->map(fn (Student $s) => $s->section?->displayName())
                ->filter()->unique()->sort()->values()->all(),

            'grade_levels' => $students->pluck('grade_level')
                ->filter()->unique()->sort()->values()->all(),

            // Offered only against Senior High grades, so an Elementary-only
            // roster never shows a strand dropdown with nothing behind it.
            'strands' => $students
                ->filter(fn (Student $s) => AcademicTerm::isTermBased($s->grade_level))
                ->pluck('strand')->filter()->unique()->sort()->values()->all(),

            'shs_levels' => array_values((array) config('mmsc.academic_terms.term_based_grades', [])),
        ];
    }
}
