<?php

use App\Http\Middleware\EnsureAdmissionApplicant;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureTwoFactorSatisfied;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\PreventBackForwardCache;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'admission' => EnsureAdmissionApplicant::class,
        ]);

        // Global rather than per-portal: "restrict navigation until the
        // password is changed" has to cover the JSON endpoints the portals call
        // as well as the pages, and a new portal must not be able to forget it.
        //
        // The order is the order the account was created in. A staff member
        // still holding an emailed temporary password has not chosen their
        // FIRST factor yet, so asking for a second one on top of it gets the
        // sequence backwards — EnsurePasswordChanged therefore runs first and
        // EnsureTwoFactorSatisfied stands down while its flag is set.
        //
        // Being on the group rather than on the portals also means both gates
        // run ahead of the `role:` middleware, and therefore ahead of every
        // AdminScope check inside a controller. A privileged action must not
        // be reachable mid-enrollment: a second factor that was checked after
        // the authorization it protects would be decoration.
        $middleware->web(append: [
            PreventBackForwardCache::class,
            EnsurePasswordChanged::class,
            EnsureTwoFactorSatisfied::class,
        ]);

        $middleware->redirectGuestsTo('/portal-login');
        $middleware->redirectUsersTo(function (Request $request) {
            $route = config('mmsc.roles.'.Auth::user()?->role.'.route');

            return $route ? route($route) : '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // An expired/mismatched CSRF token is routine, not exceptional — an
        // idle tab, a second tab that logged out first, or a browser
        // restoring a stale cached form all land here. Previously this fell
        // through to Laravel's raw "419 Page Expired" page with no way back;
        // now a form post recovers in place with a plain-language message
        // instead of a dead end.
        //
        // Type-hinted against HttpException rather than the more obvious
        // TokenMismatchException: the base Handler's prepareException()
        // already converts TokenMismatchException into HttpException(419)
        // before any renderable callback runs, so a callback typed against
        // the original class is never matched and this silently falls
        // through to Laravel's default page.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            $message = 'Your session expired — please try again.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 419);
            }

            return redirect()->back(fallback: route('portal.login'))
                ->withErrors(['email' => $message])
                ->withInput($request->except('password'));
        });
    })->create();
