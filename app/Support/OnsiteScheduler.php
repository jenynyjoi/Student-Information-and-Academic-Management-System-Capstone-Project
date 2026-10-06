<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use App\Models\OnsiteAvailability;
use App\Models\SchoolCalendarDate;
use App\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The rules behind "Approve & Schedule Onsite Verification".
 *
 * This class knows the scheduling rules and never the numbers — operating
 * days/hours, the daily cap, notice buffer, and number of reschedule choices
 * come from configuration or the active school year, because those are policy
 * that changes independently of code. A day's occupancy is counted live off
 * `admission_applications.onsite_scheduled_at` rather than cached anywhere,
 * the same "counted, never stored" rule the Enrollment Status screen follows.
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
            ->orderBy('date')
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

        self::$scheduleConfigured = (bool) (
            ($year?->onsite_starts_on !== null)
            || ($year?->onsite_ends_on !== null)
            || ($year?->onsite_working_days !== null)
            || ($year?->onsite_min_lead_days !== null)
            || ($year?->onsite_date_choices !== null)
            || ($year?->onsite_daily_capacity !== null)
            || (self::$availability !== [] && self::$availability !== null)
        );

        return self::$scheduleConfigured;
    }

    /** @return array<int, int> */
    public static function workingDays(): array
    {
        $configured = self::schoolYear()?->onsite_working_days;
        $days = is_array($configured)
            ? $configured
            : (array) config('mmsc.admission.onsite_scheduling.operating_days', []);

        return array_values(array_unique(array_map('intval', $days)));
    }

    public static function leadDays(): int
    {
        return max(0, (int) (self::schoolYear()?->onsite_min_lead_days
            ?? config('mmsc.admission.onsite_scheduling.buffer_days', 7)));
    }

    public static function applicantDateChoices(): int
    {
        return max(1, (int) (self::schoolYear()?->onsite_date_choices
            ?? config('mmsc.admission.onsite_scheduling.applicant_date_choices', 3)));
    }

    private static function isRegularDay(CarbonInterface $date, ?SchoolYear $year = null): bool
    {
        $year ??= self::schoolYear();

        return $year?->onsite_starts_on !== null
            && $year->onsite_ends_on !== null
            && ! $date->lt($year->onsite_starts_on->startOfDay())
            && ! $date->gt($year->onsite_ends_on->endOfDay())
            && in_array($date->dayOfWeekIso, self::workingDays(), true);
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
        return self::isOperationalSlot(self::availability($date), $date);
    }

    private static function isOperationalSlot(?OnsiteAvailability $slot, CarbonInterface $date): bool
    {
        $year = self::schoolYear();
        if (! $year?->onsite_starts_on
            || ! $year->onsite_ends_on
            || $date->lt($year->onsite_starts_on->startOfDay())
            || $date->gt($year->onsite_ends_on->endOfDay())
            || isset(self::blackouts()[$date->toDateString()])
            || $slot?->status === OnsiteAvailability::UNAVAILABLE) {
            return false;
        }

        return self::isRegularDay($date, $year)
            || ($slot?->status === OnsiteAvailability::AVAILABLE && $slot->working_day_override);
    }

    /**
     * @return array{scheduled: int, max: int, remaining: int, starts_at: string, ends_at: string}
     */
    public static function capacityFor(CarbonInterface $date): array
    {
        $slot = self::availability($date);
        $max = self::maxCapacityFor($slot, $date);
        $scheduled = self::occupancyQuery($date)->count();

        return [
            'scheduled' => $scheduled,
            'max' => $max,
            'remaining' => max(0, $max - $scheduled),
            'starts_at' => self::hoursFor($slot)['start'],
            'ends_at' => self::hoursFor($slot)['end'],
        ];
    }

    private static function maxCapacityFor(?OnsiteAvailability $slot, ?CarbonInterface $date = null): int
    {
        if ($slot?->status === OnsiteAvailability::AVAILABLE && $slot->max_capacity !== null) {
            return $slot->max_capacity;
        }

        return self::defaultDailyCapacity(self::schoolYear());
    }

    /** @return array{start: string, end: string} */
    private static function hoursFor(?OnsiteAvailability $slot): array
    {
        $hours = (array) config('mmsc.admission.onsite_scheduling.operating_hours', []);

        return [
            'start' => (string) ($slot?->starts_at ?: ($hours['start'] ?? '07:00')),
            'end' => (string) ($slot?->ends_at ?: ($hours['end'] ?? '17:00')),
        ];
    }

    private static function timeLabel(string $time): string
    {
        return CarbonImmutable::createFromFormat('!H:i:s', strlen($time) === 5 ? $time.':00' : $time)
            ->format('g:i A');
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
            ->where('academic_year', self::academicYear())
            ->whereNotNull('onsite_scheduled_at')
            ->whereNotIn('review_status', [
                AdmissionApplication::REVIEW_REJECTED,
                AdmissionApplication::REVIEW_EXPIRED,
            ])
            ->pluck('onsite_scheduled_at')
            ->countBy(fn ($at) => CarbonImmutable::parse($at)->toDateString())
            ->all();
    }

    /** The fixed earliest-allowed date, exactly `lead_days` calendar days out. */
    public static function bufferFloor(?CarbonInterface $from = null): CarbonImmutable
    {
        return CarbonImmutable::instance($from ?? now())
            ->addDays(self::leadDays())
            ->startOfDay();
    }

    /**
     * The earliest operational date in the scheduling period at or after the
     * fixed lead-time floor with remaining capacity — the appointment assigned.
     */
    public static function earliestAvailableDate(?CarbonInterface $from = null): CarbonImmutable
    {
        $date = self::availableDates(null, 1, $from)[0] ?? null;

        if ($date !== null) {
            return CarbonImmutable::parse($date['date']);
        }

        throw ValidationException::withMessages([
            'scheduled_at' => 'No onsite date in the scheduling period has remaining capacity. Check the period, working days, closures, and capacity.',
        ]);
    }

    /**
     * @return array<int, array{date: string, date_label: string, max: int, scheduled: int, remaining: int}>
     */
    public static function availableDates(
        ?int $excludeApplicationId = null,
        ?int $limit = null,
        ?CarbonInterface $from = null
    ): array {
        self::loadAvailability();
        $year = self::schoolYear();
        if (! $year?->onsite_starts_on || ! $year->onsite_ends_on) {
            return [];
        }

        $floor = CarbonImmutable::instance($from ?? self::bufferFloor())->startOfDay();
        $start = CarbonImmutable::instance($year->onsite_starts_on)->startOfDay()->max($floor);
        $end = CarbonImmutable::instance($year->onsite_ends_on)->startOfDay();
        if ($start->gt($end)) {
            return [];
        }

        $occupancy = self::occupancyMap();
        $excludedDate = $excludeApplicationId
            ? AdmissionApplication::query()->whereKey($excludeApplicationId)->value('onsite_scheduled_at')
            : null;
        $excludedDate = $excludedDate ? CarbonImmutable::parse($excludedDate)->toDateString() : null;
        $dates = [];

        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            $key = $date->toDateString();
            $slot = self::availability($date);
            if (! self::isOperationalSlot($slot, $date)) {
                continue;
            }
            $scheduled = max(0, ($occupancy[$key] ?? 0) - ($excludedDate === $key ? 1 : 0));
            $max = self::maxCapacityFor($slot, $date);
            if ($scheduled >= $max) {
                continue;
            }

            $dates[] = [
                'date' => $key,
                'date_label' => $date->format('F j, Y'),
                'max' => $max,
                'scheduled' => $scheduled,
                'remaining' => $max - $scheduled,
            ];
            if ($limit !== null && count($dates) >= $limit) {
                break;
            }
        }

        return $dates;
    }

    /**
     * Rescheduling uses the same period and date-specific overrides as initial
     * scheduling, but does not re-apply the initial appointment lead time.
     *
     * @return array<int, array{date: string, date_label: string, max: int, scheduled: int, remaining: int}>
     */
    public static function rescheduleDates(int $excludeApplicationId, ?int $limit = null): array
    {
        $year = self::schoolYear();
        if (! $year?->onsite_starts_on || ! $year->onsite_ends_on) {
            return [];
        }

        self::loadAvailability();
        $start = CarbonImmutable::instance($year->onsite_starts_on)->startOfDay();
        $end = CarbonImmutable::instance($year->onsite_ends_on)->startOfDay();
        $firstDate = CarbonImmutable::today()->addDay()->max($start);
        if ($firstDate->gt($end)) {
            return [];
        }

        $occupancy = self::occupancyMap();
        $currentDate = AdmissionApplication::query()
            ->whereKey($excludeApplicationId)
            ->value('onsite_scheduled_at');
        $currentDate = $currentDate ? CarbonImmutable::parse($currentDate)->toDateString() : null;
        $dates = [];

        for ($date = $firstDate; $date->lte($end); $date = $date->addDay()) {
            $key = $date->toDateString();
            $slot = self::availability($date);
            if (! self::isOperationalSlot($slot, $date)) {
                continue;
            }

            $scheduled = max(0, ($occupancy[$key] ?? 0) - ($currentDate === $key ? 1 : 0));
            $max = self::maxCapacityFor($slot, $date);
            if ($scheduled >= $max) {
                continue;
            }

            $dates[] = [
                'date' => $key,
                'date_label' => $date->format('F j, Y'),
                'max' => $max,
                'scheduled' => $scheduled,
                'remaining' => $max - $scheduled,
            ];
            if ($limit !== null && count($dates) >= $limit) {
                break;
            }
        }

        return $dates;
    }

    /**
     * Lock the active schedule, then return the earliest eligible period date.
     * The school-year lock serializes bookings on ordinary dates; any
     * date-specific override row is locked as well.
     */
    public static function lockEarliestAvailableDate(): CarbonImmutable
    {
        $year = self::lockActiveSchoolYear();
        if (! $year?->onsite_starts_on || ! $year->onsite_ends_on) {
            throw ValidationException::withMessages([
                'scheduled_at' => 'Configure the onsite scheduling period before assigning an appointment.',
            ]);
        }

        foreach (self::availableDates() as $candidate) {
            $date = CarbonImmutable::parse($candidate['date']);
            $slot = OnsiteAvailability::query()
                ->where('academic_year', $year->academic_year)
                ->whereDate('date', $date->toDateString())
                ->lockForUpdate()
                ->first();
            if (! self::isOperationalSlot($slot, $date)) {
                continue;
            }
            $count = self::lockedOccupancyCount($date);
            if ($count < self::maxCapacityFor($slot, $date)) {
                return $date;
            }
        }

        throw ValidationException::withMessages([
            'scheduled_at' => 'No onsite date in the scheduling period has remaining capacity. Check the period, working days, closures, and capacity.',
        ]);
    }

    /** Lock a requested reschedule date and re-check its live capacity. */
    public static function lockRequestedDate(CarbonInterface $date, int $excludeApplicationId): void
    {
        if ($date->lt(CarbonImmutable::today()->addDay())) {
            throw ValidationException::withMessages([
                'date' => 'Rescheduled appointments must be on a future date.',
            ]);
        }

        $year = self::lockActiveSchoolYear();
        if (! $year?->onsite_starts_on
            || ! $year->onsite_ends_on
            || $date->lt($year->onsite_starts_on->startOfDay())
            || $date->gt($year->onsite_ends_on->endOfDay())) {
            throw ValidationException::withMessages(['date' => 'Choose an available working day within the scheduling period.']);
        }

        $slot = OnsiteAvailability::query()
            ->where('academic_year', $year->academic_year)
            ->whereDate('date', $date->toDateString())
            ->lockForUpdate()
            ->first();
        if (! self::isOperationalSlot($slot, $date)) {
            throw ValidationException::withMessages(['date' => 'Choose an available working day within the scheduling period.']);
        }

        $capacity = self::maxCapacityFor($slot, $date);
        if ($capacity < 1) {
            throw ValidationException::withMessages(['date' => 'The scheduling period currently has no appointment capacity.']);
        }

        if (self::lockedOccupancyCountExcluding($date, $excludeApplicationId) >= $capacity) {
            throw ValidationException::withMessages(['date' => 'That date has just filled. Choose another available date.']);
        }
    }

    private static function lockActiveSchoolYear(): ?SchoolYear
    {
        $year = SchoolYear::query()
            ->where('status', SchoolYear::ACTIVE)
            ->lockForUpdate()
            ->first();
        self::$schoolYear = $year;
        self::$schoolYearLoaded = true;

        return $year;
    }

    private static function defaultDailyCapacity(?SchoolYear $year = null): int
    {
        $year ??= self::schoolYear();

        return (int) (($year?->onsite_daily_capacity)
            ?: config('mmsc.admission.onsite_scheduling.max_per_day', 0));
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
                    ? 'That date is outside the scheduling period, is not a working day, or is closed.'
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
     * Explain why the scheduling period currently has no eligible date.
     */
    private static function noAvailableDateReason(): string
    {
        $year = self::schoolYear();
        if (! $year?->onsite_starts_on || ! $year->onsite_ends_on) {
            return 'The onsite scheduling period is not configured. Set its start and end dates in Registrar Settings.';
        }

        $floor = self::bufferFloor();
        $start = CarbonImmutable::instance($year->onsite_starts_on)->startOfDay();
        $end = CarbonImmutable::instance($year->onsite_ends_on)->startOfDay();
        if ($floor->gt($end)) {
            return 'The '.self::leadDays().'-day lead-time cutoff of '.$floor->format('F j, Y')
                .' falls after the scheduling period ends on '.$end->format('F j, Y').'. Extend the period or change the lead time.';
        }

        return 'No working date on or after '.$floor->format('F j, Y').' has remaining capacity within the scheduling period '
            .$start->format('F j, Y').'–'.$end->format('F j, Y')
            .'. Check the working days, closures, capacity, and any date-specific overrides in Registrar Settings.';
    }

    /**
     * The smart-default payload the "Approve & Schedule Onsite" modal seeds
     * from. Shared by every caller that presents an application still
     * eligible for scheduling — the portal's initial page load and the
     * per-action refresh after any Registrar mutation both need the same
     * numbers, or the modal loses its recommendation the instant the
     * Registrar does anything (e.g. "Verify All") before opening it.
     *
     * When no date qualifies, the payload carries the reason instead of
     * leaving the modal to imply that the saved dates disappeared.
     *
     * @return array<string, mixed>
     */
    public static function recommendation(): array
    {
        $dates = self::availableDates(null, self::applicantDateChoices());
        $earliest = isset($dates[0]) ? CarbonImmutable::parse($dates[0]['date']) : null;

        if (! $earliest) {
            return [
                'earliest_date' => null,
                'earliest_date_label' => null,
                'eligible_dates' => [],
                'unavailable_reason' => self::noAvailableDateReason(),
                'minimum_lead_days' => self::leadDays(),
                'operating_hours_label' => '7:00 AM–5:00 PM',
                'default_instructions' => config('mmsc.admission.onsite_scheduling.default_instructions'),
            ];
        }

        // Derived from the same one-query occupancy read the walk above used,
        // rather than a COUNT of its own. This figure is a display: the
        // authoritative check is `lockedOccupancyCount()` inside the booking
        // transaction, which is untouched by anything here.
        $first = $dates[0];

        return [
            'earliest_date' => $earliest->toDateString(),
            'earliest_date_label' => $earliest->format('M j (l), Y'),
            'unavailable_reason' => null,
            'capacity' => [
                'scheduled' => $first['scheduled'],
                'max' => $first['max'],
                'remaining' => $first['remaining'],
            ],
            'eligible_dates' => $dates,
            'minimum_lead_days' => self::leadDays(),
            'operating_hours_label' => '7:00 AM–5:00 PM',
            'default_instructions' => config('mmsc.admission.onsite_scheduling.default_instructions'),
        ];
    }

    private static function occupancyQuery(CarbonInterface $date)
    {
        return AdmissionApplication::query()
            ->where('academic_year', self::academicYear())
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
        return self::lockedOccupancyCountExcluding($date, null);
    }

    public static function lockedOccupancyCountExcluding(CarbonInterface $date, ?int $excludeApplicationId): int
    {
        $query = self::occupancyQuery($date);
        if ($excludeApplicationId !== null) {
            $query->whereKeyNot($excludeApplicationId);
        }

        return $query->lockForUpdate()->pluck('id')->count();
    }
}
