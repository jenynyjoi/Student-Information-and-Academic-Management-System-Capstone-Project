<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FeeSetting;
use App\Models\GradeLevelSetting;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Support\AdminPortalPresenter;
use App\Support\SchoolGovernance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * School configuration — identity, academic structure and the fee schedule.
 *
 * **This writes rules other modules read, and performs no operation.** The
 * school's identity goes onto DepEd forms the Registrar exports; the grade
 * structure bounds the sections the Registrar creates; the fee schedule is what
 * Accounting's assessors quote from. None of it enrols, bills or clears
 * anybody.
 *
 * Two boundaries worth stating because the mockup crossed both:
 *
 * - **Admin sets how large a section may be; the Registrar creates sections and
 *   places learners.** There is no endpoint here that touches a section row.
 * - **Admin sets the rate; Accounting issues the assessment.** A fee saved here
 *   has quoted nobody anything.
 */
class SchoolConfigController extends Controller
{
    public function updateProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'deped_school_id' => ['nullable', 'string', 'max:40'],
            'region' => ['nullable', 'string', 'max:120'],
            'division' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'curriculum' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_number' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'registrar_name' => ['nullable', 'string', 'max:160'],
            'principal_name' => ['nullable', 'string', 'max:160'],
        ]);

        $profile = SchoolProfile::query()->first() ?? new SchoolProfile;
        $before = $profile->only(array_keys($validated));

        $profile->fill($validated);
        $profile->updated_by = $request->user()->id;
        $profile->save();

        $changed = collect($validated)
            ->filter(fn ($value, $key) => (string) $value !== (string) ($before[$key] ?? ''))
            ->keys()
            ->map(fn (string $key) => str_replace('_', ' ', $key))
            ->implode(', ');

        if ($changed !== '') {
            AuditLog::record(
                'School profile updated — '.$changed,
                'Admin — School Information',
                'settings',
                // These print on DepEd forms the school submits. A wrong
                // division code follows every export until somebody notices.
                'warning',
            );
        }

        return $this->fresh('School information saved.');
    }

    /**
     * Whether a grade is offered, and how large a section of it may be.
     *
     * A grade cannot be switched off while learners or sections still exist in
     * it — the register would keep showing children in a grade the school says
     * it does not run, and no screen would explain the contradiction.
     */
    public function updateGradeLevel(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'grade_level' => ['required', Rule::in(GradeLevelSetting::allGrades())],
            'is_offered' => ['required', 'boolean'],
            'max_section_size' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $grade = $validated['grade_level'];

        if (! $validated['is_offered']) {
            $learners = Student::query()
                ->where('academic_year', config('mmsc.academic_year'))
                ->where('grade_level', $grade)
                ->count();

            if ($learners > 0) {
                throw ValidationException::withMessages([
                    'is_offered' => $grade.' cannot be switched off — '.$learners.' learner(s) are enrolled in it this year. '
                        .'Move or graduate them first; Settings must not contradict the register.',
                ]);
            }
        }

        $floor = (int) config('mmsc.sectioning.min_students', 20);

        if (filled($validated['max_section_size'] ?? null) && $validated['max_section_size'] < $floor) {
            throw ValidationException::withMessages([
                'max_section_size' => 'A section cannot be finalized until it reaches '.$floor.' learners, '
                    .'so a ceiling below that would make every '.$grade.' section impossible to finalize.',
            ]);
        }

        GradeLevelSetting::updateOrCreate(
            ['grade_level' => $grade],
            [
                'band' => GradeLevelSetting::bandFor($grade),
                'is_offered' => $validated['is_offered'],
                'max_section_size' => $validated['max_section_size'] ?? null,
            ],
        );

        AuditLog::record(
            $grade.': '.($validated['is_offered'] ? 'offered' : 'not offered')
                .(filled($validated['max_section_size'] ?? null) ? ', max section '.$validated['max_section_size'] : ''),
            'Admin — Academic Structure',
            'settings',
            'info',
        );

        return $this->fresh($grade.' saved.');
    }

    /**
     * Set or clear one rate.
     *
     * Clearing removes the row rather than storing a zero: "the school has not
     * set a rate" and "the rate is zero" are different facts, and Accounting's
     * assessors already distinguish them — a grade with no configured tuition
     * proposes nothing rather than a ₱0 line that looks deliberate.
     */
    public function updateFee(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(FeeSetting::CATEGORY_LABELS))],
            'scope_key' => ['required', 'string', 'max:60'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ]);

        $year = (string) config('mmsc.academic_year', '');

        if (blank($year)) {
            throw ValidationException::withMessages([
                'amount' => 'Set the active school year in Registrar → Settings first — a rate has to belong to a year.',
            ]);
        }

        $keys = ['academic_year' => $year, 'category' => $validated['category'], 'scope_key' => $validated['scope_key']];

        if (! filled($validated['amount'] ?? null)) {
            FeeSetting::query()->where($keys)->delete();

            AuditLog::record(
                'Fee cleared — '.$validated['category'].' / '.$validated['scope_key'].' for '.$year
                    .'. The configured default applies again.',
                'Admin — Fee Configuration',
                'settings',
                'warning',
            );

            return $this->fresh('Rate cleared. The system default applies again.');
        }

        $fee = FeeSetting::updateOrCreate($keys, [
            'amount' => $validated['amount'],
            'updated_by' => $request->user()->id,
        ]);

        AuditLog::record(
            $fee->categoryLabel().' — '.$fee->scopeLabel().' set to PHP '.number_format((float) $fee->amount, 2).' for '.$year,
            'Admin — Fee Configuration',
            'settings',
            // A rate change reaches every assessment drawn from here on.
            'warning',
        );

        return $this->fresh('Rate saved. Accounting quotes it on the next assessment it draws.');
    }

    /* ------------------------------------------------------------------ */

    private function fresh(string $message): JsonResponse
    {
        SchoolGovernance::forget();

        return response()->json([
            'ok' => true,
            'message' => $message,
            'configuration' => AdminPortalPresenter::configuration(),
            'fees' => AdminPortalPresenter::fees(),
        ]);
    }
}
