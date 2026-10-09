<?php

namespace Tests\Feature;

use App\Http\Controllers\Registrar\RegistrarPortalController;
use App\Mail\AdmissionNotice;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\EnrollmentCandidate;
use App\Models\ReactivationRequest;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\StudentAssessment;
use App\Models\StudentAssessmentItem;
use App\Models\StudentWithdrawal;
use App\Models\User;
use App\Support\AdmissionAssessor;
use App\Support\ReactivationEligibility;
use App\Support\SectioningPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReactivationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'registrar'): User
    {
        return User::create(['name' => 'Test '.$role, 'email' => $role.'@mmsc.test', 'password' => 'password', 'role' => $role, 'status' => 'active']);
    }

    private function learner(array $overrides = []): Student
    {
        $user = User::create(['name' => 'Old Account', 'email' => 'old.account+'.($overrides['lrn'] ?? '123456789012').'@mmsc.test', 'password' => 'old-password', 'role' => 'student', 'status' => 'active']);

        return Student::create(array_merge(['student_no' => '2022-00001', 'lrn' => '123456789012', 'first_name' => 'Ana', 'last_name' => 'Santos', 'date_of_birth' => '2009-01-02', 'academic_year' => '2023-2024', 'grade_level' => 'Grade 10', 'enrollment_status' => Student::OFFICIALLY_ENROLLED, 'student_status' => Student::DROPPED, 'enrollment_type' => Student::TYPE_CONTINUING, 'user_id' => $user->id, 'guardian_name' => 'Parent Santos', 'guardian_email' => 'parent@mmsc.test', 'guardian_mobile' => '09171234567'], $overrides));
    }

    private function requestFor(Student $s, array $attrs = []): ReactivationRequest
    {
        return ReactivationRequest::create(array_merge(['student_id' => $s->id, 'reference_code' => 'BA-2026-00001', 'requested_by' => 'Parent', 'contact_email' => 'new.contact@mmsc.test', 'contact_mobile' => '09170000000', 'status' => ReactivationRequest::PENDING, 'expires_at' => now()->addDays(20)], $attrs));
    }

    public function test_registrar_role_gates_dashboard_search_and_decisions(): void
    {
        $this->actingAs($this->user('student'))->getJson('/registrar/reactivations')->assertForbidden();
        $this->actingAs($this->user('parent'))->getJson('/registrar/reactivations/search?q=Ana')->assertForbidden();
        $s = $this->learner();
        $r = $this->requestFor($s);
        $this->actingAs($this->user('accounting'))->postJson('/registrar/reactivations/'.$r->id.'/decline', ['reason' => 'Long enough reason'])->assertForbidden();
    }

    public function test_public_lookup_has_identical_match_and_nonmatch_responses_and_is_throttled(): void
    {
        Mail::fake();
        $this->learner();
        $payload = ['lrn' => '123456789012', 'birthdate' => '2009-01-02', 'requested_by' => 'Parent Santos', 'email' => 'p@mmsc.test', 'mobile' => '09171234567'];
        $match = $this->postJson('/returning-student/lookup', $payload);
        $noMatch = $this->postJson('/returning-student/lookup', array_merge($payload, ['lrn' => '999999999999']));
        $match->assertOk()->assertExactJson($noMatch->json());
        $match->assertJsonMissing(['name' => 'Ana Santos', 'lrn' => '123456789012', 'grade' => 'Grade 10']);
        $this->assertDatabaseHas('reactivation_requests', ['contact_email' => 'p@mmsc.test']);
        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/returning-student/lookup', array_merge($payload, ['lrn' => '999999999999']))->assertOk();
        }
        $this->postJson('/returning-student/lookup', array_merge($payload, ['lrn' => '999999999999']))->assertStatus(429);
    }

    public function test_registrar_dashboard_search_opens_a_reactivation_request_for_an_eligible_former_learner(): void
    {
        $student = $this->learner();
        $registrar = $this->user();

        $this->actingAs($registrar)
            ->getJson('/registrar/reactivations/search?q=Ana')
            ->assertOk()
            ->assertJsonPath('rows.0.id', $student->id)
            ->assertJsonPath('rows.0.name', 'SANTOS, ANA');

        $response = $this->postJson('/registrar/records/students/'.$student->id.'/reactivate');

        $response->assertOk()->assertJsonPath('request.status', ReactivationRequest::PENDING);
        $this->assertDatabaseHas('reactivation_requests', [
            'student_id' => $student->id,
            'status' => ReactivationRequest::PENDING,
        ]);
    }

    public function test_transferred_out_open_candidate_open_withdrawal_and_completer_are_ineligible(): void
    {
        $transferred = $this->learner(['student_no' => '2022-00002', 'lrn' => '123456789013', 'student_status' => Student::TRANSFERRED_OUT]);
        $this->assertFalse(ReactivationEligibility::eligible($transferred));
        $candidate = $this->learner(['student_no' => '2022-00003', 'lrn' => '123456789014']);
        EnrollmentCandidate::create(['student_id' => $candidate->id, 'from_academic_year' => '2023-2024', 'to_academic_year' => '2026-2027', 'from_grade_level' => 'Grade 10', 'to_grade_level' => 'Grade 11', 'outcome' => Student::EOSY_PROMOTED, 'status' => EnrollmentCandidate::CANDIDATE]);
        $this->assertFalse(ReactivationEligibility::eligible($candidate));
        $payload = ['birthdate' => '2009-01-02', 'requested_by' => 'Family', 'email' => 'family@mmsc.test', 'mobile' => '09171234567'];
        $public = $this->postJson('/returning-student/lookup', $payload + ['lrn' => $candidate->lrn]);
        $noMatch = $this->postJson('/returning-student/lookup', $payload + ['lrn' => '999999999999']);
        $public->assertExactJson($noMatch->json());
        $this->assertDatabaseMissing('reactivation_requests', ['student_id' => $candidate->id]);
        StudentWithdrawal::create(['student_id' => $candidate->id, 'status' => StudentWithdrawal::PENDING, 'reason' => 'other', 'effective_date' => '2023-09-01', 'submitted_at' => now()]);
        $this->assertFalse(ReactivationEligibility::eligible($candidate));
        $completer = $this->learner(['student_no' => '2022-00004', 'lrn' => '123456789015']);
        StudentAcademicRecord::create(['student_id' => $completer->id, 'school_year' => '2023-2024', 'grade_level' => 'Grade 10', 'school' => 'MMSC', 'eosy_result' => Student::EOSY_COMPLETER]);
        $this->assertTrue(ReactivationEligibility::eligible($completer));
        $alumnus = $this->learner(['student_no' => '2022-00005', 'lrn' => '123456789016', 'grade_level' => 'Grade 12', 'eosy_status' => Student::EOSY_COMPLETER]);
        $this->assertFalse(ReactivationEligibility::eligible($alumnus));
        EnrollmentCandidate::where('student_id', $candidate->id)->update(['status' => EnrollmentCandidate::DECLINED]);
        StudentWithdrawal::where('student_id', $candidate->id)->update(['status' => StudentWithdrawal::CANCELLED]);
        $this->assertTrue(ReactivationEligibility::eligible($candidate->fresh()));
    }

    public function test_request_is_unique_and_decline_requires_a_real_reason(): void
    {
        $s = $this->learner();
        $r = $this->requestFor($s);
        $reg = $this->user();
        $this->actingAs($reg)->postJson('/registrar/reactivations/'.$r->id.'/decline', ['reason' => 'no'])->assertUnprocessable();
        $this->assertSame(ReactivationRequest::PENDING, $r->fresh()->status);
        $this->postJson('/returning-student/lookup', ['lrn' => $s->lrn, 'birthdate' => '2009-01-02', 'requested_by' => 'Other', 'email' => 'other@mmsc.test', 'mobile' => '09179999999'])->assertOk();
        $this->assertSame(1, ReactivationRequest::where('student_id', $s->id)->where('status', ReactivationRequest::PENDING)->count());
    }

    public function test_approval_only_authorizes_and_grade_10_completer_requires_strand(): void
    {
        $s = $this->learner();
        $r = $this->requestFor($s, ['proposed_grade' => 'Grade 11']);
        $reg = $this->user();
        StudentAcademicRecord::create(['student_id' => $s->id, 'school_year' => '2023-2024', 'grade_level' => 'Grade 10', 'school' => 'MMSC', 'eosy_result' => Student::EOSY_COMPLETER]);
        $this->actingAs($reg)->postJson('/registrar/reactivations/'.$r->id.'/approve', ['confirmed_grade' => 'Grade 11', 'grade_note' => 'Registrar selected this grade'])->assertUnprocessable();
        $this->assertDatabaseCount('admission_applications', 0);
        $this->postJson('/registrar/reactivations/'.$r->id.'/approve', ['confirmed_grade' => 'Grade 11', 'strand' => 'stem', 'voucher_type' => 'Public JHS Graduate'])->assertOk();
        $this->assertSame(Student::DROPPED, $s->fresh()->student_status);
        $this->assertSame('2023-2024', $s->fresh()->academic_year);
        $application = AdmissionApplication::where('source', 'balik_aral')->sole();
        $this->assertSame('Grade 11', AdmissionAssessor::entryGrade($application));
        $this->assertDatabaseHas('admission_documents', ['admission_application_id' => $application->id, 'doc_key' => 'voucher', 'status' => AdmissionDocument::VERIFIED_ORIGINAL]);
    }

    public function test_enrollment_waits_for_payment_and_updates_same_row_without_changing_email(): void
    {
        Mail::fake();
        $s = $this->learner();
        $app = AdmissionApplication::create(['google_id' => 'ba-test', 'google_email' => 'ba-test@mmsc.local', 'reference_code' => 'BA-2026-00002', 'status' => 'submitted', 'current_step' => 4, 'academic_year' => '2026-2027', 'grade_level' => 'jhs', 'applicant_type' => 'continuing', 'last_grade_completed' => 'Grade 11', 'lrn' => $s->lrn, 'first_name' => $s->first_name, 'last_name' => $s->last_name, 'date_of_birth' => $s->date_of_birth, 'guardian_name' => 'Parent', 'guardian_email' => 'new.contact@mmsc.test', 'guardian_mobile' => '09170000000', 'submitted_at' => now(), 'review_status' => AdmissionApplication::REVIEW_AWAITING_PAYMENT, 'source' => 'balik_aral', 'student_id' => $s->id]);
        $r = $this->requestFor($s, ['reference_code' => 'BA-2026-00002', 'status' => ReactivationRequest::APPROVED, 'confirmed_grade' => 'Grade 11', 'admission_application_id' => $app->id]);
        $this->actingAs($this->user())->postJson('/registrar/reactivations/'.$r->id.'/confirm-enrollment', ['confirmed_email' => 'confirmed@mmsc.test'])->assertUnprocessable();
        $app->forceFill(['review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED])->save();
        $before = $s->fresh();
        $oldEmail = $s->user->email;
        $this->postJson('/registrar/reactivations/'.$r->id.'/confirm-enrollment', ['confirmed_email' => 'confirmed@mmsc.test'])->assertOk();
        $after = $s->fresh();
        $this->assertSame($before->id, $after->id);
        $this->assertSame($before->student_no, $after->student_no);
        $this->assertSame($before->lrn, $after->lrn);
        $this->assertSame(Student::TYPE_BALIK_ARAL, $after->enrollment_type);
        $this->assertNull($after->section_id);
        $this->assertSame($oldEmail, $after->user->email);
        $this->assertSame($before->user_id, $after->user_id);
        $this->assertTrue($after->user->must_change_password);
        $this->assertFalse(Hash::check('old-password', $after->user->password));
        $this->assertDatabaseHas('student_academic_records', ['student_id' => $after->id, 'school_year' => '2026-2027', 'grade_level' => 'Grade 11', 'eosy_result' => null]);
        $pool = SectioningPresenter::payload('2026-2027')['unassigned'];
        $this->assertTrue(collect($pool)->contains(fn ($row) => (int) $row['id'] === $after->id));
        $this->assertSame(1, Student::count());
        $this->assertGreaterThan(0, AuditLog::count());
        Mail::assertSent(AdmissionNotice::class);
    }

    public function test_balika_aral_applications_are_not_in_admission_review_queue(): void
    {
        $s = $this->learner();
        AdmissionApplication::create(['google_id' => 'ba-queue', 'google_email' => 'ba-queue@mmsc.local', 'reference_code' => 'BA-2026-00003', 'status' => 'submitted', 'current_step' => 4, 'academic_year' => '2026-2027', 'grade_level' => 'jhs', 'applicant_type' => 'continuing', 'lrn' => $s->lrn, 'first_name' => $s->first_name, 'last_name' => $s->last_name, 'date_of_birth' => $s->date_of_birth, 'submitted_at' => now(), 'review_status' => AdmissionApplication::REVIEW_AWAITING_PAYMENT, 'source' => 'balik_aral', 'student_id' => $s->id]);
        $payload = RegistrarPortalController::queuePayload();
        $this->assertCount(0, $payload['applicationsRaw']);
    }

    public function test_prior_balance_is_display_only_unless_config_requires_settlement(): void
    {
        $s = $this->learner();
        $assessment = StudentAssessment::create(['student_id' => $s->id, 'academic_year' => '2023-2024', 'grade_level' => 'Grade 10', 'payment_plan' => 'annual', 'status' => StudentAssessment::FINALIZED, 'finalized_at' => now()]);
        StudentAssessmentItem::create(['student_assessment_id' => $assessment->id, 'category' => StudentAssessmentItem::TUITION, 'label' => 'Prior tuition', 'amount' => 500]);
        $r = $this->requestFor($s);
        $reg = $this->user();
        $this->actingAs($reg)->getJson('/registrar/reactivations/'.$r->id)->assertOk()->assertJsonPath('record.prior_balance', 500)->assertJsonPath('record.balance_blocking', false);
        $this->postJson('/registrar/reactivations/'.$r->id.'/approve', ['confirmed_grade' => 'Grade 11', 'strand' => 'stem', 'grade_note' => 'Confirmed after reviewing available records'])->assertOk();

        $s2 = $this->learner(['student_no' => '2022-00008', 'lrn' => '123456789018']);
        $a2 = StudentAssessment::create(['student_id' => $s2->id, 'academic_year' => '2023-2024', 'grade_level' => 'Grade 10', 'payment_plan' => 'annual', 'status' => StudentAssessment::FINALIZED, 'finalized_at' => now()]);
        StudentAssessmentItem::create(['student_assessment_id' => $a2->id, 'category' => StudentAssessmentItem::TUITION, 'label' => 'Prior tuition', 'amount' => 500]);
        $r2 = $this->requestFor($s2, ['reference_code' => 'BA-2026-00009']);
        config(['mmsc.balik_aral.require_prior_balance_settled' => true]);
        $this->actingAs($reg)->getJson('/registrar/reactivations/'.$r2->id)->assertJsonPath('record.balance_blocking', true);
        $this->postJson('/registrar/reactivations/'.$r2->id.'/approve', ['confirmed_grade' => 'Grade 11', 'strand' => 'stem', 'grade_note' => 'Confirmed after reviewing available records'])->assertUnprocessable();
    }

    public function test_expired_request_cannot_be_approved(): void
    {
        $s = $this->learner();
        $r = $this->requestFor($s, ['expires_at' => now()->subMinute()]);
        $this->actingAs($this->user())->postJson('/registrar/reactivations/'.$r->id.'/approve', ['confirmed_grade' => 'Grade 11', 'grade_note' => 'Reviewed and authorized by registrar'])->assertUnprocessable();
        $this->assertDatabaseCount('admission_applications', 0);
    }
}
