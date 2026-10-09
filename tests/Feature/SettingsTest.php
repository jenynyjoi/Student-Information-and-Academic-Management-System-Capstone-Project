<?php

namespace Tests\Feature;

use App\Mail\AdminSystemNotification;
use App\Mail\PasswordChangedNotification;
use App\Models\AdmissionApplication;
use App\Models\AuditLog;
use App\Models\DocumentRequirement;
use App\Models\EnrollmentPeriod;
use App\Models\NotificationSetting;
use App\Models\OnsiteAvailability;
use App\Models\SchoolCalendarDate;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Support\SchoolCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * School-wide settings, and the header search.
 *
 * Two rules run through the whole file. **Settings defines rules and performs
 * no operation** — nothing here enrols a learner, assesses a peso or clears an
 * office. And **an unconfigured setting changes nothing**: every value has a
 * working default, so a school that never opens this screen behaves exactly as
 * it did before the screen existed.
 */
class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SchoolCalendar::forget();
    }

    private function registrar(): User
    {
        return User::firstOrCreate(
            ['email' => 'registrar@mmsc.edu.ph'],
            ['name' => 'Ma. Rosario Cruz', 'password' => 'password', 'role' => 'registrar', 'status' => 'Active'],
        );
    }

    private function year(array $attributes = []): SchoolYear
    {
        return SchoolYear::create(array_merge([
            'academic_year' => '2026-2027',
            'status' => SchoolYear::ACTIVE,
        ], $attributes));
    }

    /* ---------------- role gating ---------------- */

    public function test_only_a_registrar_can_reach_settings(): void
    {
        $outsider = User::create([
            'name' => 'S', 'email' => 's@mmsc.edu.ph', 'password' => 'password',
            'role' => 'student', 'status' => 'Active',
        ]);

        $this->actingAs($outsider)->getJson('/registrar/settings')->assertStatus(403);
        $this->actingAs($outsider)->postJson('/registrar/settings/years', ['academic_year' => '2027-2028'])->assertStatus(403);
        $this->actingAs($outsider)->getJson('/registrar/search?q=cruz')->assertStatus(403);
    }

    /* ---------------- the boundary ---------------- */

    /**
     * The line the whole module is drawn around. Settings may write dates,
     * requirements and notification switches — and nothing that enrols a
     * learner, moves money, or clears an office.
     */
    public function test_no_settings_route_performs_an_operation(): void
    {
        $names = collect(Route::getRoutes())
            ->map(fn ($r) => (string) $r->getName())
            ->filter(fn (string $n) => str_starts_with($n, 'registrar.settings.'))
            ->values();

        $this->assertNotEmpty($names, 'the settings routes should exist');

        foreach ($names as $name) {
            foreach (['enrol', 'enroll', 'assess', 'payment', 'charge', 'clear', 'promote', 'discount', 'surcharge'] as $verb) {
                $this->assertStringNotContainsString(
                    $verb,
                    $name,
                    "Settings defines rules — {$name} looks like it performs an operation.",
                );
            }
        }
    }

    /* ---------------- 1. school year and terms ---------------- */

    public function test_with_no_school_year_configured_the_system_falls_back_to_config(): void
    {
        $this->assertSame(0, SchoolYear::count());

        $this->assertSame(
            config('mmsc.academic_year'),
            SchoolCalendar::activeAcademicYear(),
            'an unconfigured Settings must leave the system exactly as it was',
        );
    }

    public function test_the_active_school_year_is_what_the_system_files_under(): void
    {
        $this->year(['academic_year' => '2030-2031']);
        SchoolCalendar::forget();

        $this->assertSame('2030-2031', SchoolCalendar::activeAcademicYear());
    }

    public function test_onsite_dates_obey_the_period_and_working_day_rule_unless_overridden(): void
    {
        $start = Carbon::now()->addDays(10)->startOfDay();
        $end = $start->copy()->addDays(20);
        $year = $this->year([
            'onsite_starts_on' => $start->toDateString(),
            'onsite_ends_on' => $end->toDateString(),
        ]);
        $offRule = $start->copy();
        while (in_array($offRule->dayOfWeekIso, config('mmsc.admission.onsite_scheduling.operating_days'), true)) {
            $offRule->addDay();
        }

        $base = [
            'academic_year' => $year->academic_year,
            'date' => $offRule->toDateString(),
            'max_capacity' => null,
            'status' => OnsiteAvailability::AVAILABLE,
            'working_day_override' => false,
            'note' => '',
            'reason' => 'Adding next appointment date',
        ];

        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/onsite/dates', $base)
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');

        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/onsite/dates', [
                ...$base,
                'working_day_override' => true,
            ])
            ->assertOk();

        $this->assertTrue(OnsiteAvailability::query()
            ->where('academic_year', $year->academic_year)
            ->whereDate('date', $offRule->toDateString())
            ->value('working_day_override'));

        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/onsite/dates', [
                ...$base,
                'working_day_override' => true,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');

        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/onsite/dates', [
                ...$base,
                'working_day_override' => true,
                'date' => $start->copy()->subDay()->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');
    }

    public function test_a_past_single_day_calendar_closure_does_not_block_later_onsite_dates(): void
    {
        $date = Carbon::now()->addDays(14)->startOfDay();
        while (! in_array($date->dayOfWeekIso, config('mmsc.admission.onsite_scheduling.operating_days'), true)) {
            $date->addDay();
        }
        $year = $this->year([
            'onsite_starts_on' => Carbon::now()->addDays(7)->toDateString(),
            'onsite_ends_on' => $date->copy()->addDays(14)->toDateString(),
        ]);
        SchoolCalendarDate::create([
            'date' => $date->copy()->subDays(7)->toDateString(),
            'type' => SchoolCalendarDate::TYPE_HOLIDAY,
            'label' => 'Past one-day holiday',
        ]);

        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/onsite/dates', [
                'academic_year' => $year->academic_year,
                'date' => $date->toDateString(),
                'max_capacity' => null,
                'status' => OnsiteAvailability::AVAILABLE,
                'working_day_override' => false,
                'note' => '',
                'reason' => 'Adding an available appointment date',
            ])
            ->assertOk();
    }

    public function test_a_multi_day_calendar_closure_blocks_onsite_dates_only_inside_its_range(): void
    {
        $date = Carbon::now()->addDays(14)->startOfDay();
        while (! in_array($date->dayOfWeekIso, config('mmsc.admission.onsite_scheduling.operating_days'), true)) {
            $date->addDay();
        }
        $year = $this->year([
            'onsite_starts_on' => $date->toDateString(),
            'onsite_ends_on' => $date->copy()->addDays(14)->toDateString(),
        ]);
        SchoolCalendarDate::create([
            'date' => $date->copy()->subDay()->toDateString(),
            'ends_on' => $date->copy()->addDay()->toDateString(),
            'type' => SchoolCalendarDate::TYPE_SCHOOL_HOLIDAY,
            'label' => 'Three-day school closure',
        ]);

        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/onsite/dates', [
                'academic_year' => $year->academic_year,
                'date' => $date->toDateString(),
                'max_capacity' => null,
                'status' => OnsiteAvailability::AVAILABLE,
                'working_day_override' => false,
                'note' => '',
                'reason' => 'Adding an available appointment date',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');

        $afterClosure = $date->copy()->addDays(2);
        while (! in_array($afterClosure->dayOfWeekIso, config('mmsc.admission.onsite_scheduling.operating_days'), true)) {
            $afterClosure->addDay();
        }
        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/onsite/dates', [
                'academic_year' => $year->academic_year,
                'date' => $afterClosure->toDateString(),
                'max_capacity' => null,
                'status' => OnsiteAvailability::AVAILABLE,
                'working_day_override' => false,
                'note' => '',
                'reason' => 'Adding an available appointment date',
            ])
            ->assertOk();
    }

    public function test_saving_onsite_schedule_records_the_full_change_and_reason(): void
    {
        $year = $this->year();
        $reason = 'Updating the onsite schedule for the new school year after confirming dates with the Registrar.';

        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/onsite', [
                'academic_year' => $year->academic_year,
                'period_start' => '2026-10-05',
                'period_end' => '2026-12-18',
                'daily_capacity' => 40,
                'working_days' => [1, 2, 3, 4, 5],
                'lead_days' => 7,
                'date_choices' => 3,
                'reason' => $reason,
            ])
            ->assertOk();

        $year->refresh();
        $this->assertSame('2026-10-05', $year->onsite_starts_on->toDateString());
        $this->assertSame('2026-12-18', $year->onsite_ends_on->toDateString());
        $this->assertSame(40, $year->onsite_daily_capacity);

        $entry = AuditLog::query()
            ->where('subject', 'Settings — Onsite Scheduling')
            ->latest('id')
            ->firstOrFail();

        $this->assertStringContainsString('"previous"', $entry->action);
        $this->assertStringContainsString('"new"', $entry->action);
        $this->assertStringContainsString($reason, $entry->action);
        $this->assertGreaterThan(255, strlen($entry->action));
    }

    public function test_onsite_dates_cannot_be_removed_when_booked_but_can_be_closed_without_moving_the_appointment(): void
    {
        $date = Carbon::now()->addDays(14)->startOfDay();
        while (! in_array($date->dayOfWeekIso, config('mmsc.admission.onsite_scheduling.operating_days'), true)) {
            $date->addDay();
        }
        $year = $this->year([
            'onsite_starts_on' => $date->toDateString(),
            'onsite_ends_on' => $date->copy()->addDays(10)->toDateString(),
        ]);
        $availability = OnsiteAvailability::create([
            'academic_year' => $year->academic_year,
            'date' => $date->toDateString(),
            'status' => OnsiteAvailability::AVAILABLE,
        ]);
        $application = AdmissionApplication::create([
            'google_id' => 'settings-onsite',
            'google_email' => 'onsite@gmail.com',
            'academic_year' => $year->academic_year,
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_AWAITING_ONSITE,
            'onsite_scheduled_at' => $date->copy()->setTime(7, 0),
        ]);

        $this->actingAs($this->registrar())
            ->deleteJson("/registrar/settings/onsite/dates/{$availability->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');

        $this->actingAs($this->registrar())
            ->patchJson("/registrar/settings/onsite/dates/{$availability->id}", [
                'date' => $date->toDateString(),
                'max_capacity' => null,
                'status' => OnsiteAvailability::UNAVAILABLE,
                'working_day_override' => false,
                'note' => 'Closed to new appointments',
                'reason' => 'Closing this appointment date',
            ])
            ->assertOk();

        $this->assertSame($date->toDateString(), $application->fresh()->onsite_scheduled_at->toDateString());
        $this->assertSame(OnsiteAvailability::UNAVAILABLE, $availability->fresh()->status);
    }

    public function test_an_unbooked_onsite_date_can_be_deleted_without_a_reason(): void
    {
        $date = Carbon::now()->addDays(14)->startOfDay();
        $year = $this->year();
        $availability = OnsiteAvailability::create([
            'academic_year' => $year->academic_year,
            'date' => $date->toDateString(),
            'status' => OnsiteAvailability::AVAILABLE,
        ]);

        $this->actingAs($this->registrar())
            ->deleteJson("/registrar/settings/onsite/dates/{$availability->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Onsite appointment date removed.');

        $this->assertDatabaseMissing('onsite_availabilities', ['id' => $availability->id]);
        $this->assertDatabaseHas('audit_logs', [
            'subject' => 'Settings — Onsite Scheduling',
            'kind' => 'settings',
            'severity' => 'warning',
        ]);
        $this->assertStringContainsString(
            $date->toDateString(),
            AuditLog::query()->where('subject', 'Settings — Onsite Scheduling')->latest('id')->value('action')
        );
    }

    public function test_a_school_year_has_to_span_two_consecutive_years(): void
    {
        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/years', ['academic_year' => '2027-2029'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('academic_year');

        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/years', ['academic_year' => 'next year'])
            ->assertStatus(422);
    }

    public function test_a_new_school_year_starts_in_planning_and_changes_nothing(): void
    {
        $this->year(['academic_year' => '2026-2027']);
        SchoolCalendar::forget();

        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/years', ['academic_year' => '2027-2028'])
            ->assertOk();

        $this->assertSame(SchoolYear::PLANNING, SchoolYear::where('academic_year', '2027-2028')->value('status'));

        SchoolCalendar::forget();
        $this->assertSame('2026-2027', SchoolCalendar::activeAcademicYear(), 'adding a year must not move the school');
    }

    /**
     * Activating moves every screen in the system at once, so it closes the
     * outgoing year in the same breath — two active years would leave the
     * application reading whichever the database happened to return first.
     */
    public function test_activating_a_year_closes_the_previous_one(): void
    {
        $current = $this->year(['academic_year' => '2026-2027']);
        $next = SchoolYear::create(['academic_year' => '2027-2028', 'status' => SchoolYear::PLANNING]);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/settings/years/{$next->id}/activate")
            ->assertOk();

        $this->assertSame(SchoolYear::CLOSED, $current->fresh()->status);
        $this->assertSame(SchoolYear::ACTIVE, $next->fresh()->status);
        $this->assertSame(1, SchoolYear::where('status', SchoolYear::ACTIVE)->count());

        SchoolCalendar::forget();
        $this->assertSame('2027-2028', SchoolCalendar::activeAcademicYear());

        $entry = AuditLog::where('kind', 'settings')->latest('id')->first();
        $this->assertSame('warning', $entry->severity, 'moving the whole application is not an info-level act');
        $this->assertStringContainsString('2027-2028', $entry->action);
    }

    public function test_a_closed_year_cannot_be_reactivated(): void
    {
        $closed = $this->year(['academic_year' => '2024-2025', 'status' => SchoolYear::CLOSED]);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/settings/years/{$closed->id}/activate")
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_the_calendar_has_to_describe_a_year_that_runs_forwards(): void
    {
        $year = $this->year();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->patchJson("/registrar/settings/years/{$year->id}", ['starts_on' => '2026-06-01', 'ends_on' => '2026-03-01'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('ends_on');

        $this->actingAs($registrar)
            ->patchJson("/registrar/settings/years/{$year->id}", [
                'starts_on' => '2026-06-01', 'ends_on' => '2027-03-31',
                'term_1_ends_on' => '2026-12-01', 'term_2_ends_on' => '2026-09-01',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('term_2_ends_on');
    }

    public function test_a_term_boundary_cannot_fall_outside_the_school_year(): void
    {
        $year = $this->year();

        $this->actingAs($this->registrar())
            ->patchJson("/registrar/settings/years/{$year->id}", [
                'starts_on' => '2026-06-01', 'ends_on' => '2027-03-31', 'term_1_ends_on' => '2027-06-01',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('term_1_ends_on');
    }

    /**
     * Term 3 ends when the school year does. Storing it twice would give the
     * system two copies of one boundary, and they would eventually disagree.
     */
    public function test_term_three_ends_with_the_school_year_and_is_not_stored_twice(): void
    {
        $year = $this->year(['ends_on' => '2027-03-31', 'term_1_ends_on' => '2026-09-30', 'term_2_ends_on' => '2026-12-18']);

        $this->assertArrayNotHasKey('term_3_ends_on', $year->getAttributes());
        $this->assertSame('2027-03-31', $year->termBoundaries()['term3']->toDateString());
    }

    public function test_the_term_calendar_the_registrar_sets_drives_the_current_term(): void
    {
        $this->year([
            'starts_on' => '2026-06-01', 'ends_on' => '2027-03-31',
            'term_1_ends_on' => '2026-09-30', 'term_2_ends_on' => '2026-12-18',
        ]);

        SchoolCalendar::forget();

        $this->assertSame(
            ['term1' => '2026-09-30', 'term2' => '2026-12-18', 'term3' => '2027-03-31'],
            SchoolCalendar::termBoundaries(),
        );
    }

    public function test_an_unset_term_calendar_is_reported_rather_than_guessed(): void
    {
        $year = $this->year();

        $this->assertFalse($year->hasTermCalendar());
        $this->assertNull(SchoolCalendar::termBoundaries()['term1']);
    }

    /**
     * The mockup carried an EOSY_CLOSING school-year status. It is deliberately
     * not one of the three: end-of-year already has its own workflow, and a
     * second school-wide mode is one more thing every screen has to understand.
     */
    public function test_there_are_three_school_year_statuses_and_no_eosy_mode(): void
    {
        $this->assertSame(
            ['planning', 'active', 'closed'],
            array_keys(SchoolYear::STATUS_LABELS),
        );
    }

    /* ---------------- 2. enrollment periods ---------------- */

    public function test_an_unset_window_is_open_because_nobody_has_closed_it(): void
    {
        $this->year();
        SchoolCalendar::forget();

        $this->assertTrue(SchoolCalendar::periodIsOpen(EnrollmentPeriod::RE_ENROLLMENT));
        $this->assertNull(SchoolCalendar::periodClosedMessage(EnrollmentPeriod::RE_ENROLLMENT));
    }

    public function test_a_window_state_is_derived_from_its_dates(): void
    {
        $year = $this->year();

        $scheduled = EnrollmentPeriod::create([
            'school_year_id' => $year->id, 'period_key' => EnrollmentPeriod::RESERVATION,
            'opens_on' => now()->addWeek(), 'closes_on' => now()->addWeeks(3),
        ]);
        $open = EnrollmentPeriod::create([
            'school_year_id' => $year->id, 'period_key' => EnrollmentPeriod::REGULAR,
            'opens_on' => now()->subDay(), 'closes_on' => now()->addDay(),
        ]);
        $closed = EnrollmentPeriod::create([
            'school_year_id' => $year->id, 'period_key' => EnrollmentPeriod::LATE,
            'opens_on' => now()->subWeeks(3), 'closes_on' => now()->subWeek(),
        ]);
        $unset = EnrollmentPeriod::create([
            'school_year_id' => $year->id, 'period_key' => EnrollmentPeriod::RE_ENROLLMENT,
        ]);

        $this->assertSame(EnrollmentPeriod::SCHEDULED, $scheduled->state());
        $this->assertSame(EnrollmentPeriod::OPEN, $open->state());
        $this->assertSame(EnrollmentPeriod::CLOSED, $closed->state());
        $this->assertSame(EnrollmentPeriod::UNSET, $unset->state(), 'no dates is not the same as closed');
    }

    public function test_a_window_needs_both_ends_or_neither(): void
    {
        $year = $this->year();

        $this->actingAs($this->registrar())
            ->postJson("/registrar/settings/years/{$year->id}/periods", [
                'period_key' => EnrollmentPeriod::REGULAR, 'opens_on' => '2027-05-04',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('closes_on');

        $this->actingAs($this->registrar())
            ->postJson("/registrar/settings/years/{$year->id}/periods", [
                'period_key' => EnrollmentPeriod::REGULAR, 'opens_on' => '2027-06-12', 'closes_on' => '2027-05-04',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('closes_on');
    }

    public function test_clearing_both_dates_removes_the_window_rather_than_storing_a_blank_one(): void
    {
        $year = $this->year();
        EnrollmentPeriod::create([
            'school_year_id' => $year->id, 'period_key' => EnrollmentPeriod::REGULAR,
            'opens_on' => '2027-05-04', 'closes_on' => '2027-06-12',
        ]);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/settings/years/{$year->id}/periods", [
                'period_key' => EnrollmentPeriod::REGULAR, 'opens_on' => null, 'closes_on' => null,
            ])
            ->assertOk();

        $this->assertSame(0, $year->periods()->count());
    }

    /**
     * The one gate Settings puts on a family action — and the message names the
     * dates, because "enrollment is closed" with no date is what generates a
     * phone call.
     */
    public function test_a_closed_window_says_which_dates_it_ran_between(): void
    {
        $year = $this->year();

        EnrollmentPeriod::create([
            'school_year_id' => $year->id, 'period_key' => EnrollmentPeriod::RE_ENROLLMENT,
            'opens_on' => now()->subWeeks(3), 'closes_on' => now()->subWeek(),
        ]);

        SchoolCalendar::forget();

        $message = SchoolCalendar::periodClosedMessage(EnrollmentPeriod::RE_ENROLLMENT);

        $this->assertNotNull($message);
        $this->assertStringContainsString(now()->subWeek()->format('F j, Y'), $message);
        $this->assertStringContainsString('Registrar', $message);
    }

    /**
     * Money stays with Accounting. The mockup tied a discount to Early
     * Registration and a surcharge to Late Enrollment; a fee configured on this
     * screen would be a figure the office that collects it never agreed.
     */
    public function test_a_window_carries_no_money(): void
    {
        $columns = Schema::getColumnListing('enrollment_periods');

        foreach (['amount', 'discount', 'surcharge', 'fee', 'percent'] as $forbidden) {
            foreach ($columns as $column) {
                $this->assertStringNotContainsString($forbidden, $column, 'Accounting owns money, not Settings');
            }
        }
    }

    /* ---------------- 3. requirements ---------------- */

    public function test_with_no_rules_the_derived_checklist_is_unchanged(): void
    {
        $application = AdmissionApplication::create([
            'google_id' => 'g-1', 'google_email' => 'p@gmail.com', 'guardian_email' => 'p@gmail.com',
            'first_name' => 'Ana', 'last_name' => 'Lim', 'grade_level' => 'jhs',
            'applicant_type' => 'new', 'academic_year' => '2026-2027',
        ]);

        $keys = collect($application->documentChecklist())->pluck('key')->all();

        $this->assertSame(['psa', 'photo', 'sf9'], $keys, 'an empty requirements table must change nothing');
    }

    public function test_a_configured_rule_adds_a_document_to_the_checklist(): void
    {
        DocumentRequirement::create([
            'doc_key' => 'moral', 'grade_level' => 'Grade 7', 'is_required' => true,
        ]);

        SchoolCalendar::forget();

        $application = AdmissionApplication::create([
            'google_id' => 'g-2', 'google_email' => 'p2@gmail.com', 'guardian_email' => 'p2@gmail.com',
            'first_name' => 'Ben', 'last_name' => 'Cruz', 'grade_level' => 'jhs',
            'applicant_type' => 'new', 'academic_year' => '2026-2027',
        ]);

        $keys = collect($application->documentChecklist())->pluck('key')->all();

        $this->assertContains('moral', $keys);
    }

    public function test_a_rule_can_mark_a_derived_document_optional(): void
    {
        DocumentRequirement::create(['doc_key' => 'photo', 'is_required' => false]);
        SchoolCalendar::forget();

        $application = AdmissionApplication::create([
            'google_id' => 'g-3', 'google_email' => 'p3@gmail.com', 'guardian_email' => 'p3@gmail.com',
            'first_name' => 'Cara', 'last_name' => 'Reyes', 'grade_level' => 'elem',
            'applicant_type' => 'new', 'academic_year' => '2026-2027',
        ]);

        $photo = collect($application->documentChecklist())->firstWhere('key', 'photo');

        $this->assertNotNull($photo);
        $this->assertFalse($photo['required']);
    }

    /**
     * A rule written against a narrow scope is a deliberate exception to the
     * broad one. Reading them in any other order would make the exception
     * unwritable.
     */
    public function test_the_most_specific_scope_wins(): void
    {
        DocumentRequirement::create(['doc_key' => 'moral', 'is_required' => true]);
        DocumentRequirement::create(['doc_key' => 'moral', 'grade_level' => 'Grade 7', 'applicant_type' => 'new', 'is_required' => false]);

        SchoolCalendar::forget();

        $this->assertFalse(DocumentRequirement::forContext('Grade 7', 'new')['moral']);
        $this->assertTrue(DocumentRequirement::forContext('Grade 9', 'transferee')['moral']);
    }

    /**
     * SF10 moves registrar-to-registrar on an official request and is never
     * collected from a family, so a checklist row for it would describe a
     * submission that cannot happen.
     */
    public function test_sf10_cannot_be_configured_as_a_requirement(): void
    {
        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/requirements', ['doc_key' => 'sf10', 'is_required' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors('doc_key');

        $this->assertNotContains('sf10', DocumentRequirement::CONFIGURABLE);
        $this->assertArrayNotHasKey('sf10', DocumentRequirement::catalog());
    }

    public function test_a_requirement_rule_is_saved_and_removable(): void
    {
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson('/registrar/settings/requirements', [
                'doc_key' => 'moral', 'grade_level' => 'Grade 7', 'is_required' => true,
            ])
            ->assertOk();

        $rule = DocumentRequirement::first();
        $this->assertSame('Grade 7', $rule->grade_level);
        $this->assertNull($rule->applicant_type, 'an omitted scope means every applicant');

        $this->actingAs($registrar)
            ->deleteJson("/registrar/settings/requirements/{$rule->id}")
            ->assertOk();

        $this->assertSame(0, DocumentRequirement::count());
    }

    /* ---------------- 4. notifications ---------------- */

    /**
     * The opposite of the `student_clearances` rule, and for the opposite
     * reason: silence on a sign-off is nobody having looked, while silence here
     * is nobody having changed anything.
     */
    public function test_a_notice_with_no_row_is_on(): void
    {
        $this->assertSame(0, NotificationSetting::count());

        foreach (array_keys(NotificationSetting::CATALOG) as $key) {
            $this->assertTrue(NotificationSetting::enabled($key), "{$key} must default to on");
        }
    }

    public function test_turning_a_notice_off_is_recorded_at_warning_level(): void
    {
        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/notifications', ['setting_key' => 'document_reminder', 'enabled' => false])
            ->assertOk();

        SchoolCalendar::forget();
        $this->assertFalse(NotificationSetting::enabled('document_reminder'));

        $entry = AuditLog::where('kind', 'settings')->latest('id')->first();
        $this->assertSame('warning', $entry->severity, 'families stop hearing something — that is more than an info line');
    }

    public function test_an_unknown_notification_key_is_refused(): void
    {
        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/notifications', ['setting_key' => 'send_everything', 'enabled' => false])
            ->assertStatus(422)
            ->assertJsonValidationErrors('setting_key');
    }

    /* ---------------- 5. my profile ---------------- */

    public function test_changing_a_password_needs_the_current_one(): void
    {
        $this->actingAs($this->registrar())
            ->postJson('/registrar/settings/password', [
                'current_password' => 'wrong-one',
                'password' => 'NewPass123', 'password_confirmation' => 'NewPass123',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('current_password');
    }

    public function test_a_new_password_must_be_different_and_strong(): void
    {
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson('/registrar/settings/password', [
                'current_password' => 'password',
                'password' => 'password', 'password_confirmation' => 'password',
            ])
            ->assertStatus(422);

        $this->actingAs($registrar)
            ->postJson('/registrar/settings/password', [
                'current_password' => 'password',
                'password' => 'alllowercase1', 'password_confirmation' => 'alllowercase1',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_a_password_change_is_applied_and_audited(): void
    {
        Mail::fake();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson('/registrar/settings/password', [
                'current_password' => 'password',
                'password' => 'BrandNew123', 'password_confirmation' => 'BrandNew123',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('BrandNew123', $registrar->fresh()->password));
        $this->assertNotNull(AuditLog::where('kind', 'settings')->where('action', 'Password changed')->first());
        Mail::assertSent(PasswordChangedNotification::class, fn (PasswordChangedNotification $mail) => $mail->hasTo($registrar->email));
        Mail::assertSent(AdminSystemNotification::class, fn (AdminSystemNotification $mail) => $mail->hasTo('mmsc.isdev@gmail.com')
            && $mail->details['Change method'] === 'Registrar settings password change'
            && ! in_array('BrandNew123', $mail->details, true));
    }

    /* ---------------- the global search ---------------- */

    public function test_the_search_refuses_a_query_too_short_to_be_one(): void
    {
        $payload = $this->actingAs($this->registrar())
            ->getJson('/registrar/search?q=c')
            ->assertOk()
            ->json();

        $this->assertTrue($payload['too_short']);
        $this->assertSame(0, $payload['total']);
    }

    public function test_the_search_finds_a_learner_by_name_number_and_lrn(): void
    {
        $section = Section::create([
            'academic_year' => '2026-2027', 'grade_level' => 'Grade 8',
            'name' => 'St. Agnes', 'capacity' => 40, 'min_students' => 1,
        ]);

        Student::create([
            'student_no' => '2026-00042', 'lrn' => '107922100774',
            'first_name' => 'Bernadette', 'last_name' => 'Santos', 'gender' => 'Female',
            'academic_year' => '2026-2027', 'grade_level' => 'Grade 8',
            'section_id' => $section->id,
            'enrollment_status' => Student::OFFICIALLY_ENROLLED, 'student_status' => Student::ACTIVE,
        ]);

        foreach (['bernadette', '2026-00042', '107922100774', 'SANTOS'] as $term) {
            $payload = $this->actingAs($this->registrar())
                ->getJson('/registrar/search?q='.urlencode($term))
                ->assertOk()
                ->json();

            $learners = collect($payload['groups'])->firstWhere('label', 'Learners');

            $this->assertNotNull($learners, "no learner group for '{$term}'");
            $this->assertSame('SANTOS, BERNADETTE', $learners['rows'][0]['title']);
            $this->assertSame('Grade 8 — St. Agnes', $learners['rows'][0]['meta']);
            $this->assertSame('records', $learners['tab'], 'a learner hit points at Student Records');
        }
    }

    public function test_the_search_finds_an_unenrolled_applicant_and_opens_the_application(): void
    {
        $application = AdmissionApplication::create([
            'google_id' => 'global-search-unenrolled-applicant',
            'google_email' => 'applicant@example.com',
            'reference_code' => 'MMSC-SEARCH-002',
            'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PENDING,
            'first_name' => 'Jim',
            'middle_name' => 'Joy',
            'last_name' => 'Orquiola',
            'submitted_at' => now(),
        ]);

        $payload = $this->actingAs($this->registrar())
            ->getJson('/registrar/search?q=jim')
            ->assertOk()
            ->json();

        $applicants = collect($payload['groups'])->firstWhere('label', 'Applicants');
        $this->assertNotNull($applicants);
        $applicant = collect($applicants['rows'])->firstWhere('id', $application->id);
        $this->assertNotNull($applicant);
        $this->assertSame('JIM JOY ORQUIOLA', $applicant['title']);
        $this->assertSame('MMSC-SEARCH-002', $applicant['subtitle']);
        $this->assertSame('Pending Review', $applicant['meta']);
        $this->assertSame('review', $applicants['tab']);
        $this->assertSame('openApplicant', $applicant['action']);
    }

    public function test_the_search_opens_an_enrolled_applications_application_not_its_student_record(): void
    {
        $application = AdmissionApplication::create([
            'google_id' => 'global-search-applicant',
            'google_email' => 'applicant@example.com',
            'reference_code' => 'MMSC-SEARCH-001',
            'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED,
            'first_name' => 'Mikaela',
            'last_name' => 'Rivera',
            'lrn' => '123456789012',
            'submitted_at' => now(),
        ]);
        $student = Student::create([
            'admission_application_id' => $application->id,
            'student_no' => '2026-00991',
            'lrn' => '123456789012',
            'first_name' => 'Mikaela',
            'last_name' => 'Rivera',
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 1',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
        ]);

        $payload = $this->actingAs($this->registrar())
            ->getJson('/registrar/search?q=Rivera')
            ->assertOk()
            ->json();

        $applicants = collect($payload['groups'])->firstWhere('label', 'Applicants');
        $this->assertNotNull($applicants);
        $convertedApplicant = collect($applicants['rows'])->firstWhere('subtitle', 'MMSC-SEARCH-001');
        $this->assertNotNull($convertedApplicant);
        $this->assertSame('MIKAELA RIVERA', $convertedApplicant['title']);
        $this->assertSame($application->id, $convertedApplicant['id']);
        $this->assertSame('review', $applicants['tab']);
        $this->assertSame('openApplicant', $convertedApplicant['action']);
    }

    public function test_the_search_is_scoped_to_the_active_school_year(): void
    {
        Student::create([
            'student_no' => '2019-00001', 'lrn' => '123456789013', 'first_name' => 'Older', 'last_name' => 'Alumnus',
            'academic_year' => '2019-2020', 'grade_level' => 'Grade 8',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED, 'student_status' => Student::ACTIVE,
        ]);

        $payload = $this->actingAs($this->registrar())
            ->getJson('/registrar/search?q=alumnus')
            ->assertOk()
            ->json();

        $this->assertSame(0, $payload['total']);
    }

    public function test_a_search_wildcard_is_escaped_rather_than_matching_everything(): void
    {
        Student::create([
            'student_no' => '2026-00001', 'lrn' => '123456789014', 'first_name' => 'Juan', 'last_name' => 'Cruz',
            'academic_year' => '2026-2027', 'grade_level' => 'Grade 8',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED, 'student_status' => Student::ACTIVE,
        ]);

        $payload = $this->actingAs($this->registrar())
            ->getJson('/registrar/search?q=%25%25')
            ->assertOk()
            ->json();

        $this->assertSame(0, $payload['total'], 'a percent sign is a character to search for, not a wildcard');
    }

    /**
     * The search returns pointers and never a way to change anything — picking
     * a result navigates to the screen that owns that record.
     */
    public function test_the_search_route_is_read_only(): void
    {
        $search = collect(Route::getRoutes())->first(fn ($r) => $r->getName() === 'registrar.search');

        $this->assertNotNull($search);
        $this->assertSame(['GET', 'HEAD'], $search->methods());
    }
}
