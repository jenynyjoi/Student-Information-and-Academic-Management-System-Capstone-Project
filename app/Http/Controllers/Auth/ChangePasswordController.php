<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Support\PasswordChangeNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * The first-login gate: replacing a credential the family never chose.
 *
 * Reached only through {@see EnsurePasswordChanged}, which
 * redirects every other route here while `must_change_password` is set. The view
 * is deliberately standalone — no sidebar, no portal chrome, nothing to click
 * past — because a screen you can navigate away from is not a gate.
 */
class ChangePasswordController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        // Reachable directly by anyone signed in, so it has to answer the "you
        // don't need this" case rather than assume the middleware sent them.
        if (! $request->user()->must_change_password) {
            return redirect()->route(config('mmsc.roles.'.$request->user()->role.'.route', 'portal.login'));
        }

        return view('auth.change-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'string'],
            // Same rules as the reset form, and the same live checklist beside
            // the field — one password policy, stated identically wherever a
            // password is set.
            'password' => ['required', 'min:8', 'regex:/[A-Z]/', 'regex:/[0-9]/'],
            'password_confirmation' => ['required', 'same:password'],
        ], [
            'current_password.required' => 'Temporary Password is required.',
            'password.required' => 'New Password is required.',
            'password.min' => 'New Password must be at least 8 characters.',
            'password.regex' => 'New Password must include an uppercase letter and a number.',
            'password_confirmation.required' => 'Confirm New Password is required.',
            'password_confirmation.same' => 'Password confirmation does not match.',
        ]);

        if (! Hash::check($request->string('current_password'), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'That is not the temporary password we sent you.',
            ]);
        }

        // The whole point of the exercise: a password identical to the emailed
        // one leaves the account exactly as exposed as it was.
        if (Hash::check($request->string('password'), $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Choose a password different from the temporary one.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($request->string('password')),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        // A password change is a credential rotation; the old session id should
        // not survive it.
        $request->session()->regenerate();

        PasswordChangeNotifier::notify($user, 'First-login password change', $request->ip());

        $route = config('mmsc.roles.'.$user->role.'.route');

        return redirect()->route($route ?: 'portal.login')
            ->with('status', 'Your password is set. Welcome to myMMSC.');
    }
}
