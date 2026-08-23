<?php

namespace App\Http\Middleware;

use App\Support\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The second factor, actually enforced.
 *
 * Deliberately the same shape as {@see EnsurePasswordChanged}, because it is
 * the same kind of gate: a session that exists but is not yet allowed to go
 * anywhere. Applied to the whole `web` group for the same reason too — the
 * restriction has to cover the JSON endpoints the portals call, not only the
 * pages somebody can click to, and a portal added next year must not be able to
 * forget it. A JSON caller gets a **423** with a redirect target rather than an
 * HTML page it cannot use.
 *
 * **IT GATES BEFORE ANY ROLE OR SCOPE DECISION IS REACHED.** Being on the group
 * rather than on the portals means it runs ahead of the `role:` middleware and
 * therefore ahead of every `AdminScope` check inside a controller. A privileged
 * action must not be reachable mid-enrollment: the whole point of the second
 * factor is that the first one is no longer sufficient, and a gate that ran
 * after the authorization it is protecting would be decoration.
 *
 * **Two states, not one.** An account that has never enrolled is sent to set a
 * second factor up; one that has is challenged for a code. Both confine the
 * session, and neither is skippable by knowing a URL — the check is on the
 * request, not on where the browser was told to go.
 *
 * **Logging out always works.** A screen somebody cannot leave is not a
 * security control, and the same three routes stay open here as there.
 */
class EnsureTwoFactorSatisfied
{
    /** The session key set only once a code has actually been checked. */
    public const VERIFIED = 'two_factor_verified_at';

    /**
     * Reachable while the gate is closed: the enrollment screen, the challenge,
     * and the ways out of the session.
     */
    private const ALLOWED = [
        'two-factor.setup',
        'two-factor.setup.store',
        'two-factor.challenge',
        'two-factor.challenge.store',
        'two-factor.recovery',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        /*
         * One gate at a time, in the order the account was created. A staff
         * member holding a temporary password has not chosen their first factor
         * yet; asking them to set a second one on top of a credential that was
         * emailed to them in plain text gets the sequence backwards.
         */
        if (! $user || $user->must_change_password || ! TwoFactor::required($user)) {
            return $next($request);
        }

        if ($request->routeIs(self::ALLOWED)) {
            return $next($request);
        }

        if (! TwoFactor::enrolled($user)) {
            return $this->confine($request, 'two-factor.setup',
                'This role requires a second factor. Set one up before continuing.');
        }

        if (! $request->session()->has(self::VERIFIED)) {
            return $this->confine($request, 'two-factor.challenge',
                'Enter the code from your authenticator to continue.');
        }

        return $next($request);
    }

    private function confine(Request $request, string $route, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route($route),
            ], 423);
        }

        return redirect()->route($route);
    }
}
