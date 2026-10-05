<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\OnsiteAvailability;
use App\Models\SchoolYear;
use App\Models\User;
use App\Support\OnsiteScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The Admission Tracking Portal — the applicant's only window onto their own
 * application, since MMSC issues no portal account until enrollment.
 */
class AdmissionTrackingTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function identity(): array
    {
        return [
            'admission_applicant' => [
                'google_id' => 'google-123',
                'email' => 'maria.santos@gmail.com',
                'name' => 'Maria Santos',
                'avatar' => null,
            ],
        ];
    }

    private function application(array $attributes = []): AdmissionApplication
    {
        return AdmissionApplication::create(array_merge([
            'google_id' => 'google-123',
            'google_email' => 'maria.santos@gmail.com',
            'google_name' => 'Maria Santos',
            'guardian_email' => 'marites.cruz@gmail.com',
            'guardian_name' => 'Marites Cruz',
            'first_name' => 'Juan',
            'last_name' => 'Cruz',
            'grade_level' => 'jhs',
            'applicant_type' => 'new',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PENDING,
            'reference_code' => 'MMSC-2026-00042',
            'submitted_at' => now()->subDays(2),
            'expires_at' => now()->addDays(58),
            'current_step' => 3,
        ], $attributes));
    }

    /** Every required document verified, so enrollment isn't blocked by screening. */
    private function withVerifiedDocuments(AdmissionApplication $application): AdmissionApplication
    {
        foreach (collect($application->documentChecklist())->where('required', true)->pluck('key') as $key) {
            $application->documents()->create([
                'doc_key' => $key,
                'original_name' => "{$key}.pdf",
                'path' => "admission-documents/{$application->id}/{$key}.pdf",
                'status' => AdmissionDocument::VERIFIED_ORIGINAL,
                'verified_at' => now(),
            ]);
        }

        return $application->fresh('documents');
    }

    public function test_a_signed_out_visitor_is_offered_google_sign_in(): void
    {
        $this->get('/apply-now/track')
            ->assertOk()
            ->assertSee('Application Tracking Portal')
            ->assertSee('Continue with Google')
            ->assertSee('href="'.route('admission.google.redirect', ['return' => 'tracking']).'"', false);
    }

    public function test_google_sign_in_returns_the_applicant_to_tracking_when_started_there(): void
    {
        $this->withSession(['admission_google_return_to_tracking' => true])
            ->get('/apply-now/auth/google/callback?error=access_denied')
            ->assertRedirect('/apply-now/track');

        $this->get('/apply-now/auth/google/callback?error=access_denied')
            ->assertRedirect('/apply-now');
    }

    public function test_a_signed_in_applicant_with_nothing_on_file_is_told_so(): void
    {
        $this->withSession($this->identity())
            ->get('/apply-now/track')
            ->assertOk()
            ->assertSee('No Application Found');
    }

    public function test_an_unsubmitted_draft_has_nothing_to_track(): void
    {
        // A draft is not a status — it belongs back in the form.
        $this->application([
            'status' => AdmissionApplication::STATUS_DRAFT,
            'review_status' => null,
            'reference_code' => null,
            'submitted_at' => null,
        ]);

        $this->withSession($this->identity())
            ->get('/apply-now/track')
            ->assertOk()
            ->assertSee('isn\'t submitted yet', false);
    }

    public function test_a_submitted_application_shows_its_status_and_reference_code(): void
    {
        $this->application();

        $this->withSession($this->identity())
            ->get('/apply-now/track')
            ->assertOk()
            ->assertSee('MMSC-2026-00042')
            ->assertSee('Pending Review')
            ->assertSee('Digital Review');
    }

    public function test_an_approved_onsite_visit_shows_the_confirmed_appointment(): void
    {
        $scheduledAt = OnsiteScheduler::bufferFloor()->addDays(1);

        $this->application([
            'review_status' => AdmissionApplication::REVIEW_AWAITING_ONSITE,
            'onsite_scheduled_at' => $scheduledAt,
        ]);

        $this->withSession($this->identity())
            ->get('/apply-now/track')
            ->assertOk()
            ->assertSee('Your Onsite Verification Is Scheduled')
            ->assertSee('Appointment Confirmed')
            ->assertSee('Request Different Date')
            ->assertSee($scheduledAt->format('F j, Y'));
    }

    public function test_reschedule_choices_show_three_alternatives_and_exclude_the_current_appointment(): void
    {
        Mail::fake();
        $dates = [];
        $date = now()->addDay()->startOfDay();
        while (count($dates) < 4) {
            if (in_array($date->dayOfWeekIso, [1, 2, 3, 4, 5], true)) {
                $dates[] = $date->copy();
            }
            $date = $date->addDay();
        }
        SchoolYear::create([
            'academic_year' => (string) config('mmsc.academic_year'),
            'status' => SchoolYear::ACTIVE,
            'onsite_starts_on' => $dates[0]->toDateString(),
            'onsite_ends_on' => $dates[3]->copy()->addDays(20)->toDateString(),
            'onsite_daily_capacity' => 20,
            'onsite_working_days' => [1, 2, 3, 4, 5],
            'onsite_min_lead_days' => 7,
            'onsite_date_choices' => 3,
        ]);
        OnsiteAvailability::create([
            'academic_year' => (string) config('mmsc.academic_year'),
            'date' => $dates[3]->copy()->addDays(40)->toDateString(),
            'max_capacity' => 20,
            'status' => OnsiteAvailability::AVAILABLE,
        ]);
        OnsiteScheduler::forgetCalendar();

        $application = $this->application([
            'review_status' => AdmissionApplication::REVIEW_AWAITING_ONSITE,
            'onsite_scheduled_at' => $dates[0]->setTime(7, 0),
        ]);

        $this->withSession($this->identity())
            ->getJson('/apply-now/track/onsite-dates')
            ->assertOk()
            ->assertJsonCount(3, 'dates')
            ->assertJsonMissing(['date' => $dates[0]->toDateString()])
            ->assertJsonMissing(['date' => $dates[3]->copy()->addDays(40)->toDateString()]);

        $this->withSession($this->identity())
            ->postJson('/apply-now/track/reschedule', ['date' => $dates[1]->toDateString()])
            ->assertOk()
            ->assertJsonPath('application.onsite_schedule', $dates[1]->format('F j, Y'));

        $this->assertSame(
            $dates[1]->toDateString(),
            $application->fresh()->onsite_scheduled_at->toDateString()
        );
    }

    public function test_applicants_can_reschedule_to_an_unconfigured_date_inside_the_period_and_lead_time(): void
    {
        $availableDate = now()->addDay()->startOfDay();
        while (! in_array($availableDate->dayOfWeekIso, [1, 2, 3, 4, 5], true)) {
            $availableDate->addDay();
        }
        $currentAppointment = OnsiteScheduler::bufferFloor()->addDays(2);
        while (! in_array($currentAppointment->dayOfWeekIso, [1, 2, 3, 4, 5], true)) {
            $currentAppointment = $currentAppointment->addDay();
        }
        SchoolYear::create([
            'academic_year' => (string) config('mmsc.academic_year'),
            'status' => SchoolYear::ACTIVE,
            'onsite_starts_on' => $availableDate->toDateString(),
            'onsite_ends_on' => $currentAppointment->copy()->addDays(20)->toDateString(),
            'onsite_daily_capacity' => 20,
            'onsite_working_days' => [1, 2, 3, 4, 5],
            'onsite_min_lead_days' => 7,
            'onsite_date_choices' => 3,
        ]);
        $application = $this->application([
            'review_status' => AdmissionApplication::REVIEW_AWAITING_ONSITE,
            'onsite_scheduled_at' => $currentAppointment->setTime(7, 0),
        ]);
        OnsiteScheduler::forgetCalendar();

        $this->withSession($this->identity())
            ->getJson('/apply-now/track/onsite-dates')
            ->assertOk()
            ->assertJsonFragment(['date' => $availableDate->toDateString()]);

        $this->withSession($this->identity())
            ->postJson('/apply-now/track/reschedule', ['date' => $availableDate->toDateString()])
            ->assertOk()
            ->assertJsonPath('application.onsite_schedule', $availableDate->format('F j, Y'));

        $this->assertSame(
            $availableDate->toDateString(),
            $application->fresh()->onsite_scheduled_at->toDateString()
        );
    }

    public function test_rescheduling_refuses_a_closed_date_inside_the_scheduling_period(): void
    {
        $closedDate = now()->addDay()->startOfDay();
        while (! in_array($closedDate->dayOfWeekIso, [1, 2, 3, 4, 5], true)) {
            $closedDate->addDay();
        }
        $currentDate = $closedDate->copy()->addWeek();
        while (! in_array($currentDate->dayOfWeekIso, [1, 2, 3, 4, 5], true)) {
            $currentDate->addDay();
        }
        SchoolYear::create([
            'academic_year' => (string) config('mmsc.academic_year'),
            'status' => SchoolYear::ACTIVE,
            'onsite_starts_on' => $closedDate->toDateString(),
            'onsite_ends_on' => $currentDate->copy()->addDays(14)->toDateString(),
            'onsite_daily_capacity' => 20,
            'onsite_working_days' => [1, 2, 3, 4, 5],
            'onsite_min_lead_days' => 7,
            'onsite_date_choices' => 3,
        ]);
        OnsiteAvailability::create([
            'academic_year' => (string) config('mmsc.academic_year'),
            'date' => $closedDate->toDateString(),
            'status' => OnsiteAvailability::UNAVAILABLE,
        ]);
        $application = $this->application([
            'review_status' => AdmissionApplication::REVIEW_AWAITING_ONSITE,
            'onsite_scheduled_at' => $currentDate->setTime(7, 0),
        ]);
        OnsiteScheduler::forgetCalendar();

        $this->withSession($this->identity())
            ->postJson('/apply-now/track/reschedule', ['date' => $closedDate->toDateString()])
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');

        $this->assertSame(
            $currentDate->toDateString(),
            $application->fresh()->onsite_scheduled_at->toDateString()
        );
    }

    public function test_a_flagged_document_appears_as_an_action_and_can_be_replaced_from_the_tracker(): void
    {
        Storage::fake('local');
        $application = $this->application(['review_status' => AdmissionApplication::REVIEW_FOR_RESUBMISSION]);

        $application->documents()->create([
            'doc_key' => 'psa',
            'original_name' => 'psa.pdf',
            'path' => 'admission-documents/1/psa.pdf',
            'status' => AdmissionDocument::FOR_RESUBMISSION,
            'flag_reason' => 'Blurry / unreadable scan',
        ]);

        $this->withSession($this->identity())
            ->get('/apply-now/track')
            ->assertOk()
            ->assertSee('Action needed from you')
            // The reason travels in the JSON boot payload, where json_encode
            // escapes the slash — match on the part that survives.
            ->assertSee('unreadable scan');

        // The tracker posts to the same endpoint the applicant flow uses, so a
        // replacement here re-opens review exactly as it does there.
        $this->withSession($this->identity())->postJson('/apply-now/documents', [
            'doc_key' => 'psa',
            'file' => UploadedFile::fake()->create('psa-v2.pdf', 200, 'application/pdf'),
        ])->assertOk();

        $application->refresh();

        $this->assertSame(AdmissionApplication::REVIEW_PENDING, $application->review_status);
        $this->assertTrue($application->resubmission);
    }

    public function test_a_junior_high_family_can_decline_a_separate_student_login(): void
    {
        $application = $this->application();

        $this->withSession($this->identity())
            ->patchJson('/apply-now/track/portal-choice', ['student_portal_opt_in' => false])
            ->assertOk()
            ->assertJsonPath('application.portal.will_issue_student', false);

        $this->assertFalse($application->fresh()->student_portal_opt_in);
    }

    public function test_the_student_login_choice_is_not_offered_at_elementary(): void
    {
        // Elementary is run through the parent; there is nothing to choose.
        $this->application(['grade_level' => 'elem']);

        $this->withSession($this->identity())
            ->patchJson('/apply-now/track/portal-choice', ['student_portal_opt_in' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_portal_opt_in');
    }

    public function test_the_choice_is_locked_once_enrollment_is_complete(): void
    {
        $this->application(['review_status' => AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED]);

        $this->withSession($this->identity())
            ->patchJson('/apply-now/track/portal-choice', ['student_portal_opt_in' => false])
            ->assertStatus(422);
    }

    public function test_declining_the_student_login_stops_the_account_being_created(): void
    {
        Mail::fake();
        config(['mmsc.admission.portal_access_enabled' => true]);

        $application = $this->withVerifiedDocuments($this->application([
            'review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            'student_portal_opt_in' => false,
        ]));

        $registrar = User::create([
            'name' => 'Registrar', 'email' => 'registrar@mmsc.edu.ph', 'password' => 'password',
            'role' => 'registrar', 'status' => 'Active',
        ]);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-enrollment")
            ->assertOk();

        $application->refresh();

        $this->assertNull($application->student_user_id, 'the family opted out of a student login');
        $this->assertNotNull($application->parent_user_id, 'the Parent Portal is never optional');
    }

    public function test_portal_accounts_are_reserved_but_inert_while_access_is_closed(): void
    {
        Mail::fake();
        config(['mmsc.admission.portal_access_enabled' => false]);

        $application = $this->withVerifiedDocuments($this->application(['review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED]));

        $registrar = User::create([
            'name' => 'Registrar', 'email' => 'registrar@mmsc.edu.ph', 'password' => 'password',
            'role' => 'registrar', 'status' => 'Active',
        ]);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/confirm-enrollment")
            ->assertOk()
            ->assertJsonPath('application.review_status', AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED);

        $student = User::find($application->fresh()->student_user_id);

        $this->assertNotNull($student, 'the account is still created and linked');
        $this->assertSame('Pending Activation', $student->status);

        // And it cannot be used: the credentials were never sent, so a sign-in
        // attempt must not land the family in a portal full of fixture data.
        // (Drop the Registrar's session first — /login is guest-only.)
        $this->post('/logout');

        $this->post('/login', ['email' => $student->email, 'password' => 'whatever'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_pending_activation_account_cannot_sign_in_even_with_the_right_password(): void
    {
        User::create([
            'name' => 'Reserved Parent',
            'email' => 'reserved.parent@gmail.com',
            'password' => 'password',
            'role' => 'parent',
            'status' => 'Pending Activation',
        ]);

        $this->post('/login', ['email' => 'reserved.parent@gmail.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
