<?php

namespace App\Support;

use App\Models\Announcement;
use App\Models\SchoolCalendarDate;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * What one signed-in person is shown of the school's notices and calendar.
 *
 * **ONE PLACE THAT KNOWS THE SCOPING RULES, READ BY EVERY SURFACE.** Before
 * this, band-scoping would have meant reimplementing "which grades does this
 * person's role cover" in the Adviser dashboard, again in the School Head
 * dashboard, again in the family portals — four chances for two of them to
 * quietly disagree. Every consuming screen calls one of the two static methods
 * here instead.
 *
 * **ANNOUNCEMENTS ARE NOT BAND-SCOPED — ONLY THE CALENDAR STRIP IS.** A notice
 * is scoped by *audience* (website / family / staff), which every office
 * already reads correctly by calling `Announcement::scopeLiveFor()` directly.
 * Grade-band scoping only applies to `school_calendar_dates`, because that is
 * the table that carries a `grade_band` column — an announcement does not, and
 * inventing one to mirror the calendar would be scope this build was not asked
 * for. A Class Adviser's dashboard therefore sees every staff-visible notice
 * and only the calendar entries for the grades they teach.
 */
class AnnouncementFeed
{
    /**
     * The calendar entries a staff member's dashboard widget should show.
     *
     * @return Collection<int, SchoolCalendarDate>
     */
    public static function calendarFor(User $user, int $limit = 5): Collection
    {
        $band = self::staffBand($user);

        return SchoolCalendarDate::query()
            ->forYear((string) config('mmsc.academic_year'))
            ->forBand($band)
            ->where('date', '>=', CarbonImmutable::today()->toDateString())
            ->orderBy('date')
            ->limit($limit)
            ->get();
    }

    /**
     * The band a staff member's dashboard is scoped to, or null for "every
     * band" — the same permissive-by-default rule `SchoolHeadScope` already
     * follows: absence of an assignment means everything, not nothing, because
     * locking a School Head with no configured scope out of their own calendar
     * would be a fault, not a safeguard.
     */
    public static function staffBand(User $user): ?string
    {
        return match ($user->role) {
            'adviser' => self::narrowestBand((array) ($user->teaching_grade_levels ?? [])),
            'school_head' => self::schoolHeadBand($user),
            // Registrar, Accounting, Guidance, Library and Canteen genuinely
            // work across every band — narrowing their view would hide things
            // they need, the same reasoning Sectioning uses for offering a
            // full section to a transfer request rather than refusing it.
            default => null,
        };
    }

    private static function schoolHeadBand(User $user): ?string
    {
        $scopes = SchoolHeadScope::scopesFor($user);
        $all = array_keys(SchoolCalendarDate::BANDS);

        // Every scope, or an unconfigured Principal, reads as every band.
        if (count($scopes) !== 1 || array_diff($all, $scopes) === []) {
            return null;
        }

        return $scopes[0];
    }

    /**
     * A teacher recorded against several grades is scoped to none of them in
     * particular unless every one of those grades shares a single band —
     * showing a Grade 6/Grade 7 adviser only Elementary, or only JHS, would
     * hide half of what they actually teach.
     *
     * @param  array<int, string>  $grades
     */
    private static function narrowestBand(array $grades): ?string
    {
        if ($grades === []) {
            // A teacher with nothing recorded is eligible for every grade —
            // the same rule User::teachesGrade() already follows.
            return null;
        }

        $bands = collect($grades)->map(fn (string $g) => self::bandOf($g))->unique()->filter();

        return $bands->count() === 1 ? $bands->first() : null;
    }

    /**
     * Grade 1–6 Elementary, 7–10 Junior High, 11–12 Senior High — MMSC runs no
     * Kinder. Kept local rather than reusing `StudentAssessor::bandFor()`,
     * which returns `elem`/`jhs`/`shs`: this table's `grade_band` column is
     * keyed `elementary`/`jhs`/`shs` to match `SchoolHeadScope`'s config keys,
     * and the two vocabularies are not unified elsewhere in this codebase.
     */
    private static function bandOf(string $gradeLevel): ?string
    {
        $n = (int) filter_var($gradeLevel, FILTER_SANITIZE_NUMBER_INT);

        return match (true) {
            $n >= 1 && $n <= 6 => 'elementary',
            $n >= 7 && $n <= 10 => 'jhs',
            $n >= 11 && $n <= 12 => 'shs',
            default => null,
        };
    }

    /**
     * The calendar entries relevant to one learner's own grade — read by the
     * Student portal directly, and by the Parent portal once per selected
     * child rather than merged across every child on the account.
     *
     * @return Collection<int, SchoolCalendarDate>
     */
    public static function calendarForStudent(Student $student, int $limit = 5): Collection
    {
        return SchoolCalendarDate::query()
            ->forYear((string) config('mmsc.academic_year'))
            ->forBand(self::bandOf((string) $student->grade_level))
            ->where('date', '>=', CarbonImmutable::today()->toDateString())
            ->orderBy('date')
            ->limit($limit)
            ->get();
    }

    /** @return array<int, array<string, mixed>> */
    public static function calendarRows(Collection $entries): array
    {
        return $entries->map(fn (SchoolCalendarDate $d) => [
            'id' => $d->id,
            'date' => $d->date->toDateString(),
            'range_label' => $d->rangeLabel(),
            'type' => $d->type,
            'type_label' => $d->typeLabel(),
            'fill' => $d->fillColor(),
            'label' => $d->label,
        ])->values()->all();
    }

    /** @return array<int, array<string, mixed>> */
    public static function announcementRows(string $audience, int $limit = 5): array
    {
        return Announcement::query()
            ->liveFor($audience)
            ->limit($limit)
            ->get()
            ->map(fn (Announcement $a) => [
                'id' => $a->id,
                'headline' => $a->headline,
                'excerpt' => $a->excerpt(),
                'category' => $a->category,
                'category_label' => $a->categoryLabel(),
                'category_color' => Announcement::categoryColors()[$a->category] ?? '#64748b',
                'pinned' => (bool) $a->pinned,
                'posted_label' => $a->publish_on?->format('M j, Y'),
            ])
            ->values()->all();
    }
}
