<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SecurityPolicySetting;
use App\Support\SecurityPolicy;
use App\Support\SuperAdminPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The school's sign-in rules.
 *
 * The Admin portal has always reported who is out of compliance with a
 * two-factor rule; nothing anywhere set the rule. This is that missing half,
 * and it belongs to the IT owner rather than to the academic and financial
 * governance the Administrator handles.
 *
 * All four settings genuinely bite now — lockout at sign-in, session lifetime
 * at boot, password rules wherever a password is set, and a real TOTP
 * challenge for privileged roles. The fourth was recorded-and-reported for as
 * long as there was no mechanism behind it, and the screen said so in as many
 * words, because a control that is trusted and does nothing is worse than no
 * control at all.
 *
 * Enforcement ships OFF, and switching it on is gated on a rollout order
 * rather than being a bare toggle — see assertTwoFactorRolloutReady().
 */
class SecurityPolicyController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'require_2fa_for_privileged' => ['required', 'boolean'],

            // Null means "no lockout". A school that has not chosen a number
            // has not asked for accounts to be locked.
            'failed_login_threshold' => ['nullable', 'integer', 'min:3', 'max:20'],
            'session_timeout_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'password_min_length' => ['required', 'integer', 'min:8', 'max:64'],
            'password_requires_upper' => ['required', 'boolean'],
            'password_requires_number' => ['required', 'boolean'],
            // Only ever sent when switching two-factor ON with people still
            // unenrolled. See assertTwoFactorRolloutReady().
            'acknowledge_rollout' => ['sometimes', 'boolean'],
        ], [
            'failed_login_threshold.min' => 'Three attempts is the lowest sensible threshold — anything less locks people out for a typo.',
            'password_min_length.min' => 'Eight characters is the floor this system already enforces everywhere.',
        ]);

        $policy = SecurityPolicySetting::query()->first() ?? new SecurityPolicySetting;
        $before = $policy->only(array_keys($validated));

        $turningOn = $validated['require_2fa_for_privileged']
            && ! SecurityPolicy::requiresTwoFactorForPrivileged();

        if ($turningOn) {
            $this->assertTwoFactorRolloutReady($request);
        }

        unset($validated['acknowledge_rollout']);

        $policy->fill($validated);
        $policy->updated_by = $request->user()->id;
        $policy->save();

        SecurityPolicy::forget();

        $changed = collect($validated)
            ->filter(fn ($value, $key) => (string) $value !== (string) ($before[$key] ?? ''))
            ->keys()
            ->map(fn (string $key) => str_replace('_', ' ', $key))
            ->implode(', ');

        if ($changed !== '') {
            AuditLog::record(
                'Security policy updated — '.$changed,
                'Super Admin — Security Policy',
                'security',
                // These change how everybody in the school signs in.
                'warning',
            );
        }

        return response()->json([
            'ok' => true,
            'message' => 'Security policy saved.',
            'policy' => SuperAdminPresenter::securityPolicy(),
        ]);
    }

    /**
     * Refuse to switch two-factor on blind.
     *
     * **THE FLIP IS THE DANGEROUS MOMENT, NOT THE SETTING.** From the instant
     * this is on, every privileged account is confined to an enrollment screen
     * — the Cashier with a parent at the window, the Registrar part-way through
     * an enrollment batch. Done without warning that is a control the school
     * switches back off by lunchtime, and rightly.
     *
     * So the endpoint asks the one question a runbook cannot: is anybody
     * actually enrolled yet? It is refused outright while the Super
     * Administrator and Administrator — the only people who can turn it back
     * off, and the ones who would have to fix a botched rollout — have not
     * walked the flow themselves. That is not advice; an Administrator locked
     * out of the Administrator portal by a control nobody has tested has nobody
     * left to ask.
     *
     * Beyond that it does not decide for the school. Some staff genuinely
     * enroll on the day, and refusing outright would make a legitimate rollout
     * impossible — so an explicit acknowledgement is required, it names how many
     * people it affects, and it goes on the record at **warning** level, the
     * same shape as every other consequential act in this portal.
     */
    private function assertTwoFactorRolloutReady(Request $request): void
    {
        $rollout = SuperAdminPresenter::securityPolicy()['two_factor_rollout'];

        if (! $rollout['owners_ready']) {
            throw ValidationException::withMessages([
                'require_2fa_for_privileged' => 'Enroll the Super Administrator and Administrator accounts first, '
                    .'while this is still off — they are the only accounts that can turn it back off, and they should '
                    .'have walked the setup flow before anybody is required to. Use Set Up Two-Factor from your own account.',
            ]);
        }

        if ($rollout['unenrolled_count'] > 0 && ! $request->boolean('acknowledge_rollout')) {
            $names = collect($rollout['not_enrolled'])
                ->map(fn (array $u) => $u['name'].' ('.$u['role'].')')
                ->implode(', ');

            throw ValidationException::withMessages([
                'require_2fa_for_privileged' => $rollout['unenrolled_count'].' privileged '
                    .($rollout['unenrolled_count'] === 1 ? 'account has' : 'accounts have')
                    .' no second factor yet and will be sent to the enrollment screen on their next request: '
                    .$names.'. Tell them first, and pick a quiet period — never enrollment week. '
                    .'Confirm to switch it on anyway.',
            ]);
        }
    }
}
