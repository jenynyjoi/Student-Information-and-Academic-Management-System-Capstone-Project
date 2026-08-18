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
 * Everything the School Head sees.
 *
 * The module answers five questions and nothing else: who is under my
 * responsibility, who is ready for my signature, who is held and by whom, which
 * exceptions need me, and which reports do I need. This class is shaped around
 * exactly those and deliberately carries no daily departmental detail — no
 * circulation history, no canteen tape, no counseling notes, no per-subject
 * grades. A School Head console that reproduced every office's workspace would
 * be the thing the spec says not to build.
 *
 * THE DASHBOARD AND THE CLEARANCE SCREEN CANNOT DISAGREE. Both are derived from
 * the one `learners` array in one payload — the same structural fix the Canteen
 * module uses — so §13's synchronisation requirement is a property of the data
 * rather than something a maintainer has to remember.
 *
 * Everything here is counted at request time. A stored tally is a second copy
 * of a fact that can be wrong, and being wrong here means telling a School Head
 * a learner is ready to sign when an office is still holding them.
 */
final class SchoolHeadPortalPresenter
{
    /** @return array<string, mixed> */
    public static function payload(User $head, string $academicYear): array
    {
        $students = self::students($head, $academicYear);
        $learners = $students->map(fn (Student $s) => self::learner($s))->values();

        $escalations = self::escalations($head, $academicYear);

        return [
            'academic_year' => $academicYear,

            'head' => [
                'name' => $head->name,
                'email' => $head->email,
                'title' => $head->staff_title ?: 'School Head',
                'scope_label' => SchoolHeadScope::describe($head),
                'levels' => SchoolHeadScope::levelsFor($head),
                'whole_school' => SchoolHeadScope::isWholeSchool($head),
                'assignments' => SchoolHeadScope::assignmentTable($head),
            ],

            'learners' => $learners->all(),
            'offices' => SchoolHeadClearance::precedingOffices(),
            'preceding_count' => SchoolHeadClearance::precedingCount(),

            'stats' => self::stats($learners, $escalations),
            'department_progress' => self::departmentProgress($students),
            'escalations' => $escalations->map(fn (ClearanceEscalation $e) => self::escalation($e))->values()->all(),
            'withdrawals' => self::withdrawals($students),
            'academics' => self::academics($students, $academicYear),

            'options' => [
                'decision_reasons' => array_values((array) config('mmsc.school_head.decision_reasons', [])),
                'grade_levels' => SchoolHeadScope::levelsFor($head),
                'strands' => $students->pluck('strand')->filter()->unique()->sort()->values()->all(),
                'sections' => $students->map(fn (Student $s) => $s->section?->displayName())
                    ->filter()->unique()->sort()->values()->all(),
                'terms' => collect(config('mmsc.academic_terms.terms', []))
                    ->map(fn (array $t) => ['key' => $t['key'], 'label' => $t['label']])
                    ->values()->all(),
                'reports' => collect(config('mmsc.school_head.reports', []))
                    ->map(fn (array $r, string $key) => [
                        'key' => $key,
                        'label' => $r['label'],
                        'note' => $r['note'],
                    ])
                    ->values()->all(),
            ],

            // Shown once at the top of the portal when the school has not told
            // the system where it is in the year. Senior High reads its cycle
            // from this, so an unset calendar is worth saying out loud rather
            // than quietly assuming Term 1 everywhere.
            'calendar_notice' => AcademicTerm::currentTerm() === null
                ? 'The school has not set its term dates. Senior High runs three terms a school year, and '
                    .'cycles are shown as Term 1 until MMSC_TERM_1_ENDS_AT and MMSC_TERM_2_ENDS_AT are configured.'
                : null,
        ];
    }

    /**
     * Learners inside this School Head's grade-level responsibility.
     *
     * @return Collection<int, Student>
     */
    public static function students(User $head, string $academicYear): Collection
    {
        return SchoolHeadScope::constrain(
            Student::query()
                ->with([
                    'section',
                    'clearances.updatedBy',
                    'reportCards',
                    'withdrawals',
                    'escalations',
                ])
                ->where('academic_year', $academicYear),
            $head,
        )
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
        $clearance = SchoolHeadClearance::state($student);
        $withdrawal = $student->pendingWithdrawal();
        $cards = $student->reportCardsForYear();

        return [
            'id' => $student->id,
            'name' => $student->fullName(),
            'initials' => self::initials($student),
            'student_no' => $student->student_no,
            'grade_level' => $student->grade_level,
            'strand' => $student->strand,
            'section' => $student->section?->displayName(),

            // "Grade 11 — STEM A", which is what the spec asks Senior High rows
            // to read. Falls back through strand and section so an unsectioned
            // learner still says something useful.
            'level_label' => self::levelLabel($student),

            'enrollment_status' => $student->statusLabel(),
            'student_status' => $student->studentStatusLabel(),
            'departed' => $student->hasLeft(),

            'clearance' => $clearance,

            // Read-only. The School Head sees whether the academic record is
            // complete; they never encode or edit a grade from this module.
            'academic' => self::academicRow($student, $cards),

            'withdrawal' => $withdrawal === null ? null : [
                'id' => $withdrawal->id,
                'reason' => $withdrawal->reason,
                'destination' => $withdrawal->destination_school,
                'filed_at' => $withdrawal->created_at?->format('M d, Y'),
                'effective_date' => $withdrawal->effective_date?->format('M d, Y'),
                'outstanding_offices' => $withdrawal->outstandingOffices(),
                'status_label' => $withdrawal->statusLabel(),
            ],

            'open_escalations' => collect(SchoolHeadClearance::openEscalations($student))
                ->map(fn (ClearanceEscalation $e) => $e->reference)
                ->all(),
        ];
    }

    /**
     * The learner's academic completion picture — status only.
     *
     * Senior High carries three rows for one school year, so this reports per
     * cycle rather than collapsing them: "Term 1 finalized, Term 2
     * not submitted" is the whole point, and a single combined status would hide
     * exactly the half that still needs work.
     *
     * @param  Collection<int, StudentReportCard>  $cards
     * @return array<string, mixed>
     */
    private static function academicRow(Student $student, Collection $cards): array
    {
        $cycle = AcademicTerm::cycleFor($student);
        $expected = AcademicTerm::termsFor($student->grade_level);

        $terms = collect($expected)->map(function (string $term) use ($cards) {
            $card = $cards->firstWhere('term', $term);

            return [
                'term' => $term,
                'label' => AcademicTerm::label($term),
                'short' => AcademicTerm::shortLabel($term),
                'status' => $card?->status,
                'status_label' => $card?->statusLabel() ?? 'Not submitted',
                'status_bg' => $card?->statusColor()['bg'] ?? '#f1f5f9',
                'status_fg' => $card?->statusColor()['fg'] ?? '#475569',
                'submitted' => $card !== null && $card->status !== StudentReportCard::DRAFT,
                'finalized' => (bool) $card?->isAccepted(),
                'published' => (bool) $card?->isPublished(),
                'general_average' => $card?->general_average === null ? null : (float) $card->general_average,
                'result_label' => $card?->resultLabel(),
                'adviser' => $card?->adviser?->name,
            ];
        })->values();

        return [
            'term_based' => $cycle['term_based'],
            'cycle_label' => $cycle['cycle_label'],
            'current_term' => $cycle['term'],
            'terms' => $terms->all(),

            'expected' => count($expected),
            'submitted' => $terms->where('submitted', true)->count(),
            'finalized' => $terms->where('finalized', true)->count(),
            'complete' => $terms->every(fn (array $t) => $t['finalized']),

            'summary' => $terms->every(fn (array $t) => $t['finalized'])
                ? 'Academic record finalized'
                : $terms->where('submitted', true)->count().' of '.count($expected).' final-grade '
                    .(count($expected) === 1 ? 'record' : 'records').' submitted',
        ];
    }

    /* ------------------------------------------------------------------
     | Dashboard
     |----------------------------------------------------------------- */

    /**
     * The four KPI cards. Nothing about grades — the spec is explicit that
     * grading statistics do not belong on this dashboard.
     *
     * @param  Collection<int, array<string, mixed>>  $learners
     * @param  Collection<int, ClearanceEscalation>  $escalations
     * @return array<string, mixed>
     */
    private static function stats(Collection $learners, Collection $escalations): array
    {
        $current = $learners->reject(fn (array $l) => $l['departed']);

        $ready = $current->filter(fn (array $l) => in_array(
            $l['clearance']['state'],
            [SchoolHeadClearance::STATE_READY, SchoolHeadClearance::STATE_PENDING_REVIEW],
            true,
        ));

        $held = $current->filter(
            fn (array $l) => $l['clearance']['state'] === SchoolHeadClearance::STATE_OFFICES_PENDING
        );

        $signed = $learners->filter(
            fn (array $l) => $l['clearance']['state'] === SchoolHeadClearance::STATE_CLEARED
        );

        return [
            'enrolled' => $current->count(),
            'ready' => $ready->count(),
            'held' => $held->count(),
            'signed' => $signed->count(),
            'pending_approvals' => $escalations->filter(fn (ClearanceEscalation $e) => $e->isPending())->count(),
            'withdrawals_awaiting' => $learners->filter(fn (array $l) => $l['withdrawal'] !== null)->count(),

            // Percentage across all six offices and all learners — the single
            // "how far along is the school" figure, distinct from any one
            // office's own progress.
            'completion_percent' => self::completionPercent($learners),
        ];
    }

    /** @param  Collection<int, array<string, mixed>>  $learners */
    private static function completionPercent(Collection $learners): int
    {
        $current = $learners->reject(fn (array $l) => $l['departed']);

        if ($current->isEmpty()) {
            return 0;
        }

        $possible = $current->count() * SchoolHeadClearance::precedingCount();
        $actual = $current->sum(fn (array $l) => $l['clearance']['cleared_count']);

        return (int) round($actual / max($possible, 1) * 100);
    }

    /**
     * "Accounting — 6 / 8 cleared", per office.
     *
     * This is the panel that tells the School Head which office is causing the
     * delay before they open anything.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function departmentProgress(Collection $students): array
    {
        $current = $students->reject(fn (Student $s) => $s->hasLeft());
        $total = $current->count();

        return collect(SchoolHeadClearance::precedingOffices())
            ->map(function (string $label, string $key) use ($current, $total) {
                $cleared = $current->filter(
                    fn (Student $s) => $s->clearanceFor($key)?->status === StudentClearance::CLEARED
                )->count();

                $percent = $total === 0 ? 0 : (int) round($cleared / $total * 100);

                return [
                    'key' => $key,
                    'label' => $label,
                    'cleared' => $cleared,
                    'pending' => $total - $cleared,
                    'total' => $total,
                    'percent' => $percent,
                    'summary' => $cleared.' / '.$total.' cleared',
                    'color' => match (true) {
                        $total === 0 => '#94a3b8',
                        $percent === 100 => '#15803d',
                        $percent >= 75 => '#0d4c8f',
                        default => '#c2410c',
                    },
                ];
            })
            ->values()
            ->all();
    }

    /* ------------------------------------------------------------------
     | Approvals & escalations
     |----------------------------------------------------------------- */

    /**
     * Requests raised about learners this School Head is responsible for.
     *
     * Scoped the same way the roster is — a Senior High principal has no
     * business deciding a waiver for a Grade 3 learner.
     *
     * @return Collection<int, ClearanceEscalation>
     */
    private static function escalations(User $head, string $academicYear): Collection
    {
        return ClearanceEscalation::query()
            ->with(['student.section', 'requestedBy', 'decidedBy'])
            ->where('academic_year', $academicYear)
            ->whereHas('student', fn ($q) => SchoolHeadScope::constrain($q, $head))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('requested_at')
            ->get();
    }

    /** @return array<string, mixed> */
    private static function escalation(ClearanceEscalation $e): array
    {
        $student = $e->student;

        return [
            'id' => $e->id,
            'reference' => $e->reference,
            'kind' => $e->kind,
            'kind_label' => $e->kindLabel(),
            'title' => $e->title,
            'department' => $e->department,
            'department_label' => $e->departmentLabel(),

            'student_id' => $student?->id,
            'name' => $student?->fullName(),
            'student_no' => $student?->student_no,
            'level_label' => $student ? self::levelLabel($student) : null,

            'carries_money' => $e->carriesMoney(),
            'amount' => $e->amount,
            'amount_label' => $e->amountLabel(),
            'reason' => $e->reason,

            'requested_by' => $e->requestedBy?->name,
            'requested_at' => $e->requested_at?->format('M d, Y · g:i A'),

            'has_attachment' => $e->hasAttachment(),
            'attachment_name' => $e->attachment_original_name,

            'status' => $e->status,
            'status_label' => $e->statusLabel(),
            'status_bg' => $e->statusColor()['bg'],
            'status_fg' => $e->statusColor()['fg'],
            'pending' => $e->isPending(),

            'decision_reason' => $e->decision_reason,
            'decided_by' => $e->decidedBy?->name,
            'decided_at' => $e->decided_at?->format('M d, Y · g:i A'),

            // An approved exception the department has not acted on yet is a
            // real state, and the queue says so rather than filing it away as
            // finished.
            'acted' => $e->acted_at !== null,
            'awaiting_department' => $e->isApproved() && $e->acted_at === null,
        ];
    }

    /* ------------------------------------------------------------------
     | Withdrawals
     |----------------------------------------------------------------- */

    /**
     * Learners leaving, and where their exit clearance stands.
     *
     * The School Head is the last signature before the Registrar finalizes. It
     * is never the School Head who completes the withdrawal — that closes the
     * case and belongs to the office that opened it.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function withdrawals(Collection $students): array
    {
        $offices = collect(StudentWithdrawal::clearanceOffices());

        return $students
            ->filter(fn (Student $s) => $s->pendingWithdrawal() !== null)
            ->map(function (Student $student) use ($offices) {
                $withdrawal = $student->pendingWithdrawal();
                $outstanding = collect($withdrawal->outstandingOffices());

                // The School Head's own row is one of the offices in that list,
                // so it is separated out: the queue asks "is it my turn?", not
                // "is everything done?".
                $others = $outstanding->reject(fn (string $o) => $o === SchoolHeadClearance::DEPARTMENT);

                return [
                    'id' => $withdrawal->id,
                    'student_id' => $student->id,
                    'name' => $student->fullName(),
                    'student_no' => $student->student_no,
                    'level_label' => self::levelLabel($student),

                    'reason' => $withdrawal->reason,
                    'destination' => $withdrawal->destination_school,
                    'filed_at' => $withdrawal->created_at?->format('M d, Y'),
                    'effective_date' => $withdrawal->effective_date?->format('M d, Y'),

                    'offices_total' => $offices->count(),
                    'offices_cleared' => $offices->count() - $outstanding->count(),
                    'progress_label' => ($offices->count() - $outstanding->count()).' / '.$offices->count().' cleared',

                    'outstanding' => $others
                        ->map(fn (string $key) => (string) config('mmsc.clearance.departments.'.$key, $key))
                        ->values()->all(),

                    'signed' => ! $outstanding->contains(SchoolHeadClearance::DEPARTMENT),
                    'ready' => $others->isEmpty(),
                    'held_up_at' => $others->isEmpty()
                        ? 'No holds'
                        : $others->map(fn (string $key) => (string) config('mmsc.clearance.departments.'.$key, $key))
                            ->implode(', '),
                ];
            })
            ->values()
            ->all();
    }

    /* ------------------------------------------------------------------
     | Academic completion
     |----------------------------------------------------------------- */

    /**
     * The school-level academic picture — completion only, never grades.
     *
     * No quarterly anything. The four figures are the ones the spec names:
     * final grades submitted, records still incomplete, adviser sign-off
     * outstanding, clearance incomplete.
     *
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    private static function academics(Collection $students, string $academicYear): array
    {
        $current = $students->reject(fn (Student $s) => $s->hasLeft());

        $rows = $current->map(function (Student $student) use ($academicYear) {
            $cards = $student->reportCardsForYear($academicYear);
            $academic = self::academicRow($student, $cards);
            $adviserRow = $student->clearanceFor('adviser');

            return [
                'student_id' => $student->id,
                'name' => $student->fullName(),
                'student_no' => $student->student_no,
                'grade_level' => $student->grade_level,
                'strand' => $student->strand,
                'section' => $student->section?->displayName(),
                'level_label' => self::levelLabel($student),
                'term_based' => $academic['term_based'],
                'terms' => $academic['terms'],
                'submitted' => $academic['submitted'],
                'expected' => $academic['expected'],
                'complete' => $academic['complete'],
                'summary' => $academic['summary'],
                'adviser_signed' => $adviserRow?->status === StudentClearance::CLEARED,
                'clearance_complete' => SchoolHeadClearance::canSign($student),
            ];
        })->values();

        return [
            'rows' => $rows->all(),
            'total' => $rows->count(),
            'submitted' => $rows->filter(fn (array $r) => $r['submitted'] >= $r['expected'])->count(),
            'incomplete' => $rows->filter(fn (array $r) => $r['submitted'] < $r['expected'])->count(),
            'adviser_pending' => $rows->reject(fn (array $r) => $r['adviser_signed'])->count(),
            'clearance_pending' => $rows->reject(fn (array $r) => $r['clearance_complete'])->count(),
        ];
    }

    /* ------------------------------------------------------------------
     | Helpers
     |----------------------------------------------------------------- */

    public static function levelLabel(Student $student): string
    {
        $section = $student->section?->name;

        if (filled($student->strand)) {
            return trim($student->grade_level.' — '.($section ?: $student->strand));
        }

        return $section
            ? $student->grade_level.' — '.$section
            : (string) $student->grade_level;
    }

    private static function initials(Student $student): string
    {
        $first = mb_substr((string) $student->first_name, 0, 1);
        $last = mb_substr((string) $student->last_name, 0, 1);

        return mb_strtoupper($first.$last) ?: '??';
    }
}
