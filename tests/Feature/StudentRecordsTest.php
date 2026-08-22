<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;
use App\Support\AdmissionEnroller;
use App\Support\ClassRosterPresenter;
use App\Support\MasterListExporter;
use App\Support\Sf1Exporter;
use App\Support\StudentRecordsPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

/**
 * The official student record, and the sectioning it hangs off.
 *
 * Two rules are under test throughout. Four status questions get four separate
 * answers — enrollment, current standing, how they arrived, and how the year
 * ended — and none of them may be inferred from another. And a draft section
 * belongs to the Registrar alone until it is finalized.
 */
class StudentRecordsTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(): User
    {
        return User::firstOrCreate(
            ['email' => 'registrar@mmsc.edu.ph'],
            ['name' => 'Ma. Rosario Cruz', 'password' => 'password', 'role' => 'registrar', 'status' => 'Active'],
        );
    }

    private function student(array $attributes = []): Student
    {
        static $n = 0;
        $n++;

        return Student::create(array_merge([
            'student_no' => '2026-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'first_name' => 'Juan'.$n,
            'last_name' => 'Cruz',
            'gender' => $n % 2 ? 'Male' : 'Female',
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 8',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
            'enrollment_type' => Student::TYPE_CONTINUING,
        ], $attributes));
    }

    private function section(array $attributes = []): Section
    {
        return Section::create(array_merge([
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 8',
            'strand' => null,
            'name' => 'St. Agnes',
            'capacity' => 40,
            'min_students' => 1,
        ], $attributes));
    }

    /* ---------------- the four status axes ---------------- */

    public function test_enrollment_status_carries_only_the_two_enrollment_outcomes(): void
    {
        $this->assertSame(
            [Student::TEMPORARILY_ENROLLED, Student::OFFICIALLY_ENROLLED],
            array_keys(Student::STATUS_LABELS),
            'withdrawn and transferred out are a student status, not an enrollment outcome'
        );
    }

    public function test_student_status_is_separate_from_enrollment_status(): void
    {
        $student = $this->student([
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
            'student_status' => Student::ACTIVE,
        ]);

        // Both facts are true at once, and one column could not say both.
        $this->assertSame('Temporarily Enrolled', $student->statusLabel());
        $this->assertSame('Active', $student->studentStatusLabel());

        $this->actingAs($this->registrar())
            ->patchJson("/registrar/records/students/{$student->id}/student-status", [
                'student_status' => Student::SUSPENDED,
                'reason' => 'Pending guidance case',
            ])
            ->assertOk();

        $student->refresh();

        $this->assertSame(Student::SUSPENDED, $student->student_status);
        $this->assertSame(
            Student::TEMPORARILY_ENROLLED,
            $student->enrollment_status,
            'suspending a learner does not undo their enrollment'
        );
    }

    public function test_eosy_result_is_recorded_without_disturbing_the_current_status(): void
    {
        $student = $this->student();

        $this->actingAs($this->registrar())
            ->patchJson("/registrar/records/students/{$student->id}/eosy-status", [
                'eosy_status' => Student::EOSY_CONDITIONALLY_PROMOTED,
            ])
            ->assertOk();

        $student->refresh();

        $this->assertSame('Conditionally Promoted', $student->eosyLabel(), 'never shortened to "Conditional"');
        $this->assertSame(Student::ACTIVE, $student->student_status, 'a promoted learner is still Active');
    }

    public function test_alumni_is_a_post_school_stage_not_an_eosy_result(): void
    {
        $student = $this->student();
        $registrar = $this->registrar();

        $this->assertArrayNotHasKey('alumni', Student::EOSY_LABELS);

        // Only a completer can become an alumnus.
        $this->actingAs($registrar)
            ->patchJson("/registrar/records/students/{$student->id}/post-school-status", ['post_school_status' => 'alumni'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('post_school_status');

        $this->actingAs($registrar)
            ->patchJson("/registrar/records/students/{$student->id}/eosy-status", ['eosy_status' => Student::EOSY_COMPLETER])
            ->assertOk();

        $this->actingAs($registrar)
            ->patchJson("/registrar/records/students/{$student->id}/post-school-status", ['post_school_status' => 'alumni'])
            ->assertOk();

        $student->refresh();

        $this->assertSame('Completer / Graduated', $student->eosyLabel());
        $this->assertSame('Alumni', $student->postSchoolLabel());
    }

    public function test_a_promoted_result_is_not_offered_as_a_current_student_status(): void
    {
        $student = $this->student();

        $this->actingAs($this->registrar())
            ->patchJson("/registrar/records/students/{$student->id}/student-status", ['student_status' => 'promoted'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_status');
    }

    public function test_status_changes_are_written_to_the_audit_trail(): void
    {
        $student = $this->student();

        $this->actingAs($this->registrar())
            ->patchJson("/registrar/records/students/{$student->id}/student-status", [
                'student_status' => Student::TRANSFERRED_OUT,
                'reason' => 'Family relocated to Cebu',
            ])
            ->assertOk();

        $entry = AuditLog::where('kind', 'student-record')->latest('id')->first();

        $this->assertNotNull($entry);
        $this->assertStringContainsString('Active → Transferred Out', $entry->action);
        $this->assertStringContainsString('relocated', $entry->action);
    }

    /* ---------------- SF10 ---------------- */

    public function test_sf10_availability_is_independent_of_clearance(): void
    {
        $student = $this->student(['sf10_status' => Student::SF10_ON_FILE]);

        StudentClearance::create([
            'student_id' => $student->id,
            'academic_year' => '2026-2027',
            'department' => 'accounting',
            'status' => StudentClearance::UNCLEARED,
            'reason' => 'PHP 2,400 balance — 2nd quarter tuition',
        ]);

        $student->load('clearances');

        // The hold is real and visible, and it changes nothing else.
        $this->assertTrue($student->isOnClearanceHold());
        $this->assertTrue($student->sf10Available(), 'an unpaid balance does not withhold a permanent academic record');
        $this->assertSame('SF10 Available', $student->sf10Label());
        $this->assertSame(Student::ACTIVE, $student->student_status);
    }

    public function test_the_clearance_tab_lists_all_seven_offices_and_defaults_to_pending(): void
    {
        $student = $this->student();

        StudentClearance::create([
            'student_id' => $student->id,
            'academic_year' => '2026-2027',
            'department' => 'registrar',
            'status' => StudentClearance::CLEARED,
        ]);

        $clearance = collect(StudentRecordsPresenter::record($student->fresh())['clearance']);

        $this->assertCount(7, $clearance);
        $this->assertSame(
            ['accounting', 'registrar', 'canteen', 'guidance', 'library', 'adviser', 'school_head'],
            $clearance->pluck('key')->all()
        );
        $this->assertSame('Cleared', $clearance->firstWhere('key', 'registrar')['status_label']);
        // Silence is not consent: an office that has not signed off is Pending.
        $this->assertSame('Pending', $clearance->firstWhere('key', 'canteen')['status_label']);
    }

    /* ---------------- academic history ---------------- */

    public function test_academic_history_is_seeded_from_admission_and_carries_no_request_log(): void
    {
        $application = AdmissionApplication::create([
            'google_id' => 'g-hist', 'google_email' => 'p@gmail.com', 'guardian_email' => 'p@gmail.com',
            'first_name' => 'Sofia', 'last_name' => 'Reyes', 'grade_level' => 'jhs',
            'applicant_type' => 'transferee', 'gender' => 'Female',
            'last_grade_completed' => 'Grade 7', 'prev_school_name' => 'Imus Institute',
            'school_year_completed' => '2025-2026', 'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            'reference_code' => 'MMSC-2026-07001', 'submitted_at' => now(),
        ]);

        AdmissionEnroller::enroll($application, Student::OFFICIALLY_ENROLLED);

        $student = Student::where('admission_application_id', $application->id)->sole();
        $record = StudentRecordsPresenter::record($student);

        $this->assertCount(1, $record['academic_history']);
        $this->assertSame('2025-2026', $record['academic_history'][0]['school_year']);
        $this->assertSame('Imus Institute', $record['academic_history'][0]['school']);
        // The application never captured a grade, so none is invented.
        $this->assertNull($record['academic_history'][0]['average']);
        $this->assertNull($record['academic_history'][0]['result']);

        $this->assertArrayNotHasKey('sf10_log', $record, 'the SF10 request log does not belong in academic history');
        $this->assertSame(Student::TYPE_TRANSFEREE, $student->enrollment_type);
        $this->assertSame(Student::ACTIVE, $student->student_status);
    }

    /* ---------------- draft vs finalized ---------------- */

    public function test_a_draft_section_is_not_visible_downstream(): void
    {
        $section = $this->section();
        $student = $this->student(['section_id' => $section->id]);

        $this->assertSame(Section::DRAFT, $section->statusKey());
        $this->assertNull($student->officialSection(), 'a draft placement must not reach a teacher or a family');
        $this->assertSame(0, Section::query()->finalized()->count());

        $section->forceFill(['is_finalized' => true, 'finalized_at' => now()])->save();
        $student->refresh()->load('section');

        $this->assertNotNull($student->officialSection());
        $this->assertSame(1, Section::query()->finalized()->count());
    }

    public function test_finalizing_is_blocked_by_an_undersized_section(): void
    {
        config(['mmsc.sectioning.min_students' => 20]);

        $registrar = $this->registrar();
        $section = $this->section(['min_students' => null]);
        $student = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => [$student->id],
        ])->assertOk();

        $response = $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/finalize')
            ->assertStatus(422)
            ->assertJsonValidationErrors('sectioning');

        $this->assertFalse($section->fresh()->is_finalized);

        // The warning has to carry enough for the Registrar to choose a remedy.
        $blockers = $response->json('sectioning') ?? null;
        $issue = $section->fresh()->load('students')->finalizationIssue();

        $this->assertSame(1, $issue['count']);
        $this->assertSame(40, $issue['capacity']);
        $this->assertSame(20, $issue['minimum']);
        $this->assertSame(19, $issue['needed']);
        $this->assertNull($blockers, 'the payload is not returned on a rejected finalize');
    }

    public function test_a_per_section_minimum_overrides_the_school_wide_one(): void
    {
        config(['mmsc.sectioning.min_students' => 20]);

        $registrar = $this->registrar();
        $section = $this->section(['min_students' => 1]);
        $student = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => [$student->id],
        ])->assertOk();

        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/finalize')
            ->assertOk()
            ->assertJsonPath('sectioning.finalized', true);
    }

    /* ---------------- dissolve & merge ---------------- */

    public function test_dissolve_and_merge_moves_learners_rather_than_stranding_them(): void
    {
        $registrar = $this->registrar();
        $small = $this->section(['name' => 'Rose']);
        $target = $this->section(['name' => 'Lily']);

        $a = $this->student();
        $b = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$small->id}/assign", [
            'student_ids' => [$a->id],
        ])->assertOk();
        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$target->id}/assign", [
            'student_ids' => [$b->id],
        ])->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/sections/{$small->id}/merge", ['into_section_id' => $target->id])
            ->assertOk();

        $this->assertNull(Section::find($small->id));
        $this->assertSame($target->id, $a->fresh()->section_id, 'the learner moved rather than returning to the pool');
        $this->assertSame(2, $target->fresh()->students()->count());
    }

    public function test_a_merge_is_refused_when_the_target_has_no_room(): void
    {
        $registrar = $this->registrar();
        $small = $this->section(['name' => 'Rose']);
        $target = $this->section(['name' => 'Lily', 'capacity' => 1]);

        $a = $this->student();
        $b = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$small->id}/assign", ['student_ids' => [$a->id]])->assertOk();
        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$target->id}/assign", ['student_ids' => [$b->id]])->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/sections/{$small->id}/merge", ['into_section_id' => $target->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('into_section_id');

        $this->assertNotNull(Section::find($small->id), 'nothing is dissolved when the merge is refused');
    }

    /* ---------------- editing a section ---------------- */

    public function test_capacity_cannot_be_cut_below_the_learners_assigned(): void
    {
        // Relaxed so this stays a three-learner case. MMSC's real floor is 20,
        // and SectioningTest covers the bound itself; here it would only get
        // in the way of the rule under test.
        config(['mmsc.sectioning.capacity_min' => 1, 'mmsc.sectioning.min_students' => 1]);

        $registrar = $this->registrar();
        $section = $this->section();

        foreach (range(1, 3) as $_) {
            $s = $this->student();
            $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
                'student_ids' => [$s->id],
            ])->assertOk();
        }

        $this->actingAs($registrar)
            ->patchJson("/registrar/sectioning/sections/{$section->id}", ['capacity' => 2])
            ->assertStatus(422)
            ->assertJsonValidationErrors('capacity');

        // Cutting to exactly the number assigned is fine.
        $this->actingAs($registrar)
            ->patchJson("/registrar/sectioning/sections/{$section->id}", ['capacity' => 3])
            ->assertOk();
    }

    public function test_changing_the_adviser_is_audited_with_both_names(): void
    {
        $registrar = $this->registrar();

        $grace = User::create(['name' => 'Grace Tolentino', 'email' => 'grace@mmsc.edu.ph', 'password' => 'x', 'role' => 'adviser', 'status' => 'Active']);
        $maria = User::create(['name' => 'Maria Santos', 'email' => 'maria@mmsc.edu.ph', 'password' => 'x', 'role' => 'adviser', 'status' => 'Active']);

        $section = $this->section(['adviser_id' => $grace->id]);

        $this->actingAs($registrar)
            ->patchJson("/registrar/sectioning/sections/{$section->id}", ['adviser_id' => $maria->id])
            ->assertOk();

        $entry = AuditLog::where('kind', 'sectioning')->latest('id')->first();

        $this->assertStringContainsString('Grace Tolentino → Maria Santos', $entry->action);
        $this->assertSame($maria->id, $section->fresh()->adviser_id);
    }

    public function test_a_finalized_section_cannot_be_edited_without_reopening(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $student = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => [$student->id],
        ])->assertOk();
        $this->actingAs($registrar)->postJson('/registrar/sectioning/finalize')->assertOk();

        $this->actingAs($registrar)
            ->patchJson("/registrar/sectioning/sections/{$section->id}", ['capacity' => 45])
            ->assertStatus(422)
            ->assertJsonValidationErrors('section');
    }

    /* ---------------- the shared class roster ---------------- */

    public function test_records_and_sectioning_read_the_same_roster(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $male = $this->student(['first_name' => 'Rafael', 'last_name' => 'Aguilar', 'gender' => 'Male']);
        $female = $this->student(['first_name' => 'Kyla', 'last_name' => 'Santos', 'gender' => 'Female']);

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => [$male->id, $female->id],
        ])->assertOk();

        $response = $this->actingAs($registrar)
            ->getJson("/registrar/sectioning/sections/{$section->id}/roster")
            ->assertOk();

        // DepEd order: males alphabetically, then females.
        $this->assertSame(1, $response->json('roster.male.0.no'));
        $this->assertSame('Aguilar, Rafael', $response->json('roster.male.0.name'));
        $this->assertSame(2, $response->json('roster.female.0.no'));
        $this->assertSame('draft', $response->json('roster.status'));
        $this->assertSame(2, $response->json('roster.counts.enrolled'));
        $this->assertSame(38, $response->json('roster.counts.capacity_left'));

        // The record drawer points at the very same section, so the two screens
        // cannot show different rosters for one class.
        $record = StudentRecordsPresenter::record($male->fresh());
        $this->assertSame($section->id, $record['header']['section_id']);
        $this->assertTrue($record['header']['section_draft']);
    }

    /* ---------------- SF1 ---------------- */

    public function test_the_sf1_export_fills_deped_s_own_workbook(): void
    {
        $section = $this->section();

        $student = $this->student([
            'first_name' => 'Rafael', 'middle_name' => 'Mendoza', 'last_name' => 'Aguilar',
            'gender' => 'Male', 'lrn' => '113375028840', 'date_of_birth' => '2013-08-02',
            'section_id' => $section->id, 'address_barangay' => 'Molino III',
            'guardian_name' => 'Marissa Aguilar', 'guardian_relation' => 'Mother',
        ]);

        $bytes = Sf1Exporter::render($section->fresh()->load('students'));

        $this->assertNotEmpty($bytes);

        $path = tempnam(sys_get_temp_dir(), 'sf1').'.xls';
        file_put_contents($path, $bytes);

        $sheet = IOFactory::load($path)->getActiveSheet();

        // The template's own header survived — this is DepEd's form, not ours.
        $this->assertSame('School Form 1 (SF 1) School Register', trim((string) $sheet->getCell('A1')->getValue()));

        $this->assertSame('2026-2027', trim((string) $sheet->getCell('P6')->getValue()));
        $this->assertSame('St. Agnes', trim((string) $sheet->getCell('X6')->getValue()));

        // Learner row, starting at the template's first data row.
        $this->assertSame('113375028840', (string) $sheet->getCell('B10')->getValue(), 'the LRN stays a string');
        $this->assertSame('Aguilar, Rafael, Mendoza', trim((string) $sheet->getCell('C10')->getValue()));
        $this->assertSame('M', trim((string) $sheet->getCell('G10')->getValue()));
        $this->assertSame('Molino III', trim((string) $sheet->getCell('P10')->getValue()));
        $this->assertSame('Mother', trim((string) $sheet->getCell('Y10')->getValue()));

        // Registered tally (Excel stores these as numerics, so compare loosely).
        $this->assertEquals(1, $sheet->getCell('T61')->getValue());
        $this->assertEquals(0, $sheet->getCell('T62')->getValue());
        $this->assertEquals(1, $sheet->getCell('T63')->getValue());

        @unlink($path);
        unset($student);
    }

    public function test_the_roster_and_the_sf1_number_learners_identically(): void
    {
        $section = $this->section();

        $this->student(['first_name' => 'Zoe', 'last_name' => 'Abad', 'gender' => 'Female', 'section_id' => $section->id]);
        $this->student(['first_name' => 'Ben', 'last_name' => 'Yap', 'gender' => 'Male', 'section_id' => $section->id]);
        $this->student(['first_name' => 'Ana', 'last_name' => 'Cruz', 'gender' => 'Male', 'section_id' => $section->id]);

        $roster = ClassRosterPresenter::payload($section->fresh()->load('students'));

        $onScreen = collect($roster['male'])->concat($roster['female'])->pluck('name')->all();

        $this->assertSame(['Cruz, Ana', 'Yap, Ben', 'Abad, Zoe'], $onScreen, 'males alphabetically, then females');
        $this->assertSame([1, 2, 3], collect($roster['male'])->concat($roster['female'])->pluck('no')->all());
    }

    /* ---------------- the Class Master List ---------------- */

    /** Load a rendered master list back as a worksheet. */
    private function masterListSheet(Section $section): Worksheet
    {
        $path = tempnam(sys_get_temp_dir(), 'ml').'.xlsx';
        file_put_contents($path, MasterListExporter::render($section->fresh()->load('students')));

        $sheet = IOFactory::load($path)->getActiveSheet();
        @unlink($path);

        return $sheet;
    }

    public function test_the_master_list_fills_the_schools_own_template(): void
    {
        $section = $this->section();

        $this->student(['first_name' => 'Ben', 'last_name' => 'Yap', 'gender' => 'Male', 'section_id' => $section->id]);
        $this->student(['first_name' => 'Zoe', 'last_name' => 'Abad', 'gender' => 'Female', 'section_id' => $section->id]);

        $sheet = $this->masterListSheet($section);

        // The school's letterhead survived — this is MMSC's form, not one drawn
        // to look like it.
        $this->assertStringContainsString(
            'MY MESSIAH SCHOOL OF CAVITE',
            (string) $sheet->getCell('D7')->getValue(),
        );
        $this->assertNotEmpty($sheet->getDrawingCollection(), 'the school logo is part of the form');

        $this->assertSame('CLASS MASTERLIST SY 2026 - 2027', trim((string) $sheet->getCell('D10')->getValue()));
        $this->assertStringContainsString('St. Agnes', (string) $sheet->getCell('D12')->getValue());

        // Boys down column B, girls down column F.
        $this->assertSame('1. YAP, BEN', trim((string) $sheet->getCell('B15')->getValue()));
        $this->assertSame('1. ABAD, ZOE', trim((string) $sheet->getCell('F15')->getValue()));
    }

    /**
     * SF1 numbers 1..n straight through both sexes; this form counts each
     * column on its own. Using one where the other belongs is how "number 7"
     * stops meaning the same thing on two documents from the same school.
     */
    public function test_each_column_restarts_its_own_numbering(): void
    {
        $section = $this->section();

        foreach (['Adams', 'Bravo'] as $surname) {
            $this->student(['first_name' => 'B', 'last_name' => $surname, 'gender' => 'Male', 'section_id' => $section->id]);
        }
        foreach (['Cruz', 'Dizon'] as $surname) {
            $this->student(['first_name' => 'G', 'last_name' => $surname, 'gender' => 'Female', 'section_id' => $section->id]);
        }

        $sheet = $this->masterListSheet($section);

        $this->assertSame('1. ADAMS, B', trim((string) $sheet->getCell('B15')->getValue()));
        $this->assertSame('2. BRAVO, B', trim((string) $sheet->getCell('B16')->getValue()));

        // Not 3 and 4 — the girls' column starts again at 1.
        $this->assertSame('1. CRUZ, G', trim((string) $sheet->getCell('F15')->getValue()));
        $this->assertSame('2. DIZON, G', trim((string) $sheet->getCell('F16')->getValue()));
    }

    public function test_the_tally_counts_each_sex_and_the_total(): void
    {
        $section = $this->section();

        foreach (range(1, 3) as $i) {
            $this->student(['first_name' => 'B'.$i, 'last_name' => 'Boy', 'gender' => 'Male', 'section_id' => $section->id]);
        }
        $this->student(['first_name' => 'G', 'last_name' => 'Girl', 'gender' => 'Female', 'section_id' => $section->id]);

        $sheet = $this->masterListSheet($section);

        $this->assertEquals(3, $sheet->getCell('C32')->getValue());
        $this->assertEquals(1, $sheet->getCell('C33')->getValue());
        $this->assertEquals(4, $sheet->getCell('C34')->getValue());
    }

    /** A line the class does not reach keeps the blank form's bare number. */
    public function test_unused_lines_keep_their_number_for_a_late_enrollee(): void
    {
        $section = $this->section();
        $this->student(['first_name' => 'Solo', 'last_name' => 'Only', 'gender' => 'Male', 'section_id' => $section->id]);

        $sheet = $this->masterListSheet($section);

        $this->assertSame('1. ONLY, SOLO', trim((string) $sheet->getCell('B15')->getValue()));
        $this->assertEquals(2, $sheet->getCell('B16')->getValue());
        $this->assertEquals(15, $sheet->getCell('B29')->getValue());
    }

    /**
     * Sixteen boys do not fit the blank form's fifteen lines. The form grows —
     * truncating would produce a document that looks complete and is missing a
     * child — and the tally and signature block move down with it.
     */
    public function test_a_class_larger_than_the_form_grows_it_rather_than_dropping_a_learner(): void
    {
        $section = $this->section();

        foreach (range(1, 18) as $i) {
            $this->student([
                'first_name' => 'Boy',
                'last_name' => 'Sur'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'gender' => 'Male',
                'section_id' => $section->id,
            ]);
        }

        $sheet = $this->masterListSheet($section);

        // The eighteenth learner is on the sheet, three rows past the blank.
        $this->assertSame('16. SUR16, BOY', trim((string) $sheet->getCell('B30')->getValue()));
        $this->assertSame('18. SUR18, BOY', trim((string) $sheet->getCell('B32')->getValue()));

        // ...and everything below moved with it rather than being written over.
        $this->assertSame('BOYS :', trim((string) $sheet->getCell('B35')->getValue()));
        $this->assertEquals(18, $sheet->getCell('C35')->getValue());
        $this->assertEquals(18, $sheet->getCell('C37')->getValue());
        $this->assertStringContainsString('Prepared by', (string) $sheet->getCell('B41')->getValue());
    }

    /** A signature line is left blank rather than carrying an invented name. */
    public function test_signatories_are_left_as_placeholders_until_the_school_sets_them(): void
    {
        config(['mmsc.school.registrar_name' => '', 'mmsc.school.principal_name' => '']);

        $section = $this->section();
        $this->student(['gender' => 'Male', 'section_id' => $section->id]);

        $sheet = $this->masterListSheet($section);

        $this->assertSame('REGISTRAR NAME', trim((string) $sheet->getCell('B39')->getValue()));
        $this->assertSame('PRINCIPAL NAME', trim((string) $sheet->getCell('F39')->getValue()));

        config(['mmsc.school.registrar_name' => 'Ma. Rosario Cruz']);

        $this->assertSame(
            'MA. ROSARIO CRUZ',
            trim((string) $this->masterListSheet($section)->getCell('B39')->getValue()),
        );
    }

    public function test_the_registrar_can_download_the_master_list(): void
    {
        $section = $this->section();
        $this->student(['gender' => 'Male', 'section_id' => $section->id]);

        $response = $this->actingAs($this->registrar())
            ->get("/registrar/sectioning/sections/{$section->id}/roster/master-list")
            ->assertOk();

        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('Content-Type'),
        );
        $this->assertStringContainsString('Class-Masterlist-', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_only_a_registrar_can_reach_the_record_endpoints(): void
    {
        $student = $this->student();

        $this->getJson("/registrar/records/students/{$student->id}")->assertStatus(401);

        $outsider = User::create([
            'name' => 'S', 'email' => 's@mmsc.edu.ph', 'password' => 'password',
            'role' => 'student', 'status' => 'Active',
        ]);

        $this->actingAs($outsider)
            ->patchJson("/registrar/records/students/{$student->id}/student-status", ['student_status' => Student::WITHDRAWN])
            ->assertStatus(403);
    }

    public function test_the_master_list_shows_every_axis_separately(): void
    {
        $section = $this->section();

        $this->student([
            'first_name' => 'Kyla', 'last_name' => 'Santos', 'gender' => 'Female',
            'section_id' => $section->id,
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
            'student_status' => Student::ACTIVE,
            'enrollment_type' => Student::TYPE_TRANSFEREE,
            'sf10_status' => Student::SF10_ON_FILE,
        ]);

        // The roster is fetched just after the page paints rather than seeded
        // into it, so this reads the endpoint the page itself calls.
        $payload = $this->actingAs($this->registrar())
            ->getJson('/registrar/sync/student-records')
            ->assertOk()
            ->json();

        $row = collect($payload['rows'])->firstWhere('name', 'Santos, Kyla');

        $this->assertSame('Temporarily Enrolled', $row['enrollment_status']);
        $this->assertSame('Active', $row['student_status']);
        $this->assertSame('Transferee', $row['enrollment_type']);
        $this->assertNull($row['eosy_status'], 'EOSY only appears once it has been recorded');
        $this->assertSame('SF10 Available', $row['sf10']);
        $this->assertTrue($row['section_draft']);
    }

    /**
     * The page seeds only what the Dashboard's first screen renders; every
     * other payload is a `blank()` skeleton the browser fills in.
     *
     * Pinned as a test because the failure mode is silent and specific: an
     * absent key is a runtime error in Alpine and takes the whole portal down
     * with it, while a *present* key holding real data is a payload that
     * crept back onto the page load and put its round trips back in front of
     * the Registrar. Both need catching here rather than by eye.
     */
    public function test_the_page_seeds_only_the_dashboard_and_leaves_the_rest_to_be_fetched(): void
    {
        $this->section();
        $this->student(['first_name' => 'Kyla', 'last_name' => 'Santos']);

        $page = $this->actingAs($this->registrar())->get('/registrar')->assertOk();

        // Deferred: seeded empty, and each has an endpoint that fills it.
        foreach ([
            'recordsRaw' => '/registrar/sync/student-records',
            'sectioningRaw' => '/registrar/sync/sectioning',
            'enrollmentRaw' => '/registrar/sync/enrollment-status',
            'clearanceRaw' => '/registrar/sync/clearance',
        ] as $key => $endpoint) {
            $this->assertSame([], $page->viewData($key)['rows'] ?? [], "{$key} must not be seeded into the page");
            $this->actingAs($this->registrar())->getJson($endpoint)->assertOk();
        }

        // Seeded: the admission queue is the Registrar's first useful view, so
        // it is the one thing worth waiting for.
        $this->assertIsArray($page->viewData('applicationsRaw'));
        $this->assertNotEmpty($page->viewData('statsRaw'));

        // The roster reaches the Dashboard's donuts through one combined call
        // rather than three, so this is the endpoint that must keep working.
        $this->actingAs($this->registrar())
            ->getJson('/registrar/sync/dashboard')
            ->assertOk()
            ->assertJsonStructure(['records' => ['rows'], 'corrections' => ['rows'], 'report_cards' => ['rows']]);
    }

    /**
     * The master list asks one question per learner that used to be one query
     * per learner, and against a remote database that was fourteen seconds.
     * The number here is deliberately generous — it is a guard against an N+1
     * creeping back, not a budget to tune.
     */
    public function test_the_master_list_does_not_query_per_learner(): void
    {
        $this->section();

        foreach (range(1, 12) as $i) {
            $this->student(['first_name' => 'L'.$i, 'last_name' => 'Cruz'.$i, 'lrn' => '1079221007'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        }

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });

        StudentRecordsPresenter::payload(config('mmsc.academic_year', '2026-2027'));

        $this->assertLessThanOrEqual(
            8,
            $queries,
            "The master list ran {$queries} queries for 12 learners — something is querying per learner again.",
        );
    }

    public function test_a_document_checklist_tracks_scan_and_hard_copy_apart(): void
    {
        $application = AdmissionApplication::create([
            'google_id' => 'g-doc', 'google_email' => 'p2@gmail.com', 'guardian_email' => 'p2@gmail.com',
            'first_name' => 'Ana', 'last_name' => 'Lim', 'grade_level' => 'jhs',
            'applicant_type' => 'new', 'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            'reference_code' => 'MMSC-2026-07002', 'submitted_at' => now(),
        ]);

        $application->documents()->create([
            'doc_key' => 'psa', 'status' => AdmissionDocument::VERIFIED_DIGITAL, 'path' => 'x/psa.pdf',
        ]);
        $application->documents()->create([
            'doc_key' => 'photo', 'status' => AdmissionDocument::VERIFIED_ORIGINAL, 'path' => 'x/photo.jpg',
        ]);

        AdmissionEnroller::enroll($application->fresh('documents'), Student::OFFICIALLY_ENROLLED);

        $student = Student::where('admission_application_id', $application->id)->sole();
        $documents = collect(StudentRecordsPresenter::record($student)['documents']);

        $psa = $documents->firstWhere('key', 'psa');
        $photo = $documents->firstWhere('key', 'photo');
        $sf9 = $documents->firstWhere('key', 'sf9');

        // A verified scan is not a document in the drawer.
        $this->assertSame('Verified', $psa['scan']['label']);
        $this->assertSame('Pending', $psa['hard_copy']['label']);

        $this->assertSame('Verified', $photo['scan']['label']);
        $this->assertSame('Received', $photo['hard_copy']['label']);

        $this->assertSame('Missing', $sf9['scan']['label'], 'a requirement never uploaded still appears');
    }
}
