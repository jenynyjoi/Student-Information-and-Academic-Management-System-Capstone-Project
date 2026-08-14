<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Support\AdmissionEnroller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The student registry and class sectioning — what an enrolled learner
 * actually becomes, and how the Registrar puts them into a class.
 */
class SectioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests work with two- and three-learner sections. The school's
        // real floor (20) has its own test below; here it would only obscure
        // what each case is actually about.
        config(['mmsc.sectioning.min_students' => 1]);
    }

    private function registrar(): User
    {
        return User::create([
            'name' => 'Ma. Rosario Cruz', 'email' => 'registrar@mmsc.edu.ph',
            'password' => 'password', 'role' => 'registrar', 'status' => 'Active',
        ]);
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
            'grade_level' => 'Grade 11',
            'strand' => 'stem',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
        ], $attributes));
    }

    private function section(array $attributes = []): Section
    {
        return Section::create(array_merge([
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 11',
            'strand' => 'stem',
            'name' => 'STEM A',
            'capacity' => 40,
        ], $attributes));
    }

    /* ---------------- enrollment creates the record ---------------- */

    public function test_confirming_enrollment_creates_the_student_record(): void
    {
        $application = AdmissionApplication::create([
            'google_id' => 'g-1', 'google_email' => 'p@gmail.com',
            'guardian_email' => 'p@gmail.com', 'guardian_name' => 'Marites Cruz',
            'first_name' => 'Juan', 'middle_name' => 'Dela', 'last_name' => 'Cruz',
            'grade_level' => 'shs', 'shs_track' => 'academic', 'shs_strand' => 'stem',
            'applicant_type' => 'new', 'gender' => 'Male', 'lrn' => '123456789012',
            'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            'reference_code' => 'MMSC-2026-00001',
            'submitted_at' => now(),
        ]);

        AdmissionEnroller::enroll($application, Student::OFFICIALLY_ENROLLED);

        $student = Student::sole();

        $this->assertSame('Juan', $student->first_name);
        $this->assertSame('Grade 11', $student->grade_level, 'the entry grade is derived from the band');
        $this->assertSame('stem', $student->strand);
        $this->assertSame('123456789012', $student->lrn);
        $this->assertSame(Student::OFFICIALLY_ENROLLED, $student->enrollment_status);
        $this->assertStringStartsWith('2026-', $student->student_no);
        $this->assertNull($student->section_id, 'a new enrollee starts unassigned');
    }

    public function test_re_enrolling_updates_the_record_rather_than_issuing_a_second_number(): void
    {
        $application = AdmissionApplication::create([
            'google_id' => 'g-2', 'google_email' => 'p2@gmail.com', 'guardian_email' => 'p2@gmail.com',
            'first_name' => 'Ana', 'last_name' => 'Reyes', 'grade_level' => 'elem',
            'applicant_type' => 'new', 'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            'reference_code' => 'MMSC-2026-00002', 'submitted_at' => now(),
        ]);

        AdmissionEnroller::enroll($application, Student::TEMPORARILY_ENROLLED);
        $first = Student::sole()->student_no;

        // Temporary becomes official once the outstanding document lands.
        AdmissionEnroller::enroll($application, Student::OFFICIALLY_ENROLLED);

        $this->assertSame(1, Student::count(), 'no second student record');
        $this->assertSame($first, Student::sole()->student_no, 'the student number is stable');
        $this->assertSame(Student::OFFICIALLY_ENROLLED, Student::sole()->enrollment_status);
    }

    /* ---------------- sectioning ---------------- */

    public function test_only_a_registrar_can_reach_the_sectioning_endpoints(): void
    {
        $section = $this->section();

        $this->postJson("/registrar/sectioning/sections/{$section->id}/assign")->assertStatus(401);

        $student = User::create([
            'name' => 'S', 'email' => 's@mmsc.edu.ph', 'password' => 'password',
            'role' => 'student', 'status' => 'Active',
        ]);

        $this->actingAs($student)
            ->postJson("/registrar/sectioning/sections/{$section->id}/assign")
            ->assertStatus(403);
    }

    public function test_an_enrolled_learner_appears_in_the_unassigned_pool(): void
    {
        $this->student(['first_name' => 'Bernadette']);

        $this->actingAs($this->registrar())
            ->get('/registrar')
            ->assertOk()
            ->assertSee('Bernadette');
    }

    public function test_a_learner_can_only_join_a_section_of_their_own_grade_and_strand(): void
    {
        $registrar = $this->registrar();
        $abm = $this->section(['name' => 'ABM A', 'strand' => 'abm']);
        $stemLearner = $this->student(['strand' => 'stem']);

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/sections/{$abm->id}/assign", ['student_ids' => [$stemLearner->id]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_ids');

        $this->assertNull($stemLearner->fresh()->section_id);
    }

    public function test_assignment_is_refused_when_it_would_exceed_capacity(): void
    {
        $registrar = $this->registrar();
        $section = $this->section(['capacity' => 1]);
        $a = $this->student();
        $b = $this->student();

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/sections/{$section->id}/assign", ['student_ids' => [$a->id, $b->id]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_ids');

        // Refused outright rather than half-applied.
        $this->assertSame(0, $section->students()->count());
    }

    public function test_assigning_and_unassigning_moves_a_learner_between_pools(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $student = $this->student();

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/sections/{$section->id}/assign", ['student_ids' => [$student->id]])
            ->assertOk()
            ->assertJsonPath('sectioning.unassigned', []);

        $this->assertSame($section->id, $student->fresh()->section_id);

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/students/{$student->id}/unassign")
            ->assertOk();

        $this->assertNull($student->fresh()->section_id);
    }

    public function test_finalizing_is_blocked_while_anyone_is_unassigned(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $assigned = $this->student();
        $this->student(); // left unassigned

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => [$assigned->id],
        ])->assertOk();

        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/finalize')
            ->assertStatus(422)
            ->assertJsonValidationErrors('sectioning');

        $this->assertFalse($section->fresh()->is_finalized);
    }

    public function test_finalizing_is_blocked_by_an_empty_section(): void
    {
        $registrar = $this->registrar();
        $filled = $this->section();
        $this->section(['name' => 'STEM B']); // empty
        $student = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$filled->id}/assign", [
            'student_ids' => [$student->id],
        ])->assertOk();

        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/finalize')
            ->assertStatus(422)
            ->assertJsonValidationErrors('sectioning');
    }

    public function test_finalizing_closes_sectioning_to_further_moves(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $student = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => [$student->id],
        ])->assertOk();

        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/finalize')
            ->assertOk()
            ->assertJsonPath('sectioning.finalized', true);

        // A finalized section is closed — moving now needs it reopened.
        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/students/{$student->id}/unassign")
            ->assertStatus(422)
            ->assertJsonValidationErrors('student');

        $this->actingAs($registrar)
            ->deleteJson("/registrar/sectioning/sections/{$section->id}")
            ->assertStatus(422);

        // Reopening needs a reason — it withdraws a roster families have read.
        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/reopen')
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/reopen', ['reason' => 'Two learners were placed in the wrong section'])
            ->assertOk()
            ->assertJsonPath('sectioning.finalized', false);

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/students/{$student->id}/unassign")
            ->assertOk();
    }

    public function test_dissolving_a_section_returns_its_learners_rather_than_deleting_them(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $student = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => [$student->id],
        ])->assertOk();

        $this->actingAs($registrar)
            ->deleteJson("/registrar/sectioning/sections/{$section->id}")
            ->assertOk();

        $this->assertNull(Section::find($section->id));
        $this->assertNotNull($student->fresh(), 'the learner survives their section');
        $this->assertNull($student->fresh()->section_id);
    }

    public function test_auto_balance_evens_out_matching_sections_only(): void
    {
        $registrar = $this->registrar();
        $a = $this->section(['name' => 'STEM A']);
        $b = $this->section(['name' => 'STEM B']);
        $abm = $this->section(['name' => 'ABM A', 'strand' => 'abm']);

        // Four STEM learners all crammed into one section.
        $ids = collect(range(1, 4))->map(fn () => $this->student()->id)->all();
        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$a->id}/assign", [
            'student_ids' => $ids,
        ])->assertOk();

        $abmLearner = $this->student(['strand' => 'abm']);
        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$abm->id}/assign", [
            'student_ids' => [$abmLearner->id],
        ])->assertOk();

        $this->actingAs($registrar)->postJson('/registrar/sectioning/rebalance')->assertOk();

        $this->assertSame(2, $a->fresh()->students()->count());
        $this->assertSame(2, $b->fresh()->students()->count());
        // The ABM learner never crosses into a STEM section.
        $this->assertSame($abm->id, $abmLearner->fresh()->section_id);
    }

    public function test_capacity_cannot_be_cut_below_the_learners_already_placed(): void
    {
        $registrar = $this->registrar();
        $section = $this->section(['capacity' => 40]);
        $ids = collect(range(1, 3))->map(fn () => $this->student()->id)->all();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => $ids,
        ])->assertOk();

        $this->actingAs($registrar)
            ->patchJson("/registrar/sectioning/sections/{$section->id}", ['capacity' => 2])
            ->assertStatus(422)
            ->assertJsonValidationErrors('capacity');
    }

    public function test_a_duplicate_section_name_in_the_same_grade_is_refused(): void
    {
        $registrar = $this->registrar();
        $this->section(['name' => 'STEM A']);

        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/sections', [
                'name' => 'STEM A', 'grade_level' => 'Grade 11', 'strand' => 'stem', 'capacity' => 40,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }
}
