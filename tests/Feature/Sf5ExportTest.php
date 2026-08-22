<?php

namespace Tests\Feature;

use App\Models\Section;
use App\Models\Student;
use App\Models\StudentReportCard;
use App\Models\User;
use App\Support\AcademicTerm;
use App\Support\Sf5Exporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

/**
 * DepEd School Form 5 — Report on Promotion and Learning Progress & Achievement.
 *
 * The rule under test throughout: **SF5 is generated from the approved report
 * cards and never retyped.** Its figures, its two summary tables and its totals
 * all have to agree with the records the adviser submitted and the Registrar
 * approved — a form that can disagree with the record it reports on is worse
 * than no form.
 */
class Sf5ExportTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(): User
    {
        return User::firstOrCreate(
            ['email' => 'registrar@mmsc.edu.ph'],
            ['name' => 'Ma. Rosario Cruz', 'password' => 'password', 'role' => 'registrar', 'status' => 'Active'],
        );
    }

    private function section(array $attributes = []): Section
    {
        $adviser = User::firstOrCreate(
            ['email' => 'adviser@mmsc.edu.ph'],
            ['name' => 'Grace Lim', 'password' => 'password', 'role' => 'adviser', 'status' => 'Active'],
        );

        return Section::create(array_merge([
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 8',
            'name' => 'St. Agnes',
            'adviser_id' => $adviser->id,
            'capacity' => 40,
            'is_finalized' => true,
        ], $attributes));
    }

    private function learner(Section $section, array $attributes = []): Student
    {
        static $n = 0;
        $n++;

        return Student::create(array_merge([
            'student_no' => '2026-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'lrn' => '01733829'.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
            'first_name' => 'Juan'.$n,
            'last_name' => 'Cruz',
            'gender' => 'Male',
            'academic_year' => $section->academic_year,
            'grade_level' => $section->grade_level,
            'section_id' => $section->id,
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
        ], $attributes));
    }

    private function card(Student $s, Section $sec, ?float $average, ?string $result, ?string $back = null): StudentReportCard
    {
        return StudentReportCard::create([
            'student_id' => $s->id,
            'academic_year' => $sec->academic_year,
            'term' => AcademicTerm::isTermBased($sec->grade_level) ? AcademicTerm::TERM_3 : AcademicTerm::FULL_YEAR,
            'general_average' => $average,
            'eosy_result' => $result,
            'back_subjects' => $back,
            'status' => StudentReportCard::FINALIZED,
        ]);
    }

    private function sheet(Section $section): Worksheet
    {
        $path = tempnam(sys_get_temp_dir(), 'sf5').'.xlsx';
        file_put_contents($path, Sf5Exporter::render($section->fresh()->load('students.reportCards', 'adviser')));

        $sheet = IOFactory::load($path)->getActiveSheet();
        @unlink($path);

        return $sheet;
    }

    /* ------------------------------------------------------------------ */

    public function test_it_fills_depeds_own_workbook_rather_than_a_lookalike(): void
    {
        $section = $this->section();
        $this->learner($section);

        $sheet = $this->sheet($section);

        $this->assertStringContainsString(
            'School Form 5 (SF 5) Report on Promotion',
            (string) $sheet->getCell('A1')->getValue(),
        );
        // The form's own guidelines survive — this is DepEd's file, not ours.
        $this->assertStringContainsString('Do not inlcude Dropouts', (string) $sheet->getCell('L50')->getValue());
    }

    public function test_the_header_is_filled_from_the_section_and_config(): void
    {
        config(['mmsc.school.name' => 'My Messiah School of Cavite', 'mmsc.school.division' => 'Cavite']);

        $section = $this->section(['grade_level' => 'Grade 9', 'name' => 'Rizal']);
        $this->learner($section, ['grade_level' => 'Grade 9']);

        $sheet = $this->sheet($section);

        $this->assertSame('2026-2027', trim((string) $sheet->getCell('G5')->getValue()));
        $this->assertSame('My Messiah School of Cavite', trim((string) $sheet->getCell('C7')->getValue()));
        $this->assertSame('Cavite', trim((string) $sheet->getCell('E3')->getValue()));
        $this->assertSame('Grade 9', trim((string) $sheet->getCell('J7')->getValue()));
        $this->assertSame('Rizal', trim((string) $sheet->getCell('M7')->getValue()));
    }

    /** The figures come from the approved card — nobody keys them twice. */
    public function test_the_learner_row_is_generated_from_the_approved_report_card(): void
    {
        $section = $this->section();
        $s = $this->learner($section, ['first_name' => 'Rafael', 'middle_name' => 'Mendoza', 'last_name' => 'Aguilar']);
        $this->card($s, $section, 88, Student::EOSY_PROMOTED);

        $sheet = $this->sheet($section);

        $this->assertSame('Aguilar, Rafael, Mendoza', trim((string) $sheet->getCell('B13')->getValue()));
        $this->assertSame('88', trim((string) $sheet->getCell('F13')->getValue()));
        $this->assertSame('PROMOTED', trim((string) $sheet->getCell('G13')->getValue()));
    }

    /** Excel eats a leading zero unless the LRN is written as a string. */
    public function test_the_lrn_keeps_its_leading_zero(): void
    {
        $section = $this->section();
        $s = $this->learner($section, ['lrn' => '017338290001']);
        $this->card($s, $section, 88, Student::EOSY_PROMOTED);

        $this->assertSame('017338290001', (string) $this->sheet($section)->getCell('A13')->getValue());
    }

    /**
     * "Conditionally Promoted" in this system prints as SF5's own word,
     * CONDITIONAL, and names the learning areas the adviser recorded.
     */
    public function test_a_conditional_learner_prints_the_forms_word_and_their_failed_areas(): void
    {
        $section = $this->section();
        $s = $this->learner($section);
        $this->card($s, $section, 76, Student::EOSY_CONDITIONALLY_PROMOTED, 'Mathematics, Science');

        $sheet = $this->sheet($section);

        $this->assertSame('CONDITIONAL', trim((string) $sheet->getCell('G13')->getValue()));
        $this->assertSame('Mathematics, Science', trim((string) $sheet->getCell('I13')->getValue()));
    }

    /**
     * A learner with no recorded result leaves the cell blank. "Not assessed"
     * and "scored nothing" are different facts, and a 0 on a promotion report
     * is a claim about a child.
     */
    public function test_a_learner_with_no_result_is_left_blank_not_zeroed(): void
    {
        $section = $this->section();
        $this->learner($section);

        $sheet = $this->sheet($section);

        $this->assertSame('', trim((string) $sheet->getCell('F13')->getValue()));
        $this->assertSame('', trim((string) $sheet->getCell('G13')->getValue()));
    }

    /** Males alphabetically from row 13, females from row 34 — DepEd's blocks. */
    public function test_learners_are_split_into_the_forms_two_blocks(): void
    {
        $section = $this->section();
        $this->learner($section, ['first_name' => 'Ben', 'last_name' => 'Yap', 'gender' => 'Male']);
        $this->learner($section, ['first_name' => 'Ana', 'last_name' => 'Abad', 'gender' => 'Female']);

        $sheet = $this->sheet($section);

        $this->assertStringContainsString('Yap', (string) $sheet->getCell('B13')->getValue());
        $this->assertStringContainsString('Abad', (string) $sheet->getCell('B34')->getValue());

        $this->assertEquals(1, $sheet->getCell('A33')->getValue(), 'TOTAL MALE');
        $this->assertEquals(1, $sheet->getCell('A60')->getValue(), 'TOTAL FEMALE');
        $this->assertEquals(2, $sheet->getCell('A61')->getValue(), 'COMBINED');
    }

    /** Guideline 1 (D.O. 4, s. 2014) — and it is applied here, not by the caller. */
    public function test_a_transferred_out_learner_is_excluded(): void
    {
        $section = $this->section();
        $stays = $this->learner($section);
        $this->card($stays, $section, 88, Student::EOSY_PROMOTED);

        $left = $this->learner($section, ['student_status' => Student::TRANSFERRED_OUT]);
        $this->card($left, $section, 90, Student::EOSY_PROMOTED);

        $sheet = $this->sheet($section);

        $this->assertEquals(1, $sheet->getCell('A61')->getValue(), 'only the learner still enrolled is counted');
        $this->assertSame('', trim((string) $sheet->getCell('B14')->getValue()), 'the second row stays empty');
    }

    /** Both summary tables are counted from the same cards written above. */
    public function test_the_promotion_summary_tallies_the_rows(): void
    {
        $section = $this->section();

        $this->card($this->learner($section, ['gender' => 'Male']), $section, 91, Student::EOSY_PROMOTED);
        $this->card($this->learner($section, ['gender' => 'Female']), $section, 83, Student::EOSY_PROMOTED);
        $this->card($this->learner($section, ['gender' => 'Male']), $section, 72, Student::EOSY_RETAINED);
        $this->card($this->learner($section, ['gender' => 'Male']), $section, 76, Student::EOSY_CONDITIONALLY_PROMOTED);

        $sheet = $this->sheet($section);

        // PROMOTED row 15, *Conditional 17, RETAINED 19 — M / F / T in M/N/O.
        $this->assertEquals(1, $sheet->getCell('M15')->getValue());
        $this->assertEquals(1, $sheet->getCell('N15')->getValue());
        $this->assertEquals(2, $sheet->getCell('O15')->getValue());

        $this->assertEquals(1, $sheet->getCell('O17')->getValue(), 'conditional');
        $this->assertEquals(1, $sheet->getCell('O19')->getValue(), 'retained');
    }

    public function test_the_achievement_table_bands_by_general_average(): void
    {
        $section = $this->section();

        foreach ([95, 87, 82, 77, 70] as $average) {
            $this->card($this->learner($section), $section, $average, Student::EOSY_PROMOTED);
        }

        $sheet = $this->sheet($section);

        $this->assertEquals(1, $sheet->getCell('O32')->getValue(), 'Outstanding 90-100');
        $this->assertEquals(1, $sheet->getCell('O30')->getValue(), 'Very Satisfactory 85-89');
        $this->assertEquals(1, $sheet->getCell('O28')->getValue(), 'Satisfactory 80-84');
        $this->assertEquals(1, $sheet->getCell('O26')->getValue(), 'Fairly Satisfactory 75-79');
        $this->assertEquals(1, $sheet->getCell('O24')->getValue(), 'Did Not Meet Expectations 74 and below');
    }

    /** The boundary values are the ones that go wrong. */
    public function test_the_band_boundaries_fall_on_the_right_side(): void
    {
        $section = $this->section();

        foreach ([90, 89, 75, 74] as $average) {
            $this->card($this->learner($section), $section, $average, Student::EOSY_PROMOTED);
        }

        $sheet = $this->sheet($section);

        $this->assertEquals(1, $sheet->getCell('O32')->getValue(), '90 is Outstanding');
        $this->assertEquals(1, $sheet->getCell('O30')->getValue(), '89 is Very Satisfactory');
        $this->assertEquals(1, $sheet->getCell('O26')->getValue(), '75 is Fairly Satisfactory');
        $this->assertEquals(1, $sheet->getCell('O24')->getValue(), '74 Did Not Meet Expectations');
    }

    /** Prepared by the adviser; the School Head line stays blank until named. */
    public function test_the_adviser_signs_and_an_unnamed_head_is_left_blank(): void
    {
        config(['mmsc.school.principal_name' => '']);

        $section = $this->section();
        $this->learner($section);

        $sheet = $this->sheet($section);

        $this->assertSame('GRACE LIM', trim((string) $sheet->getCell('L36')->getValue()));
        $this->assertSame('', trim((string) $sheet->getCell('L41')->getValue()));

        config(['mmsc.school.principal_name' => 'Elena Reyes']);
        $this->assertSame('ELENA REYES', trim((string) $this->sheet($section)->getCell('L41')->getValue()));
    }

    /**
     * Senior High finalizes per term, so the EOSY result is on Term 3 — not on
     * whichever term happens to be current.
     */
    public function test_senior_high_reads_the_last_terms_card(): void
    {
        $section = $this->section(['grade_level' => 'Grade 12', 'strand' => 'STEM', 'name' => 'STEM A']);
        $s = $this->learner($section, ['grade_level' => 'Grade 12', 'strand' => 'STEM']);

        StudentReportCard::create([
            'student_id' => $s->id, 'academic_year' => $section->academic_year,
            'term' => AcademicTerm::TERM_1, 'general_average' => 70,
            'eosy_result' => Student::EOSY_RETAINED, 'status' => StudentReportCard::FINALIZED,
        ]);
        $this->card($s, $section, 92, Student::EOSY_PROMOTED);

        $sheet = $this->sheet($section);

        $this->assertSame('92', trim((string) $sheet->getCell('F13')->getValue()), 'the Term 3 result, not Term 1');
        $this->assertSame('PROMOTED', trim((string) $sheet->getCell('G13')->getValue()));
    }

    /**
     * The form has room for 20 male learners. Truncating would produce a
     * promotion report that looks complete and is missing a child.
     */
    public function test_a_section_too_large_for_the_form_is_refused_with_the_numbers(): void
    {
        $section = $this->section(['capacity' => 60]);

        foreach (range(1, 21) as $i) {
            $this->learner($section, ['gender' => 'Male']);
        }

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/21 male learners.*room for 20/');

        Sf5Exporter::render($section->fresh()->load('students.reportCards'));
    }

    public function test_the_registrar_can_download_it_and_others_cannot(): void
    {
        $section = $this->section();
        $this->card($this->learner($section), $section, 88, Student::EOSY_PROMOTED);

        $response = $this->actingAs($this->registrar())
            ->get("/registrar/year-end/sections/{$section->id}/sf5")
            ->assertOk();

        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('Content-Type'),
        );
        $this->assertStringContainsString('SF5-', (string) $response->headers->get('Content-Disposition'));

        $outsider = User::create([
            'name' => 'P', 'email' => 'p@gmail.com', 'password' => 'password',
            'role' => 'parent', 'status' => 'Active',
        ]);

        $this->actingAs($outsider)
            ->get("/registrar/year-end/sections/{$section->id}/sf5")
            ->assertForbidden();
    }
}
