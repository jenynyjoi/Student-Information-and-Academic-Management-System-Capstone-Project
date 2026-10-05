<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\PasswordChangeNotifier;
use App\Support\SecurityPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * The signed-in account's own credentials.
 *
 * **ONE IMPLEMENTATION OF "CHANGE MY PASSWORD", REACHED FROM ELEVEN PORTALS.**
 * Before this there were two and a half: the Registrar's Settings screen had a
 * real endpoint, `/set-password` existed but redirected away unless the account
 * was under a *forced* first-login change, and every other portal had nothing —
 * the Accounting portal's "Change password" button flashed
 * *"Password change link sent"* and sent nothing at all.
 *
 * The Registrar's endpoint now delegates here rather than keeping a second copy,
 * the same rule that keeps the walk-in admission form calling the online form's
 * validators and the two "Confirm Official Enrollment" entrances calling one
 * conversion.
 *
 * **The rules come from the school's own policy**, not from a literal in this
 * file. `SecurityPolicy::passwordRules()` is what the Super Administrator's
 * Security Policy screen sets, and it is already what the reset and first-login
 * screens enforce — the Registrar's copy hardcoded `min:8` plus two regexes and
 * would have quietly ignored a school that raised its minimum to twelve.
 */
class AccountSecurityController extends Controller
{
    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $this->validatePassword($request, $user);

        $user->forceFill([
            'password' => Hash::make($request->string('password')),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        /*
         * A password change is a credential rotation, so the session id that
         * existed before it must not carry on afterwards — the same reason one
         * is regenerated at sign-in and again when a second factor is
         * satisfied.
         */
        $request->session()->regenerate();

        AuditLog::record('Password changed', $user->name.' · '.$user->email, 'settings', 'warning');

        PasswordChangeNotifier::notify($user, 'Account settings password change', $request->ip());

        return response()->json([
            'ok' => true,
            'message' => 'Your password has been changed.',
        ]);
    }

    /**
     * Shared by this controller and the Registrar's Settings screen.
     *
     * @throws ValidationException
     */
    public static function validatePassword(Request $request, User $user): void
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => array_merge(['required', 'confirmed'], SecurityPolicy::passwordRules()),
        ], [
            'current_password.required' => 'Enter your current password.',
            'password.confirmed' => 'The two new passwords do not match.',
            'password.regex' => SecurityPolicy::passwordHint(),
        ]);

        /*
         * Checked against the stored hash rather than trusted from the session.
         * This is the one thing standing between somebody who walked up to an
         * unlocked screen and a password only they know afterwards.
         */
        if (! Hash::check($request->string('current_password'), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'That is not your current password.',
            ]);
        }

        if (Hash::check($request->string('password'), $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Choose a password you have not been using.',
            ]);
        }
    }
}
