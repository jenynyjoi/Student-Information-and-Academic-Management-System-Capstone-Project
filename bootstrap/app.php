<?php

use App\Http\Middleware\EnsureAdmissionApplicant;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\PreventBackForwardCache;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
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
        $middleware->web(append: [
            PreventBackForwardCache::class,
            EnsurePasswordChanged::class,
        ]);

        $middleware->redirectGuestsTo('/portal-login');
        $middleware->redirectUsersTo(function (Request $request) {
            $route = config('mmsc.roles.'.Auth::user()?->role.'.route');

            return $route ? route($route) : '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
