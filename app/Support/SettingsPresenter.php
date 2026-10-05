<?php

namespace App\Support;

use App\Http\Controllers\Registrar\RegistrarPortalController;
use App\Models\AdmissionApplication;
use App\Models\DocumentRequirement;
use App\Models\EnrollmentPeriod;
use App\Models\NotificationSetting;
use App\Models\OnsiteAvailability;
use App\Models\SchoolYear;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * What the Registrar's Settings screen renders.
 *
 * Five sections, and the boundary between them and the rest of the system is
 * the point: **Settings defines rules — school year, terms, enrollment windows,
 * document requirements, notifications — and performs no operation itself.**
 * Nothing assembled here assesses a fee, moves a learner, or clears an office.
 *
 * Three things the earlier mockup carried are deliberately absent, and the
 * reasons are worth keeping written down:
 *
 * - **No fee, discount or surcharge rules.** The mockup tied a discount to
 *   Early Registration and a surcharge to Late Enrollment. Accounting owns
 *   assessments, discounts, payment plans and balances; it reads these dates
 *   like any other module and decides its own figures.
 * - **No financial tolerance.** "Allow re-enrollment if the balance is under
 *   ₱500" is a real policy a school can have, and MMSC has not approved one.
 *   Accounting answers Cleared or Balance Due, and the re-enrollment workflow
 *   consumes that answer.
 * - **No global SF10 hard stop.** Whether MMSC holds a learner's SF10 is
 *   `students.sf10_status`; whether it may be released is computed live from
 *   the offices in `mmsc.sf10.release_hold_departments`. A school-wide toggle
 *   blocking enrollment on a missing SF10 would be a policy nobody at MMSC has
 *   decided, applied to every learner at once.
 */
final class SettingsPresenter
{
    /** @return array<string, mixed> */
    public static function payload(?User $viewer = null): array
    {
        $years = SchoolYear::query()
            ->with('periods')
            ->orderByDesc('academic_year')
            ->get();

        $active = $years->firstWhere('status', SchoolYear::ACTIVE);

        return [
            'years' => $years->map(fn (SchoolYear $y) => self::year($y))->values()->all(),
            'active_year_id' => $active?->id,

            // What the config file says, shown when the school has configured
            // no active year — so the screen can be honest that the system is
            // running on a default rather than on anything anybody chose.
            'config_year' => (string) config('mmsc.academic_year', ''),
            'has_active' => $active !== null,

            'statuses' => collect(SchoolYear::STATUS_LABELS)
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),

            'period_keys' => collect(EnrollmentPeriod::PERIOD_LABELS)
                ->map(fn (string $label, string $key) => [
                    'key' => $key,
                    'label' => $label,
                    'note' => EnrollmentPeriod::PERIOD_NOTES[$key] ?? '',
                ])
                ->values()->all(),

            'requirements' => self::requirements(),
            'notifications' => self::notifications(),
            'onsite' => self::onsite($active),
            'profile' => self::profile($viewer),

            // Senior High is the only band that runs terms, and that is derived
            // from the grade level rather than stored on a learner. Shown here
            // so the term-date fields say who they are for.
            'term_based_grades' => array_values((array) config('mmsc.academic_terms.term_based_grades', [])),
        ];
    }

    /**
     * The shape above with nothing queried — the seed for a Settings tab
     * nobody has opened. See the note on
     * {@see RegistrarPortalController}.
     *
     * The vocabularies are the real ones: they are constants and cost no query,
     * and every dropdown on the screen is built from them.
     *
     * @return array<string, mixed>
     */
    public static function blank(): array
    {
        return [
            'years' => [],
            'active_year_id' => null,
            'config_year' => (string) config('mmsc.academic_year', ''),
            'has_active' => false,
            'statuses' => collect(SchoolYear::STATUS_LABELS)
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),
            'period_keys' => collect(EnrollmentPeriod::PERIOD_LABELS)
                ->map(fn (string $label, string $key) => [
                    'key' => $key,
                    'label' => $label,
                    'note' => EnrollmentPeriod::PERIOD_NOTES[$key] ?? '',
                ])
                ->values()->all(),
            'requirements' => [
                'catalog' => self::catalog(),
                'grade_levels' => self::gradeLevels(),
                'applicant_types' => self::applicantTypes(),
                'rows' => [],
                'never_configurable' => self::neverConfigurable(),
            ],
            'notifications' => self::notificationCatalog([]),
            'onsite' => self::onsite(null, false),
            'profile' => self::profile(null),
            'term_based_grades' => array_values((array) config('mmsc.academic_terms.term_based_grades', [])),
        ];
    }

    /* ------------------------------------------------------------------ */

    /** @return array<string, mixed> */
    private static function year(SchoolYear $year): array
    {
        $periods = $year->periods->keyBy('period_key');

        return [
            'id' => $year->id,
            'academic_year' => $year->academic_year,
            'label' => 'S.Y. '.str_replace('-', '–', $year->academic_year),
            'status' => $year->status,
            'status_label' => $year->statusLabel(),
            'status_bg' => $year->statusColor()['bg'],
            'status_fg' => $year->statusColor()['fg'],

            'starts_on' => $year->starts_on?->toDateString(),
            'ends_on' => $year->ends_on?->toDateString(),
            'term_1_ends_on' => $year->term_1_ends_on?->toDateString(),
            'term_2_ends_on' => $year->term_2_ends_on?->toDateString(),
            'eosy_starts_on' => $year->eosy_starts_on?->toDateString(),
            'eosy_ends_on' => $year->eosy_ends_on?->toDateString(),

            'range_label' => $year->starts_on && $year->ends_on
                ? $year->starts_on->format('M j, Y').' – '.$year->ends_on->format('M j, Y')
                : 'Dates not set',
            'weeks' => $year->weekCount(),

            // Senior High's three terms are only derivable once both interior
            // boundaries are set. Saying so beats a screen that silently
            // assumes Term 1.
            'has_term_calendar' => $year->hasTermCalendar(),

            'next_academic_year' => $year->nextAcademicYear(),

            // Every window, configured or not — a period the school has not set
            // still has a card, because an absent card reads as "this school
            // does not do reservations" rather than "nobody has set the dates".
            'periods' => collect(EnrollmentPeriod::PERIOD_LABELS)
                ->map(function (string $label, string $key) use ($periods) {
                    $period = $periods->get($key);

                    return [
                        'key' => $key,
                        'label' => $label,
                        'note' => EnrollmentPeriod::PERIOD_NOTES[$key] ?? '',
                        'opens_on' => $period?->opens_on?->toDateString(),
                        'closes_on' => $period?->closes_on?->toDateString(),
                        'window_label' => $period?->windowLabel() ?? 'No dates set',
                        'state' => $period?->state() ?? EnrollmentPeriod::UNSET,
                        'state_label' => $period?->stateLabel() ?? EnrollmentPeriod::STATE_LABELS[EnrollmentPeriod::UNSET],
                        'state_bg' => ($period?->stateColor() ?? EnrollmentPeriod::STATE_COLORS[EnrollmentPeriod::UNSET])['bg'],
                        'state_fg' => ($period?->stateColor() ?? EnrollmentPeriod::STATE_COLORS[EnrollmentPeriod::UNSET])['fg'],
                        'custom_note' => $period?->note,
                    ];
                })
                ->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private static function requirements(): array
    {
        return [
            'catalog' => self::catalog(),
            'grade_levels' => self::gradeLevels(),
            'applicant_types' => self::applicantTypes(),
            'never_configurable' => self::neverConfigurable(),
            'rows' => DocumentRequirement::query()
                ->orderBy('doc_key')
                ->orderBy('grade_level')
                ->get()
                ->map(fn (DocumentRequirement $r) => [
                    'id' => $r->id,
                    'doc_key' => $r->doc_key,
                    'document' => $r->documentName(),
                    'grade_level' => $r->grade_level,
                    'applicant_type' => $r->applicant_type,
                    'scope' => $r->scopeLabel(),
                    'is_required' => $r->is_required,
                ])
                ->values()->all(),
        ];
    }

    /** @return array<int, array<string, string>> */
    private static function catalog(): array
    {
        return collect(DocumentRequirement::catalog())
            ->map(fn (string $name, string $key) => ['key' => $key, 'label' => $name])
            ->values()->all();
    }

    /** @return array<int, string> */
    private static function gradeLevels(): array
    {
        // Grade 1 to Grade 12 — MMSC has no Kinder, same list the sectioning
        // form and the import validator use.
        return collect(range(1, 12))->map(fn (int $n) => 'Grade '.$n)->all();
    }

    /** @return array<int, array<string, string>> */
    private static function applicantTypes(): array
    {
        return collect(DocumentRequirement::APPLICANT_TYPES)
            ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
            ->values()->all();
    }

    /**
     * Why SF10 is not in the catalog, said on the screen rather than only in
     * the code. A Registrar looking for it should find the reason and the place
     * it actually lives, not a gap.
     *
     * @return array<int, array<string, string>>
     */
    private static function neverConfigurable(): array
    {
        return [[
            'label' => 'SF10 / Form 137',
            'reason' => 'Not a requirement a family can hand in. The permanent record moves registrar-to-registrar '
                .'on an official request, so it is tracked per learner in Student Records and worked in Document '
                .'Requests — never as a checklist item somebody could tick.',
        ]];
    }

    /** @return array<int, array<string, mixed>> */
    private static function notifications(): array
    {
        return self::notificationCatalog(
            NotificationSetting::query()->pluck('enabled', 'setting_key')->all()
        );
    }

    /** @return array<string, mixed> */
    private static function onsite(?SchoolYear $schoolYear = null, bool $query = true): array
    {
        $year = $schoolYear?->academic_year ?? (string) config('mmsc.academic_year', '');
        $dailyCapacity = (int) ($schoolYear?->onsite_daily_capacity ?: config('mmsc.admission.onsite_scheduling.max_per_day', 0));

        $availability = $query
            ? OnsiteAvailability::query()->where('academic_year', $year)->orderBy('date')->get()
            : collect();
        $bookedByDate = $query
            ? AdmissionApplication::query()
                ->where('academic_year', $year)
                ->whereNotNull('onsite_scheduled_at')
                ->whereNotIn('review_status', ['rejected', 'expired'])
                ->pluck('onsite_scheduled_at')
                ->countBy(fn ($date) => CarbonImmutable::parse($date)->toDateString())
            : collect();

        $rows = $availability
            ->map(function (OnsiteAvailability $availability) use ($dailyCapacity, $bookedByDate): array {
                $booked = $bookedByDate[$availability->date->toDateString()] ?? 0;
                $max = $availability->max_capacity ?: $dailyCapacity;
                $fullyBooked = $booked >= $max;

                return [
                    'id' => $availability->id,
                    'date' => $availability->date->toDateString(),
                    'date_label' => $availability->date->format('F j, Y'),
                    'max_capacity' => $max,
                    'capacity_override' => $availability->max_capacity !== null,
                    'booked' => $booked,
                    'remaining' => max(0, $max - $booked),
                    'status' => $availability->status,
                    'status_label' => $fullyBooked ? 'Fully Booked' : $availability->statusLabel(),
                    'working_day_override' => $availability->working_day_override,
                    'note' => $availability->note,
                ];
            })
            ->values()
            ->all();

        return [
            'academic_year' => $year,
            'daily_capacity' => $dailyCapacity,
            'period_start' => $schoolYear?->onsite_starts_on?->toDateString() ?? '',
            'period_end' => $schoolYear?->onsite_ends_on?->toDateString() ?? '',
            'working_days' => array_map('intval', $schoolYear?->onsite_working_days
                ?? (array) config('mmsc.admission.onsite_scheduling.operating_days', [])),
            'lead_days' => (int) ($schoolYear?->onsite_min_lead_days
                ?? config('mmsc.admission.onsite_scheduling.buffer_days', 7)),
            'date_choices' => (int) ($schoolYear?->onsite_date_choices
                ?? config('mmsc.admission.onsite_scheduling.applicant_date_choices', 3)),
            'rows' => $rows,
            'statuses' => collect(OnsiteAvailability::STATUSES)
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $stored
     * @return array<int, array<string, mixed>>
     */
    private static function notificationCatalog(array $stored): array
    {
        return collect(NotificationSetting::CATALOG)
            ->map(fn (array $def, string $key) => [
                'key' => $key,
                'group' => $def['group'],
                'label' => $def['label'],
                'note' => $def['note'],
                // Absent means on: every one of these sends today, so a missing
                // row has to mean the behaviour the system already has.
                'enabled' => (bool) ($stored[$key] ?? true),
            ])
            ->values()->all();
    }

    /**
     * The viewer's own account. Read-only apart from the password — audit
     * logging happens automatically everywhere else in the system and is not
     * something this page configures.
     *
     * @return array<string, mixed>
     */
    private static function profile(?User $viewer): array
    {
        if ($viewer === null) {
            return ['name' => '', 'email' => '', 'role' => '', 'staff_title' => '', 'initials' => '', 'must_change_password' => false];
        }

        $initials = collect(preg_split('/\s+/', trim($viewer->name)) ?: [])
            ->filter()
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');

        return [
            'name' => $viewer->name,
            'email' => $viewer->email,
            'role' => (string) (config('mmsc.roles.'.$viewer->role.'.label') ?? $viewer->role),
            'staff_title' => (string) ($viewer->staff_title ?? ''),
            'initials' => $initials ?: 'U',
            'must_change_password' => (bool) $viewer->must_change_password,
        ];
    }
}
