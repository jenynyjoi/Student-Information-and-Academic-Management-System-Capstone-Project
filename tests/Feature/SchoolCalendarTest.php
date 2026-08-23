<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\SchoolCalendarDate;
use App\Support\OnsiteScheduler;
use App\Support\SchoolCalendarExporter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The school calendar, the announcements that share its vocabulary, and the
 * Word document generated from both.
 *
 * The test that matters most here is the one asserting an examination day does
 * not close the Registrar's onsite scheduling. Expanding a table that another
 * module already read unfiltered is exactly how a working feature breaks
 * quietly, and nothing on screen would have said so.
 */
class SchoolCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function year(): string
    {
        return (string) config('mmsc.academic_year');
    }

    private function entry(array $attributes = []): SchoolCalendarDate
    {
        return SchoolCalendarDate::create(array_merge([
            'date' => '2026-08-24',
            'type' => SchoolCalendarDate::TYPE_ENROLLMENT,
            'label' => 'Enrollment Week',
            'academic_year' => $this->year(),
            'is_public' => true,
        ], $attributes));
    }

    /** @return array<string, int> fill => number of shaded cells */
    private function fillsIn(string $path): array
    {
        $zip = new \ZipArchive;
        $zip->open($path);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        preg_match_all('/w:fill="([0-9A-Fa-f]{6})"/', $xml, $m);

        return array_count_values($m[1]);
    }

    /* ================= the calendar table ================= */

    public function test_two_things_can_happen_on_one_date(): void
    {
        // The column carried a unique index while it was only a blackout list.
        // A school genuinely has a holiday and an SHS examination on one day.
        $this->entry(['date' => '2026-09-14', 'type' => SchoolCalendarDate::TYPE_HOLIDAY, 'label' => 'Holiday']);
        $this->entry(['date' => '2026-09-14', 'type' => SchoolCalendarDate::TYPE_EXAMINATION, 'label' => 'Periodical Test', 'grade_band' => 'shs']);

        $this->assertSame(2, SchoolCalendarDate::whereDate('date', '2026-09-14')->count());
    }

    public function test_a_multi_day_entry_covers_every_day_it_spans(): void
    {
        $entry = $this->entry(['date' => '2026-08-24', 'ends_on' => '2026-08-28']);

        $days = collect(iterator_to_array($entry->eachDate()))->map(fn ($d) => $d->toDateString());

        $this->assertCount(5, $days);
        $this->assertSame('2026-08-24', $days->first());
        $this->assertSame('2026-08-28', $days->last());
    }

    public function test_an_entry_with_no_band_applies_to_every_band(): void
    {
        $this->entry(['grade_band' => null, 'label' => 'National holiday']);
        $this->entry(['date' => '2026-09-14', 'grade_band' => 'shs', 'label' => 'SHS only']);

        // Nullable-means-universal: a national holiday should not need three
        // rows because nobody thought to mark it as applying to all.
        $elementary = SchoolCalendarDate::query()->forBand('elementary')->pluck('label');

        $this->assertContains('National holiday', $elementary);
        $this->assertNotContains('SHS only', $elementary);
    }

    /* ================= the regression this expansion could have caused ================= */

    public function test_an_examination_day_does_not_close_onsite_scheduling(): void
    {
        /*
         * OnsiteScheduler read this whole table as blackout dates while it held
         * nothing but holidays and closures. Expanding it without filtering
         * would have made an admission appointment unschedulable on every exam
         * day, graduation and enrollment period in the year — with nothing on
         * any screen saying why.
         */
        $this->entry(['date' => '2026-09-14', 'type' => SchoolCalendarDate::TYPE_EXAMINATION, 'label' => 'Periodical Test']);
        $this->entry(['date' => '2026-09-15', 'type' => SchoolCalendarDate::TYPE_GRADUATION, 'label' => 'Graduation']);
        $this->entry(['date' => '2026-09-16', 'type' => SchoolCalendarDate::TYPE_ENROLLMENT, 'label' => 'Enrollment']);

        OnsiteScheduler::forgetCalendar();

        foreach (['2026-09-14', '2026-09-15', '2026-09-16'] as $open) {
            $this->assertTrue(
                OnsiteScheduler::isOperationalDay(CarbonImmutable::parse($open)),
                "The office is open on {$open} — it should still take appointments"
            );
        }
    }

    public function test_a_holiday_and_a_closure_still_close_it(): void
    {
        $this->entry(['date' => '2026-08-31', 'type' => SchoolCalendarDate::TYPE_HOLIDAY, 'label' => 'National Heroes Day']);
        $this->entry(['date' => '2026-09-01', 'type' => SchoolCalendarDate::TYPE_CLOSURE, 'label' => 'Office closed']);

        OnsiteScheduler::forgetCalendar();

        $this->assertFalse(OnsiteScheduler::isOperationalDay(CarbonImmutable::parse('2026-08-31')));
        $this->assertFalse(OnsiteScheduler::isOperationalDay(CarbonImmutable::parse('2026-09-01')));
    }

    public function test_a_multi_day_closure_blocks_every_day_of_it(): void
    {
        // One row, a week of unavailable days — not just the first.
        $this->entry([
            'date' => '2026-10-05', 'ends_on' => '2026-10-09',
            'type' => SchoolCalendarDate::TYPE_CLOSURE, 'label' => 'Semestral break',
        ]);

        OnsiteScheduler::forgetCalendar();

        $this->assertFalse(OnsiteScheduler::isOperationalDay(CarbonImmutable::parse('2026-10-07')));
        $this->assertFalse(OnsiteScheduler::isOperationalDay(CarbonImmutable::parse('2026-10-09')));
    }

    /* ================= the Word document ================= */

    public function test_an_empty_year_refuses_rather_than_producing_empty_months(): void
    {
        $result = SchoolCalendarExporter::render('1999-2000');

        // Same rule as PdfRenderer without Chromium: say so, produce nothing.
        $this->assertFalse($result['ok']);
        $this->assertNull($result['path']);
        $this->assertStringContainsString('nothing on the 1999-2000 calendar', $result['error']);
    }

    public function test_the_document_shades_every_day_of_a_multi_day_entry(): void
    {
        $this->entry(['date' => '2026-08-24', 'ends_on' => '2026-08-28']);

        $result = SchoolCalendarExporter::render($this->year());
        $this->assertTrue($result['ok'], (string) $result['error']);

        $fills = $this->fillsIn($result['path']);
        $enrollment = SchoolCalendarDate::TYPE_FILLS[SchoolCalendarDate::TYPE_ENROLLMENT];

        /*
         * Five days in the month grid, one date cell in the text table, and one
         * swatch in the colour key. The five is the point — a range that shaded
         * only its first day would look like a one-day event on the calendar
         * the school hands out.
         */
        $this->assertSame(7, $fills[$enrollment] ?? 0);

        @unlink($result['path']);
    }

    public function test_the_colour_key_matches_the_schools_own_template(): void
    {
        $this->entry();

        $result = SchoolCalendarExporter::render($this->year());
        $fills = $this->fillsIn($result['path']);

        // Read out of resources/report/School Calendar.docx, not chosen here.
        foreach ([
            SchoolCalendarDate::TYPE_HOLIDAY => 'FF7D7D',
            SchoolCalendarDate::TYPE_SCHOOL_HOLIDAY => 'A5C9EB',
            SchoolCalendarDate::TYPE_EXAMINATION => '8DD873',
            SchoolCalendarDate::TYPE_ENROLLMENT => 'E59EDC',
            SchoolCalendarDate::TYPE_GRADUATION => 'F1A983',
            SchoolCalendarDate::TYPE_FIRST_DAY => '998FFB',
        ] as $type => $expected) {
            $this->assertSame($expected, SchoolCalendarDate::TYPE_FILLS[$type]);
            $this->assertArrayHasKey($expected, $fills, "The colour key is missing {$type}");
        }

        @unlink($result['path']);
    }

    public function test_a_registrar_closure_never_reaches_the_handed_out_calendar(): void
    {
        $this->entry(['label' => 'Enrollment Week']);
        $this->entry(['date' => '2026-09-02', 'type' => SchoolCalendarDate::TYPE_CLOSURE, 'label' => 'Office closed for inventory']);

        $result = SchoolCalendarExporter::render($this->year());

        $zip = new \ZipArchive;
        $zip->open($result['path']);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        // Operational, about one office, and of no use to a family reading a
        // school calendar.
        $this->assertStringNotContainsString('Office closed for inventory', $xml);
        $this->assertStringContainsString('Enrollment Week', $xml);

        @unlink($result['path']);
    }

    public function test_the_band_appears_on_the_document_it_was_generated_for(): void
    {
        $this->entry(['grade_band' => 'shs', 'label' => 'SHS enrollment']);

        $result = SchoolCalendarExporter::render($this->year(), 'shs');
        $this->assertTrue($result['ok'], (string) $result['error']);
        $this->assertStringContainsString('Shs', $result['filename']);

        $zip = new \ZipArchive;
        $zip->open($result['path']);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertStringContainsString('SENIOR HIGH SCHOOL', $xml);

        @unlink($result['path']);
    }

    /* ================= announcements ================= */

    public function test_status_is_derived_from_the_dates_not_stored(): void
    {
        $draft = Announcement::create([
            'headline' => 'No date yet', 'message' => 'x', 'category' => 'general',
            'visibility' => ['staff'], 'publish_on' => null,
        ]);
        $scheduled = Announcement::create([
            'headline' => 'Later', 'message' => 'x', 'category' => 'general',
            'visibility' => ['staff'], 'publish_on' => CarbonImmutable::today()->addWeek(),
        ]);
        $live = Announcement::create([
            'headline' => 'Now', 'message' => 'x', 'category' => 'general',
            'visibility' => ['staff'], 'publish_on' => CarbonImmutable::today()->subDay(),
        ]);
        $over = Announcement::create([
            'headline' => 'Done', 'message' => 'x', 'category' => 'general',
            'visibility' => ['staff'], 'publish_on' => CarbonImmutable::today()->subMonth(),
            'show_until' => CarbonImmutable::today()->subDay(),
        ]);

        // No status column exists to drift out of step with the dates.
        $this->assertFalse(\Schema::hasColumn('announcements', 'status'));

        $this->assertSame('draft', $draft->status());
        $this->assertSame('scheduled', $scheduled->status());
        $this->assertSame('published', $live->status());
        $this->assertSame('expired', $over->status());
    }

    public function test_only_live_notices_reach_an_audience(): void
    {
        Announcement::create([
            'headline' => 'Draft', 'message' => 'x', 'category' => 'general',
            'visibility' => ['family'], 'publish_on' => null,
        ]);
        Announcement::create([
            'headline' => 'Live for families', 'message' => 'x', 'category' => 'general',
            'visibility' => ['family'], 'publish_on' => CarbonImmutable::today()->subDay(),
        ]);
        Announcement::create([
            'headline' => 'Staff only', 'message' => 'x', 'category' => 'general',
            'visibility' => ['staff'], 'publish_on' => CarbonImmutable::today()->subDay(),
        ]);

        $family = Announcement::query()->liveFor(Announcement::AUDIENCE_FAMILY)->pluck('headline');

        $this->assertContains('Live for families', $family);
        $this->assertNotContains('Draft', $family, 'A draft must reach nobody, whatever its visibility says');
        $this->assertNotContains('Staff only', $family);
    }

    public function test_a_notice_with_no_end_date_stays_live(): void
    {
        Announcement::create([
            'headline' => 'Open ended', 'message' => 'x', 'category' => 'general',
            'visibility' => ['website'], 'publish_on' => CarbonImmutable::today()->subMonth(),
            'show_until' => null,
        ]);

        $this->assertCount(1, Announcement::query()->liveFor(Announcement::AUDIENCE_WEBSITE)->get());
    }

    public function test_one_notice_serves_several_surfaces(): void
    {
        $notice = Announcement::create([
            'headline' => 'Everywhere', 'message' => 'x', 'category' => 'general',
            'visibility' => ['website', 'family', 'staff'],
            'publish_on' => CarbonImmutable::today(),
        ]);

        // Storing three copies is how four separate fixtures came to disagree.
        foreach ([Announcement::AUDIENCE_WEBSITE, Announcement::AUDIENCE_FAMILY, Announcement::AUDIENCE_STAFF] as $audience) {
            $this->assertTrue($notice->reaches($audience));
            $this->assertCount(1, Announcement::query()->liveFor($audience)->get());
        }
    }

    public function test_the_message_renders_markdown_and_escapes_html(): void
    {
        $notice = Announcement::create([
            'headline' => 'x', 'category' => 'general', 'visibility' => ['staff'],
            'message' => "**Bold** and *italic*\n\n<script>alert(1)</script>",
        ]);

        $html = $notice->messageHtml();

        $this->assertStringContainsString('<strong>Bold</strong>', $html);
        $this->assertStringContainsString('<em>italic</em>', $html);

        // Typed by a person, rendered to everybody — raw HTML is not trusted.
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_the_shared_vocabulary_with_the_calendar(): void
    {
        /*
         * REVERSED FROM AN EARLIER DECISION: the two used to share one enum.
         * Seeing the compose screen next to the resolved six-category calendar
         * taxonomy overturned that — the calendar's categories are a
         * day-shading vocabulary (each one needs a distinct cell colour) and
         * the compose screen's are a notice-browsing vocabulary, and `General`
         * is the case that cannot cross over: a topic-less reminder with no
         * date has no calendar cell to shade.
         *
         * What is real is the two independent, deliberately small lists, and
         * the fact that neither is derived from the other.
         */
        $this->assertSame(
            ['enrollment', 'deadline', 'school_event', 'holiday', 'general'],
            array_keys(Announcement::categories())
        );

        // `general` is the case that cannot cross over — a topic-less reminder
        // has no calendar cell to shade, so it exists only on this side.
        $this->assertArrayHasKey('general', Announcement::categories());
        $this->assertArrayNotHasKey('general', SchoolCalendarDate::TYPE_LABELS);

        // And the calendar's own day-shading categories that have no
        // notice-browsing equivalent stay off the announcement list.
        foreach (['school_holiday', 'examination_day', 'enrollment_period', 'graduation', 'first_day_of_term'] as $calendarOnly) {
            $this->assertArrayNotHasKey($calendarOnly, Announcement::categories());
        }
    }

    public function test_composing_a_notice_never_writes_a_calendar_entry(): void
    {
        Announcement::create([
            'headline' => 'Enrollment opens', 'message' => 'x',
            'category' => Announcement::CATEGORY_ENROLLMENT,
            'visibility' => ['website'], 'publish_on' => CarbonImmutable::today(),
        ]);

        // Two independent actions. A notice categorised "Enrollment" does not
        // silently put a date on the school calendar.
        $this->assertSame(0, SchoolCalendarDate::count());
    }

    public function test_a_notice_can_optionally_link_to_a_calendar_date(): void
    {
        $entry = $this->entry(['type' => SchoolCalendarDate::TYPE_ENROLLMENT, 'label' => 'PEAC voucher list submission']);

        $notice = Announcement::create([
            'headline' => 'Deadline: PEAC voucher list submission', 'message' => 'x',
            'category' => Announcement::CATEGORY_DEADLINE,
            'visibility' => ['family'], 'publish_on' => CarbonImmutable::today(),
            'school_calendar_date_id' => $entry->id,
        ]);

        $this->assertTrue($notice->calendarDate->is($entry));

        // Removing the calendar entry does not take the notice down with it —
        // they are linked, not one derived from the other.
        $entry->delete();
        $this->assertNull($notice->fresh()->school_calendar_date_id);
    }
}
