<?php

namespace Tests\Unit;

use App\Models\AdmissionApplication;
use App\Models\Student;
use App\Support\EApplicationSheet;
use App\Support\StudentText;
use PHPUnit\Framework\TestCase;

class StudentTextTest extends TestCase
{
    public function test_student_names_are_formatted_for_display_without_changing_model_data(): void
    {
        $student = new Student;
        $student->setRawAttributes([
            'last_name' => 'Dela Cruz',
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'guardian_email' => 'Parent@Example.com',
        ], true);

        $this->assertSame('DELA CRUZ, JUAN SANTOS', $student->fullName());
        $this->assertSame('Juan', $student->getRawOriginal('first_name'));
        $this->assertSame('Parent@Example.com', $student->guardian_email);
        $this->assertSame('SAN ESTEBAN', StudentText::uppercase('San Esteban'));
        $this->assertNull(StudentText::uppercase(null));
    }

    public function test_admission_sheet_student_information_is_uppercase(): void
    {
        $application = new AdmissionApplication;
        $application->setRawAttributes([
            'applicant_type' => 'new',
            'reference_code' => 'MMSC-2026-00001',
            'grade_level' => 'elem',
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'address_street' => '123 Mabini Street',
            'address_city' => 'San Esteban',
            'gender' => 'Male',
            'place_of_birth' => 'Dasmariñas, Cavite',
            'guardian_name' => 'Maria Dela Cruz',
            'guardian_mobile' => '09171234567',
            'academic_year' => '2026-2027',
        ], true);

        $fields = EApplicationSheet::fields($application);

        $this->assertSame('JUAN', $fields['first_name']);
        $this->assertSame('DELA CRUZ', $fields['last_name']);
        $this->assertSame('123 MABINI STREET, SAN ESTEBAN', $fields['address']);
        $this->assertSame('DASMARIÑAS, CAVITE', $fields['birthplace']);
        $this->assertSame('MARIA DELA CRUZ', $fields['guardian_name']);
        $this->assertSame('0917 123 4567', $fields['guardian_mobile']);
    }
}
