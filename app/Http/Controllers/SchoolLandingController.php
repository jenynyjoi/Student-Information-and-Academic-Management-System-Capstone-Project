<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\SchoolCalendarDate;
use Illuminate\Contracts\View\View;

/**
 * The public marketing site's two announcement surfaces, both real now.
 *
 * The floating "ANNOUNCEMENT" card and the "Key Dates and Deadlines" table
 * were static markup with no backend behind them — the card carried one
 * hardcoded headline dressed up as a five-slide carousel that never actually
 * changed slide, and the table listed five invented admission dates. The two
 * disagreed with each other and with the hero banner: the card said "First Day
 * of School Monday, August 29th", the table said "First Day of Classes — Jun
 * 1, 2026". Nobody decided that inconsistency; it is what happens when a date
 * is typed by hand in more than one place.
 *
 * Both now read `Announcement::AUDIENCE_WEBSITE`, live, from the one real
 * table:
 *
 * - **The card** is the ordinary case — any published, website-visible notice,
 *   newest and pinned first.
 * - **The table** needs a date to sit beside each row, and an announcement's
 *   own `publish_on` is when the notice went live, not the milestone it is
 *   about. So it is built from the two things that genuinely carry one, keyed
 *   by the calendar entry so neither can list the same date twice:
 *   a **public calendar entry** (`is_public`), and a **notice the Registrar
 *   linked to one** (`school_calendar_date_id`), whose text then describes the
 *   row. "Deadline: PEAC voucher list submission" linked to that date is
 *   exactly the second case; a general notice with no link stays on the card.
 *
 *   Reading `is_public` here is what makes the Add-entry modal's own promise
 *   — "Show on the public website's calendar" — true. Without it that checkbox
 *   set a column nothing anywhere read, which is the same failure as a green
 *   backup light on a school with no backup.
 */
class SchoolLandingController extends Controller
{
    public function index(): View
    {
        $website = Announcement::query()
            ->with('calendarDate')
            ->liveFor(Announcement::AUDIENCE_WEBSITE)
            ->get();

        $announcements = $website->map(fn (Announcement $a) => [
            'headline' => $a->headline,
            'excerpt' => $a->excerpt(220),
            'category_label' => $a->categoryLabel(),
        ])->values();

        $linked = $website
            ->filter(fn (Announcement $a) => $a->calendarDate !== null && $a->calendarDate->is_public)
            ->keyBy(fn (Announcement $a) => $a->calendarDate->id);

        $keyDates = SchoolCalendarDate::query()
            ->forYear((string) config('mmsc.academic_year'))
            ->where('is_public', true)
            ->whereNotIn('type', [SchoolCalendarDate::TYPE_CLOSURE])
            ->orderBy('date')
            ->get()
            ->map(fn (SchoolCalendarDate $d) => [
                'event' => $d->label,
                'date' => $d->rangeLabel(),
                'desc' => $linked->has($d->id)
                    ? $linked->get($d->id)->excerpt(140)
                    : ($d->note ?: $d->typeLabel()),
            ])
            ->values();

        return view('school-landing', [
            'announcements' => $announcements,
            'keyDates' => $keyDates,
        ]);
    }
}
