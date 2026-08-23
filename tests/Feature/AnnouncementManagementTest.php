<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\SchoolCalendarDate;
use App\Models\User;
use App\Support\AnnouncementFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Composing and reading the school's notices and calendar from the Registrar's
 * screen, and the band-scoped feed every other portal reads from.
 */
class AnnouncementManagementTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(): User
    {
        return User::factory()->create(['role' => 'registrar', 'status' => 'Active']);
    }

    /* ================= composing ================= */

    public function test_a_registrar_can_compose_a_notice(): void
    {
        $response = $this->actingAs($this->registrar())
            ->postJson('/registrar/announcements', [
                'headline' => 'Enrollment for S.Y. 2027-2028 opens April 1',
                'message' => '**Reservation slips** may be filed starting January 15.',
                'category' => Announcement::CATEGORY_ENROLLMENT,
                'visibility' => ['website', 'family'],
                'publish_on' => now()->toDateString(),
                'pinned' => true,
            ])
            ->assertOk();

        $this->assertSame(1, Announcement::count());
        $this->assertTrue(Announcement::first()->pinned);
    }

    public function test_role_gating_on_both_screens(): void
    {
        $other = User::factory()->create(['role' => 'library', 'status' => 'Active']);

        $this->actingAs($other)->getJson('/registrar/announcements')->assertForbidden();
        $this->actingAs($other)->getJson('/registrar/school-calendar')->assertForbidden();
    }

    public function test_publishing_and_unpublishing_moves_dates_not_a_flag(): void
    {
        $notice = Announcement::create([
            'headline' => 'Draft', 'message' => 'x', 'category' => Announcement::CATEGORY_GENERAL,
            'visibility' => ['staff'],
        ]);

        $this->assertSame('draft', $notice->status());

        $this->actingAs($this->registrar())
            ->postJson("/registrar/announcements/{$notice->id}/publish")
            ->assertOk();

        $this->assertSame('published', $notice->fresh()->status());

        $this->actingAs($this->registrar())
            ->postJson("/registrar/announcements/{$notice->id}/unpublish")
            ->assertOk();

        $notice->refresh();
        $this->assertSame('expired', $notice->status());

        // The record of when it WAS live survives — publish_on is not cleared.
        $this->assertNotNull($notice->publish_on);
    }

    public function test_deleting_a_notice_removes_its_public_attachments(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('announcements/flyer.pdf', 'x');

        $notice = Announcement::create([
            'headline' => 'x', 'message' => 'x', 'category' => Announcement::CATEGORY_GENERAL,
            'visibility' => ['staff'], 'attachments' => ['announcements/flyer.pdf'],
        ]);

        $this->actingAs($this->registrar())->deleteJson("/registrar/announcements/{$notice->id}")->assertOk();

        Storage::disk('public')->assertMissing('announcements/flyer.pdf');
    }

    /* ================= the calendar's second entrance ================= */

    public function test_the_registrar_screen_offers_all_six_categories(): void
    {
        $payload = $this->actingAs($this->registrar())
            ->getJson('/registrar/school-calendar')->assertOk()->json();

        $this->assertSame(
            ['holiday', 'school_holiday', 'examination_day', 'enrollment_period', 'graduation', 'first_day_of_term', 'registrar_closure'],
            collect($payload['types'])->pluck('key')->all()
        );
    }

    public function test_creating_an_entry_accepts_a_range_and_a_band(): void
    {
        $this->actingAs($this->registrar())
            ->postJson('/registrar/school-calendar', [
                'date' => '2026-08-24',
                'ends_on' => '2026-08-28',
                'type' => SchoolCalendarDate::TYPE_ENROLLMENT,
                'label' => 'Enrollment Week',
                'grade_band' => 'shs',
            ])
            ->assertOk();

        $entry = SchoolCalendarDate::first();
        $this->assertSame('2026-08-28', $entry->ends_on->toDateString());
        $this->assertSame('shs', $entry->grade_band);
    }

    public function test_a_registrar_closure_is_never_public_even_if_requested(): void
    {
        $this->actingAs($this->registrar())
            ->postJson('/registrar/school-calendar', [
                'date' => '2026-09-01',
                'type' => SchoolCalendarDate::TYPE_CLOSURE,
                'label' => 'Inventory day',
                'is_public' => true,
            ])
            ->assertOk();

        $this->assertFalse(SchoolCalendarDate::first()->is_public);
    }

    public function test_the_onsite_modals_own_entrance_still_works_unchanged(): void
    {
        // The onsite panel only ever posts {date, type, label} — no band, no
        // range, no note. It must keep working exactly as it did.
        $this->actingAs($this->registrar())
            ->postJson('/registrar/school-calendar', [
                'date' => '2026-08-31',
                'type' => SchoolCalendarDate::TYPE_HOLIDAY,
                'label' => 'National Heroes Day',
            ])
            ->assertOk();

        $entry = SchoolCalendarDate::first();
        $this->assertNull($entry->grade_band);
        $this->assertTrue($entry->is_public);
    }

    /* ================= the band-scoped feed ================= */

    public function test_an_adviser_teaching_one_band_is_scoped_to_it(): void
    {
        $adviser = User::factory()->create(['role' => 'adviser', 'teaching_grade_levels' => ['Grade 2', 'Grade 3']]);

        $this->assertSame('elementary', AnnouncementFeed::staffBand($adviser));
    }

    public function test_an_adviser_teaching_two_bands_is_scoped_to_neither(): void
    {
        // Hiding half of what they actually teach would be worse than showing
        // both bands' entries.
        $adviser = User::factory()->create(['role' => 'adviser', 'teaching_grade_levels' => ['Grade 6', 'Grade 7']]);

        $this->assertNull(AnnouncementFeed::staffBand($adviser));
    }

    public function test_an_adviser_with_nothing_recorded_is_scoped_to_every_band(): void
    {
        $adviser = User::factory()->create(['role' => 'adviser', 'teaching_grade_levels' => null]);

        $this->assertNull(AnnouncementFeed::staffBand($adviser));
    }

    public function test_offices_that_work_across_the_whole_school_are_never_narrowed(): void
    {
        foreach (['registrar', 'accounting', 'guidance', 'library', 'canteen'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertNull(AnnouncementFeed::staffBand($user), "{$role} must see every band");
        }
    }

    public function test_the_shared_staff_widget_is_reachable_by_the_six_offices_it_serves(): void
    {
        foreach (['accounting', 'adviser', 'guidance', 'library', 'canteen', 'school_head'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'status' => 'Active']))
                ->getJson('/staff/announcements-widget')
                ->assertOk()
                ->assertJsonStructure(['announcements', 'calendar']);
        }
    }

    public function test_the_widget_is_not_offered_to_the_registrar_or_governance_roles(): void
    {
        /*
         * The Registrar composes into these two tables directly and already
         * has its own richer calendar screen; Admin and Super Admin stay
         * governance-only per the existing "not a twelfth department" rule.
         */
        foreach (['registrar', 'admin', 'super_admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'status' => 'Active']))
                ->getJson('/staff/announcements-widget')
                ->assertForbidden();
        }
    }

    public function test_calendar_for_staff_is_scoped_by_band(): void
    {
        $adviser = User::factory()->create(['role' => 'adviser', 'teaching_grade_levels' => ['Grade 1']]);

        SchoolCalendarDate::create([
            'date' => now()->addDay(), 'type' => SchoolCalendarDate::TYPE_EXAMINATION,
            'label' => 'Elementary quiz', 'grade_band' => 'elementary',
            'academic_year' => config('mmsc.academic_year'),
        ]);
        SchoolCalendarDate::create([
            'date' => now()->addDay(), 'type' => SchoolCalendarDate::TYPE_EXAMINATION,
            'label' => 'SHS periodical', 'grade_band' => 'shs',
            'academic_year' => config('mmsc.academic_year'),
        ]);

        $rows = AnnouncementFeed::calendarRows(AnnouncementFeed::calendarFor($adviser));

        $this->assertCount(1, $rows);
        $this->assertSame('Elementary quiz', $rows[0]['label']);
    }

    public function test_a_public_calendar_entry_reaches_the_website_with_no_announcement_behind_it(): void
    {
        /*
         * The Add-entry modal promises "Show on the public website's calendar".
         * Until this read `is_public`, that checkbox set a column nothing
         * anywhere consulted — the same failure as a green backup light on a
         * school with no backup.
         */
        SchoolCalendarDate::create([
            'date' => '2026-10-12', 'ends_on' => '2026-10-16',
            'type' => SchoolCalendarDate::TYPE_EXAMINATION,
            'label' => 'Senior High Term 1 Examinations',
            'grade_band' => 'shs', 'is_public' => true,
            'academic_year' => config('mmsc.academic_year'),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Senior High Term 1 Examinations')
            ->assertSee('October 12');
    }

    public function test_a_calendar_entry_the_registrar_kept_private_never_reaches_the_website(): void
    {
        SchoolCalendarDate::create([
            'date' => '2026-10-12', 'type' => SchoolCalendarDate::TYPE_EXAMINATION,
            'label' => 'Internal moderation day', 'is_public' => false,
            'academic_year' => config('mmsc.academic_year'),
        ]);

        $this->get('/')->assertOk()->assertDontSee('Internal moderation day');
    }

    public function test_a_registrar_closure_is_never_a_public_key_date(): void
    {
        // Forced private on write; excluded here as well, because a family
        // reading a school calendar has no use for the office's own shutters.
        SchoolCalendarDate::create([
            'date' => '2026-10-20', 'type' => SchoolCalendarDate::TYPE_CLOSURE,
            'label' => 'Registrar window closed', 'is_public' => true,
            'academic_year' => config('mmsc.academic_year'),
        ]);

        $this->get('/')->assertOk()->assertDontSee('Registrar window closed');
    }

    public function test_a_linked_notice_describes_its_own_key_date_row(): void
    {
        $entry = SchoolCalendarDate::create([
            'date' => '2026-09-01', 'type' => SchoolCalendarDate::TYPE_ENROLLMENT,
            'label' => 'Enrollment Period', 'is_public' => true,
            'academic_year' => config('mmsc.academic_year'),
        ]);

        Announcement::create([
            'headline' => 'Enrollment opens Monday',
            'message' => 'Bring the learner\'s report card and PSA birth certificate.',
            'category' => Announcement::CATEGORY_ENROLLMENT,
            'visibility' => [Announcement::AUDIENCE_WEBSITE],
            'publish_on' => now()->subDay(),
            'school_calendar_date_id' => $entry->id,
            'created_by' => User::factory()->create(['role' => 'registrar'])->id,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Enrollment Period')
            ->assertSee('PSA birth certificate', false);
    }

    public function test_a_public_entry_is_listed_once_even_when_a_notice_links_to_it(): void
    {
        $entry = SchoolCalendarDate::create([
            'date' => '2026-09-01', 'type' => SchoolCalendarDate::TYPE_ENROLLMENT,
            'label' => 'Enrollment Period', 'is_public' => true,
            'academic_year' => config('mmsc.academic_year'),
        ]);

        Announcement::create([
            'headline' => 'Enrollment opens Monday',
            'message' => 'Walk-in enrollment runs 8:00 AM to 4:00 PM.',
            'category' => Announcement::CATEGORY_ENROLLMENT,
            'visibility' => [Announcement::AUDIENCE_WEBSITE],
            'publish_on' => now()->subDay(),
            'school_calendar_date_id' => $entry->id,
            'created_by' => User::factory()->create(['role' => 'registrar'])->id,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'Enrollment Period'));
    }
}
