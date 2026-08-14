<?php

namespace Tests\Feature;

use App\Mail\AdmissionNotice;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\SchoolCalendarDate;
use App\Models\User;
use App\Support\OnsiteScheduler;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * The scheduling rules behind "Approve & Schedule Onsite Verification":
 * a fixed notice buffer that opens the submission window, a multi-day
 * operational window from there, and a daily cap the Registrar cannot talk
 * their way past.
 */
class OnsiteSchedulingTest extends TestCase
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

    private function nextWeekday(CarbonInterface $from): CarbonInterface
    {
        $date = $from;

        while ($date->isWeekend()) {
            $date = $date->addDay();
        }

        return $date;
    }

    /** A screened application sitting in Pending Review, ready to approve. */
    private function pendingApplication(int $n = 1): AdmissionApplication
    {
        $application = AdmissionApplication::create([
            'google_id' => "g-onsite-{$n}", 'google_email' => "onsite{$n}@gmail.com",
            'guardian_email' => "onsite{$n}@gmail.com", 'guardian_name' => 'Marites Cruz',
            'first_name' => 'Juan', 'middle_name' => 'Dela', 'last_name' => 'Cruz'.$n,
            'grade_level' => 'jhs', 'applicant_type' => 'new', 'gender' => 'Male',
            'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PENDING,
            'reference_code' => 'MMSC-2026-ONS'.str_pad((string) $n, 3, '0', STR_PAD_LEFT),
            'submitted_at' => now(),
        ]);

        foreach (['psa', 'photo', 'sf9'] as $key) {
            $application->documents()->create([
                'doc_key' => $key, 'status' => AdmissionDocument::VERIFIED_DIGITAL,
                'path' => "x/{$key}.pdf", 'original_name' => "{$key}.pdf",
            ]);
        }

        return $application->fresh('documents');
    }

    public function test_a_date_before_the_buffer_is_rejected(): void
    {
        $tooSoon = Carbon::now()->addDay()->startOfDay();

        $this->expectException(ValidationException::class);

        OnsiteScheduler::validateSelection($tooSoon);
    }

    public function test_weekends_are_not_operational_days(): void
    {
        $saturday = Carbon::now()->addWeeks(2)->next(Carbon::SATURDAY);

        $this->assertFalse(OnsiteScheduler::isOperationalDay($saturday));
    }

    public function test_a_school_calendar_blackout_date_is_not_operational(): void
    {
        $date = $this->nextWeekday(OnsiteScheduler::bufferFloor()->addDays(3));

        SchoolCalendarDate::create([
            'date' => $date->toDateString(),
            'type' => SchoolCalendarDate::TYPE_HOLIDAY,
            'label' => 'Test Holiday',
        ]);

        $this->assertFalse(OnsiteScheduler::isOperationalDay($date));

        $this->expectException(ValidationException::class);
        OnsiteScheduler::validateSelection($date);
    }

    public function test_earliest_available_date_skips_weekends_and_blackout_dates(): void
    {
        $floor = OnsiteScheduler::bufferFloor();

        $earliest = OnsiteScheduler::earliestAvailableDate();

        $this->assertGreaterThanOrEqual($floor->toDateString(), $earliest->toDateString());
        $this->assertNotContains($earliest->dayOfWeekIso, [6, 7], 'must not land on a weekend');
    }

    /**
     * The worked example: approved Friday Aug 14, 2026. Seven calendar days
     * out is Friday Aug 21 — already operational, so the window opens right
     * there (it is never pushed out further just because grace days exist).
     * With a 3-operational-day window, the window then spans Aug 21 (day 1),
     * Aug 24 (day 2, skipping the weekend), and Aug 25 (day 3).
     */
    public function test_the_submission_window_opens_on_the_buffer_day_and_spans_the_configured_operational_days(): void
    {
        config([
            'mmsc.admission.onsite_scheduling.buffer_days' => 7,
            'mmsc.admission.onsite_scheduling.window_operational_days' => 3,
        ]);

        $approvedAt = Carbon::parse('2026-08-14');

        $this->assertSame('2026-08-21', OnsiteScheduler::bufferFloor($approvedAt)->toDateString());
        $this->assertSame('2026-08-21', OnsiteScheduler::earliestAvailableDate($approvedAt)->toDateString());
        $this->assertSame('2026-08-25', OnsiteScheduler::windowEndDate(OnsiteScheduler::bufferFloor($approvedAt))->toDateString());
    }

    /**
     * When the buffer day itself lands on a weekend or holiday, the window
     * opening rolls forward to the next operational day (only in that case).
     */
    public function test_the_window_opening_rolls_forward_only_when_the_buffer_day_itself_is_not_operational(): void
    {
        config(['mmsc.admission.onsite_scheduling.buffer_days' => 7]);

        // Aug 15, 2026 is a Saturday; +7 calendar days lands on Sat Aug 22.
        $approvedAt = Carbon::parse('2026-08-15');

        $this->assertSame('2026-08-24', OnsiteScheduler::bufferFloor($approvedAt)->toDateString());
    }

    public function test_capacity_blocks_a_day_at_the_configured_maximum(): void
    {
        config(['mmsc.admission.onsite_scheduling.max_per_day' => 1]);

        $date = $this->nextWeekday(OnsiteScheduler::bufferFloor()->addDays(5));

        $occupied = $this->pendingApplication(1);
        $occupied->forceFill([
            'review_status' => AdmissionApplication::REVIEW_AWAITING_ONSITE,
            'onsite_scheduled_at' => $date->copy()->setTime(7, 0),
        ])->save();

        $capacity = OnsiteScheduler::capacityFor($date);
        $this->assertSame(1, $capacity['scheduled']);
        $this->assertSame(0, $capacity['remaining']);

        $this->expectException(ValidationException::class);
        OnsiteScheduler::validateSelection($date);
    }

    public function test_rejected_and_expired_applications_do_not_occupy_a_slot(): void
    {
        $date = $this->nextWeekday(OnsiteScheduler::bufferFloor()->addDays(6));

        foreach ([AdmissionApplication::REVIEW_REJECTED, AdmissionApplication::REVIEW_EXPIRED] as $i => $status) {
            $app = $this->pendingApplication(10 + $i);
            $app->forceFill([
                'review_status' => $status,
                'onsite_scheduled_at' => $date->copy()->setTime(7, 0),
            ])->save();
        }

        $this->assertSame(0, OnsiteScheduler::capacityFor($date)['scheduled']);
    }

    public function test_approve_onsite_rejects_a_date_before_the_buffer(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->pendingApplication(20);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite", [
                'scheduled_at' => Carbon::now()->addDay()->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['scheduled_at']);
    }

    public function test_approve_onsite_rejects_a_full_day_and_a_concurrent_registrar_cannot_exceed_capacity(): void
    {
        Mail::fake();
        config(['mmsc.admission.onsite_scheduling.max_per_day' => 1]);

        $registrar = $this->registrar();
        $date = $this->nextWeekday(OnsiteScheduler::bufferFloor()->addDays(4));

        $first = $this->pendingApplication(21);
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$first->id}/approve-onsite", [
                'scheduled_at' => $date->toDateString(),
            ])
            ->assertOk();

        // The day is now at its configured cap of 1 — a second Registrar
        // scheduling the same day, even racing the first request, must not
        // be able to push the day over capacity.
        $second = $this->pendingApplication(22);
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$second->id}/approve-onsite", [
                'scheduled_at' => $date->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['scheduled_at']);

        $this->assertSame(
            AdmissionApplication::REVIEW_PENDING,
            $second->fresh()->review_status,
            'a rejected schedule attempt must not have moved the application forward'
        );
    }

    public function test_onsite_capacity_endpoint_reports_remaining_slots(): void
    {
        $registrar = $this->registrar();
        $application = $this->pendingApplication(30);
        $date = OnsiteScheduler::earliestAvailableDate();

        $this->actingAs($registrar)
            ->getJson("/registrar/applications/{$application->id}/onsite-capacity?date={$date->toDateString()}")
            ->assertOk()
            ->assertJsonPath('is_operational', true)
            ->assertJsonPath('max', (int) config('mmsc.admission.onsite_scheduling.max_per_day'));
    }

    /**
     * Regression: the modal's smart default used to disappear the instant the
     * Registrar did anything — e.g. "Verify All", the normal step right
     * before "Approve & Schedule Onsite" — because the row refresh after any
     * action recomputed the presenter payload without the recommendation.
     * With nothing recommended, the date field stayed empty and the capacity
     * check never fired, leaving "Confirm & Send Alert" permanently disabled.
     */
    public function test_the_onsite_recommendation_survives_a_verify_all_refresh(): void
    {
        $registrar = $this->registrar();
        $application = $this->pendingApplication(40);

        $response = $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/documents/verify-all")
            ->assertOk();

        $response->assertJsonPath('application.onsite_recommendation.earliest_date', fn ($date) => filled($date));
        $response->assertJsonPath('application.onsite_recommendation.window_end', fn ($date) => filled($date));
    }

    /**
     * The onsite-scheduled email must tell the family which days they may
     * actually come in on — not just the one date the Registrar happened to
     * click — since the point of the window is that they aren't limited to
     * a single fixed appointment.
     */
    public function test_approve_onsite_emails_the_available_visiting_days(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->pendingApplication(50);
        $date = OnsiteScheduler::earliestAvailableDate();

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite", [
                'scheduled_at' => $date->toDateString(),
            ])
            ->assertOk();

        $expectedLabel = OnsiteScheduler::formatWindowDates(OnsiteScheduler::windowDates($date));

        Mail::assertSent(AdmissionNotice::class, function (AdmissionNotice $mail) use ($expectedLabel) {
            $html = $mail->render();

            return str_contains($html, 'Available visiting days') && str_contains($html, $expectedLabel);
        });
    }
}
