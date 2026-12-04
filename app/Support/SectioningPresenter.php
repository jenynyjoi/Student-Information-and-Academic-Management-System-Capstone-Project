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
    /**
     * The same shape as {@see payload()} with nothing in it — what the page is
     * seeded with before the Sectioning tab has ever been opened.
     *
     * The board costs five round trips against a remote database and most
     * Registrar page loads never open the tab, so it is fetched on first use
     * instead. A skeleton rather than an absent key: every binding in the view
     * reads these paths, and one missing sub-key is a runtime error in Alpine
     * rather than an empty screen.
     */
    public static function blank(string $academicYear): array
    {
        return [
            'sections' => [],
            'unassigned' => [],
            'advisers' => [],
            'levels' => [],
            'finalized' => false,
            'status_label' => 'Draft',
            'blockers' => [
                'undersized' => [],
                'unassigned_count' => 0,
                'no_sections' => false,
                'blocked' => false,
            ],
            'min_students' => (int) config('mmsc.sectioning.min_students', 20),
            'form' => self::formOptions($academicYear),
        ];
    }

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

        $minStudents = (int) config('mmsc.sectioning.min_students', 20);
        $capacityMin = max((int) config('mmsc.sectioning.capacity_min', 1), $minStudents);
        $capacityMax = max($capacityMin, (int) config('mmsc.sectioning.capacity_max', 30));

        return [
            'sections' => $sections->map(fn (Section $s) => self::section($s))->all(),
            'unassigned' => $unassigned->map(fn (Student $s) => self::student($s, $sections))->all(),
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
            'min_students' => $minStudents,

            /*
             * What the Create Section form binds to. Served from here rather
             * than hardcoded in the view so the grade list, the strands and the
             * capacity bounds are the same ones the server validates against —
             * a form offering a choice the endpoint refuses is a bad form.
             */
            'form' => self::formOptions($academicYear),
        ];
    }

    /**
     * What the Create Section form binds to. Config only — no query — which is
     * why {@see blank()} can serve the real thing rather than a placeholder.
     *
     * @return array<string, mixed>
     */
    private static function formOptions(string $academicYear): array
    {
        $minStudents = (int) config('mmsc.sectioning.min_students', 20);
        $capacityMin = max((int) config('mmsc.sectioning.capacity_min', 1), $minStudents);
        $capacityMax = max($capacityMin, (int) config('mmsc.sectioning.capacity_max', 30));

        return [
            'academic_year' => $academicYear,
            'grade_levels' => collect(range(1, 12))->map(fn (int $n) => 'Grade '.$n)->all(),

            // Grades that stream by strand. Everything else must not be
            // asked for one.
            'strand_grades' => array_values((array) config('mmsc.academic_terms.term_based_grades', [])),
            'strands' => Strand::options(),

            /*
             * Derived exactly as SectioningController::store() derives them,
             * including the floor being pinned to the finalize minimum — the
             * form must not offer a capacity that would make the section
             * impossible to finalize later.
             */
            'capacity_min' => $capacityMin,
            'capacity_max' => $capacityMax,
            'capacity_default' => min($capacityMax, max($capacityMin, (int) config('mmsc.sectioning.capacity_default', 30))),
            'min_students' => $minStudents,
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
    /**
     * @param  Collection<int, Section>|null  $sections  every section this year, for the placement note
     * @return array<string, mixed>
     */
    public static function student(Student $student, ?Collection $sections = null): array
    {
        return [
            'id' => $student->id,
            'name' => $student->fullName(),
            'student_no' => $student->student_no,
            'lrn' => $student->lrn,
            'level' => $student->grade_level,

            // The acronym, always — STEM, not the longhand and not a slug. The
            // record, the section name and the class list all read the same.
            'strand' => Strand::normalise($student->strand),
            'sex' => $student->gender === 'Female' ? 'F' : 'M',
            'status' => $student->statusLabel(),
            'status_bg' => $student->statusColor()['bg'],
            'status_fg' => $student->statusColor()['fg'],
            'section_id' => $student->section_id,

            'placement' => $sections === null ? null : self::placement($student, $sections),
        ];
    }

    /**
     * Where this learner can go, and why not if nowhere.
     *
     * An unassigned learner with no eligible section is the case the screen used
     * to handle worst: the Registrar could see the name in the pool, could not
     * drag it anywhere, and was told nothing. There are only three reasons, and
     * each has a different remedy — so each is named.
     *
     * @param  Collection<int, Section>  $sections
     * @return array<string, mixed>
     */
    public static function placementForStudent(Student $student, Collection $sections): array
    {
        return self::placement($student, $sections);
    }

    private static function placement(Student $student, Collection $sections): array
    {
        $strand = Strand::normalise($student->strand);
        $matching = $sections->filter(fn (Section $s) => $s->accepts($student));
        $open = $matching->reject(fn (Section $s) => $s->is_finalized || $s->isFull());

        $descriptor = $student->grade_level.($strand ? ' '.$strand : '');

        $reason = match (true) {
            $open->isNotEmpty() => null,

            $matching->isEmpty() => 'No '.$descriptor.' section exists yet this school year. '
                .'Create one before placing this learner.',

            $matching->every(fn (Section $s) => $s->is_finalized) => 'Every '.$descriptor
                .' section is finalized. Reopen sectioning, or move the learner through a Section Transfer request.',

            default => 'Every '.$descriptor.' section is full ('
                .$matching->map(fn (Section $s) => $s->name.' '.$s->students->count().'/'.$s->capacity)->implode(', ')
                .'). Raise a capacity limit, or create another '.$descriptor.' section.',
        };

        return [
            'can_place' => $open->isNotEmpty(),
            'open_sections' => $open->count(),
            'matching_sections' => $matching->count(),
            'reason' => $reason,

            // Offered to the picker so it never lists a section that would be
            // refused the moment it was chosen.
            'section_ids' => $open->pluck('id')->values()->all(),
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
            ->get(['id', 'name', 'teaching_grade_levels'])
            ->map(function (User $user) use ($load) {
                $count = $load[$user->id] ?? 0;

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'label' => $user->name.' — '.($count ? $count.' advisory section'.($count > 1 ? 's' : '') : 'available'),

                    /*
                     * Which grades this teacher is recorded as taking, so the
                     * picker can put the appropriate people first. Before this,
                     * choosing an adviser meant reading twelve names in
                     * alphabetical order with nothing to tell a Grade 1 teacher
                     * from a Senior High one.
                     *
                     * Empty means "not recorded", and the view treats that as
                     * eligible for any grade rather than for none — the column
                     * was added after the staff were, and dropping every
                     * existing teacher out of the picker would be worse than
                     * not being able to sort them yet.
                     */
                    'teaches' => array_values((array) ($user->teaching_grade_levels ?? [])),
                    'teaches_label' => $user->teachingGradesLabel(),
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
