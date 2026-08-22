<?php

namespace App\Support;

use App\Models\DocumentRequirement;
use App\Models\EnrollmentPeriod;
use App\Models\NotificationSetting;
use App\Models\SchoolYear;
use App\Providers\SchoolSettingsServiceProvider;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * The one place the rest of the application reads what Settings decided.
 *
 * **Settings defines the rules; this is how everything else consumes them.** No
 * module queries `school_years` or `enrollment_periods` directly — they ask
 * here, and get an answer whether or not the school has configured anything.
 *
 * **`config/mmsc.php` is the fallback, and that is load-bearing.** Every value
 * here already had a config home before Settings existed, and with the tables
 * empty this class returns exactly what the config says. A school that has not
 * opened Settings yet must not find its academic year unset, and a fresh test
 * database must not need seeding before the admission flow works.
 *
 * **It is cached, because the alternative is a query on every request in the
 * app.** `config('mmsc.academic_year')` is read from over a hundred call sites,
 * and the database is remote — roughly 270ms a round trip. So the whole
 * settings picture is read once, cached, and invalidated by the models
 * themselves on any write (see each model's `booted()`), rather than by every
 * caller remembering to. The cache store is the local filesystem, so a read
 * costs nothing worth measuring.
 *
 * The `Schema::hasTable()` guard is what lets this be safe to call during a
 * migration or on a database that predates the settings tables — it degrades to
 * the config defaults instead of throwing.
 */
final class SchoolCalendar
{
    private const CACHE_KEY = 'mmsc.school-settings';

    /** @var array<string, mixed>|null */
    private static ?array $memo = null;

    /**
     * Drop the cached picture. Called by the settings models on write — never
     * needed at a call site.
     */
    public static function forget(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * The active school year, or null when the school has configured none.
     *
     * Callers wanting the *label* should use {@see activeAcademicYear()}, which
     * always answers.
     */
    public static function activeYear(): ?SchoolYear
    {
        $id = self::settings()['active_year_id'];

        return $id === null ? null : SchoolYear::find($id);
    }

    /**
     * The school year everything is filed under — the active row's label, or
     * the config default when Settings has not been used.
     *
     * This is what `config('mmsc.academic_year')` resolves to at boot, so the
     * hundred-odd existing call sites became Settings-driven without any of
     * them changing. See {@see SchoolSettingsServiceProvider}.
     */
    public static function activeAcademicYear(): string
    {
        return self::settings()['academic_year']
            ?? (string) config('mmsc.academic_year', '2026-2027');
    }

    /**
     * When each term ends, for the active year — `['term1' => 'Y-m-d', ...]`,
     * with any the school has not set left null.
     *
     * @return array<string, ?string>
     */
    public static function termBoundaries(): array
    {
        return self::settings()['terms'];
    }

    /**
     * Whether a named enrollment window is open right now.
     *
     * **The default when nothing is configured is `true`.** A school that has
     * not filled in its dates has not decided to close anything, and refusing a
     * family's re-enrollment because an administrator never opened Settings
     * would be the system inventing a policy. Closing a window is a deliberate
     * act — it needs dates.
     */
    public static function periodIsOpen(string $key): bool
    {
        $period = self::settings()['periods'][$key] ?? null;

        if ($period === null || $period['opens_on'] === null || $period['closes_on'] === null) {
            return true;
        }

        return $period['state'] === EnrollmentPeriod::OPEN;
    }

    /**
     * What to tell a family when a window is not open — null when it is.
     *
     * The message names the dates whenever the school has set them, because
     * "enrollment is closed" with no date is the message that generates a phone
     * call.
     */
    public static function periodClosedMessage(string $key): ?string
    {
        if (self::periodIsOpen($key)) {
            return null;
        }

        $period = self::settings()['periods'][$key];
        $label = EnrollmentPeriod::PERIOD_LABELS[$key] ?? $key;

        return $period['state'] === EnrollmentPeriod::SCHEDULED
            ? $label.' opens on '.$period['opens_on_label'].'. Nothing to do until then.'
            : $label.' closed on '.$period['closes_on_label'].'. Contact the Registrar\'s Office if you still need to proceed.';
    }

    /** @return array<string, array<string, mixed>> */
    public static function periods(): array
    {
        return self::settings()['periods'];
    }

    /**
     * Every configured document requirement, loaded once.
     *
     * Returned as models rather than arrays because
     * {@see DocumentRequirement::forContext()} resolves scope precedence over
     * them, and that logic belongs on the model.
     *
     * @return Collection<int, DocumentRequirement>
     */
    public static function documentRequirements(): Collection
    {
        if (! self::settings()['has_requirements']) {
            return collect();
        }

        return DocumentRequirement::all();
    }

    /** @return array<string, bool> */
    public static function notificationSettings(): array
    {
        return self::settings()['notifications'];
    }

    /* ------------------------------------------------------------------ */

    /**
     * The whole settings picture, in one cached array.
     *
     * Deliberately one blob rather than a cache entry per question: the values
     * are read together on nearly every request, they change together, and one
     * key is one thing to invalidate correctly.
     *
     * @return array<string, mixed>
     */
    private static function settings(): array
    {
        return self::$memo ??= Cache::rememberForever(self::CACHE_KEY, fn () => self::build());
    }

    /** @return array<string, mixed> */
    private static function build(): array
    {
        $blank = [
            'active_year_id' => null,
            'academic_year' => null,
            'terms' => ['term1' => null, 'term2' => null, 'term3' => null],
            'periods' => [],
            'has_requirements' => false,
            'notifications' => [],
        ];

        // Safe before the settings migration has run, and on any database that
        // predates it — the config defaults still answer every question.
        if (! Schema::hasTable('school_years')) {
            return $blank;
        }

        $year = SchoolYear::where('status', SchoolYear::ACTIVE)->first();

        $periods = [];

        if ($year !== null) {
            foreach ($year->periods as $period) {
                $periods[$period->period_key] = [
                    'state' => $period->state(),
                    'opens_on' => $period->opens_on?->toDateString(),
                    'closes_on' => $period->closes_on?->toDateString(),
                    'opens_on_label' => $period->opens_on?->format('F j, Y'),
                    'closes_on_label' => $period->closes_on?->format('F j, Y'),
                ];
            }
        }

        return [
            'active_year_id' => $year?->id,
            'academic_year' => $year?->academic_year,
            'terms' => [
                'term1' => $year?->term_1_ends_on?->toDateString(),
                'term2' => $year?->term_2_ends_on?->toDateString(),
                'term3' => $year?->ends_on?->toDateString(),
            ],
            'periods' => $periods,
            'has_requirements' => DocumentRequirement::query()->exists(),
            'notifications' => NotificationSetting::query()
                ->pluck('enabled', 'setting_key')
                ->map(fn ($v) => (bool) $v)
                ->all(),
        ];
    }
}
