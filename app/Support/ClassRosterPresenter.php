<?php

namespace App\Support;

use App\Models\Section;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * The class roster — one implementation, two entrances.
 *
 * Student Records opens it from a learner's "Grade 8 — St. Agnes" link;
 * Sectioning opens it from the section card. Both land here, so the two screens
 * can never show a different roster for the same section: there is only one.
 *
 * Learners are ordered the way DepEd requires on SF1 and official class
 * rosters — males alphabetically, then females alphabetically — because the
 * export and the on-screen list must agree about what "number 7" means.
 */
final class ClassRosterPresenter
{
    /** @return array<string, mixed> */
    public static function payload(Section $section): array
    {
        $section->loadMissing(['adviser', 'students']);

        [$male, $female] = self::split($section->students);

        $count = $male->count() + $female->count();

        return [
            'id' => $section->id,
            'name' => $section->displayName(),
            'short_name' => $section->name,
            'level' => $section->grade_level,
            'strand' => Strand::normalise($section->strand) ?? $section->strand,
            'program' => self::program($section),
            'adviser' => $section->adviser?->name ?? 'Unassigned',
            'adviser_id' => $section->adviser_id,
            'capacity' => $section->capacity,
            'min_students' => $section->minimumStudents(),

            // DRAFT or FINALIZED, and everything the roster header needs to say
            // so about itself. The badge is not decoration: a draft roster is
            // not yet the class anybody will be taught in.
            'status' => $section->statusKey(),
            'status_label' => $section->statusLabel(),
            'finalized' => (bool) $section->is_finalized,
            'finalized_at' => $section->finalized_at?->format('M j, Y g:i A'),
            'finalized_by' => $section->finalizedBy?->name,

            'counts' => [
                'enrolled' => $count,
                'male' => $male->count(),
                'female' => $female->count(),
                'capacity_left' => max(0, $section->capacity - $count),
            ],

            'male' => self::rows($male, 1),
            'female' => self::rows($female, $male->count() + 1),
        ];
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array{0: Collection<int, Student>, 1: Collection<int, Student>}
     */
    private static function split(Collection $students): array
    {
        // One composite key, not an array of closures: `sortBy([fn, fn])` calls
        // each closure as a *comparator* ($a, $b), so key-extracting closures
        // there silently produce insertion order.
        $sorted = $students->sortBy(
            fn (Student $s) => mb_strtolower(($s->last_name ?? '').'|'.($s->first_name ?? ''))
        )->values();

        return [
            $sorted->filter(fn (Student $s) => $s->gender !== 'Female')->values(),
            $sorted->filter(fn (Student $s) => $s->gender === 'Female')->values(),
        ];
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function rows(Collection $students, int $startAt): array
    {
        return $students->values()->map(fn (Student $s, int $i) => [
            'no' => $startAt + $i,
            'id' => $s->id,
            'name' => $s->fullName(),
            'student_no' => $s->student_no,
            'lrn' => $s->lrn,
            'sex' => $s->gender === 'Female' ? 'F' : 'M',

            'enrollment_status' => $s->statusLabel(),
            'enrollment_bg' => $s->statusColor()['bg'],
            'enrollment_fg' => $s->statusColor()['fg'],

            'student_status' => $s->studentStatusLabel(),
            'student_status_bg' => $s->studentStatusColor()['bg'],
            'student_status_fg' => $s->studentStatusColor()['fg'],
        ])->all();
    }

    /**
     * "JHS Core" / "SHS — STEM". Only Senior High streams by strand; the other
     * bands share one curriculum, which is why their sections match on a null
     * strand rather than an invented value.
     */
    private static function program(Section $section): string
    {
        if (filled($section->strand)) {
            return 'SHS — '.(Strand::normalise($section->strand) ?? $section->strand);
        }

        $grade = (int) filter_var($section->grade_level, FILTER_SANITIZE_NUMBER_INT);

        return $grade >= 7 ? 'JHS Core' : 'Elementary Core';
    }
}
