<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\User;
use App\Support\SecurityPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        // A learner signs in with their student number or their institutional
        // address — the number is what they know by heart, and asking a Grade 7
        // pupil to remember a generated email address is how a portal goes
        // unused. Staff and parents only ever have an address, so the lookup
        // falls through to the email path untouched for them.
        $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = trim((string) $request->input('email'));

        $credentials = [
            'email' => str_contains($login, '@') ? $login : $this->emailForStudentNumber($login),
            'password' => $request->string('password')->value(),
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            /*
             * Count it against the account, and lock it once the school's own
             * threshold is reached. This is what makes the failed-login setting
             * in the Super Administrator's Security Policy an actual rule
             * rather than a number on a screen.
             *
             * The message never changes with the count: telling somebody
             * "3 of 5 attempts" hands an attacker a progress bar, and saying
             * the account exists at all is the enumeration this deliberately
             * generic message already exists to prevent.
             */
            self::recordFailedAttempt($credentials['email']);

            return back()
                ->withErrors(['email' => 'Those credentials don\'t match our records.'])
                ->onlyInput('email');
        }

        $user = Auth::user();

        // "Pending Activation" covers both an account the Admin Portal created
        // but never released, and one issued automatically at enrollment while
        // `mmsc.admission.portal_access_enabled` is still off. Neither should
        // reach a portal — the credentials for those were never sent out.
        if ($user->status === 'Pending Activation') {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'This account isn\'t active yet. You\'ll be emailed as soon as your portal access is opened.'])
                ->onlyInput('email');
        }

        if (in_array($user->status, ['Locked', 'Suspended'], true)) {
            Auth::logout();

            return back()
                ->withErrors(['email' => "This account is {$user->status}. Contact your administrator."])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        // A successful sign-in clears the count — the threshold is about
        // CONSECUTIVE failures, not a tally that never resets.
        $user->forceFill(['last_login_at' => now(), 'failed_login_attempts' => 0])->save();

        $portal = config("mmsc.roles.{$user->role}");

        if (! $portal || ! $portal['route']) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal.login')
                ->withErrors(['email' => 'That portal isn\'t available yet — check back soon.']);
        }

        return redirect()->route($portal['route']);
    }

    /**
     * Resolve a student number to the address the account is actually keyed on.
     *
     * Returns the input untouched when nothing matches, so a bad student number
     * fails at `Auth::attempt` with the same generic message a bad password
     * gets — telling an anonymous visitor which student numbers exist would be
     * a small enumeration oracle for no benefit.
     */
    private function emailForStudentNumber(string $login): string
    {
        return Student::where('student_no', $login)->first()?->user?->email ?? $login;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }

    /**
     * Count a failed sign-in, and lock the account at the school's threshold.
     *
     * Silent by design: nothing about the response changes, whether the address
     * belongs to anybody or not. An attacker learns neither that an account
     * exists nor how close they are to the limit.
     *
     * With no threshold configured this only counts — a school that has not
     * chosen a number has not asked for accounts to be locked, and inventing
     * one would start locking people out of a system nobody set up.
     */
    private static function recordFailedAttempt(string $email): void
    {
        $user = User::where('email', $email)->first();

        if ($user === null || in_array($user->status, ['Locked', 'Suspended'], true)) {
            return;
        }

        $attempts = ((int) $user->failed_login_attempts) + 1;
        $threshold = SecurityPolicy::failedLoginThreshold();

        $user->forceFill([
            'failed_login_attempts' => $attempts,
            'last_failed_login_at' => now(),
        ])->save();

        if ($threshold === null || $attempts < $threshold) {
            return;
        }

        $user->forceFill(['status' => 'Locked'])->save();

        AuditLog::record(
            'Account locked after '.$attempts.' consecutive failed sign-ins (threshold '.$threshold.')',
            $user->name.' · '.$user->email,
            'security',
            'warning',
        );
    }
}
