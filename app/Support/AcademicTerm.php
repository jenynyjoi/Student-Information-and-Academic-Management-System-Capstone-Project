<?php

namespace App\Support;

use App\Models\Student;
use Illuminate\Support\Carbon;

/**
 * Which cycle a learner's academic record and clearance belong to.
 *
 * **MMSC RUNS NEITHER QUARTERS NOR SEMESTERS.** A Class Adviser encodes the
 * learner's *final* grades once per cycle, and the record is finalized at the
 * end of that cycle. Nothing in this system may introduce a quarter or a
 * semester — both describe a calendar the school does not keep.
 *
 * Two shapes, and only two:
 *
 *   ELEMENTARY (Grades 1–6) and JUNIOR HIGH (Grades 7–10)
 *       one cycle per school year — `full_year`
 *
 *   SENIOR HIGH (Grades 11–12)
 *       three cycles per school year — `term1`, `term2`, `term3`
 *       Each term has its own final grades and its own clearance round, so a
 *       Senior High learner goes through clearance three times a year.
 *
 * Which shape applies is derived from the learner's grade level, never stored
 * on them: a learner moving Grade 10 → Grade 11 changes cycle by moving grade,
 * and a stored flag would be one more thing to remember to update.
 *
 * The *current* term is read from the school calendar (or pinned in config).
 * When neither is set this class says so — {@see currentTerm()} returns null —
 * rather than guessing which third of the year the school is in, for the same
 * reason `WithdrawalCharge` quotes nothing without a first day of classes.
 */
final class AcademicTerm
{
    public const FULL_YEAR = 'full_year';

    public const TERM_1 = 'term1';

    public const TERM_2 = 'term2';

    public const TERM_3 = 'term3';

    /** Every cycle key the school recognises. */
    public static function keys(): array
    {
        return array_keys((array) config('mmsc.academic_terms.terms', []));
    }

    public static function exists(?string $term): bool
    {
        return $term !== null && in_array($term, self::keys(), true);
    }

    public static function label(?string $term): string
    {
        return (string) (config('mmsc.academic_terms.terms.'.$term.'.label') ?? 'School Year');
    }

    public static function shortLabel(?string $term): string
    {
        return (string) (config('mmsc.academic_terms.terms.'.$term.'.short') ?? 'SY');
    }

    /**
     * Whether this grade level runs on terms rather than a single school-year
     * cycle.
     *
     * Config-driven so a school that starts running Junior High on terms — or
     * stops running Senior High on them — changes a list rather than this class.
     */
    public static function isTermBased(?string $gradeLevel): bool
    {
        return in_array($gradeLevel, (array) config('mmsc.academic_terms.term_based_grades', []), true);
    }

    /**
     * The cycles a learner at this grade actually has, in order.
     *
     * @return array<int, string>
     */
    public static function termsFor(?string $gradeLevel): array
    {
        return self::isTermBased($gradeLevel)
            ? [self::TERM_1, self::TERM_2, self::TERM_3]
            : [self::FULL_YEAR];
    }

    /** How many clearance rounds a learner at this grade goes through in a year. */
    public static function cycleCount(?string $gradeLevel): int
    {
        return count(self::termsFor($gradeLevel));
    }

    /**
     * The cycle a learner at this grade is in right now.
     *
     * For a school-year grade this is always the school year. For a term-based
     * one it is whichever term the calendar says, defaulting to the first when
     * the school has not configured its term dates — the first is the one a
     * school year opens in, so it is the only defensible default, and it is
     * reported as unconfirmed rather than as fact (see {@see cycleFor()}).
     */
    public static function currentFor(?string $gradeLevel): string
    {
        if (! self::isTermBased($gradeLevel)) {
            return self::FULL_YEAR;
        }

        return self::currentTerm() ?? self::TERM_1;
    }

    /**
     * Which term the school is in, or null when it cannot be determined.
     *
     * Null is a real answer and callers must handle it: it means nobody has told
     * the system when each term ends, and a Senior High screen should say so
     * rather than assert a term it invented.
     */
    public static function currentTerm(): ?string
    {
        $pinned = config('mmsc.academic_terms.current_term');

        if (self::exists($pinned) && $pinned !== self::FULL_YEAR) {
            return $pinned;
        }

        $firstEnds = config('mmsc.academic_terms.term_1_ends_at');
        $secondEnds = config('mmsc.academic_terms.term_2_ends_at');

        if (blank($firstEnds) || blank($secondEnds)) {
            return null;
        }

        try {
            if (now()->lessThanOrEqualTo(Carbon::parse($firstEnds)->endOfDay())) {
                return self::TERM_1;
            }

            return now()->lessThanOrEqualTo(Carbon::parse($secondEnds)->endOfDay())
                ? self::TERM_2
                : self::TERM_3;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * The full description of a learner's applicable cycle, for display.
     *
     * This is what the School Head module asks for — the system determining the
     * cycle from the learner's grade level and the school calendar, and naming
     * it: "Grade 11 — Term 1 Clearance", never a quarter and never a semester.
     *
     * @return array<string, mixed>
     */
    public static function cycleFor(Student $student): array
    {
        $termBased = self::isTermBased($student->grade_level);
        $term = self::currentFor($student->grade_level);
        $confirmed = ! $termBased || self::currentTerm() !== null;

        return [
            'term' => $term,
            'term_based' => $termBased,
            'label' => self::label($term),
            'short' => self::shortLabel($term),
            'cycle_count' => self::cycleCount($student->grade_level),

            // The line a screen prints. Includes the grade because a School Head
            // holding three bands is reading a mixed list.
            'cycle_label' => $termBased
                ? $student->grade_level.' — '.self::label($term).' Clearance'
                : 'School Year '.$student->academic_year.' Clearance',

            // False when the school has not configured its term dates. The
            // portal shows the assumed term with a note rather than pretending
            // it knows.
            'confirmed' => $confirmed,
            'note' => $confirmed
                ? null
                : 'The school has not set its term dates, so Term 1 is assumed. '
                    .'Set MMSC_TERM_1_ENDS_AT and MMSC_TERM_2_ENDS_AT to confirm the cycle.',

            'terms' => collect(self::termsFor($student->grade_level))
                ->map(fn (string $key) => [
                    'key' => $key,
                    'label' => self::label($key),
                    'short' => self::shortLabel($key),
                    'current' => $key === $term,
                ])
                ->all(),
        ];
    }
}
