<?php

namespace Tests\Feature;

use App\Mail\AdmissionNotice;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\User;
use App\Support\AdmissionReviewPresenter;
use App\Support\OnsiteScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The Registrar's side of admission: the queue an applicant lands in, the
 * document decisions, and the stage-by-stage march to Officially Enrolled.
 */
class AdmissionReviewTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(): User
    {
        return User::create([
            'name' => 'Ma. Rosario Cruz',
            'email' => 'registrar@mmsc.edu.ph',
            'password' => 'password',
            'role' => 'registrar',
            'status' => 'active',
        ]);
    }

    /** @return array<string, mixed> */
    private function identity(string $googleId = 'google-123'): array
    {
        return [
            'admission_applicant' => [
                'google_id' => $googleId,
                'email' => 'maria.santos@gmail.com',
                'name' => 'Maria Santos',
                'avatar' => null,
            ],
        ];
    }

    /**
     * Walk an applicant all the way through Online Admission so the Registrar
     * has something real to review.
     */
    private function submitApplication(string $gradeLevel = 'jhs'): AdmissionApplication
    {
        Storage::fake('local');

        $this->withSession($this->identity())->postJson('/apply-now/step', [
            'step' => 0,
            'grade_level' => $gradeLevel,
            'applicant_type' => 'new',
            'lrn' => '123456789012',
            'prev_school_name' => 'Molino Elementary School',
            'prev_school_type' => 'Public',
            'school_year_completed' => 'SY 2025-2026',
        ])->assertOk();

        $this->withSession($this->identity())->postJson('/apply-now/step', [
            'step' => 1,
            'first_name' => 'Juan',
            'middle_name' => 'Dela',
            'last_name' => 'Cruz',
            'date_of_birth' => '2013-05-04',
            'gender' => 'Male',
            'place_of_birth' => 'Cavite',
            'nationality' => 'Filipino',
            'address_street' => 'Blk 7 Lot 12',
            'address_barangay' => 'San Gabriel',
            'address_city' => 'General Mariano Alvarez',
            'address_province' => 'Cavite',
            'guardian_name' => 'Marites Cruz',
            'guardian_relation' => 'Mother',
            'guardian_email' => 'marites.cruz@gmail.com',
            'guardian_mobile' => '09171234567',
        ])->assertOk();

        foreach (['psa', 'photo', 'sf9'] as $key) {
            $this->withSession($this->identity())->postJson('/apply-now/documents', [
                'doc_key' => $key,
                'file' => UploadedFile::fake()->create("{$key}.pdf", 200, 'application/pdf'),
            ])->assertOk();
        }

        $this->withSession($this->identity())
            ->postJson('/apply-now/submit', ['consent' => true])
            ->assertOk();

        return AdmissionApplication::with('documents')->sole();
    }

    /** Same as submitApplication(), but declaring a PEAC ESC grant. */
    private function submitApplicationWithEsc(): AdmissionApplication
    {
        Storage::fake('local');

        $this->withSession($this->identity())->postJson('/apply-now/step', [
            'step' => 0,
            'grade_level' => 'jhs',
            'applicant_type' => 'new',
            'lrn' => '123456789012',
            'prev_school_name' => 'Molino Elementary School',
            'prev_school_type' => 'Public',
            'school_year_completed' => 'SY 2025-2026',
            'voucher_status' => 'yes',
            'voucher_type' => 'PEAC ESC Grantee',
        ])->assertOk();

        $this->withSession($this->identity())->postJson('/apply-now/step', [
            'step' => 1,
            'first_name' => 'Juan',
            'middle_name' => 'Dela',
            'last_name' => 'Cruz',
            'date_of_birth' => '2012-05-04',
            'gender' => 'Male',
            'place_of_birth' => 'Cavite',
            'nationality' => 'Filipino',
            'address_street' => 'Blk 7 Lot 12',
            'address_barangay' => 'San Gabriel',
            'address_city' => 'General Mariano Alvarez',
            'address_province' => 'Cavite',
            'guardian_name' => 'Marites Cruz',
            'guardian_relation' => 'Mother',
            'guardian_email' => 'marites.cruz@gmail.com',
            'guardian_mobile' => '09171234567',
        ])->assertOk();

        foreach (['psa', 'photo', 'sf9', 'esc'] as $key) {
            $this->withSession($this->identity())->postJson('/apply-now/documents', [
                'doc_key' => $key,
                'file' => UploadedFile::fake()->create("{$key}.pdf", 200, 'application/pdf'),
            ])->assertOk();
        }

        $this->withSession($this->identity())
            ->postJson('/apply-now/submit', ['consent' => true])
            ->assertOk();

        return AdmissionApplication::with('documents')->sole();
    }

    public function test_bulk_verification_is_disabled_until_required_documents_are_uploaded(): void
    {
        $application = $this->submitApplication();
        $application->documents()->where('doc_key', 'sf9')->update(['path' => null]);

        $payload = AdmissionReviewPresenter::application($application->fresh('documents'));

        $this->assertFalse($payload['can']['verify_all']);
        $this->assertFalse($payload['primary_action']['enabled']);
        $this->assertStringContainsString('Upload or replace', $payload['primary_action']['hint']);
    }

    public function test_bulk_verification_stays_enabled_when_uploaded_scans_are_available(): void
    {
        $application = $this->submitApplication();

        $payload = AdmissionReviewPresenter::application($application->fresh('documents'));

        $this->assertTrue($payload['can']['verify_all']);
        $this->assertTrue($payload['primary_action']['enabled']);
    }

    /** Verify every uploaded document so screening is complete. */
    private function verifyAll(User $registrar, AdmissionApplication $application): void
    {
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/documents/verify-all")
            ->assertOk();
    }

    /**
     * A date that satisfies OnsiteScheduler::validateSelection() out of the
     * box: past the configured preparation buffer, and a weekday (the
     * default test config has no school-calendar blackout dates).
     */
    private function validOnsiteDate(): string
    {
        return OnsiteScheduler::bufferFloor()->toDateString();
    }

    private function cashier(): User
    {
        return User::firstOrCreate(
            ['email' => 'cashier@mmsc.edu.ph'],
            ['name' => 'Carlos Mendoza', 'password' => 'password', 'role' => 'accounting', 'status' => 'Active']
        );
    }

    /**
     * Walk the applicant through the Finance window: assess, receipt the
     * enrollment payment, clear. The Registrar cannot enroll without this.
     */
    private function clearPaymentAtCashier(AdmissionApplication $application): void
    {
        $cashier = $this->cashier();

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/assess")
            ->assertOk();

        $due = $application->fresh('assessment')->assessment->downpayment_required;

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/payments", [
                'amount' => $due,
                'method' => 'Cash',
            ])
            ->assertOk();

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/clear")
            ->assertOk();
    }

    public function test_a_submitted_application_enters_the_queue_as_pending_review(): void
    {
        $application = $this->submitApplication();

        $this->assertSame(AdmissionApplication::REVIEW_PENDING, $application->review_status);
        $this->assertFalse($application->resubmission);
        $this->assertNotNull($application->expires_at, 'submission starts the validity clock');
        $this->assertSame('Pending Review', $application->reviewStatusLabel());
    }

    public function test_the_registrar_portal_lists_the_submitted_application(): void
    {
        $application = $this->submitApplication();

        $this->actingAs($this->registrar())
            ->get('/registrar')
            ->assertOk()
            ->assertSee($application->reference_code)
            ->assertSee('Juan Dela Cruz');
    }

    public function test_only_a_registrar_can_reach_the_review_endpoints(): void
    {
        $application = $this->submitApplication();

        $this->postJson("/registrar/applications/{$application->id}/confirm-onsite")->assertStatus(401);

        $student = User::create([
            'name' => 'Student', 'email' => 's@mmsc.edu.ph', 'password' => 'password',
            'role' => 'student', 'status' => 'active',
        ]);

        $this->actingAs($student)
            ->postJson("/registrar/applications/{$application->id}/confirm-onsite")
            ->assertStatus(403);
    }

    public function test_verifying_a_document_records_which_copy_was_sighted(): void
    {
        $registrar = $this->registrar();
        $application = $this->submitApplication();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/documents/verify", ['doc_key' => 'psa', 'kind' => 'digital'])
            ->assertOk()
            ->assertJsonPath('application.documents.0.status', AdmissionDocument::VERIFIED_DIGITAL);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/documents/verify", ['doc_key' => 'psa', 'kind' => 'original'])
            ->assertOk()
            ->assertJsonPath('application.documents.0.status', AdmissionDocument::VERIFIED_ORIGINAL);
    }

    public function test_flagging_a_document_emails_the_applicant_and_reopens_on_replacement(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplication();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/documents/flag", [
                'doc_key' => 'psa',
                'reason' => 'Blurry / unreadable scan',
                'message' => 'The bottom third is unreadable.',
            ])
            ->assertOk()
            ->assertJsonPath('application.review_status', AdmissionApplication::REVIEW_FOR_RESUBMISSION);

        Mail::assertSent(AdmissionNotice::class);
        $this->assertDatabaseHas('audit_logs', ['kind' => 'admission']);

        // The applicant has no separate tracking portal — the replacement comes
        // back through the same admission access, and re-opens review.
        $this->withSession($this->identity())->postJson('/apply-now/documents', [
            'doc_key' => 'psa',
            'file' => UploadedFile::fake()->create('psa-v2.pdf', 200, 'application/pdf'),
        ])->assertOk();

        $application->refresh();

        $this->assertSame(AdmissionApplication::REVIEW_PENDING, $application->review_status);
        $this->assertTrue($application->resubmission);
        $this->assertSame('Pending Review — Resubmission', $application->reviewStatusLabel());
    }

    public function test_accepting_a_flagged_document_lifts_the_resubmission_hold(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplication();

        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/documents/flag", [
            'doc_key' => 'psa',
            'reason' => 'Blurry scan',
        ])->assertOk();

        $this->assertSame(AdmissionApplication::REVIEW_FOR_RESUBMISSION, $application->fresh()->review_status);

        // The Registrar changes their mind and accepts it after all. The hold
        // has to lift, or the applicant is told to replace a document that is
        // no longer flagged — with nothing to upload.
        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/documents/verify", [
            'doc_key' => 'psa', 'kind' => 'original',
        ])->assertOk();

        $this->assertSame(AdmissionApplication::REVIEW_PENDING, $application->fresh()->review_status);
    }

    public function test_a_document_that_is_no_longer_on_the_checklist_cannot_block_approval(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplication();

        // A leftover row from a requirement this applicant no longer has. The
        // Registrar's screen iterates the checklist, so it renders nowhere —
        // if it still gated anything, the application would be unapprovable
        // with no control anywhere able to release it.
        $application->documents()->create([
            'doc_key' => 'form137',
            'to_follow' => true,
            'status' => AdmissionDocument::TO_FOLLOW_PENDING,
        ]);

        $application->refresh()->load('documents');

        $this->assertFalse($application->hasPendingToFollow(), 'an orphaned row must not gate the workflow');

        $this->verifyAll($registrar, $application);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite", [
                'scheduled_at' => $this->validOnsiteDate(),
            ])
            ->assertOk();
    }

    public function test_a_declared_esc_document_blocks_approval_until_verified(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplicationWithEsc();

        // Verifying every document except the declared ESC document must not
        // be enough — the subsidy claim is now a real, gating requirement.
        foreach ($application->documents as $doc) {
            if ($doc->doc_key === 'esc') {
                continue;
            }

            $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/documents/verify", [
                'doc_key' => $doc->doc_key, 'kind' => 'digital',
            ])->assertOk();
        }

        $this->assertFalse($application->fresh('documents')->digitalScreeningComplete());

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite", [
                'scheduled_at' => $this->validOnsiteDate(),
            ])
            ->assertStatus(422);

        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/documents/verify", [
            'doc_key' => 'esc', 'kind' => 'digital',
        ])->assertOk();

        $this->assertTrue($application->fresh('documents')->digitalScreeningComplete());

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite", [
                'scheduled_at' => $this->validOnsiteDate(),
            ])
            ->assertOk();
    }

    public function test_revoking_a_subsidy_declaration_removes_the_requirement(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplicationWithEsc();

        $this->assertContains('esc', collect($application->documentChecklist())->pluck('key')->all());

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/revoke-voucher", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/revoke-voucher", [
                'reason' => 'Could not produce PEAC certification on request.',
            ])
            ->assertOk();

        $application->refresh();
        $this->assertSame('no', $application->voucher_status);
        $this->assertNull($application->voucher_type);
        $this->assertNotContains('esc', collect($application->documentChecklist())->pluck('key')->all());

        $this->assertDatabaseHas('audit_logs', [
            'kind' => 'admission',
            'severity' => 'warning',
        ]);
    }

    public function test_revoking_a_subsidy_declaration_is_blocked_once_accounting_has_it(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplicationWithEsc();

        $this->verifyAll($registrar, $application);
        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/approve-onsite", [
            'scheduled_at' => $this->validOnsiteDate(),
        ])->assertOk();
        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/confirm-onsite")->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/revoke-voucher", [
                'reason' => 'Too late — already with Accounting.',
            ])
            ->assertStatus(422);

        $this->assertSame('yes', $application->fresh()->voucher_status);
    }

    public function test_a_submitted_application_only_reopens_for_what_the_registrar_asked_for(): void
    {
        $this->submitApplication();

        $this->withSession($this->identity())->postJson('/apply-now/documents', [
            'doc_key' => 'photo',
            'file' => UploadedFile::fake()->create('photo-v2.png', 100, 'image/png'),
        ])->assertStatus(422);
    }

    public function test_onsite_cannot_be_scheduled_before_digital_screening_is_complete(): void
    {
        $registrar = $this->registrar();
        $application = $this->submitApplication();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite", [
                'scheduled_at' => $this->validOnsiteDate(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('application');

        $this->assertSame(AdmissionApplication::REVIEW_PENDING, $application->fresh()->review_status);
    }

    public function test_the_normal_path_runs_from_screening_to_officially_enrolled(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplication();

        $this->verifyAll($registrar, $application);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite", [
                'scheduled_at' => $this->validOnsiteDate(),
                'remarks' => 'Proceed to Window 2.',
            ])
            ->assertOk()
            ->assertJsonPath('application.review_status', AdmissionApplication::REVIEW_AWAITING_ONSITE);

        // Enrollment must not be reachable from here — onsite comes first.
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-enrollment")
            ->assertStatus(422);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-onsite")
            ->assertOk()
            ->assertJsonPath('application.review_status', AdmissionApplication::REVIEW_AWAITING_PAYMENT);

        // Awaiting Payment belongs to Accounting: the Registrar cannot enroll
        // a family the Cashier has not cleared.
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-enrollment")
            ->assertStatus(422);

        $this->clearPaymentAtCashier($application);

        $this->assertSame(AdmissionApplication::REVIEW_PAYMENT_CLEARED, $application->fresh()->review_status);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-enrollment")
            ->assertOk()
            ->assertJsonPath('application.review_status', AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED);

        $application->refresh();

        $this->assertNotNull($application->enrolled_at);
        $this->assertNull($application->expires_at, 'an enrolled application can no longer expire');

        // JHS learners get their own login (config: portal_accounts.jhs).
        $this->assertNotNull($application->student_user_id);
        $student = User::find($application->student_user_id);
        $this->assertSame('student', $student->role);
        $this->assertStringEndsWith('@mmsc.edu.ph', $student->email);
    }

    public function test_elementary_enrollment_issues_the_parent_portal_account(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplication('elem');

        $this->verifyAll($registrar, $application);
        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/approve-onsite", [
            'scheduled_at' => $this->validOnsiteDate(),
        ])->assertOk();
        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/confirm-onsite")->assertOk();
        $this->clearPaymentAtCashier($application);
        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/confirm-enrollment")->assertOk();

        $application->refresh();

        $this->assertNull($application->student_user_id, 'Elementary is run through the parent');
        $this->assertNotNull($application->parent_user_id);
        $this->assertSame('marites.cruz@gmail.com', User::find($application->parent_user_id)->email);
    }

    public function test_a_to_follow_request_gates_approval_until_the_registrar_decides(): void
    {
        Mail::fake();
        $registrar = $this->registrar();

        Storage::fake('local');
        $application = $this->submitApplication();

        // Re-open the SF9 as a deferral by flagging then deferring is not a real
        // path; instead build the state the applicant would have submitted with.
        $sf9 = $application->documents->firstWhere('doc_key', 'sf9');
        $sf9->forceFill([
            'path' => null,
            'original_name' => null,
            'to_follow' => true,
            'status' => AdmissionDocument::TO_FOLLOW_PENDING,
            'to_follow_reason' => 'Previous school has not released the document yet',
            'to_follow_expected_at' => now()->addDays(20),
        ])->save();

        $application->refresh()->load('documents');

        $this->verifyAll($registrar, $application);

        // A pending deferral is never swept up by "verify all", and blocks approval.
        $this->assertSame(AdmissionDocument::TO_FOLLOW_PENDING, $sf9->fresh()->status);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite", [
                'scheduled_at' => $this->validOnsiteDate(),
            ])
            ->assertStatus(422);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/to-follow/approve", [
                'doc_key' => 'sf9',
                'requires_affidavit' => true,
                'remarks' => 'Approved subject to the deadline.',
            ])
            ->assertOk();

        $sf9->refresh();
        $this->assertSame(AdmissionDocument::TO_FOLLOW_APPROVED, $sf9->status);
        $this->assertSame(AdmissionDocument::AFFIDAVIT_PENDING, $sf9->affidavit_status);
        $this->assertFalse($sf9->isCleared(), 'an unsigned undertaking must not clear the document');

        // Still blocked: the affidavit MMSC demanded has not been verified.
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite", [
                'scheduled_at' => $this->validOnsiteDate(),
            ])
            ->assertStatus(422);

        $this->withSession($this->identity())->postJson('/apply-now/documents/affidavit', [
            'doc_key' => 'sf9',
            'file' => UploadedFile::fake()->create('affidavit.pdf', 150, 'application/pdf'),
        ])->assertOk();

        $this->assertSame(AdmissionDocument::AFFIDAVIT_SUBMITTED, $sf9->fresh()->affidavit_status);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/affidavit/verify", ['doc_key' => 'sf9'])
            ->assertOk();

        $this->assertTrue($sf9->fresh()->isCleared());

        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/approve-onsite", [
            'scheduled_at' => $this->validOnsiteDate(),
        ])->assertOk();
        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/confirm-onsite")->assertOk();
        $this->clearPaymentAtCashier($application);

        // An outstanding deferral means temporary, whichever button was pressed.
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-enrollment")
            ->assertOk()
            ->assertJsonPath('application.review_status', AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED);

        // A temporary enrollee is on the roster and attending, so they get a
        // student record and portal access now — the outstanding document
        // changes their enrollment status, not whether they exist.
        $student = Student::where('admission_application_id', $application->id)->first();

        $this->assertNotNull($student, 'a temporary enrollee still joins the roster');
        $this->assertSame(Student::TEMPORARILY_ENROLLED, $student->enrollment_status);
        $this->assertNotNull($application->fresh()->student_user_id);

        // The applicant hands in the document; the Registrar verifies it; only
        // then does enrollment become official.
        $this->withSession($this->identity())->postJson('/apply-now/documents', [
            'doc_key' => 'sf9',
            'file' => UploadedFile::fake()->create('sf9.pdf', 200, 'application/pdf'),
        ])->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-enrollment")
            ->assertStatus(422, 'the newly submitted document has not been verified yet');

        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/documents/verify", [
            'doc_key' => 'sf9', 'kind' => 'original',
        ])->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-enrollment")
            ->assertOk()
            ->assertJsonPath('application.review_status', AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED);
    }

    public function test_confirming_enrollment_twice_does_not_re_email_the_family(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplication();

        $sf9 = $application->documents->firstWhere('doc_key', 'sf9');
        $sf9->forceFill([
            'path' => null,
            'to_follow' => true,
            'status' => AdmissionDocument::TO_FOLLOW_APPROVED,
            'to_follow_deadline' => now()->addMonth(),
        ])->save();

        $application->refresh()->load('documents');

        $this->verifyAll($registrar, $application);
        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/approve-onsite", [
            'scheduled_at' => $this->validOnsiteDate(),
        ])->assertOk();
        $this->actingAs($registrar)->postJson("/registrar/applications/{$application->id}/confirm-onsite")->assertOk();
        $this->clearPaymentAtCashier($application);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-enrollment")
            ->assertOk()
            ->assertJsonPath('application.review_status', AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED);

        // Pressing it again while the same document is still outstanding must
        // not resend the identical notice or write a second audit row.
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-enrollment")
            ->assertStatus(422)
            ->assertJsonValidationErrors('application');

        $this->assertSame(
            1,
            AuditLog::where('action', 'like', 'Enrolled temporarily%')->count(),
            'a no-op click must not be logged as an enrollment'
        );
    }

    public function test_declining_a_to_follow_requires_a_reason_and_notifies_the_applicant(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplication();

        $sf9 = $application->documents->firstWhere('doc_key', 'sf9');
        $sf9->forceFill(['status' => AdmissionDocument::TO_FOLLOW_PENDING, 'to_follow' => true, 'path' => null])->save();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/to-follow/decline", ['doc_key' => 'sf9'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/to-follow/decline", [
                'doc_key' => 'sf9',
                'reason' => 'The document is available and can be uploaded now.',
            ])
            ->assertOk();

        $this->assertSame(AdmissionDocument::TO_FOLLOW_DECLINED, $sf9->fresh()->status);
        Mail::assertSent(AdmissionNotice::class);
    }

    public function test_approving_to_follow_always_uses_the_fixed_school_wide_deadline(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplication();

        $sf9 = $application->documents->firstWhere('doc_key', 'sf9');
        $sf9->forceFill(['status' => AdmissionDocument::TO_FOLLOW_PENDING, 'to_follow' => true, 'path' => null])->save();

        // A caller-supplied deadline must be ignored entirely — MMSC's fixed
        // date for the school year is the only one that can ever be set.
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/to-follow/approve", [
                'doc_key' => 'sf9',
                'deadline' => now()->addYears(5)->toDateString(),
            ])
            ->assertOk();

        $expected = Carbon::parse(config('mmsc.admission.to_follow_deadline'))->toDateString();
        $this->assertSame($expected, $sf9->fresh()->to_follow_deadline->toDateString());
    }

    public function test_rejection_requires_a_reason_and_is_written_to_the_log(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->submitApplication();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/reject")
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/reject", ['reason' => 'No slots available'])
            ->assertOk()
            ->assertJsonPath('application.review_status', AdmissionApplication::REVIEW_REJECTED);

        $this->assertTrue(
            AuditLog::where('severity', 'critical')->where('kind', 'admission')->exists(),
            'the rejection reason and actor belong in the system log'
        );
    }

    public function test_expiration_follows_the_configured_validity_period(): void
    {
        Mail::fake();
        config(['mmsc.admission.validity_days' => 60, 'mmsc.admission.reminder_days' => [3, 7, 14, 30, 60]]);

        $application = $this->submitApplication();

        // Day 10: the day-7 reminder is due, and only that one.
        $application->forceFill(['submitted_at' => now()->subDays(10)])->save();
        $this->artisan('admission:lifecycle')->assertSuccessful();
        $this->assertSame(7, $application->fresh()->last_reminder_day);

        // Past the window: the slot is forfeited.
        $application->forceFill(['expires_at' => now()->subDay()])->save();
        $this->artisan('admission:lifecycle')->assertSuccessful();
        $this->assertSame(AdmissionApplication::REVIEW_EXPIRED, $application->fresh()->review_status);

        $registrar = $this->registrar();
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/reactivate")
            ->assertOk()
            ->assertJsonPath('application.review_status', AdmissionApplication::REVIEW_PENDING);

        $this->assertNull($application->fresh()->last_reminder_day, 'reactivation restarts the reminder schedule');
    }

    public function test_the_registrar_can_open_the_applicants_own_application_form(): void
    {
        $application = $this->submitApplication();

        $this->actingAs($this->registrar())
            ->get("/registrar/applications/{$application->id}/form")
            ->assertOk()
            ->assertSee('Cruz')
            ->assertSee($application->reference_code);
    }

    public function test_uploaded_documents_are_served_through_the_app_not_public_storage(): void
    {
        $registrar = $this->registrar();
        $application = $this->submitApplication();

        $this->actingAs($registrar)
            ->get("/registrar/applications/{$application->id}/documents/psa")
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename="psa.pdf"');

        $this->actingAs($registrar)
            ->get("/registrar/applications/{$application->id}/documents/moral")
            ->assertNotFound();
    }
}
