<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use App\Models\OnsiteAvailability;
use App\Models\SchoolCalendarDate;
use App\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/**
 * The rules behind "Approve & Schedule Onsite Verification".
 *
 * This class knows the scheduling rules and never the numbers — operating
 * days/hours, the daily cap, the notice buffer, and the submission window
 * length all come from `config('mmsc.admission.onsite_scheduling')`, because
 * those are policy that changes independently of code. A day's occupancy is
 * counted live off `admission_applications.onsite_scheduled_at` rather than
 * cached anywhere, the same "counted, never stored" rule the Enrollment
 * Status screen follows.
 */
final class OnsiteScheduler
{
    /**
     * The school's blackout dates, held for the life of the request.
     *
     * `isOperationalDay()` is called once per candidate day while walking to
     * the earliest open slot, and asking the database each time is one ~280ms
     * round trip per day walked — six of them on an ordinary Registrar page
     * load. A school's holiday list is a few dozen rows, so it is cheaper to
     * hold the whole set than to ask about days one at a time.
     *
     * Invalidated by the model itself (see {@see SchoolCalendarDate::booted()}),
     * so a Registrar adding a closure inside the same request — and a test
     * seeding one mid-process — both see it immediately.
     *
     * @var array<string, true>|null
     */
    private static ?array $blackouts = null;

    /** @var array<string, OnsiteAvailability|null>|null */
    private static ?array $availability = null;

    private static ?bool $availabilityLoaded = null;

    private static ?SchoolYear $schoolYear = null;

    private static bool $schoolYearLoaded = false;

    private static ?bool $scheduleConfigured = null;

    private static function academicYear(): string
    {
        return (string) (self::schoolYear()?->academic_year ?? config('mmsc.academic_year'));
    }

    private static function schoolYear(): ?SchoolYear
    {
        if (! self::$schoolYearLoaded) {
            self::$schoolYear = SchoolYear::query()
                ->where('status', SchoolYear::ACTIVE)
                ->first();
            self::$schoolYearLoaded = true;
        }

        return self::$schoolYear;
    }

    private static function loadAvailability(): void
    {
        if (self::$availabilityLoaded) {
            return;
        }

        self::$availability = OnsiteAvailability::query()
            ->where('academic_year', self::academicYear())
            ->get()
            ->keyBy(fn (OnsiteAvailability $row) => $row->date->toDateString())
            ->all();
        self::$availabilityLoaded = true;
    }

    private static function availability(CarbonInterface $date): ?OnsiteAvailability
    {
        self::loadAvailability();
        $key = $date->toDateString();

        return self::$availability[$key] ?? null;
    }

    private static function configuredSchedule(): bool
    {
        if (self::$scheduleConfigured !== null) {
            return self::$scheduleConfigured;
        }

        $year = self::schoolYear();
        self::loadAvailability();

        return self::$scheduleConfigured = (bool) ($year?->onsite_starts_on || $year?->onsite_ends_on
            || self::$availability !== []);
    }

    /** @return array<string, true> */
    private static function blackouts(): array
    {
        /*
         * ONLY THE TYPES THAT ACTUALLY CLOSE THE OFFICE.
         *
         * This used to read every row in the table, which was correct while the
         * table held nothing but holidays and Registrar closures. It now holds
         * the school's whole calendar — examination days, graduation, the first
         * day of a term, enrollment periods — and reading it unfiltered would
         * have made an onsite appointment unschedulable on every one of them.
         * The office is open on an exam day; enrollment periods are when it is
         * busiest.
         *
         * A multi-day entry blocks every day it covers, not just the first —
         * a week-long closure is one row and seven unavailable days.
         */
        return self::$blackouts ??= SchoolCalendarDate::query()
            ->whereIn('type', SchoolCalendarDate::BLOCKING_TYPES)
            ->get(['date', 'ends_on'])
            ->flatMap(fn (SchoolCalendarDate $entry) => collect(iterator_to_array($entry->eachDate()))
                ->map(fn (CarbonImmutable $day) => $day->toDateString()))
            ->mapWithKeys(fn (string $date) => [$date => true])
            ->all();
    }

    /** Drop the cached blackout set — the school calendar has changed. */
    public static function forgetCalendar(): void
    {
        self::$blackouts = null;
        self::$availability = null;
        self::$availabilityLoaded = null;
        self::$schoolYear = null;
        self::$schoolYearLoaded = false;
        self::$scheduleConfigured = null;
    }

    public static function isOperationalDay(CarbonInterface $date): bool
    {
        if (self::configuredSchedule()) {
            $slot = self::availability($date);
            return $slot?->status === OnsiteAvailability::AVAILABLE
                && ! isset(self::blackouts()[$date->toDateString()]);
        }

        $operatingDays = (array) config('mmsc.admission.onsite_scheduling.operating_days', []);

        if (! in_array($date->dayOfWeekIso, $operatingDays, true)) {
            return false;
        }

        return ! isset(self::blackouts()[$date->toDateString()]);
    }

    /**
     * @return array{scheduled: int, max: int, remaining: int}
     */
    public static function capacityFor(CarbonInterface $date): array
    {
        $slot = self::availability($date);
        $max = self::maxCapacityFor($slot);
        $scheduled = self::occupancyQuery($date)->count();

        return [
            'scheduled' => $scheduled,
            'max' => $max,
            'remaining' => max(0, $max - $scheduled),
        ];
    }

    private static function maxCapacityFor(?OnsiteAvailability $slot): int
    {
        return (int) ($slot?->max_capacity
            ?: self::schoolYear()?->onsite_daily_capacity
            ?: config('mmsc.admission.onsite_scheduling.max_per_day', 0));
    }

    /**
     * Every scheduled day's occupancy in one query, keyed by date.
     *
     * The alternative — {@see capacityFor()} once per candidate day while
     * walking to the first open slot — is a COUNT per day, and against a remote
     * database each is a ~270ms round trip. The table is small (one row per
     * scheduled applicant), so reading the whole occupancy map costs the same
     * as asking about a single day.
     *
     * Never used for the confirm-time check: {@see AdmissionReviewController}
     * re-counts the one day it is about to book inside a locked transaction,
     * because that is a decision about the last slot rather than a display.
     *
     * @var array<string, int>|null
     */
    private static ?array $occupancy = null;

    /** Drop the cached occupancy map — an application's schedule has moved. */
    public static function forgetOccupancy(): void
    {
        self::$occupancy = null;
    }

    /**
     * @return array<string, int>
     */
    private static function occupancyMap(): array
    {
        return self::$occupancy ??= AdmissionApplication::query()
            ->whereNotNull('onsite_scheduled_at')
            ->whereNotIn('review_status', [
                AdmissionApplication::REVIEW_REJECTED,
                AdmissionApplication::REVIEW_EXPIRED,
            ])
            ->pluck('onsite_scheduled_at')
            ->countBy(fn ($at) => CarbonImmutable::parse($at)->toDateString())
            ->all();
    }

    /**
     * Where the submission window opens: exactly `buffer_days` calendar days
     * out, rolled forward *only* if that day itself isn't operational
     * (weekend or school-calendar blackout) — it is never pushed out further
     * than that. This is the fixed floor the Registrar cannot move earlier.
     */
    public static function bufferFloor(?CarbonInterface $from = null): CarbonImmutable
    {
        $bufferDays = (int) config('mmsc.admission.onsite_scheduling.buffer_days', 0);
        $date = CarbonImmutable::instance($from ?? now())->addDays($bufferDays)->startOfDay();

        // A year-long blackout stretch is a config problem to surface, not
        // something to spin on forever.
        for ($i = 0; $i < 366; $i++) {
            if (self::isOperationalDay($date)) {
                return $date;
            }

            $date = $date->addDay();
        }

        throw ValidationException::withMessages([
            'scheduled_at' => 'No operational day is available in the next year — check the school calendar.',
        ]);
    }

    /**
     * Every day in the submission window: `window_operational_days`
     * operational days counted from `$start` inclusive (so a 3-day window
     * starting Friday Aug 21 counts Aug 21 as day 1, then the next two
     * operational days — Aug 24 and Aug 25 — skipping the weekend between).
     * This is what tells a family which specific days they may come in on —
     * not just a single appointment slot.
     *
     * @return array<int, CarbonImmutable>
     */
    public static function windowDates(?CarbonInterface $start = null): array
    {
        $days = max(1, (int) config('mmsc.admission.onsite_scheduling.window_operational_days', 1));
        $date = CarbonImmutable::instance($start ?? self::bufferFloor());

        if (self::configuredSchedule()) {
            $dates = [];
            for ($i = 0; $i < 366 && count($dates) < $days; $i++) {
                if (self::isOperationalDay($date)) {
                    $dates[] = $date;
                }
                $date = $date->addDay();
            }
            if (count($dates) === $days) {
                return $dates;
            }

            throw ValidationException::withMessages([
                'scheduled_at' => 'The configured onsite schedule does not contain enough available visiting days.',
            ]);
        }

        // $start is assumed operational (bufferFloor() guarantees this), but
        // guard it anyway in case a caller passes an arbitrary date in.
        while (! self::isOperationalDay($date)) {
            $date = $date->addDay();
        }

        $dates = [$date];

        while (count($dates) < $days) {
            do {
                $date = $date->addDay();
            } while (! self::isOperationalDay($date));

            $dates[] = $date;
        }

        return $dates;
    }

    /** The last day of the submission window — see windowDates(). */
    public static function windowEndDate(?CarbonInterface $start = null): CarbonImmutable
    {
        $dates = self::windowDates($start);

        return end($dates);
    }

    /**
     * A human-readable list of the window's operational days for the
     * applicant — "September 1 (Tue), 2 (Wed), and 3 (Thu), 2026".
     *
     * The month name is spelled out once, on the first date, and repeated
     * only if a later date in the window crosses into a new month — the
     * common case (a window inside one month) reads as a single flowing
     * sentence instead of repeating "September" on every entry. Each day
     * carries its abbreviated weekday in parentheses (`Tue`, `Wed`, ...),
     * and the year appears once, at the end, since every date in a window
     * falls in the same year in practice.
     *
     * @param  array<int, CarbonInterface>  $dates
     */
    public static function formatWindowDates(array $dates): string
    {
        if ($dates === []) {
            return '';
        }

        $year = end($dates)->format('Y');

        $currentMonth = null;
        $labels = array_map(function (CarbonInterface $d) use (&$currentMonth) {
            $month = $d->format('n');
            $label = $month === $currentMonth
                ? $d->format('j (D)')
                : $d->format('F j (D)');
            $currentMonth = $month;

            return $label;
        }, $dates);

        if (count($labels) === 1) {
            return "{$labels[0]}, {$year}";
        }

        $last = array_pop($labels);

        return implode(', ', $labels).', and '.$last.", {$year}";
    }

    /**
     * The earliest day, from the window's opening onward, that is both an
     * operational day and not yet at capacity — the smart default the modal
     * pre-fills. Normally this is the window's own opening day; it only
     * moves later if that day (or the ones after it) is already full.
     */
    public static function earliestAvailableDate(?CarbonInterface $from = null): CarbonImmutable
    {
        $date = self::bufferFloor($from);

        // Read once and walk in memory, rather than a COUNT per candidate day.
        $occupancy = self::occupancyMap();
        // A year-long blackout stretch plus a saturated calendar is a config
        // problem to surface, not something to spin on forever.
        for ($i = 0; $i < 366; $i++) {
            $slot = self::availability($date);
            if (self::isOperationalDay($date)
                && ($occupancy[$date->toDateString()] ?? 0) < self::maxCapacityFor($slot)) {
                return $date;
            }

            $date = $date->addDay();
        }

        throw ValidationException::withMessages([
            'scheduled_at' => 'No onsite verification slot is available in the next year — check the school calendar and daily capacity settings.',
        ]);
    }

    /**
     * The full server-side re-validation for a Registrar's chosen date — run
     * again inside the locked transaction at confirm time, so a stale
     * client-side recommendation (or a replayed request) can never bypass the
     * buffer, the calendar, or the daily cap.
     *
     * The buffer floor is a hard rule the Registrar cannot move earlier; they
     * remain free to pick any later operational day than the window's own
     * opening one (e.g. if every day in the suggested window is full), so
     * this checks against the fixed floor, not earliestAvailableDate().
     */
    public static function validateSelection(CarbonInterface $date): void
    {
        $floor = self::bufferFloor();

        if ($date->lt($floor)) {
            throw ValidationException::withMessages([
                'scheduled_at' => 'The date must be on or after '.$floor->format('F j, Y').' — this is the fixed preparation buffer the Registrar cannot override.',
            ]);
        }

        if (! self::isOperationalDay($date)) {
            throw ValidationException::withMessages([
                'scheduled_at' => self::configuredSchedule()
                    ? 'That date is not configured as an available onsite appointment date.'
                    : 'That date is not an operating day (weekend or school closure).',
            ]);
        }

        $capacity = self::capacityFor($date);

        if ($capacity['remaining'] <= 0) {
            throw ValidationException::withMessages([
                'scheduled_at' => "That day is fully booked ({$capacity['scheduled']}/{$capacity['max']}). Choose another date.",
            ]);
        }
    }

    /**
     * The smart-default payload the "Approve & Schedule Onsite" modal seeds
     * from. Shared by every caller that presents an application still
     * eligible for scheduling — the portal's initial page load and the
     * per-action refresh after any Registrar mutation both need the same
     * numbers, or the modal loses its recommendation the instant the
     * Registrar does anything (e.g. "Verify All") before opening it.
     *
     * A calendar so saturated that no day is available within a year is a
     * configuration problem, not something that should 500 the screen — this
     * returns null instead, and the modal falls back to a manual date pick
     * that server-side validation still fully enforces.
     *
     * @return array<string, mixed>|null
     */
    public static function recommendation(): ?array
    {
        try {
            $earliest = self::earliestAvailableDate();
            $windowStart = self::bufferFloor();
            $windowDates = self::windowDates($windowStart);
        } catch (ValidationException) {
            return null;
        }

        // Derived from the same one-query occupancy read the walk above used,
        // rather than a COUNT of its own. This figure is a display: the
        // authoritative check is `lockedOccupancyCount()` inside the booking
        // transaction, which is untouched by anything here.
        $scheduled = self::occupancyMap()[$earliest->toDateString()] ?? 0;
        $capacity = [
            'max' => self::maxCapacityFor(self::availability($earliest)),
        ];

        return [
            'earliest_date' => $earliest->toDateString(),
            'earliest_date_label' => $earliest->format('M j (l), Y'),
            'capacity' => [
                'scheduled' => $scheduled,
                'max' => $capacity['max'],
                'remaining' => max(0, $capacity['max'] - $scheduled),
            ],
            'window_start' => $windowStart->toDateString(),
            'window_start_label' => $windowStart->format('M j (l), Y'),
            'window_end' => end($windowDates)->toDateString(),
            'window_end_label' => end($windowDates)->format('M j (l), Y'),
            'window_dates' => array_map(fn (CarbonImmutable $d) => $d->toDateString(), $windowDates),
            'window_dates_label' => self::formatWindowDates($windowDates),
            'window_operational_days' => (int) config('mmsc.admission.onsite_scheduling.window_operational_days'),
            'operating_hours_label' => '7:00 AM–5:00 PM',
            'default_instructions' => config('mmsc.admission.onsite_scheduling.default_instructions'),
        ];
    }

    private static function occupancyQuery(CarbonInterface $date)
    {
        return AdmissionApplication::query()
            ->whereNotNull('onsite_scheduled_at')
            ->whereDate('onsite_scheduled_at', $date->toDateString())
            ->whereNotIn('review_status', [
                AdmissionApplication::REVIEW_REJECTED,
                AdmissionApplication::REVIEW_EXPIRED,
            ]);
    }

    /**
     * Used inside the locked transaction at confirm time — see
     * AdmissionReviewController::approveOnsite(). Postgres refuses `FOR
     * UPDATE` combined with an aggregate (`SELECT count(*) ... FOR UPDATE`
     * errors with "Feature not supported"), so the locked rows are selected
     * and counted in PHP instead of asking the database to count them.
     */
    public static function lockedOccupancyCount(CarbonInterface $date): int
    {
        return self::occupancyQuery($date)->lockForUpdate()->pluck('id')->count();
    }
}