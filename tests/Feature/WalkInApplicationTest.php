<?php

namespace Tests\Feature;

use App\Mail\AdmissionNotice;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Walk-in intake: the Registrar fills in the same fields as the online form,
 * with no Google account involved, and no scanned documents — each required
 * document is ticked "presented in person" instead.
 */
class WalkInApplicationTest extends TestCase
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

    private function startWalkIn(User $registrar): array
    {
        $response = $this->actingAs($registrar)
            ->postJson('/registrar/applications/walk-in')
            ->assertOk();

        return [$response->json('id'), $response->json('application')];
    }

    private function programStep(): array
    {
        return [
            'step' => 0,
            'target_step' => 1,
            'grade_level' => 'jhs',
            'applicant_type' => 'new',
            'prev_school_name' => 'Molino Elementary School',
            'prev_school_type' => 'Public',
            'school_year_completed' => 'SY 2025-2026',
            'lrn' => '123456789012',
            'voucher_status' => 'no',
        ];
    }

    private function personalStep(): array
    {
        return [
            'step' => 1,
            'target_step' => 2,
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
        ];
    }

    /** Walks a fresh walk-in draft all the way through both steps, documents marked, ready to submit. */
    private function fullyPreparedWalkIn(User $registrar): AdmissionApplication
    {
        [$id] = $this->startWalkIn($registrar);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/step", $this->programStep())
            ->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/step", $this->personalStep())
            ->assertOk();

        $application = AdmissionApplication::with('documents')->findOrFail($id);

        foreach (collect($application->documentChecklist())->where('required', true)->pluck('key') as $key) {
            $this->actingAs($registrar)
                ->postJson("/registrar/applications/{$id}/walk-in/documents", ['doc_key' => $key])
                ->assertOk();
        }

        return $application->fresh('documents');
    }

    public function test_only_a_registrar_can_reach_the_walk_in_endpoints(): void
    {
        $this->postJson('/registrar/applications/walk-in')->assertStatus(401);

        $student = User::create([
            'name' => 'A Student', 'email' => 'student@mmsc.edu.ph',
            'password' => 'password', 'role' => 'student', 'status' => 'active',
        ]);

        $this->actingAs($student)->postJson('/registrar/applications/walk-in')->assertForbidden();
    }

    public function test_store_creates_a_walk_in_draft_with_a_synthetic_identity(): void
    {
        $registrar = $this->registrar();

        [$id, $application] = $this->startWalkIn($registrar);

        $row = AdmissionApplication::findOrFail($id);

        $this->assertTrue($row->is_walk_in);
        $this->assertSame($registrar->id, $row->walked_in_by);
        $this->assertNotNull($row->walked_in_at);
        $this->assertSame(AdmissionApplication::STATUS_DRAFT, $row->status);
        $this->assertStringStartsWith('walkin-', $row->google_id);
        $this->assertNull($row->google_email);
        $this->assertSame('draft', $application['status']);
    }

    public function test_walk_in_school_year_options_follow_the_active_school_year(): void
    {
        SchoolYear::create([
            'academic_year' => '2026-2027',
            'status' => SchoolYear::ACTIVE,
        ]);

        $this->actingAs($this->registrar())
            ->postJson('/registrar/applications/walk-in')
            ->assertOk()
            ->assertJsonPath('options.schoolYears.0', 'SY 2025-2026')
            ->assertJsonPath('options.schoolYears.5', 'Other');
    }

    public function test_walk_in_submission_rejects_a_missing_guardian_email_server_side(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->fullyPreparedWalkIn($registrar);
        $application->forceFill(['guardian_email' => null])->save();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/walk-in/submit", ['consent' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('guardian_email');

        $this->assertSame(AdmissionApplication::STATUS_DRAFT, $application->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_walk_in_submission_rejects_the_internal_placeholder_email_domain(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->fullyPreparedWalkIn($registrar);
        $application->forceFill(['guardian_email' => 'parent@MMSC.LOCAL'])->save();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/walk-in/submit", ['consent' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('guardian_email');

        $this->assertSame(AdmissionApplication::STATUS_DRAFT, $application->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_walk_in_supports_an_other_school_year_with_a_description(): void
    {
        $registrar = $this->registrar();
        [$id] = $this->startWalkIn($registrar);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/step", [
                ...$this->programStep(),
                'school_year_completed' => 'Other',
                'school_year_completed_other' => 'SY 2018–2019',
            ])
            ->assertOk()
            ->assertJsonPath('application.fields.school_year_completed', 'Other')
            ->assertJsonPath('application.fields.school_year_completed_other', 'SY 2018-2019');

        $this->assertSame('SY 2018-2019', AdmissionApplication::findOrFail($id)->school_year_completed_other);
    }

    public function test_walk_in_rejects_an_invalid_custom_school_year(): void
    {
        $registrar = $this->registrar();
        [$id] = $this->startWalkIn($registrar);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/step", [
                ...$this->programStep(),
                'school_year_completed' => 'Other',
                'school_year_completed_other' => 'SY 2025-2027',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('school_year_completed_other');
    }

    public function test_online_and_walk_in_program_steps_share_lrn_and_grade_band_validation(): void
    {
        $registrar = $this->registrar();
        $payload = [
            'step' => 0,
            'target_step' => 1,
            'grade_level' => 'jhs',
            'applicant_type' => 'transferee',
            'prev_school_name' => 'Molino Elementary School',
            'prev_school_type' => 'Public',
            'school_year_completed' => 'SY 2025-2026',
            'last_grade_completed' => 'Grade 6',
            'lrn' => '123456789012',
        ];

        $online = $this->withSession([
            'admission_applicant' => [
                'google_id' => 'google-123',
                'email' => 'maria.santos@gmail.com',
                'name' => 'Maria Santos',
                'avatar' => null,
            ],
        ])->postJson('/apply-now/step', $payload)->assertUnprocessable();

        [$id] = $this->startWalkIn($registrar);
        $walkIn = $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/step", $payload)
            ->assertUnprocessable();

        $this->assertSame(
            $online->json('errors.last_grade_completed'),
            $walkIn->json('errors.last_grade_completed'),
        );

        unset($payload['last_grade_completed']);
        $online = $this->withSession([
            'admission_applicant' => [
                'google_id' => 'google-456',
                'email' => 'ana.cruz@gmail.com',
                'name' => 'Ana Cruz',
                'avatar' => null,
            ],
        ])->postJson('/apply-now/step', $payload)->assertUnprocessable();

        $walkIn = $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/step", $payload)
            ->assertUnprocessable();

        $this->assertSame($online->json('errors.lrn'), $walkIn->json('errors.lrn'));
    }

    public function test_a_presented_document_with_no_file_is_not_missing(): void
    {
        $registrar = $this->registrar();
        [$id] = $this->startWalkIn($registrar);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/step", $this->programStep())
            ->assertOk();
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/step", $this->personalStep())
            ->assertOk();

        $application = AdmissionApplication::with('documents')->findOrFail($id);
        $this->assertNotEmpty($application->missingRequiredDocuments());

        foreach (collect($application->documentChecklist())->where('required', true)->pluck('key') as $key) {
            $this->actingAs($registrar)
                ->postJson("/registrar/applications/{$id}/walk-in/documents", ['doc_key' => $key])
                ->assertOk();
        }

        $application = $application->fresh('documents');
        $this->assertSame([], $application->missingRequiredDocuments());

        $doc = $application->documents->first();
        $this->assertSame(AdmissionDocument::VERIFIED_ORIGINAL, $doc->status);
        $this->assertNull($doc->path);
    }

    public function test_toggling_a_document_twice_clears_it_again(): void
    {
        $registrar = $this->registrar();
        [$id] = $this->startWalkIn($registrar);
        $this->actingAs($registrar)->postJson("/registrar/applications/{$id}/walk-in/step", $this->programStep());
        $this->actingAs($registrar)->postJson("/registrar/applications/{$id}/walk-in/step", $this->personalStep());

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/documents", ['doc_key' => 'psa'])
            ->assertOk()
            ->assertJsonPath('application.documents.0.review_status', AdmissionDocument::VERIFIED_ORIGINAL);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/documents", ['doc_key' => 'psa'])
            ->assertOk()
            ->assertJsonPath('application.documents.0.review_status', AdmissionDocument::PENDING);
    }

    public function test_submit_is_blocked_until_every_required_document_is_presented(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        [$id] = $this->startWalkIn($registrar);
        $this->actingAs($registrar)->postJson("/registrar/applications/{$id}/walk-in/step", $this->programStep());
        $this->actingAs($registrar)->postJson("/registrar/applications/{$id}/walk-in/step", $this->personalStep());

        // Only one of the three required documents marked.
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/documents", ['doc_key' => 'psa'])
            ->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$id}/walk-in/submit", ['consent' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['documents']);

        $this->assertSame(AdmissionApplication::STATUS_DRAFT, AdmissionApplication::find($id)->status);
    }

    public function test_submit_requires_consent(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->fullyPreparedWalkIn($registrar);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/walk-in/submit", ['consent' => false])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['consent']);
    }

    public function test_a_fully_prepared_walk_in_submits_straight_to_awaiting_payment(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->fullyPreparedWalkIn($registrar);

        $response = $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/walk-in/submit", ['consent' => true])
            ->assertOk();

        $fresh = $application->fresh();

        $this->assertSame(AdmissionApplication::STATUS_SUBMITTED, $fresh->status);
        $this->assertSame(AdmissionApplication::REVIEW_AWAITING_PAYMENT, $fresh->review_status);
        $this->assertNotNull($fresh->reference_code);
        $this->assertNotNull($fresh->submitted_at);
        $this->assertNotNull($fresh->consent_at);
        $this->assertNotNull($fresh->onsite_verified_at);
        $this->assertSame($registrar->id, $fresh->reviewed_by);

        // Never touched the online screening stages — it skipped straight past them.
        $response->assertJsonPath('review_row.review_status', AdmissionApplication::REVIEW_AWAITING_PAYMENT);
        $response->assertJsonPath('review_row.is_walk_in', true);

        Mail::assertSent(AdmissionNotice::class, fn (AdmissionNotice $mail) => $mail->hasTo('marites.cruz@gmail.com'));
    }

    public function test_destroy_removes_an_unsubmitted_draft_but_not_a_submitted_one(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        [$id] = $this->startWalkIn($registrar);

        $this->actingAs($registrar)
            ->deleteJson("/registrar/applications/{$id}/walk-in")
            ->assertOk();

        $this->assertNull(AdmissionApplication::find($id));

        $application = $this->fullyPreparedWalkIn($registrar);
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/walk-in/submit", ['consent' => true])
            ->assertOk();

        $this->actingAs($registrar)
            ->deleteJson("/registrar/applications/{$application->id}/walk-in")
            ->assertStatus(422);

        $this->assertNotNull(AdmissionApplication::find($application->id));
    }

    public function test_a_walk_in_learner_is_enrolled_with_the_new_student_email_format(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $cashier = User::create([
            'name' => 'Cashier', 'email' => 'accounting@mmsc.edu.ph',
            'password' => 'password', 'role' => 'accounting', 'status' => 'active',
        ]);

        $application = $this->fullyPreparedWalkIn($registrar);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/walk-in/submit", ['consent' => true])
            ->assertOk();

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/assess")
            ->assertOk();

        $due = $application->fresh('assessment')->assessment->downpayment_required;

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/payments", ['amount' => $due, 'method' => 'Cash'])
            ->assertOk();

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/clear")
            ->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-enrollment")
            ->assertOk();

        $fresh = $application->fresh();
        $student = User::find($fresh->student_user_id);
        $parent = User::find($fresh->parent_user_id);

        // Institutional username is the run-on surname + first name handle.
        $this->assertSame('cruzjuan@mmsc.edu.ph', $student->email);
        $this->assertSame('marites.cruz@gmail.com', $parent->email);

        Mail::assertSent(AdmissionNotice::class, function (AdmissionNotice $mail) use ($fresh) {
            return $mail->referenceCode === $fresh->reference_code
                && $mail->hasTo('marites.cruz@gmail.com')
                && array_key_exists('Student Portal — username', $mail->details)
                && array_key_exists('Student Portal — temporary password', $mail->details);
        });
    }

    public function test_walk_in_endpoints_404_against_a_non_walk_in_application(): void
    {
        $registrar = $this->registrar();

        $online = AdmissionApplication::create([
            'google_id' => 'google-123',
            'google_email' => 'maria.santos@gmail.com',
            'status' => AdmissionApplication::STATUS_DRAFT,
            'current_step' => 0,
            'voucher_status' => 'no',
        ]);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$online->id}/walk-in/step", ['step' => 0])
            ->assertStatus(404);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$online->id}/walk-in/submit", ['consent' => true])
            ->assertStatus(404);

        $this->actingAs($registrar)
            ->deleteJson("/registrar/applications/{$online->id}/walk-in")
            ->assertStatus(404);
    }
}
