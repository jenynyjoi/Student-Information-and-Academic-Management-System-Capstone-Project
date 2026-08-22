<?php

namespace App\Support;

use App\Models\EnrollmentCandidate;
use App\Models\Student;
use App\Models\StudentClearance;
use Illuminate\Support\Collection;

/**
 * The Registrar's Year-End board.
 *
 * Three questions, in the order the year actually resolves them:
 *
 *   1. Which learners still have no end-of-year result? (the adviser's job)
 *   2. What would the rollover do, and who would it hold back?
 *   3. Of the candidacies created, which are ready to enrol and which are
 *      waiting on the family or on an office?
 *
 * **CLEARANCE APPEARS ONLY IN QUESTION 3.** It is not a promotion input and not
 * a rollover input; it is a condition on the final enrollment, and this
 * presenter reads it live rather than storing it anywhere. The mockup this
 * replaces had a "Close-Out" tab gating the whole year-end on subject clearance
 * plus department clearance plus promotion all reaching 100% — which made an
 * unreturned library book able to stall an entire grade's academic close-out.
 * There is no such gate here and no `subject clearance` anywhere: MMSC has no
 * Subject Teacher role, so it was measuring something that does not exist.
 */
final class YearEndPresenter
{
    /** @return array<string, mixed> */
    public static function payload(string $academicYear): array
    {
        $toYear = PromotionRollover::nextAcademicYear($academicYear);

        $students = Student::query()
            ->with(['clearances', 'section'])
            ->where('academic_year', $academicYear)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $candidates = EnrollmentCandidate::query()
            ->with(['student.clearances', 'section'])
            ->where('to_academic_year', $toYear)
            ->where('status', '!=', EnrollmentCandidate::CANCELLED)
            ->get();

        return [
            'academic_year' => $academicYear,
            'to_academic_year' => $toYear,

            'results' => self::results($students),
            'sections' => self::sections($students),
            'clearance' => self::clearance($students),
            'remedial' => self::remedial($students),
            'preview' => PromotionRollover::run($students, $academicYear, null, commit: false),
            'candidates' => $candidates->map(fn (EnrollmentCandidate $c) => self::candidate($c))->values()->all(),
            'stats' => self::stats($students, $candidates),
        ];
    }

    /**
     * Per-section result progress, and where SF5 comes off.
     *
     * SF5 is a *section* document — one form per class — which is why this list
     * exists rather than a single school-wide download.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function sections($students): array
    {
        return $students
            ->reject(fn (Student $s) => $s->hasLeft() || $s->section === null)
            ->groupBy(fn (Student $s) => $s->section->id)
            ->map(function ($group) {
                $section = $group->first()->section;
                $withResult = $group->filter(fn (Student $s) => filled($s->eosy_status))->count();

                return [
                    'id' => $section->id,
                    'name' => $section->displayName(),
                    'adviser' => $section->adviser?->name ?? 'No adviser',
                    'learners' => $group->count(),
                    'recorded' => $withResult,
                    'pending' => $group->count() - $withResult,
                    'percent' => $group->count() === 0 ? 0 : (int) round($withResult / $group->count() * 100),
                    // SF5 reports what has been decided; a section with nothing
                    // decided would export a form of empty rows.
                    'can_export_sf5' => $withResult > 0,
                    'complete' => $withResult === $group->count(),
                ];
            })
            ->sortBy('name')
            ->values()
            ->all();
    }

    /**
     * Clearance, read from the existing rows and nothing more.
     *
     * **This does not rebuild clearance and offers no action.** Six offices
     * already own their own sign-off and the Registrar's Clearance Sign-Off tab
     * already consolidates them; year-end only needs to say how many learners
     * are clear and who is holding the rest. A second clearance process here
     * would be the same learner cleared twice by two screens.
     *
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    private static function clearance($students): array
    {
        $active = $students->reject(fn (Student $s) => $s->hasLeft());

        $held = $active->filter(
            fn (Student $s) => $s->clearances
                ->where('academic_year', $s->academic_year)
                ->where('status', StudentClearance::UNCLEARED)
                ->isNotEmpty()
        );

        $complete = $active->filter(fn (Student $s) => $s->clearanceComplete());

        // Which office is holding the most learners up — the one line that
        // tells the Registrar who to chase rather than which learner to open.
        $byOffice = [];

        foreach ($held as $student) {
            foreach ($student->clearances->where('academic_year', $student->academic_year)->where('status', StudentClearance::UNCLEARED) as $row) {
                $label = StudentClearance::departments()[$row->department] ?? $row->department;
                $byOffice[$label] = ($byOffice[$label] ?? 0) + 1;
            }
        }

        arsort($byOffice);

        return [
            'total' => $active->count(),
            'complete' => $complete->count(),
            'held' => $held->count(),
            'percent' => $active->count() === 0 ? 0 : (int) round($complete->count() / $active->count() * 100),
            'by_office' => collect($byOffice)
                ->map(fn (int $n, string $label) => ['office' => $label, 'learners' => $n])
                ->values()
                ->all(),
            'exceptions' => $held
                ->take(25)
                ->map(fn (Student $s) => [
                    'student_id' => $s->id,
                    'name' => $s->fullName(),
                    'section' => $s->section?->displayName(),
                    'offices' => $s->clearances
                        ->where('academic_year', $s->academic_year)
                        ->where('status', StudentClearance::UNCLEARED)
                        ->map(fn ($r) => StudentClearance::departments()[$r->department] ?? $r->department)
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * The remedial queue — an exception branch, never a step everybody passes
     * through.
     *
     * A Conditionally Promoted learner has no next grade until remediation
     * resolves, so they produce no candidacy and appear here instead. Three
     * learners in remediation must not hold up the other four hundred.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function remedial($students): array
    {
        return $students
            ->reject(fn (Student $s) => $s->hasLeft())
            ->filter(fn (Student $s) => $s->eosy_status === Student::EOSY_CONDITIONALLY_PROMOTED)
            ->map(fn (Student $s) => [
                'student_id' => $s->id,
                'name' => $s->fullName(),
                'student_no' => $s->student_no,
                'grade' => $s->grade_level,
                'section' => $s->section?->displayName(),
            ])
            ->values()
            ->all();
    }

    /**
     * Question 1 — the academic close-out, and nothing else in it.
     *
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    private static function results($students): array
    {
        $active = $students->reject(fn (Student $s) => $s->hasLeft());
        $withResult = $active->filter(fn (Student $s) => filled($s->eosy_status));

        return [
            'total' => $active->count(),
            'recorded' => $withResult->count(),
            'pending' => $active->count() - $withResult->count(),
            'percent' => $active->count() === 0
                ? 0
                : (int) round($withResult->count() / $active->count() * 100),

            'awaiting' => $active
                ->reject(fn (Student $s) => filled($s->eosy_status))
                ->take(25)
                ->map(fn (Student $s) => [
                    'student_id' => $s->id,
                    'name' => $s->fullName(),
                    'grade' => $s->grade_level,
                    'section' => $s->section?->displayName(),
                ])
                ->values()
                ->all(),
        ];
    }

    /** @return array<string, mixed> */
    private static function candidate(EnrollmentCandidate $c): array
    {
        $student = $c->student;
        $color = $c->statusColor();

        $holds = $student
            ? $student->clearances
                ->where('academic_year', $student->academic_year)
                ->where('status', StudentClearance::UNCLEARED)
                ->map(fn ($row) => StudentClearance::departments()[$row->department] ?? $row->department)
                ->values()
                ->all()
            : [];

        return [
            'id' => $c->id,
            'student_id' => $c->student_id,
            'name' => $student?->fullName(),
            'student_no' => $student?->student_no,

            'from' => $c->from_grade_level,
            'to' => $c->to_grade_level,
            'destination' => $c->destinationLabel(),
            'outcome' => Student::EOSY_LABELS[$c->outcome] ?? $c->outcome,

            'status' => $c->status,
            'status_label' => $c->statusLabel(),
            'status_bg' => $color['bg'],
            'status_fg' => $color['fg'],

            'needs_strand_choice' => $c->needs_strand_choice,
            'strand' => $c->strand,

            'confirmed_at' => $c->intent_confirmed_at?->format('M j, Y'),
            'decline_reason' => $c->decline_reason,

            // Academic/family readiness and administrative holds are reported
            // apart, because they are chased by different people.
            'blockers' => $c->blockers(),
            'ready' => $c->isReady(),
            'clearance_holds' => $holds,
            'clearance_clear' => $holds === [],

            'section' => $c->section?->displayName(),
            'finalized_at' => $c->finalized_at?->format('M j, Y'),
        ];
    }

    /**
     * @param  Collection<int, Student>  $students
     * @param  Collection<int, EnrollmentCandidate>  $candidates
     * @return array<string, mixed>
     */
    private static function stats($students, $candidates): array
    {
        return [
            'candidates' => $candidates->count(),
            'awaiting_family' => $candidates->where('status', EnrollmentCandidate::CANDIDATE)->count(),
            'confirmed' => $candidates->where('status', EnrollmentCandidate::INTENT_CONFIRMED)->count(),
            'declined' => $candidates->where('status', EnrollmentCandidate::DECLINED)->count(),
            'enrolled' => $candidates->where('status', EnrollmentCandidate::ENROLLED)->count(),

            // Ready in every sense: family confirmed, strand chosen where
            // needed, and no office holding them.
            'ready_to_enrol' => $candidates
                ->filter(fn (EnrollmentCandidate $c) => $c->isOpen() && $c->isReady())
                ->filter(function (EnrollmentCandidate $c) {
                    $s = $c->student;

                    return $s !== null && $s->clearances
                        ->where('academic_year', $s->academic_year)
                        ->where('status', StudentClearance::UNCLEARED)
                        ->isEmpty();
                })
                ->count(),
        ];
    }
}
