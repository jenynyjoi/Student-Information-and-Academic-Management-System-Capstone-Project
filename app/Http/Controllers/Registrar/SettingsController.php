<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Account\AccountSecurityController;
use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AuditLog;
use App\Models\DocumentRequirement;
use App\Models\EnrollmentPeriod;
use App\Models\NotificationSetting;
use App\Models\OnsiteAvailability;
use App\Models\SchoolCalendarDate;
use App\Models\SchoolYear;
use App\Support\PasswordChangeNotifier;
use App\Support\SchoolCalendar;
use App\Support\SettingsPresenter;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * School-wide settings — the rules every other module reads.
 *
 * **This controller writes rules and performs no operation.** Nothing here
 * enrolls a learner, assesses a peso, or clears an office; it records when the
 * school year runs, when each window is open, what documents are asked for, and
 * which notices go out. The modules that do the work read those answers through
 * {@see SchoolCalendar}.
 *
 * Every write is audited under the `settings` kind, because these are decisions
 * that change behaviour for everybody at once — moving the active school year
 * re-files the entire application, and an unexplained change to it is the kind
 * of thing somebody has to be able to trace back.
 */
class SettingsController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'settings' => SettingsPresenter::payload(request()->user()),
        ]);
    }

    /* ---------------- School years and terms ---------------- */

    public function storeYear(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_year' => ['required', 'string', 'regex:/^\d{4}-\d{4}$/', 'unique:school_years,academic_year'],
        ], [
            'academic_year.regex' => 'Use the form 2027-2028.',
            'academic_year.unique' => 'That school year already exists.',
        ]);

        // A year has to run forwards and be one year long — 2027-2029 is a
        // typo, and filing a register under it is not something anyone would
        // notice until the following June.
        [$from, $to] = array_map('intval', explode('-', $validated['academic_year']));

        if ($to !== $from + 1) {
            throw ValidationException::withMessages([
                'academic_year' => 'A school year spans two consecutive years — '.$from.'-'.($from + 1).'.',
            ]);
        }

        $year = SchoolYear::create([
            'academic_year' => $validated['academic_year'],
            'status' => SchoolYear::PLANNING,
            'updated_by' => $request->user()->id,
        ]);

        AuditLog::record(
            'School year '.$year->academic_year.' created (Planning)',
            'Settings — School Year',
            'settings',
            'info',
        );

        return $this->fresh('S.Y. '.$year->academic_year.' added. It stays in Planning until you activate it.');
    }

    public function updateYear(Request $request, SchoolYear $year): JsonResponse
    {
        $validated = $request->validate([
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date'],
            'term_1_ends_on' => ['nullable', 'date'],
            'term_2_ends_on' => ['nullable', 'date'],
            'eosy_starts_on' => ['nullable', 'date'],
            'eosy_ends_on' => ['nullable', 'date'],
        ]);

        self::assertChronology($validated);

        $before = $year->only(array_keys($validated));
        $year->fill($validated);
        $year->updated_by = $request->user()->id;
        $year->save();

        $changes = collect($validated)
            ->filter(fn ($value, $key) => (string) $value !== (string) ($before[$key] instanceof \DateTimeInterface ? $before[$key]->format('Y-m-d') : $before[$key]))
            ->keys()
            ->map(fn (string $key) => str_replace('_', ' ', $key))
            ->implode(', ');

        if ($changes !== '') {
            AuditLog::record(
                'School year '.$year->academic_year.' calendar updated — '.$changes,
                'Settings — School Year',
                'settings',
                'info',
            );
        }

        return $this->fresh('Calendar saved for S.Y. '.$year->academic_year.'.');
    }

    /**
     * Make one school year the active one.
     *
     * **This moves the whole application.** `config('mmsc.academic_year')`
     * resolves to the active year at boot, so every roster, every clearance
     * matrix and every export re-files itself the moment this is written. It is
     * therefore a deliberate act with a confirmation on the screen, logged at
     * warning level, and it demotes whatever was active inside the same
     * transaction — two active years would leave the system reading whichever
     * the database happened to return first.
     */
    public function activateYear(Request $request, SchoolYear $year): JsonResponse
    {
        if ($year->status === SchoolYear::CLOSED) {
            throw ValidationException::withMessages([
                'status' => 'A closed school year cannot be reactivated. Create the next year instead.',
            ]);
        }

        $previous = SchoolYear::where('status', SchoolYear::ACTIVE)->where('id', '!=', $year->id)->first();

        DB::transaction(function () use ($year, $previous, $request) {
            $previous?->forceFill(['status' => SchoolYear::CLOSED, 'updated_by' => $request->user()->id])->save();
            $year->forceFill(['status' => SchoolYear::ACTIVE, 'updated_by' => $request->user()->id])->save();
        });

        AuditLog::record(
            'Active school year set to '.$year->academic_year
                .($previous ? ' — '.$previous->academic_year.' closed' : '')
                .'. Every module now files under the new year.',
            'Settings — School Year',
            'settings',
            'warning',
        );

        return $this->fresh('S.Y. '.$year->academic_year.' is now the active school year.');
    }

    public function updateYearStatus(Request $request, SchoolYear $year): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([SchoolYear::PLANNING, SchoolYear::CLOSED])],
        ], [
            'status.in' => 'Use Activate to make a year active — it has to close the previous one at the same time.',
        ]);

        if ($year->status === $validated['status']) {
            throw ValidationException::withMessages(['status' => 'That is already the status.']);
        }

        $was = $year->statusLabel();
        $year->forceFill(['status' => $validated['status'], 'updated_by' => $request->user()->id])->save();

        AuditLog::record(
            'School year '.$year->academic_year.': '.$was.' → '.$year->statusLabel(),
            'Settings — School Year',
            'settings',
            'warning',
        );

        return $this->fresh('S.Y. '.$year->academic_year.' is now '.strtolower($year->statusLabel()).'.');
    }

    /* ---------------- Enrollment periods ---------------- */

    /**
     * Set one window's dates.
     *
     * Clearing both dates removes the window rather than storing a blank one:
     * an unset window and a window with no dates are the same fact, and keeping
     * a row for it would mean two ways to say it.
     */
    public function savePeriod(Request $request, SchoolYear $year): JsonResponse
    {
        $validated = $request->validate([
            'period_key' => ['required', Rule::in(array_keys(EnrollmentPeriod::PERIOD_LABELS))],
            'opens_on' => ['nullable', 'date'],
            'closes_on' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $opens = $validated['opens_on'] ?? null;
        $closes = $validated['closes_on'] ?? null;

        if ((bool) $opens !== (bool) $closes) {
            throw ValidationException::withMessages([
                'closes_on' => 'Give both dates or neither — a window with one end is not a window.',
            ]);
        }

        if ($opens && $closes && $closes < $opens) {
            throw ValidationException::withMessages([
                'closes_on' => 'The closing date cannot be before the opening date.',
            ]);
        }

        $label = EnrollmentPeriod::PERIOD_LABELS[$validated['period_key']];

        if (! $opens) {
            $year->periods()->where('period_key', $validated['period_key'])->delete();

            AuditLog::record(
                $label.' window cleared for '.$year->academic_year,
                'Settings — Enrollment Periods',
                'settings',
                'info',
            );

            return $this->fresh($label.' window cleared.');
        }

        $year->periods()->updateOrCreate(
            ['period_key' => $validated['period_key']],
            ['opens_on' => $opens, 'closes_on' => $closes, 'note' => $validated['note'] ?? null],
        );

        AuditLog::record(
            $label.' set to '.$opens.' – '.$closes.' for '.$year->academic_year,
            'Settings — Enrollment Periods',
            'settings',
            'info',
        );

        return $this->fresh($label.' window saved.');
    }

    /* ---------------- Document requirements ---------------- */

    public function saveRequirement(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'doc_key' => ['required', Rule::in(DocumentRequirement::CONFIGURABLE)],
            'grade_level' => ['nullable', 'string', 'max:40'],
            'applicant_type' => ['nullable', Rule::in(array_keys(DocumentRequirement::APPLICANT_TYPES))],
            'is_required' => ['required', 'boolean'],
        ], [
            'doc_key.in' => 'That document cannot be configured here. SF10 in particular moves registrar-to-registrar '
                .'and is never collected from a family — it is tracked in Student Records instead.',
        ]);

        // Both scopes are nullable and the client omits them entirely rather
        // than sending null, so read them with a default — `?:` on a missing
        // key is a notice, and a rule silently filed under the wrong scope is
        // worse than a refusal.
        $requirement = DocumentRequirement::updateOrCreate(
            [
                'doc_key' => $validated['doc_key'],
                'grade_level' => ($validated['grade_level'] ?? null) ?: null,
                'applicant_type' => ($validated['applicant_type'] ?? null) ?: null,
            ],
            ['is_required' => $validated['is_required']],
        );

        AuditLog::record(
            $requirement->documentName().' — '.$requirement->scopeLabel().': '
                .($requirement->is_required ? 'Required' : 'Optional'),
            'Settings — Requirements',
            'settings',
            'info',
        );

        return $this->fresh('Requirement saved.');
    }

    public function deleteRequirement(DocumentRequirement $requirement): JsonResponse
    {
        $name = $requirement->documentName();
        $scope = $requirement->scopeLabel();
        $requirement->delete();

        AuditLog::record(
            $name.' — '.$scope.': rule removed, the derived default applies again',
            'Settings — Requirements',
            'settings',
            'info',
        );

        return $this->fresh('Rule removed. That document falls back to the system default.');
    }

    /* ---------------- Notifications ---------------- */

    public function saveNotification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'setting_key' => ['required', Rule::in(array_keys(NotificationSetting::CATALOG))],
            'enabled' => ['required', 'boolean'],
        ]);

        $setting = NotificationSetting::updateOrCreate(
            ['setting_key' => $validated['setting_key']],
            ['enabled' => $validated['enabled'], 'updated_by' => $request->user()->id],
        );

        AuditLog::record(
            $setting->label().' notifications turned '.($setting->enabled ? 'on' : 'off'),
            'Settings — Notifications',
            'settings',
            // Switching a notice off means families stop hearing something they
            // used to. That is worth more than an info line in the log.
            $setting->enabled ? 'info' : 'warning',
        );

        return $this->fresh($setting->label().' turned '.($setting->enabled ? 'on' : 'off').'.');
    }

    /* ---------------- Onsite admission scheduling ---------------- */

    public function saveOnsiteSchedule(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_year' => ['required', 'string', 'exists:school_years,academic_year'],
            'period_start' => ['nullable', 'date', 'required_with:period_end'],
            'period_end' => ['nullable', 'date', 'required_with:period_start', 'after_or_equal:period_start'],
            'daily_capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'working_days' => ['required', 'array', 'min:1'],
            'working_days.*' => ['required', 'integer', 'between:1,7', 'distinct'],
            'lead_days' => ['required', 'integer', 'min:0', 'max:90'],
            'date_choices' => ['required', 'integer', 'min:1', 'max:10'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $year = SchoolYear::where('academic_year', $validated['academic_year'])->firstOrFail();
        $before = [
            'period_start' => $year->onsite_starts_on?->toDateString(),
            'period_end' => $year->onsite_ends_on?->toDateString(),
            'daily_capacity' => $year->onsite_daily_capacity,
            'working_days' => $year->onsite_working_days ?? config('mmsc.admission.onsite_scheduling.operating_days'),
            'lead_days' => $year->onsite_min_lead_days,
            'date_choices' => $year->onsite_date_choices,
        ];
        $after = [
            'period_start' => $validated['period_start'] ?? null,
            'period_end' => $validated['period_end'] ?? null,
            'daily_capacity' => (int) $validated['daily_capacity'],
            'working_days' => array_values(array_map('intval', $validated['working_days'])),
            'lead_days' => (int) $validated['lead_days'],
            'date_choices' => (int) $validated['date_choices'],
        ];
        $year->forceFill([
            'onsite_starts_on' => $after['period_start'],
            'onsite_ends_on' => $after['period_end'],
            'onsite_daily_capacity' => $after['daily_capacity'],
            'onsite_working_days' => $after['working_days'],
            'onsite_min_lead_days' => $after['lead_days'],
            'onsite_date_choices' => $after['date_choices'],
            'updated_by' => $request->user()->id,
        ])->save();

        AuditLog::record(
            'Onsite schedule settings changed: '.json_encode(['previous' => $before, 'new' => $after]).' — Reason: '.$validated['reason'],
            'Settings — Onsite Scheduling',
            'settings',
            'warning',
        );

        return $this->fresh('Onsite scheduling settings saved.');
    }

    public function addOnsiteDate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_year' => ['required', 'string', 'exists:school_years,academic_year'],
            'date' => [
                'required',
                'date',
                function (string $attribute, mixed $value, Closure $fail) use ($request): void {
                    $exists = OnsiteAvailability::query()
                        ->where('academic_year', $request->input('academic_year'))
                        ->whereDate('date', $value)
                        ->exists();
                    if ($exists) {
                        $fail('This appointment date is already configured for the school year.');
                    }
                },
            ],
            'max_capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'status' => ['required', Rule::in(array_keys(OnsiteAvailability::STATUSES))],
            'working_day_override' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $year = SchoolYear::where('academic_year', $validated['academic_year'])->firstOrFail();
        $this->validateOnsiteDate($year, $validated['date'], (bool) $validated['working_day_override']);
        $row = OnsiteAvailability::create([
            ...collect($validated)->except('reason')->all(),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);
        AuditLog::record(
            'Onsite date '.$row->date->toDateString().' added: '.json_encode($row->only(['academic_year', 'date', 'max_capacity', 'status', 'note'])).' — Reason: '.$validated['reason'],
            'Settings — Onsite Scheduling',
            'settings',
            'warning',
        );

        return $this->fresh('Onsite appointment date added.');
    }

    public function updateOnsiteDate(Request $request, OnsiteAvailability $availability): JsonResponse
    {
        $validated = $request->validate([
            'date' => [
                'required',
                'date',
                function (string $attribute, mixed $value, Closure $fail) use ($availability): void {
                    $exists = OnsiteAvailability::query()
                        ->where('academic_year', $availability->academic_year)
                        ->whereDate('date', $value)
                        ->whereKeyNot($availability->id)
                        ->exists();
                    if ($exists) {
                        $fail('This appointment date is already configured for the school year.');
                    }
                },
            ],
            'max_capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'status' => ['required', Rule::in(array_keys(OnsiteAvailability::STATUSES))],
            'working_day_override' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);
        [$before, $availability] = DB::transaction(function () use ($availability, $validated, $request) {
            $availability = OnsiteAvailability::query()
                ->whereKey($availability->id)
                ->lockForUpdate()
                ->firstOrFail();
            $year = SchoolYear::where('academic_year', $availability->academic_year)->firstOrFail();
            $this->validateOnsiteDate($year, $validated['date'], (bool) $validated['working_day_override']);
            $before = $availability->only(['date', 'max_capacity', 'status', 'note']);
            $availability->forceFill([
                'date' => $validated['date'],
                'max_capacity' => $validated['max_capacity'] ?? null,
                'status' => $validated['status'],
                'working_day_override' => (bool) $validated['working_day_override'],
                'note' => $validated['note'] ?? null,
                'updated_by' => $request->user()->id,
            ])->save();

            return [$before, $availability];
        }, 3);

        AuditLog::record(
            'Onsite date updated: '.json_encode(['previous' => $before, 'new' => $availability->only(['date', 'max_capacity', 'status', 'note'])]).' — Reason: '.$validated['reason'],
            'Settings — Onsite Scheduling',
            'settings',
            'warning',
        );

        return $this->fresh('Onsite appointment date updated.');
    }

    private function validateOnsiteDate(SchoolYear $year, string $date, bool $workingDayOverride): void
    {
        $day = CarbonImmutable::parse($date);
        if (! $year->onsite_starts_on || ! $year->onsite_ends_on) {
            throw ValidationException::withMessages(['date' => 'Set both scheduling period dates before adding a date-specific override.']);
        }

        if ($day->lt($year->onsite_starts_on->startOfDay())
            || ($year->onsite_ends_on && $day->gt($year->onsite_ends_on->endOfDay()))) {
            throw ValidationException::withMessages(['date' => 'The appointment date must fall within the configured scheduling period.']);
        }

        $workingDays = array_map('intval', $year->onsite_working_days
            ?? (array) config('mmsc.admission.onsite_scheduling.operating_days', []));
        if (! $workingDayOverride && ! in_array($day->dayOfWeekIso, $workingDays, true)) {
            throw ValidationException::withMessages(['date' => 'That date is outside the working-day rule. Explicitly override the rule to use it.']);
        }

        $blocked = SchoolCalendarDate::query()
            ->whereIn('type', SchoolCalendarDate::BLOCKING_TYPES)
            ->whereDate('date', '<=', $day->toDateString())
            ->whereRaw('COALESCE(ends_on, date) >= ?', [$day->toDateString()])
            ->exists();
        if ($blocked) {
            throw ValidationException::withMessages(['date' => 'The school calendar marks this date as a holiday or office closure.']);
        }
    }

    public function deleteOnsiteDate(Request $request, OnsiteAvailability $availability): JsonResponse
    {
        $snapshot = DB::transaction(function () use ($availability) {
            $locked = OnsiteAvailability::query()
                ->whereKey($availability->id)
                ->lockForUpdate()
                ->firstOrFail();
            $snapshot = $locked->only(['academic_year', 'date', 'max_capacity', 'status', 'note']);
            $booked = AdmissionApplication::query()
                ->where('academic_year', $locked->academic_year)
                ->whereDate('onsite_scheduled_at', $locked->date)
                ->whereNotIn('review_status', ['rejected', 'expired'])
                ->count();
            if ($booked > 0) {
                throw ValidationException::withMessages(['date' => 'A date with completed or active appointments cannot be removed. Mark it unavailable instead.']);
            }

            $locked->delete();

            return $snapshot;
        }, 3);

        AuditLog::record(
            'Onsite date removed: '.json_encode($snapshot),
            'Settings — Onsite Scheduling',
            'settings',
            'warning',
        );

        return $this->fresh('Onsite appointment date removed.');
    }

    /* ---------------- My profile ---------------- */

    /**
     * Change the signed-in Registrar's password.
     *
     * The rules and the checks live in {@see AccountSecurityController}, which
     * every other portal's account section posts to directly. This route stays
     * because the Registrar's Settings screen already pointed at it and its
     * response shape feeds that screen's `fresh()` payload — but the *rules* are
     * no longer a second copy.
     *
     * They used to be, and the copy had drifted: it hardcoded `min:8` plus two
     * regexes, so a school that raised its minimum to twelve on the Super
     * Administrator's Security Policy screen would have had that quietly
     * ignored here.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        AccountSecurityController::validatePassword($request, $user);

        $user->forceFill([
            'password' => Hash::make($request->string('password')),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        $request->session()->regenerate();

        AuditLog::record('Password changed', $user->name.' · '.$user->email, 'settings', 'warning');

        PasswordChangeNotifier::notify($user, 'Registrar settings password change', $request->ip());

        return $this->fresh('Password updated.');
    }

    /* ------------------------------------------------------------------ */

    /**
     * The dates have to describe a year that runs forwards, and the terms have
     * to sit inside it. Checked here rather than field by field because the
     * rule is about the relationships, and reporting "term 2 ends before term
     * 1" is more use than six independent date validations.
     *
     * @param  array<string, mixed>  $dates
     */
    private static function assertChronology(array $dates): void
    {
        $at = fn (string $key) => filled($dates[$key] ?? null) ? $dates[$key] : null;

        $start = $at('starts_on');
        $end = $at('ends_on');
        $t1 = $at('term_1_ends_on');
        $t2 = $at('term_2_ends_on');
        $eosyStart = $at('eosy_starts_on');
        $eosyEnd = $at('eosy_ends_on');

        if ($start && $end && $end <= $start) {
            throw ValidationException::withMessages(['ends_on' => 'The school year has to end after it starts.']);
        }

        if ($t1 && $t2 && $t2 <= $t1) {
            throw ValidationException::withMessages(['term_2_ends_on' => 'Term 2 has to end after Term 1.']);
        }

        foreach (['term_1_ends_on' => $t1, 'term_2_ends_on' => $t2] as $field => $value) {
            if ($value && $start && $value <= $start) {
                throw ValidationException::withMessages([$field => 'That falls before the school year starts.']);
            }

            if ($value && $end && $value >= $end) {
                throw ValidationException::withMessages([$field => 'That falls on or after the school year ends. Term 3 ends with the year.']);
            }
        }

        if ($eosyStart && $eosyEnd && $eosyEnd < $eosyStart) {
            throw ValidationException::withMessages(['eosy_ends_on' => 'The end-of-year window has to close after it opens.']);
        }

        if ($eosyStart && $start && $eosyStart < $start) {
            throw ValidationException::withMessages(['eosy_starts_on' => 'End-of-year cannot begin before the school year does.']);
        }
    }

    /**
     * Every mutation answers with the whole re-derived screen, the same shape
     * `index()` seeds — so the Settings tab can never drift from what a fresh
     * load would show.
     */
    private function fresh(string $message): JsonResponse
    {
        SchoolCalendar::forget();

        return response()->json([
            'ok' => true,
            'message' => $message,
            'settings' => SettingsPresenter::payload(request()->user()),
        ]);
    }
}
