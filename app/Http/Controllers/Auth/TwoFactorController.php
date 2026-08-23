<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTwoFactorSatisfied;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Enrolling in, and being challenged for, a second factor.
 *
 * Two screens and no more: set one up, and prove you hold it. Turning somebody
 * *else's* second factor off is an account action and belongs to the
 * Administrator portal alongside unlocking and re-inviting — putting it here
 * would be a self-service path around the control.
 */
class TwoFactorController extends Controller
{
    /**
     * The enrollment screen.
     *
     * A secret is generated on arrival and **replaced on every visit** until it
     * is confirmed. An unconfirmed secret is an abandoned setup screen rather
     * than a second factor, and one glimpsed over a shoulder must not still be
     * good a fortnight later.
     */
    public function setup(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        /*
         * The recovery codes are shown on the way past, immediately after
         * confirming — which means this screen has to render them for an
         * account that is, by then, already enrolled.
         *
         * Pulled BEFORE the enrolled check for that reason. With the order the
         * other way round the codes were generated, flashed, and then redirected
         * straight past to the challenge: the person never saw the one thing
         * that gets them back in from a lost phone, and there is no second
         * chance to show them.
         */
        $recovery = $request->session()->pull('recovery_codes');

        if ($recovery === null && TwoFactor::enrolled($user)) {
            /*
             * An account that already holds a second factor lands here two very
             * different ways, and sending both to the challenge was a dead end.
             *
             * If the gate is actually holding them — enforcement is on and this
             * session has not been verified — the challenge is exactly right.
             *
             * But somebody who simply clicked "Two-factor" in their own portal
             * menu is not being challenged at all: they are already through the
             * gate, or enforcement is off entirely. Bouncing them to a screen
             * demanding a code, with no way back except signing out, punishes
             * them for checking. They get a plain status screen instead.
             */
            $confined = TwoFactor::required($user)
                && ! $request->session()->has(EnsureTwoFactorSatisfied::VERIFIED);

            if ($confined) {
                return redirect()->route('two-factor.challenge');
            }

            return view('auth.two-factor-setup', [
                'qr' => null,
                'manualKey' => null,
                'issuer' => config('mmsc.security.two_factor.issuer'),
                'recovery' => null,
                'enrolledAt' => $user->two_factor_confirmed_at,
                'recoveryLeft' => count((array) $user->two_factor_recovery_codes),
                'backTo' => $this->portalRoute($user),
            ]);
        }

        /*
         * Never rotate the secret of an account that is already enrolled. This
         * screen is reached in that state exactly once — displaying the recovery
         * codes on the way past — and regenerating there would replace the
         * secret the authenticator was just paired with, locking the person out
         * on the very next screen.
         */
        $stale = ! TwoFactor::enrolled($user)
            && ($user->two_factor_secret === null
                || $user->updated_at?->lt(now()->subMinutes(TwoFactor::ENROLLMENT_GRACE_MINUTES)));

        if ($stale) {
            $user->forceFill(['two_factor_secret' => TwoFactor::generateSecret()])->save();
        }

        $secret = (string) $user->two_factor_secret;

        return view('auth.two-factor-setup', [
            'qr' => $secret === '' ? null : TwoFactor::qrSvg(TwoFactor::otpauthUri($user, $secret)),
            'manualKey' => $secret === '' ? null : TwoFactor::manualKey($secret),
            'issuer' => config('mmsc.security.two_factor.issuer'),
            'recovery' => $recovery,
            'enrolledAt' => null,
            'recoveryLeft' => 0,
            'backTo' => $this->portalRoute($user),
        ]);
    }

    /**
     * Where this account's own portal is, or null when it has none.
     *
     * Used only to offer a way back from the status screen. A voluntary visit
     * has to have an exit — the confining states deliberately do not, and that
     * difference is the whole point of separating them.
     */
    private function portalRoute(User $user): ?string
    {
        $route = config("mmsc.roles.{$user->role}.route");

        return $route ? route($route) : null;
    }

    /**
     * Confirm enrollment with a code from the app.
     *
     * **The code is required, not optional.** Writing a secret and calling the
     * account protected without ever checking that the authenticator produces
     * matching codes is how somebody locks themselves out on their next sign-in
     * — the confirmation exists to prove the two clocks and the two secrets
     * agree while the person is still signed in and able to start over.
     */
    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate(['code' => ['required', 'string']], [
            'code.required' => 'Enter the six-digit code your authenticator is showing.',
        ]);

        if ($user->two_factor_secret === null) {
            return redirect()->route('two-factor.setup');
        }

        if (! TwoFactor::verify((string) $user->two_factor_secret, (string) $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => 'That code did not match. Check your phone\'s clock is set automatically, and try the current code.',
            ]);
        }

        $codes = TwoFactor::generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $codes,
        ])->save();

        $request->session()->put(EnsureTwoFactorSatisfied::VERIFIED, now()->toIso8601String());

        AuditLog::record(
            'Two-factor authentication enrolled',
            $user->name.' · '.$user->email,
            'security',
            'info',
        );

        // Shown once, on the way past. They are the way back in from a lost
        // phone, so the screen says to store them somewhere other than it.
        return redirect()->route('two-factor.setup')->with('recovery_codes', $codes);
    }

    /** The challenge screen. */
    public function challenge(Request $request): View|RedirectResponse
    {
        if (! TwoFactor::enrolled($request->user())) {
            return redirect()->route('two-factor.setup');
        }

        return view('auth.two-factor-challenge', [
            'issuer' => config('mmsc.security.two_factor.issuer'),
        ]);
    }

    /**
     * Verify a code, or spend a recovery code.
     *
     * Throttled on its own. A six-digit code is a million possibilities and a
     * session that can be hammered at it without limit is not a second factor —
     * and unlike the login form, the attacker here already holds a valid
     * password, so this is the last thing standing.
     */
    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate(['code' => ['required', 'string']], [
            'code.required' => 'Enter the code from your authenticator, or one of your recovery codes.',
        ]);

        $key = 'two-factor:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Too many attempts. Wait '.RateLimiter::availableIn($key).' seconds and try again.',
            ]);
        }

        $code = (string) $request->input('code');

        $passed = TwoFactor::verify((string) $user->two_factor_secret, $code)
            || $this->spendRecoveryCode($request, $code);

        if (! $passed) {
            RateLimiter::hit($key, 300);

            throw ValidationException::withMessages([
                'code' => 'That code did not match.',
            ]);
        }

        RateLimiter::clear($key);

        /*
         * A fresh session id at the moment the second factor is satisfied, for
         * the same reason one is issued when the first is: the identifier that
         * existed before the account was fully authenticated must not be the
         * one that carries the fully authenticated session.
         */
        $request->session()->regenerate();
        $request->session()->put(EnsureTwoFactorSatisfied::VERIFIED, now()->toIso8601String());

        $portal = config("mmsc.roles.{$user->role}.route");

        return redirect()->intended($portal ? route($portal) : '/');
    }

    /**
     * A recovery code is spent, and its use is on the record.
     *
     * Audited at **warning** rather than info: somebody using one has lost
     * access to their authenticator, which is either a lost phone the school
     * should know about or somebody working from a printed sheet they should
     * not have.
     */
    private function spendRecoveryCode(Request $request, string $code): bool
    {
        $user = $request->user();

        if (! TwoFactor::consumeRecoveryCode($user, $code)) {
            return false;
        }

        $left = count((array) $user->fresh()->two_factor_recovery_codes);

        AuditLog::record(
            'Signed in with a two-factor recovery code — '.$left.' remaining'
                .($left === 0 ? '. No recovery codes are left; this account should re-enroll.' : '.'),
            $user->name.' · '.$user->email,
            'security',
            'warning',
        );

        return true;
    }
}
