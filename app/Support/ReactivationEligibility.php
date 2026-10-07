<?php

namespace App\Support;

use App\Models\EnrollmentCandidate;
use App\Models\Student;
use App\Models\StudentWithdrawal;

final class ReactivationEligibility
{
    public static function eligible(Student $student): bool
    {
        $year = (string) config('mmsc.academic_year', '');
        if (! $year || $student->student_status === Student::TRANSFERRED_OUT) {
            return false;
        }
        if (Student::where('lrn', $student->lrn)->where('academic_year', $year)->exists()) {
            return false;
        }
        if (EnrollmentCandidate::where('student_id', $student->id)->where('to_academic_year', $year)->whereIn('status', [EnrollmentCandidate::CANDIDATE, EnrollmentCandidate::INTENT_CONFIRMED])->exists()) {
            return false;
        }
        preg_match('/(\d+)/', (string) $student->grade_level, $gradeMatch);
        $grade = (int) ($gradeMatch[1] ?? 0);
        if (($student->eosy_status === Student::EOSY_COMPLETER && $grade >= 12) || $student->post_school_status === Student::POST_ALUMNI) {
            return false;
        }
        if ($student->academicRecords()->where('grade_level', 'Grade 12')->where('eosy_result', Student::EOSY_COMPLETER)->exists()) {
            return false;
        }

        return ! $student->withdrawals()->where('status', StudentWithdrawal::PENDING)->exists();
    }

    public static function proposedGrade(Student $student): ?string
    {
        $record = $student->academicRecords()->whereNotNull('eosy_result')->orderByDesc('school_year')->first();
        if (! $record) {
            return null;
        }
        if ($record->eosy_result === Student::EOSY_RETAINED) {
            return $record->grade_level;
        }
        if ($record->eosy_result !== Student::EOSY_PROMOTED) {
            return null;
        }
        preg_match('/(\d+)/', (string) $record->grade_level, $m);

        return isset($m[1]) && (int) $m[1] < 12 ? 'Grade '.((int) $m[1] + 1) : null;
    }
}
