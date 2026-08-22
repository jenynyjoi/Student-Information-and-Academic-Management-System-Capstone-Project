<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SecurityPolicySetting;
use App\Support\SecurityPolicy;
use App\Support\SuperAdminPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The school's sign-in rules.
 *
 * The Admin portal has always reported who is out of compliance with a
 * two-factor rule; nothing anywhere set the rule. This is that missing half,
 * and it belongs to the IT owner rather than to the academic and financial
 * governance the Administrator handles.
 *
 * Three of the four settings genuinely bite — lockout at sign-in, session
 * lifetime at boot, password rules wherever a password is set. The fourth,
 * two-factor for privileged roles, is recorded and reported against but
 * **cannot be enforced**: this system has no second-factor challenge. The
 * screen says so in as many words, because a control that is trusted and does
 * nothing is worse than no control at all.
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
        ], [
            'failed_login_threshold.min' => 'Three attempts is the lowest sensible threshold — anything less locks people out for a typo.',
            'password_min_length.min' => 'Eight characters is the floor this system already enforces everywhere.',
        ]);

        $policy = SecurityPolicySetting::query()->first() ?? new SecurityPolicySetting;
        $before = $policy->only(array_keys($validated));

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
}
