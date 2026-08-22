<?php

namespace Tests\Feature;

use App\Models\EnrollmentCandidate;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Support\PromotionRollover;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The year-end rollover.
 *
 * The boundary these tests exist to hold: **a promotion is an academic fact and
 * a candidacy is not an enrollment.** Nothing here may read a balance, and
 * nothing here may put a learner on next year's register on the strength of a
 * grade alone.
 */
class PromotionRolloverTest extends TestCase
{
    use RefreshDatabase;

    private function learner(array $attributes = []): Student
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
        ], $attributes));
    }

    private function rollover(bool $commit = true): array
    {
        return PromotionRollover::run(Student::all(), '2026-2027', null, $commit);
    }

    /* ------------------------------------------------------------------ */

    public function test_the_next_school_year_is_derived_not_configured(): void
    {
        $this->assertSame('2027-2028', PromotionRollover::nextAcademicYear('2026-2027'));
        $this->assertSame('2030-2031', PromotionRollover::nextAcademicYear('2029-2030'));
    }

    public function test_a_promoted_learner_becomes_a_candidate_at_the_next_grade(): void
    {
        $s = $this->learner(['eosy_status' => Student::EOSY_PROMOTED]);

        $this->rollover();

        $c = EnrollmentCandidate::sole();

        $this->assertSame($s->id, $c->student_id);
        $this->assertSame('Grade 8', $c->from_grade_level);
        $this->assertSame('Grade 9', $c->to_grade_level);
        $this->assertSame('2027-2028', $c->to_academic_year);
        $this->assertSame(EnrollmentCandidate::CANDIDATE, $c->status);
    }

    /** A repeat year is an enrollment like any other — they still come back. */
    public function test_a_retained_learner_is_a_candidate_at_the_same_grade(): void
    {
        $this->learner(['eosy_status' => Student::EOSY_RETAINED]);

        $this->rollover();

        $this->assertSame('Grade 8', EnrollmentCandidate::sole()->to_grade_level);
    }

    /**
     * Grade 10 does not roll into "Grade 11 — same section". Senior High
     * streams by strand and only the family can say which.
     */
    public function test_a_grade_10_completer_needs_a_strand_the_family_has_not_chosen(): void
    {
        $this->learner(['grade_level' => 'Grade 10', 'eosy_status' => Student::EOSY_COMPLETER]);

        $this->rollover();

        $c = EnrollmentCandidate::sole();

        $this->assertSame('Grade 11', $c->to_grade_level);
        $this->assertTrue($c->needs_strand_choice);
        $this->assertNull($c->strand);

        // And it cannot be finalized while that gap stands.
        $this->assertFalse($c->isReady());
        $this->assertContains('Senior High track and strand not yet chosen', $c->blockers());
    }

    public function test_a_senior_high_learner_carries_their_strand_forward(): void
    {
        $this->learner([
            'grade_level' => 'Grade 11', 'strand' => 'STEM', 'track' => 'Academic',
            'eosy_status' => Student::EOSY_PROMOTED,
        ]);

        $this->rollover();

        $c = EnrollmentCandidate::sole();

        $this->assertSame('Grade 12', $c->to_grade_level);
        $this->assertFalse($c->needs_strand_choice);
        $this->assertSame('STEM', $c->strand);
    }

    public function test_a_grade_12_completer_graduates_rather_than_becoming_a_candidate(): void
    {
        $this->learner(['grade_level' => 'Grade 12', 'eosy_status' => Student::EOSY_COMPLETER]);

        $result = $this->rollover();

        $this->assertSame(0, EnrollmentCandidate::count());
        $this->assertSame('graduated', $result['skipped'][0]['skip']);
    }

    /**
     * Their next grade is genuinely unknown until remediation resolves.
     * Inventing one would be guessing at a child's placement.
     */
    public function test_a_conditionally_promoted_learner_is_held_for_remediation(): void
    {
        $this->learner(['eosy_status' => Student::EOSY_CONDITIONALLY_PROMOTED]);

        $result = $this->rollover();

        $this->assertSame(0, EnrollmentCandidate::count());
        $this->assertSame('awaiting_remedial', $result['skipped'][0]['skip']);
        $this->assertStringContainsString('remediation', $result['skipped'][0]['reason']);
    }

    public function test_a_learner_with_no_result_yet_is_reported_not_guessed_at(): void
    {
        $this->learner(['eosy_status' => null]);

        $result = $this->rollover();

        $this->assertSame(0, EnrollmentCandidate::count());
        $this->assertSame('no_result', $result['skipped'][0]['skip']);
    }

    public function test_a_learner_who_already_left_produces_nothing(): void
    {
        $this->learner([
            'eosy_status' => Student::EOSY_PROMOTED,
            'student_status' => Student::TRANSFERRED_OUT,
        ]);

        $result = $this->rollover();

        $this->assertSame(0, EnrollmentCandidate::count());
        $this->assertSame('left', $result['skipped'][0]['skip']);
    }

    /** A rerun after fixing three results must not duplicate the thirty-seven. */
    public function test_the_rollover_is_idempotent(): void
    {
        $this->learner(['eosy_status' => Student::EOSY_PROMOTED]);

        $this->rollover();
        $second = $this->rollover();

        $this->assertSame(1, EnrollmentCandidate::count());
        $this->assertSame('already_has_candidate', $second['skipped'][0]['skip']);
    }

    /** The preview writes nothing and reports what a commit would do. */
    public function test_a_preview_writes_nothing_but_reports_the_same_verdict(): void
    {
        $this->learner(['eosy_status' => Student::EOSY_PROMOTED]);

        $preview = $this->rollover(commit: false);

        $this->assertSame(0, EnrollmentCandidate::count());
        $this->assertSame(1, $preview['created_count']);
        $this->assertFalse($preview['committed']);
        $this->assertSame('Grade 9', $preview['created'][0]['to']);
    }

    /**
     * The rule the whole pipeline turns on: promotion is decided from academic
     * results alone. An unpaid balance is an administrative matter and must
     * never become an academic judgement about a child.
     */
    public function test_an_outstanding_balance_does_not_affect_promotion(): void
    {
        $s = $this->learner(['eosy_status' => Student::EOSY_PROMOTED]);

        StudentClearance::create([
            'student_id' => $s->id,
            'academic_year' => '2026-2027',
            'department' => 'accounting',
            'status' => StudentClearance::UNCLEARED,
            'reason' => 'Outstanding school fees: ₱2,400',
        ]);

        $this->rollover();

        $c = EnrollmentCandidate::sole();

        $this->assertSame('Grade 9', $c->to_grade_level);
        // The candidacy is well-formed; only the family's confirmation is
        // outstanding. Clearance is read later, at finalization, and never here.
        $this->assertSame(
            ['Family has not confirmed their intent to return'],
            $c->blockers(),
        );
    }

    /** A candidacy is not an enrollment: nothing touches next year's register. */
    public function test_the_rollover_creates_no_student_record_for_next_year(): void
    {
        $s = $this->learner(['eosy_status' => Student::EOSY_PROMOTED]);

        $this->rollover();

        $this->assertSame(1, Student::count(), 'no second students row was created');
        $this->assertSame('2026-2027', $s->fresh()->academic_year, 'the learner stays in the year that just ended');
        $this->assertSame('Grade 8', $s->fresh()->grade_level);
    }
}
