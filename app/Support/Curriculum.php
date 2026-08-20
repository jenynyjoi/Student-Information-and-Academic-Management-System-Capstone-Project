<?php

namespace App\Support;

use App\Models\Student;

/**
 * Which learning areas a learner is graded on, and the marks that judge them.
 *
 * The single reader of `mmsc.curriculum`. Everything here is a lookup — no
 * arithmetic, which belongs to {@see GradeSheet}, and no policy of its own,
 * which belongs to the config. That split is the same one `AdmissionAssessor`
 * and `WithdrawalCharge` keep: rates in config, arithmetic in Support.
 *
 * TWO SHAPES, BECAUSE SENIOR HIGH IS GENUINELY DIFFERENT. Grades 1-10 are graded
 * on one flat list for the whole school year. Grades 11-12 finalize per term and
 * take a different set of subjects in each, so their entry is keyed by cycle and
 * composed of a `core` list every learner takes plus whatever their `strand`
 * specialises in. Which shape applies is decided by the grade level, exactly as
 * {@see AcademicTerm} decides how many cycles that learner has — the two must
 * agree, and they agree because both read the grade rather than a stored flag.
 *
 * A GRADE LEVEL WITH NOTHING CONFIGURED IS UNCONFIGURED, NOT EMPTY. Returning
 * an empty subject list makes every learner at that grade instantly and
 * silently "fully encoded" with an average over nothing. {@see isConfigured()}
 * exists so the caller can say *"no subjects are configured for Grade 11 — STEM,
 * Term 1"* and name the config key, rather than showing a screen that looks
 * finished.
 */
final class Curriculum
{
    /**
     * The learning areas a learner is graded on for one cycle, in order.
     *
     * @return array<int, array{code: string, name: string, source: string}>
     */
    public static function subjectsFor(Student $student, ?string $term = null): array
    {
        return self::subjects(
            $student->grade_level,
            $student->strand,
            $term ?? AcademicTerm::currentFor($student->grade_level),
        );
    }

    /**
     * @return array<int, array{code: string, name: string, source: string}>
     */
    public static function subjects(?string $gradeLevel, ?string $strand, ?string $term): array
    {
        $entry = config('mmsc.curriculum.subjects.'.$gradeLevel);

        if ($entry === null) {
            return [];
        }

        // Grades 1-10: a named set shared between the grades that use it, so
        // "what Junior High is graded on" is one edit rather than four.
        if (is_string($entry)) {
            return self::normalise((array) config('mmsc.curriculum.subject_sets.'.$entry, []), 'core');
        }

        $term ??= AcademicTerm::TERM_1;

        $core = self::normalise((array) ($entry['core'][$term] ?? []), 'core');
        $specialised = self::normalise(self::strandSubjects($entry, $strand, $term), 'strand');

        // Core first, then the strand's own, and never the same code twice —
        // a school that lists a core subject again under a strand meant to
        // emphasise it, not to have the learner graded on it twice.
        return self::dedupe(array_merge($core, $specialised));
    }

    /**
     * Every cycle's subjects for a learner, keyed by cycle.
     *
     * @return array<string, array<int, array{code: string, name: string, source: string}>>
     */
    public static function subjectsByTerm(Student $student): array
    {
        $out = [];

        foreach (AcademicTerm::termsFor($student->grade_level) as $term) {
            $out[$term] = self::subjectsFor($student, $term);
        }

        return $out;
    }

    /** Whether the school has actually told the system what this cycle teaches. */
    public static function isConfigured(?string $gradeLevel, ?string $strand, ?string $term): bool
    {
        return self::subjects($gradeLevel, $strand, $term) !== [];
    }

    /**
     * The line a screen prints when it is not.
     *
     * Names the grade, the strand and the cycle, because "no subjects
     * configured" against a Senior High class is ambiguous between three terms
     * and however many strands.
     */
    public static function unconfiguredNotice(?string $gradeLevel, ?string $strand, ?string $term): string
    {
        $what = trim((string) $gradeLevel);

        if (filled($strand)) {
            $what .= ' — '.Strand::normalise($strand);
        }

        if (AcademicTerm::isTermBased($gradeLevel)) {
            $what .= ', '.AcademicTerm::label($term);
        }

        return 'No learning areas are configured for '.$what
            .'. Grades cannot be encoded until the school sets them up under mmsc.curriculum.subjects.';
    }

    /* ------------------------------------------------------------------
     | The marks
     |----------------------------------------------------------------- */

    public static function passingGrade(): float
    {
        return (float) config('mmsc.curriculum.passing_grade', 75);
    }

    public static function minGrade(): float
    {
        return (float) config('mmsc.curriculum.min_grade', 60);
    }

    public static function maxGrade(): float
    {
        return (float) config('mmsc.curriculum.max_grade', 100);
    }

    public static function decimals(): int
    {
        return max(0, (int) config('mmsc.curriculum.decimals', 2));
    }

    /** How many failed learning areas still read as conditionally promoted. */
    public static function conditionalMaxFailed(): int
    {
        return max(0, (int) config('mmsc.curriculum.conditional_max_failed', 2));
    }

    /* ------------------------------------------------------------------ */

    /**
     * A strand's own subjects for a cycle.
     *
     * Matched through {@see Strand::matches()} rather than by comparing the
     * columns, for the same reason `Section::accepts()` does: a learner row
     * written before strand codes existed carries `stem`, and a key comparison
     * would hand them a curriculum of nothing.
     *
     * @param  array<string, mixed>  $entry
     * @return array<int, mixed>
     */
    private static function strandSubjects(array $entry, ?string $strand, string $term): array
    {
        if (blank($strand)) {
            return [];
        }

        foreach ((array) ($entry['strands'] ?? []) as $key => $terms) {
            if (Strand::matches((string) $key, $strand)) {
                return (array) ($terms[$term] ?? []);
            }
        }

        return [];
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array<int, array{code: string, name: string, source: string}>
     */
    private static function normalise(array $rows, string $source): array
    {
        $out = [];

        foreach ($rows as $row) {
            $code = strtoupper(trim((string) ($row['code'] ?? '')));
            $name = trim((string) ($row['name'] ?? ''));

            if ($code === '' || $name === '') {
                continue;
            }

            $out[] = ['code' => $code, 'name' => $name, 'source' => $source];
        }

        return $out;
    }

    /**
     * @param  array<int, array{code: string, name: string, source: string}>  $rows
     * @return array<int, array{code: string, name: string, source: string}>
     */
    private static function dedupe(array $rows): array
    {
        $seen = [];
        $out = [];

        foreach ($rows as $row) {
            if (isset($seen[$row['code']])) {
                continue;
            }

            $seen[$row['code']] = true;
            $out[] = $row;
        }

        return $out;
    }
}
