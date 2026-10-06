<?php

namespace Tests\Feature;

use App\Mail\AdmissionNotice;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\OnsiteAvailability;
use App\Models\SchoolCalendarDate;
use App\Models\SchoolYear;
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
 * the fixed preparation lead time, scheduling period, date-specific overrides
 * and a daily cap the Registrar cannot talk their way past.
 */
class OnsiteSchedulingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SchoolYear::create([
            'academic_year' => (string) config('mmsc.academic_year'),
            'status' => SchoolYear::ACTIVE,
            'onsite_starts_on' => '2026-01-01',
            'onsite_ends_on' => '2027-12-31',
            'onsite_daily_capacity' => (int) config('mmsc.admission.onsite_scheduling.max_per_day'),
        ]);

        OnsiteScheduler::forgetCalendar();
        OnsiteScheduler::forgetOccupancy();
    }

    private function configureOnsitePeriod(string $start, string $end): void
    {
        SchoolYear::query()
            ->where('academic_year', (string) config('mmsc.academic_year'))
            ->firstOrFail()
            ->forceFill([
                'onsite_starts_on' => $start,
                'onsite_ends_on' => $end,
            ])
            ->save();
    }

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

    private function nextOperationalDay(CarbonInterface $from): CarbonInterface
    {
        $date = $from;

        while (! in_array($date->dayOfWeekIso, OnsiteScheduler::workingDays(), true)) {
            $date = $date->addDay();
        }

        return $date;
    }

    private function addAvailability(CarbonInterface $date, ?int $capacity = null): OnsiteAvailability
    {
        return OnsiteAvailability::create([
            'academic_year' => (string) config('mmsc.academic_year'),
            'date' => $date->toDateString(),
            'max_capacity' => $capacity,
            'status' => OnsiteAvailability::AVAILABLE,
        ]);
    }

    private function addAvailableDates(CarbonInterface $from, int $count = 3, ?int $capacity = null): array
    {
        $dates = [];
        $date = Carbon::parse($from)->startOfDay();
        while (count($dates) < $count) {
            if (in_array($date->dayOfWeekIso, OnsiteScheduler::workingDays(), true)) {
                $dates[] = $date->copy();
                $this->addAvailability($date, $capacity);
            }
            $date->addDay();
        }

        return $dates;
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
        $date = $this->nextOperationalDay(OnsiteScheduler::bufferFloor()->addDays(3));
        $this->addAvailability($date);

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
        $dates = $this->addAvailableDates($floor, 8);
        SchoolCalendarDate::create([
            'date' => $dates[0]->toDateString(),
            'type' => SchoolCalendarDate::TYPE_HOLIDAY,
            'label' => 'Test Holiday',
        ]);

        $earliest = OnsiteScheduler::earliestAvailableDate();

        $this->assertGreaterThanOrEqual($floor->toDateString(), $earliest->toDateString());
        $this->assertNotSame($dates[0]->toDateString(), $earliest->toDateString(), 'must skip the first configured date because it is a blackout');
        $this->assertContains($earliest->dayOfWeekIso, OnsiteScheduler::workingDays());
    }

    /**
     * The fixed lead-time floor is not rounded to a weekday. The first
     * configured eligible date on or after that floor is selected instead.
     */
    public function test_the_fixed_lead_time_floor_selects_the_first_configured_working_date_after_it(): void
    {
        config([
            'mmsc.admission.onsite_scheduling.buffer_days' => 7,
            'mmsc.admission.onsite_scheduling.operating_days' => [1, 2, 3, 4],
        ]);

        $approvedAt = Carbon::parse('2026-08-14');
        $dates = $this->addAvailableDates(Carbon::parse('2026-08-21'), 3);

        $this->assertSame('2026-08-21', OnsiteScheduler::bufferFloor($approvedAt)->toDateString());
        $this->assertSame($dates[0]->toDateString(), OnsiteScheduler::earliestAvailableDate(OnsiteScheduler::bufferFloor($approvedAt))->toDateString());
        $this->assertSame('2026-08-24', OnsiteScheduler::earliestAvailableDate(OnsiteScheduler::bufferFloor($approvedAt))->toDateString());
    }

    public function test_period_dates_are_recommended_in_date_order_not_override_creation_order(): void
    {
        Carbon::setTestNow('2026-10-05 09:00:00');
        $this->configureOnsitePeriod('2026-10-12', '2026-11-01');
        config([
            'mmsc.admission.onsite_scheduling.buffer_days' => 0,
            'mmsc.admission.onsite_scheduling.operating_days' => [1, 2, 3, 4],
        ]);

        try {
            $this->addAvailability(Carbon::parse('2026-10-26'));
            $this->addAvailability(Carbon::parse('2026-10-12'));

            $this->assertSame(
                '2026-10-12',
                OnsiteScheduler::recommendation()['earliest_date'],
                'the earliest saved appointment date must be selected even when it was added later',
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_regular_dates_in_the_period_are_available_without_individual_date_configuration(): void
    {
        Carbon::setTestNow('2026-10-06 09:00:00');
        $this->configureOnsitePeriod('2026-10-01', '2026-11-01');
        config([
            'mmsc.admission.onsite_scheduling.buffer_days' => 7,
            'mmsc.admission.onsite_scheduling.operating_days' => [1, 2, 3, 4],
        ]);

        try {
            $this->addAvailability(Carbon::parse('2026-10-06'));
            $this->addAvailability(Carbon::parse('2026-10-23'));

            $recommendation = OnsiteScheduler::recommendation();

            $this->assertSame('2026-10-13', $recommendation['earliest_date']);
            $this->assertSame(
                ['2026-10-13', '2026-10-14', '2026-10-15'],
                array_column($recommendation['eligible_dates'], 'date'),
            );

            $application = $this->pendingApplication(60);
            $this->actingAs($this->registrar())
                ->postJson("/registrar/applications/{$application->id}/approve-onsite", [])
                ->assertOk();

            $this->assertSame('2026-10-13', $application->fresh()->onsite_scheduled_at->toDateString());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_saved_date_is_retained_but_the_period_supplies_the_next_lead_time_eligible_day(): void
    {
        Carbon::setTestNow('2026-10-05 09:00:00');
        $this->configureOnsitePeriod('2026-10-01', '2026-11-01');
        config([
            'mmsc.admission.onsite_scheduling.buffer_days' => 7,
            'mmsc.admission.onsite_scheduling.operating_days' => [1, 2, 3, 4],
        ]);

        try {
            $savedDate = Carbon::parse('2026-10-12');
            $slot = $this->addAvailability($savedDate, 100);

            $this->assertSame('2026-10-12', OnsiteScheduler::recommendation()['earliest_date']);
            $this->assertSame('2026-10-12', $slot->fresh()->date->toDateString());

            Carbon::setTestNow('2026-10-06 09:00:00');
            $recommendation = OnsiteScheduler::recommendation();

            $this->assertSame('2026-10-13', $recommendation['earliest_date']);
            $this->assertSame('2026-10-12', $slot->fresh()->date->toDateString(), 'the configured date remains saved as an override');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_the_buffer_floor_remains_exact_even_when_it_falls_on_a_weekend(): void
    {
        config(['mmsc.admission.onsite_scheduling.buffer_days' => 7]);

        // Aug 15, 2026 is a Saturday; +7 calendar days lands on Sat Aug 22.
        $approvedAt = Carbon::parse('2026-08-15');

        $this->assertSame('2026-08-22', OnsiteScheduler::bufferFloor($approvedAt)->toDateString());
    }

    public function test_capacity_blocks_a_day_at_the_configured_maximum(): void
    {
        config(['mmsc.admission.onsite_scheduling.max_per_day' => 1]);

        $date = $this->nextOperationalDay(OnsiteScheduler::bufferFloor()->addDays(5));
        $this->addAvailability($date, 1);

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

    public function test_capacity_counts_only_the_active_academic_year(): void
    {
        $date = $this->nextOperationalDay(OnsiteScheduler::bufferFloor());
        $this->addAvailability($date, 1);
        $oldYear = $this->pendingApplication(2);
        $oldYear->forceFill([
            'academic_year' => '2025-2026',
            'review_status' => AdmissionApplication::REVIEW_AWAITING_ONSITE,
            'onsite_scheduled_at' => $date->copy()->setTime(7, 0),
        ])->save();

        $capacity = OnsiteScheduler::capacityFor($date);

        $this->assertSame(0, $capacity['scheduled']);
        $this->assertSame(1, $capacity['remaining']);
    }

    public function test_rejected_and_expired_applications_do_not_occupy_a_slot(): void
    {
        $date = $this->nextOperationalDay(OnsiteScheduler::bufferFloor()->addDays(6));
        $this->addAvailability($date);

        foreach ([AdmissionApplication::REVIEW_REJECTED, AdmissionApplication::REVIEW_EXPIRED] as $i => $status) {
            $app = $this->pendingApplication(10 + $i);
            $app->forceFill([
                'review_status' => $status,
                'onsite_scheduled_at' => $date->copy()->setTime(7, 0),
            ])->save();
        }

        $this->assertSame(0, OnsiteScheduler::capacityFor($date)['scheduled']);
    }

    public function test_approve_onsite_ignores_a_manual_date_and_assigns_the_earliest_eligible_slot(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->pendingApplication(20);
        $dates = $this->addAvailableDates(OnsiteScheduler::bufferFloor(), 3);

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite", [
                'scheduled_at' => Carbon::now()->addDay()->toDateString(),
            ])
            ->assertOk();

        $this->assertSame(
            $dates[0]->toDateString(),
            $application->fresh()->onsite_scheduled_at->toDateString(),
            'the submitted date must not override automatic assignment'
        );
    }

    public function test_approve_onsite_rejects_a_full_day_and_a_concurrent_registrar_cannot_exceed_capacity(): void
    {
        Mail::fake();
        config(['mmsc.admission.onsite_scheduling.max_per_day' => 1]);

        $registrar = $this->registrar();
        $date = $this->nextOperationalDay(OnsiteScheduler::bufferFloor());
        $this->configureOnsitePeriod($date->toDateString(), $date->toDateString());
        $this->addAvailability($date, 1);

        $first = $this->pendingApplication(21);
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$first->id}/approve-onsite", [
            ])
            ->assertOk();

        // The day is now at its configured cap of 1 — a second Registrar
        // scheduling the same day, even racing the first request, must not
        // be able to push the day over capacity.
        $second = $this->pendingApplication(22);
        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$second->id}/approve-onsite", [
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
        $date = $this->nextOperationalDay(OnsiteScheduler::bufferFloor());
        $this->addAvailability($date);
        $date = OnsiteScheduler::earliestAvailableDate();

        $this->actingAs($registrar)
            ->getJson("/registrar/applications/{$application->id}/onsite-capacity?date={$date->toDateString()}")
            ->assertOk()
            ->assertJsonPath('is_operational', true)
            ->assertJsonPath('is_eligible', true)
            ->assertJsonPath('max', (int) config('mmsc.admission.onsite_scheduling.max_per_day'));
    }

    public function test_capacity_endpoint_distinguishes_an_operating_day_from_a_lead_time_eligible_date(): void
    {
        Carbon::setTestNow('2026-10-05 09:00:00');
        config([
            'mmsc.admission.onsite_scheduling.buffer_days' => 8,
            'mmsc.admission.onsite_scheduling.operating_days' => [1, 2, 3, 4],
        ]);
        $this->configureOnsitePeriod('2026-10-01', '2026-11-01');
        SchoolYear::query()
            ->where('academic_year', (string) config('mmsc.academic_year'))
            ->update(['onsite_min_lead_days' => 8]);
        OnsiteScheduler::forgetCalendar();

        try {
            $registrar = $this->registrar();
            $application = $this->pendingApplication(31);
            $date = Carbon::parse('2026-10-12');
            $this->addAvailability($date);

            $this->actingAs($registrar)
                ->getJson("/registrar/applications/{$application->id}/onsite-capacity?date={$date->toDateString()}")
                ->assertOk()
                ->assertJsonPath('is_operational', true)
                ->assertJsonPath('is_eligible', false)
                ->assertJsonPath('reason_if_blocked', 'Before the required preparation lead time.');
        } finally {
            Carbon::setTestNow();
        }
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
        $this->addAvailableDates(OnsiteScheduler::bufferFloor());

        $response = $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/documents/verify-all")
            ->assertOk();

        $response->assertJsonPath('application.onsite_recommendation.earliest_date', fn ($date) => filled($date));
        $response->assertJsonPath('application.onsite_recommendation.eligible_dates', fn ($dates) => count($dates) === 3);
    }

    /** The email confirms the exact appointment automatically assigned by the system. */
    public function test_approve_onsite_emails_the_automatically_assigned_date(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->pendingApplication(50);
        $dates = $this->addAvailableDates(OnsiteScheduler::bufferFloor());

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite", [
            ])
            ->assertOk();

        $expectedLabel = $dates[0]->format('l, F j, Y');
        Mail::assertSent(AdmissionNotice::class, function (AdmissionNotice $mail) use ($expectedLabel) {
            $html = $mail->render();

            return str_contains($html, 'system has assigned') && str_contains($html, $expectedLabel);
        });
    }

    public function test_student_filled_application_notice_goes_to_and_addresses_the_applicant(): void
    {
        Mail::fake();
        $registrar = $this->registrar();
        $application = $this->pendingApplication(51);
        $application->forceFill([
            'filler_type' => 'student',
            'google_email' => 'student.applicant@example.com',
            'google_name' => 'Student Account',
            'guardian_email' => 'guardian@example.com',
            'guardian_name' => 'Guardian Name',
        ])->save();
        $this->addAvailableDates(OnsiteScheduler::bufferFloor());

        $this->actingAs($registrar)
            ->postJson("/registrar/applications/{$application->id}/approve-onsite")
            ->assertOk();

        Mail::assertSent(AdmissionNotice::class, function (AdmissionNotice $mail) {
            $html = $mail->render();

            return $mail->hasTo('student.applicant@example.com')
                && ! $mail->hasTo('guardian@example.com')
                && str_contains($html, 'Dear Juan Dela Cruz51,')
                && ! str_contains($html, 'Dear Guardian Name,');
        });
    }
}
