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
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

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
            'email' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $login = trim((string) $value);
                    if (! str_contains($login, '@')) {
                        return;
                    }

                    $domain = substr(strrchr($login, '@') ?: '', 1);
                    if (! filter_var($login, FILTER_VALIDATE_EMAIL) || ! str_contains($domain, '.')) {
                        $fail('Please enter a valid email address.');
                    }
                },
            ],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email is required.',
            'password.required' => 'Password is required.',
        ]);

        $login = trim((string) $request->input('email'));

        /*
         * Throttling and account lockout answer two different questions, which
         * is why both exist and why neither replaces the other.
         *
         * LOCKOUT protects ONE account against repeated guesses. It does
         * nothing whatever against one password tried across two hundred
         * accounts: every account sees a single failure, none of them ever
         * reaches its threshold, and the attempt is invisible to it. That is
         * the case the per-address limiter below catches.
         *
         * Both count FAILURES ONLY. A limiter that counted successful sign-ins
         * would lock out a computer lab of forty learners every morning — and
         * a security control that punishes ordinary use is one a school turns
         * off within a week.
         */
        if ($wait = $this->throttled($request, $login)) {
            throw ValidationException::withMessages([
                'login' => 'Too many sign-in attempts. Try again in '.$wait.' second'.($wait === 1 ? '' : 's').'.',
            ]);
        }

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
            $this->recordThrottleHit($request, $login);

            return back()
                ->withErrors(['login' => 'Those credentials don\'t match our records.'])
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
                ->withErrors(['login' => 'This account isn\'t active yet. You\'ll be emailed as soon as your portal access is opened.'])
                ->onlyInput('email');
        }

        if (in_array($user->status, ['Locked', 'Suspended'], true)) {
            Auth::logout();

            return back()
                ->withErrors(['login' => "This account is {$user->status}. Contact your administrator."])
                ->onlyInput('email');
        }

        /*
         * A fresh session id the moment authentication succeeds, so the
         * identifier that existed before the account was authenticated cannot
         * be the one that carries the authenticated session. Laravel does not
         * do this for you inside Auth::attempt — it is on the application, and
         * a hand-rolled login flow is exactly where the default gets skipped.
         */
        $request->session()->regenerate();

        /*
         * Clear the per-account limiter, never the per-address one. A single
         * success is not evidence that the address it came from is not also
         * walking a password down a staff list — and an attacker who happens to
         * hold one valid account would otherwise be able to reset the spray
         * limiter at will.
         */
        RateLimiter::clear($this->accountThrottleKey($request, $login));

        // A successful sign-in clears the count — the threshold is about
        // CONSECUTIVE failures, not a tally that never resets.
        $user->forceFill(['last_login_at' => now(), 'failed_login_attempts' => 0])->save();

        $portal = config("mmsc.roles.{$user->role}");

        if (! $portal || ! $portal['route']) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal.login')
                ->withErrors(['login' => 'That portal isn\'t available yet — check back soon.']);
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
     * Seconds to wait, or null when the attempt may proceed.
     *
     * Checked before the credentials are even read: the point of a limiter is
     * that it costs an attacker time regardless of what they sent.
     */
    private function throttled(Request $request, string $login): ?int
    {
        $config = (array) config('mmsc.security.login_rate_limit', []);

        $checks = [
            [$this->accountThrottleKey($request, $login), $config['per_account_attempts'] ?? null],
            [$this->addressThrottleKey($request), $config['per_ip_attempts'] ?? null],
        ];

        foreach ($checks as [$key, $limit]) {
            // A null limit switches that limiter off entirely — the same
            // "blank means no rule" convention the lockout threshold follows,
            // rather than a zero that would refuse everybody.
            if ($limit !== null && RateLimiter::tooManyAttempts($key, (int) $limit)) {
                return max(1, RateLimiter::availableIn($key));
            }
        }

        return null;
    }

    private function recordThrottleHit(Request $request, string $login): void
    {
        $config = (array) config('mmsc.security.login_rate_limit', []);

        RateLimiter::hit(
            $this->accountThrottleKey($request, $login),
            ((int) ($config['per_account_decay_minutes'] ?? 1)) * 60,
        );

        RateLimiter::hit(
            $this->addressThrottleKey($request),
            ((int) ($config['per_ip_decay_minutes'] ?? 5)) * 60,
        );
    }

    /** One account from one address. */
    private function accountThrottleKey(Request $request, string $login): string
    {
        return 'login:'.mb_strtolower($login).'|'.$request->ip();
    }

    /** One address across every account — the password-spraying case. */
    private function addressThrottleKey(Request $request): string
    {
        return 'login-source:'.$request->ip();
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
