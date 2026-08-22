<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\EnrollmentCandidate;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;
use App\Support\FamilyPortalPresenter;
use App\Support\ReenrollmentPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Re-enrollment: the family's confirmation, and the Registrar's finalization.
 *
 * The boundary under test throughout: **academic promotion, family intent and
 * administrative clearance are three separate things**, resolved in that order,
 * and none of them may silently stand in for another. An unpaid balance must
 * never read as "not promoted", and confirming intent must never be blocked by
 * one.
 */
class ReenrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(): User
    {
        return User::firstOrCreate(
            ['email' => 'registrar@mmsc.edu.ph'],
            ['name' => 'Ma. Rosario Cruz', 'password' => 'password', 'role' => 'registrar', 'status' => 'Active'],
        );
    }

    private function learner(array $attributes = []): Student
    {
        static $n = 0;
        $n++;

        $parent = User::create([
            'name' => 'Guardian '.$n, 'email' => 'guardian'.$n.'@gmail.com',
            'password' => 'password', 'role' => 'parent', 'status' => 'Active',
        ]);

        return Student::create(array_merge([
            'student_no' => '2026-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'first_name' => 'Juan'.$n,
            'last_name' => 'Cruz',
            'gender' => 'Male',
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 8',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
            'parent_user_id' => $parent->id,
        ], $attributes));
    }

    private function candidate(Student $student, array $attributes = []): EnrollmentCandidate
    {
        return EnrollmentCandidate::create(array_merge([
            'student_id' => $student->id,
            'from_academic_year' => '2026-2027',
            'to_academic_year' => '2027-2028',
            'from_grade_level' => $student->grade_level,
            'to_grade_level' => 'Grade 9',
            'outcome' => Student::EOSY_PROMOTED,
            'status' => EnrollmentCandidate::CANDIDATE,
        ], $attributes));
    }

    private function guardian(Student $student): User
    {
        return User::find($student->parent_user_id);
    }

    private function hold(Student $student, string $department, string $reason): void
    {
        StudentClearance::create([
            'student_id' => $student->id,
            'academic_year' => $student->academic_year,
            'department' => $department,
            'status' => StudentClearance::UNCLEARED,
            'reason' => $reason,
        ]);
    }

    /* ==================================================================
     | What the family sees
     |================================================================== */

    public function test_re_enrollment_is_absent_until_the_rollover_reaches_the_learner(): void
    {
        $student = $this->learner();

        $this->assertNull(ReenrollmentPresenter::for($student));
        $this->assertNull(FamilyPortalPresenter::payload($student, 'parent')['reenrollment']);
    }

    public function test_the_family_sees_their_next_grade_and_the_academic_outcome(): void
    {
        $student = $this->learner();
        $this->candidate($student);

        $view = ReenrollmentPresenter::for($student);

        $this->assertSame('2027-2028', $view['to_academic_year']);
        $this->assertSame('Grade 9', $view['to_grade_level']);
        $this->assertSame('Promoted', $view['outcome']);
        $this->assertTrue($view['can_confirm']);
        $this->assertSame('confirm', $view['next_step']['key']);
    }

    /**
     * The confidentiality boundary. A family does not need a case reference to
     * understand that Guidance has not signed yet.
     */
    public function test_guidance_carries_no_reason_to_the_family(): void
    {
        $student = $this->learner();
        $this->candidate($student);
        $this->hold($student, 'guidance', 'Case GC-26-0118 — unresolved intervention');

        $student->load('clearances');
        $offices = collect(ReenrollmentPresenter::for($student)['clearance']['offices']);

        $guidance = $offices->firstWhere('key', 'guidance');

        $this->assertSame('Action needed', $guidance['status_label']);
        $this->assertNull($guidance['detail'], 'no guidance context reaches the family');

        $encoded = json_encode(ReenrollmentPresenter::for($student));
        $this->assertStringNotContainsString('GC-26-0118', $encoded);
        $this->assertStringNotContainsString('intervention', $encoded);
    }

    /** Money the family owes is theirs to know about. */
    public function test_the_money_offices_describe_their_hold_in_family_safe_words(): void
    {
        $student = $this->learner();
        $this->candidate($student);
        $this->hold($student, 'accounting', 'Outstanding school fees: PHP 2,400');

        $student->load('clearances');
        $offices = collect(ReenrollmentPresenter::for($student)['clearance']['offices']);

        $this->assertSame(
            'Outstanding school account balance',
            $offices->firstWhere('key', 'accounting')['detail'],
        );
    }

    /* ==================================================================
     | Confirming intent
     |================================================================== */

    public function test_a_guardian_can_confirm_their_child_is_returning(): void
    {
        $student = $this->learner();
        $candidate = $this->candidate($student);

        $this->actingAs($this->guardian($student))
            ->postJson('/my/reenrollment/confirm', ['student_id' => $student->id])
            ->assertOk();

        $candidate->refresh();

        $this->assertSame(EnrollmentCandidate::INTENT_CONFIRMED, $candidate->status);
        $this->assertNotNull($candidate->intent_confirmed_at);
    }

    /**
     * The rule this whole flow turns on: telling the school you are coming back
     * is most useful *before* the account is settled.
     */
    public function test_an_outstanding_balance_does_not_block_confirming_intent(): void
    {
        $student = $this->learner();
        $candidate = $this->candidate($student);
        $this->hold($student, 'accounting', 'Outstanding school fees: PHP 2,400');

        $this->actingAs($this->guardian($student))
            ->postJson('/my/reenrollment/confirm', ['student_id' => $student->id])
            ->assertOk();

        $this->assertSame(EnrollmentCandidate::INTENT_CONFIRMED, $candidate->fresh()->status);
    }

    public function test_a_grade_10_completer_must_choose_a_strand_to_confirm(): void
    {
        $student = $this->learner(['grade_level' => 'Grade 10']);
        $candidate = $this->candidate($student, [
            'from_grade_level' => 'Grade 10',
            'to_grade_level' => 'Grade 11',
            'outcome' => Student::EOSY_COMPLETER,
            'needs_strand_choice' => true,
        ]);

        $guardian = $this->guardian($student);

        $this->actingAs($guardian)
            ->postJson('/my/reenrollment/confirm', ['student_id' => $student->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('strand');

        $this->actingAs($guardian)
            ->postJson('/my/reenrollment/confirm', ['student_id' => $student->id, 'strand' => 'STEM'])
            ->assertOk();

        $candidate->refresh();

        $this->assertSame('STEM', $candidate->strand);
        $this->assertSame(EnrollmentCandidate::INTENT_CONFIRMED, $candidate->status);
    }

    public function test_declining_needs_a_reason_and_is_recorded(): void
    {
        $student = $this->learner();
        $candidate = $this->candidate($student);
        $guardian = $this->guardian($student);

        $this->actingAs($guardian)
            ->postJson('/my/reenrollment/decline', ['student_id' => $student->id])
            ->assertStatus(422);

        $this->actingAs($guardian)
            ->postJson('/my/reenrollment/decline', [
                'student_id' => $student->id,
                'reason' => 'Moving to another city in June',
            ])
            ->assertOk();

        $this->assertSame(EnrollmentCandidate::DECLINED, $candidate->fresh()->status);
        $this->assertStringContainsString('Moving', $candidate->fresh()->decline_reason);
    }

    public function test_a_guardian_cannot_answer_for_another_familys_child(): void
    {
        $mine = $this->learner();
        $theirs = $this->learner();
        $this->candidate($theirs);

        $this->actingAs($this->guardian($mine))
            ->postJson('/my/reenrollment/confirm', ['student_id' => $theirs->id])
            ->assertNotFound();
    }

    public function test_an_answered_candidacy_cannot_be_answered_twice(): void
    {
        $student = $this->learner();
        $this->candidate($student, ['status' => EnrollmentCandidate::INTENT_CONFIRMED]);

        $this->actingAs($this->guardian($student))
            ->postJson('/my/reenrollment/confirm', ['student_id' => $student->id])
            ->assertStatus(422);
    }

    /* ==================================================================
     | The Registrar finalizing — the one place clearance is a gate
     |================================================================== */

    public function test_finalizing_is_refused_until_the_family_confirms(): void
    {
        $student = $this->learner();
        $candidate = $this->candidate($student);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/year-end/candidates/{$candidate->id}/finalize")
            ->assertStatus(422);

        $this->assertSame('2026-2027', $student->fresh()->academic_year);
    }

    public function test_finalizing_is_refused_while_an_office_holds_the_learner(): void
    {
        $student = $this->learner();
        $candidate = $this->candidate($student, ['status' => EnrollmentCandidate::INTENT_CONFIRMED]);
        $this->hold($student, 'library', 'Unreturned book');

        $this->actingAs($this->registrar())
            ->postJson("/registrar/year-end/candidates/{$candidate->id}/finalize")
            ->assertStatus(422)
            ->assertJsonValidationErrors('clearance');
    }

    public function test_a_cleared_and_confirmed_learner_is_enrolled_into_next_year(): void
    {
        $student = $this->learner();
        $candidate = $this->candidate($student, [
            'status' => EnrollmentCandidate::INTENT_CONFIRMED,
            'intent_confirmed_at' => now(),
        ]);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/year-end/candidates/{$candidate->id}/finalize")
            ->assertOk();

        $student->refresh();

        $this->assertSame('2027-2028', $student->academic_year);
        $this->assertSame('Grade 9', $student->grade_level);
        $this->assertSame(Student::OFFICIALLY_ENROLLED, $student->enrollment_status);
        $this->assertSame(EnrollmentCandidate::ENROLLED, $candidate->fresh()->status);

        // Last year's result does not follow them into the new year, or the
        // next rollover would read a result nobody recorded.
        $this->assertNull($student->eosy_status);
    }

    /** The authorised exception, and only acceptable because of what it records. */
    public function test_finalizing_over_a_hold_demands_a_reason_and_is_audited(): void
    {
        $student = $this->learner();
        $candidate = $this->candidate($student, ['status' => EnrollmentCandidate::INTENT_CONFIRMED]);
        $this->hold($student, 'accounting', 'Outstanding school fees: PHP 2,400');

        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson("/registrar/year-end/candidates/{$candidate->id}/finalize", ['override' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors('override_reason');

        $this->actingAs($registrar)
            ->postJson("/registrar/year-end/candidates/{$candidate->id}/finalize", [
                'override' => true,
                'override_reason' => 'Approved payment arrangement signed by the School Head',
            ])
            ->assertOk();

        $this->assertSame(EnrollmentCandidate::ENROLLED, $candidate->fresh()->status);

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'like', '%OVER outstanding clearance%')
                ->where('severity', 'warning')
                ->exists(),
        );
    }

    public function test_a_section_from_the_wrong_year_or_grade_is_refused(): void
    {
        $student = $this->learner();
        $candidate = $this->candidate($student, ['status' => EnrollmentCandidate::INTENT_CONFIRMED]);

        $thisYear = Section::create([
            'academic_year' => '2026-2027', 'grade_level' => 'Grade 9',
            'name' => 'Old Year', 'capacity' => 30, 'is_finalized' => true,
        ]);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/year-end/candidates/{$candidate->id}/finalize", [
                'section_id' => $thisYear->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('section_id');
    }

    public function test_a_declined_candidacy_cannot_be_finalized(): void
    {
        $student = $this->learner();
        $candidate = $this->candidate($student, [
            'status' => EnrollmentCandidate::DECLINED,
            'decline_reason' => 'Moving away',
        ]);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/year-end/candidates/{$candidate->id}/finalize")
            ->assertStatus(422);
    }

    public function test_only_a_registrar_can_run_the_year_end_endpoints(): void
    {
        $student = $this->learner();
        $candidate = $this->candidate($student);

        $this->actingAs($this->guardian($student))
            ->postJson('/registrar/year-end/rollover')
            ->assertForbidden();

        $this->actingAs($this->guardian($student))
            ->postJson("/registrar/year-end/candidates/{$candidate->id}/finalize")
            ->assertForbidden();
    }

    /** Promotion is academic; enrollment is administrative. The routes reflect it. */
    public function test_no_family_route_can_reach_the_finalization(): void
    {
        $offenders = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($r) => (string) $r->getName())
            ->filter(fn (string $n) => str_starts_with($n, 'my.'))
            ->filter(fn (string $n) => str_contains($n, 'finalize') || str_contains($n, 'enrol'))
            ->values();

        $this->assertSame([], $offenders->all());
    }
}
