<?php

namespace App\Support;

use App\Models\Section;
use App\Models\Student;
use Illuminate\Support\Collection;

final class ReportOrdering
{
    /**
     * @param  Collection<int, Student>  $students
     * @return Collection<int, Student>
     */
    public static function students(Collection $students): Collection
    {
        return $students->sortBy(fn (Student $student) => self::studentKey($student))->values();
    }

    /**
     * @param  Collection<int, Section>  $sections
     * @return Collection<int, Section>
     */
    public static function sections(Collection $sections): Collection
    {
        return $sections->sortBy(fn (Section $section) => self::key(
            $section->grade_level,
            $section->strandLabel() ?? '',
            $section->name,
            '',
        ))->values();
    }

    public static function studentKey(Student $student): string
    {
        return self::key(
            $student->grade_level,
            Strand::normalise($student->strand) ?? '',
            $student->section?->name ?? '',
            $student->last_name.' '.$student->first_name.' '.$student->middle_name,
        );
    }

    public static function keyForValues(string $grade, string $strand, string $section, string $lastName): string
    {
        return self::key($grade, $strand, $section, $lastName);
    }

    private static function key(string $grade, string $strand, string $section, string $lastName): string
    {
        $gradeNumber = (int) filter_var($grade, FILTER_SANITIZE_NUMBER_INT);

        return sprintf('%02d', $gradeNumber)."\0"
            .mb_strtolower($strand)."\0"
            .mb_strtolower($section)."\0"
            .mb_strtolower($lastName);
    }
}
