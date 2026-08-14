<?php

namespace App\Support;

use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The Registrar's Sectioning screen: the sections, the pool of learners not
 * yet in one, and the health signals that decide whether sectioning can be
 * published.
 *
 * The row shapes here deliberately match what the existing Sectioning mockup
 * already consumed (id / name / level / strand / adviser / cap / roster), so
 * the drag-and-drop UI it was built around keeps working against real data.
 */
final class SectioningPresenter
{
    /** @return array<string, mixed> */
    public static function payload(string $academicYear): array
    {
        $sections = Section::query()
            ->with(['adviser', 'students'])
            ->where('academic_year', $academicYear)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $unassigned = Student::query()
            ->where('academic_year', $academicYear)
            ->whereNull('section_id')
            ->whereIn('enrollment_status', [Student::TEMPORARILY_ENROLLED, Student::OFFICIALLY_ENROLLED])
            ->orderBy('last_name')
            ->get();

        return [
            'sections' => $sections->map(fn (Section $s) => self::section($s))->all(),
            'unassigned' => $unassigned->map(fn (Student $s) => self::student($s))->all(),
            'advisers' => self::advisers($sections),
            'levels' => self::levelFilters($sections, $unassigned),

            // Sectioning as a whole is FINALIZED only when every section is.
            // A single section created after the fact (a late addition) puts
            // the batch back into DRAFT, which is the honest reading: part of
            // the year's sectioning is unfinished.
            'finalized' => $sections->isNotEmpty() && $sections->every(fn (Section $s) => $s->is_finalized),
            'status_label' => $sections->isNotEmpty() && $sections->every(fn (Section $s) => $s->is_finalized)
                ? 'Finalized'
                : 'Draft',
            'blockers' => self::blockers($sections, $unassigned),
            'min_students' => (int) config('mmsc.sectioning.min_students', 20),
        ];
    }

    /**
     * Everything standing between the Registrar and "Finalize Sectioning".
     *
     * Reported as data rather than a yes/no, because the Registrar has to
     * choose between auto-balancing, merging and moving learners by hand — and
     * "Grade 7 — Rose: 1 / 40, needs 19 more" is what makes that a decision
     * rather than a guess.
     *
     * @param  Collection<int, Section>  $sections
     * @param  Collection<int, Student>  $unassigned
     * @return array<string, mixed>
     */
    public static function blockers(Collection $sections, Collection $unassigned): array
    {
        $undersized = $sections
            ->map(fn (Section $s) => $s->finalizationIssue())
            ->filter()
            ->values()
            ->all();

        return [
            'undersized' => $undersized,
            'unassigned_count' => $unassigned->count(),
            'no_sections' => $sections->isEmpty(),
            // One flag the button binds to, so the view cannot accidentally
            // offer Finalize while any of the three is outstanding.
            'blocked' => $undersized !== [] || $unassigned->isNotEmpty() || $sections->isEmpty(),
        ];
    }

    /** @return array<string, mixed> */
    public static function section(Section $section): array
    {
        $students = $section->students;

        return [
            'id' => $section->id,
            'name' => $section->displayName(),
            'short_name' => $section->name,
            'level' => $section->grade_level,
            'strand' => $section->strand,
            'strand_label' => $section->strand ? strtoupper($section->strand) : 'Core',
            'adviser' => $section->adviser?->name ?? 'Unassigned',
            'adviser_id' => $section->adviser_id,
            'cap' => $section->capacity,
            'min_students' => $section->minimumStudents(),
            // The card's roster is a list of sexes — it only ever renders the
            // M/F split and the headcount, never names.
            'roster' => $students->map(fn (Student $s) => $s->gender === 'Female' ? 'F' : 'M')->values()->all(),
            'count' => $students->count(),
            'finalized' => (bool) $section->is_finalized,
            'status' => $section->statusKey(),
            'status_label' => $section->statusLabel(),
            'issue' => $section->finalizationIssue(),
        ];
    }

    /** @return array<string, mixed> */
    public static function student(Student $student): array
    {
        return [
            'id' => $student->id,
            'name' => $student->fullName(),
            'student_no' => $student->student_no,
            'lrn' => $student->lrn,
            'level' => $student->grade_level,
            'strand' => $student->strand,
            'sex' => $student->gender === 'Female' ? 'F' : 'M',
            'status' => $student->statusLabel(),
            'status_bg' => $student->statusColor()['bg'],
            'status_fg' => $student->statusColor()['fg'],
            'section_id' => $student->section_id,
        ];
    }

    /**
     * Staff who can hold an advisory. Anyone with the adviser role, plus the
     * teachers who have no login of their own but still appear in the Admin
     * Portal roster — MMSC assigns advisories to people, not to accounts.
     *
     * @param  Collection<int, Section>  $sections
     * @return array<int, array<string, mixed>>
     */
    private static function advisers(Collection $sections): array
    {
        $load = $sections->groupBy('adviser_id')->map->count();

        return User::query()
            ->where(fn ($q) => $q->where('role', 'adviser')->orWhere('staff_title', 'Teacher'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(function (User $user) use ($load) {
                $count = $load[$user->id] ?? 0;

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'label' => $user->name.' — '.($count ? $count.' advisory section'.($count > 1 ? 's' : '') : 'available'),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Grade-level filter chips, built from what actually exists rather than a
     * fixed list — MMSC does not open every grade every year.
     *
     * @param  Collection<int, Section>  $sections
     * @param  Collection<int, Student>  $unassigned
     * @return array<int, string>
     */
    private static function levelFilters(Collection $sections, Collection $unassigned): array
    {
        return collect(['All'])
            ->merge(
                $sections->pluck('grade_level')
                    ->merge($unassigned->pluck('grade_level'))
                    ->unique()
                    ->sortBy(fn (string $level) => (int) filter_var($level, FILTER_SANITIZE_NUMBER_INT))
            )
            ->values()
            ->all();
    }
}
