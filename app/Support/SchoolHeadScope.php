<?php

namespace App\Support;

use App\Models\SchoolHeadAssignment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which learners a School Head is responsible for.
 *
 * A school may run separate principals for Elementary, Junior High and Senior
 * High, and the module spec is explicit that the system must not assume one
 * School Head manages every grade. So responsibility is assigned, not derived.
 *
 * **ABSENCE MEANS EVERYTHING, NOT NOTHING** — the one place in this codebase
 * where an empty set is read permissively. That is deliberate and it is the
 * opposite of the `student_clearances` rule, where a missing row can never read
 * as Cleared. The two are different questions: silence on a *sign-off* is
 * somebody not having looked, and must never be mistaken for approval; silence
 * on a *scope assignment* is a school with one Principal that has never needed
 * to configure anything, and locking them out of their own portal over it would
 * be a fault, not a safeguard. Nothing is granted by the permissive default that
 * the School Head role does not already carry.
 *
 * This is a visibility and authority boundary, not a security boundary against
 * the learner's own data: everything a School Head can reach here is already
 * within their role. What it prevents is a Senior High principal signing off an
 * Elementary learner they have never met.
 */
final class SchoolHeadScope
{
    /**
     * The scope keys assigned to this School Head, or every scope when none are.
     *
     * @return array<int, string>
     */
    public static function scopesFor(User $head): array
    {
        $assigned = $head->relationLoaded('schoolHeadAssignments')
            ? $head->schoolHeadAssignments
            : $head->schoolHeadAssignments()->get();

        if ($assigned->isEmpty()) {
            return array_keys((array) config('mmsc.school_head.scopes', []));
        }

        return $assigned->pluck('scope')->values()->all();
    }

    /**
     * Every grade level this School Head may act on.
     *
     * @return array<int, string>
     */
    public static function levelsFor(User $head): array
    {
        return collect(self::scopesFor($head))
            ->flatMap(fn (string $scope) => (array) config('mmsc.school_head.scopes.'.$scope.'.levels', []))
            ->unique()
            ->values()
            ->all();
    }

    /** Whether this School Head holds every configured level — one Principal. */
    public static function isWholeSchool(User $head): bool
    {
        return count(self::scopesFor($head)) === count((array) config('mmsc.school_head.scopes', []));
    }

    public static function covers(User $head, Student $student): bool
    {
        return in_array($student->grade_level, self::levelsFor($head), true);
    }

    /**
     * Constrain a learner query to this School Head's levels.
     *
     * @param  Builder<Student>  $query
     * @return Builder<Student>
     */
    public static function constrain(Builder $query, User $head): Builder
    {
        return $query->whereIn('grade_level', self::levelsFor($head));
    }

    /**
     * How the portal describes the holder's remit — "Whole school" for the
     * single-principal case, the named bands otherwise.
     */
    public static function describe(User $head): string
    {
        if (self::isWholeSchool($head)) {
            return 'Whole school';
        }

        return collect(self::scopesFor($head))
            ->map(fn (string $s) => (string) config('mmsc.school_head.scopes.'.$s.'.label', $s))
            ->implode(', ');
    }

    /**
     * The assignment picture for the Settings screen: every configured scope,
     * flagged with whether this holder has it.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function assignmentTable(User $head): array
    {
        $held = self::scopesFor($head);
        $explicit = ($head->relationLoaded('schoolHeadAssignments')
            ? $head->schoolHeadAssignments
            : $head->schoolHeadAssignments()->get())->pluck('scope')->all();

        return collect(config('mmsc.school_head.scopes', []))
            ->map(fn (array $scope, string $key) => [
                'key' => $key,
                'label' => $scope['label'],
                'levels' => $scope['levels'],
                'level_summary' => self::summarise($scope['levels']),
                'held' => in_array($key, $held, true),

                // True only when somebody actually assigned it. The difference
                // matters on screen: "assigned to you" is a decision an
                // administrator made, "covered by default" is the absence of one.
                'explicit' => in_array($key, $explicit, true),
            ])
            ->values()
            ->all();
    }

    /** "Grades 1–6" rather than a list of six strings. */
    private static function summarise(array $levels): string
    {
        if ($levels === []) {
            return '—';
        }

        $first = str_replace('Grade ', '', (string) $levels[0]);
        $last = str_replace('Grade ', '', (string) $levels[count($levels) - 1]);

        return $first === $last ? 'Grade '.$first : 'Grades '.$first.'–'.$last;
    }

    /**
     * Record a scope assignment. Kept here rather than in a controller because
     * the Admin Portal will eventually set these too, and both entrances must
     * write the same thing.
     */
    public static function assign(User $head, string $scope, ?User $actor = null): SchoolHeadAssignment
    {
        return SchoolHeadAssignment::firstOrCreate(
            ['user_id' => $head->id, 'scope' => $scope],
            ['assigned_by' => $actor?->id],
        );
    }
}
