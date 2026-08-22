<?php

namespace App\Support;

use App\Models\FeeSetting;
use App\Models\GradeLevelSetting;
use App\Models\SchoolProfile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * What Admin configured, read by everything else.
 *
 * The governance half of the same arrangement {@see SchoolCalendar} provides
 * for the Registrar's operating calendar: Admin writes rules here, other
 * modules read them through this class, and `config/mmsc.php` answers whenever
 * the school has configured nothing.
 *
 * **Admin governs; the departments operate.** Nothing this class exposes
 * decides an outcome. It says who the school is on a DepEd form, which grades
 * it offers and how big a section may be, and what a year costs — and the
 * exporters, the Sectioning screen and Accounting's assessors do their own work
 * with those answers.
 *
 * Cached and invalidated by the models on write, for the same reason the
 * calendar is: the exporters and the fee assessors read this on paths that run
 * per request, and the database is remote at roughly 270ms a round trip.
 */
final class SchoolGovernance
{
    private const CACHE_KEY = 'mmsc.school-governance';

    /** @var array<string, mixed>|null */
    private static ?array $memo = null;

    public static function forget(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * One field of the school's identity, falling back to config.
     *
     * This is what the DepEd exporters call. Returns '' rather than null for a
     * value nobody has set, because a header cell wants a blank string and an
     * exporter should not have to decide what null prints as.
     */
    public static function school(string $field): string
    {
        $stored = self::settings()['school'][$field] ?? null;

        if (filled($stored)) {
            return (string) $stored;
        }

        $configKey = SchoolProfile::CONFIG_FALLBACKS[$field] ?? null;

        return $configKey ? (string) config($configKey, '') : '';
    }

    /** @return array<string, string> */
    public static function schoolProfile(): array
    {
        return collect(array_keys(SchoolProfile::CONFIG_FALLBACKS))
            ->mapWithKeys(fn (string $field) => [$field => self::school($field)])
            ->all();
    }

    /**
     * The grades the school actually offers, in order.
     *
     * Falls back to Grade 1–12 when nothing is configured, which is what every
     * other screen already assumes — a school that has not visited Admin must
     * not find its grade dropdowns empty.
     *
     * @return array<int, string>
     */
    public static function offeredGrades(): array
    {
        $configured = self::settings()['grades'];

        if ($configured === []) {
            return GradeLevelSetting::allGrades();
        }

        return collect(GradeLevelSetting::allGrades())
            ->filter(fn (string $grade) => $configured[$grade]['is_offered'] ?? true)
            ->values()
            ->all();
    }

    /**
     * The largest a section of this grade may be, or null when the school has
     * set no ceiling of its own.
     *
     * Null means "use the system-wide bound in `mmsc.sectioning.capacity_max`",
     * so an unconfigured grade behaves exactly as it did.
     */
    public static function maxSectionSize(?string $gradeLevel): ?int
    {
        if ($gradeLevel === null) {
            return null;
        }

        $size = self::settings()['grades'][$gradeLevel]['max_section_size'] ?? null;

        return $size ? (int) $size : null;
    }

    /**
     * A configured rate, or null to fall back to `mmsc.fees`.
     *
     * The assessors call this and use the config value when it answers null —
     * so an empty fee table leaves every existing assessment arithmetic
     * untouched.
     */
    public static function fee(string $academicYear, string $category, string $scopeKey): ?float
    {
        $amount = self::settings()['fees'][$academicYear][$category][$scopeKey] ?? null;

        return $amount === null ? null : (float) $amount;
    }

    /** @return array<string, mixed> */
    public static function feesFor(string $academicYear): array
    {
        return self::settings()['fees'][$academicYear] ?? [];
    }

    /* ------------------------------------------------------------------ */

    /** @return array<string, mixed> */
    private static function settings(): array
    {
        return self::$memo ??= Cache::rememberForever(self::CACHE_KEY, fn () => self::build());
    }

    /** @return array<string, mixed> */
    private static function build(): array
    {
        $blank = ['school' => [], 'grades' => [], 'fees' => []];

        // Safe before the migration has run and on any database that predates
        // it — the config defaults answer every question either way.
        if (! Schema::hasTable('school_profiles')) {
            return $blank;
        }

        $profile = SchoolProfile::query()->first();

        $grades = GradeLevelSetting::query()
            ->get()
            ->keyBy('grade_level')
            ->map(fn (GradeLevelSetting $g) => [
                'is_offered' => (bool) $g->is_offered,
                'max_section_size' => $g->max_section_size,
                'band' => $g->band,
            ])
            ->all();

        $fees = [];

        foreach (FeeSetting::query()->get() as $fee) {
            $fees[$fee->academic_year][$fee->category][$fee->scope_key] = (float) $fee->amount;
        }

        return [
            'school' => $profile ? $profile->only(array_keys(SchoolProfile::CONFIG_FALLBACKS)) : [],
            'grades' => $grades,
            'fees' => $fees,
        ];
    }
}
