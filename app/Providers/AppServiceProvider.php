<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        /*
         * Force HTTPS on every generated URL outside local development.
         *
         * The Super Administrator's System Information screen already reports
         * the TLS certificate and its expiry, but that describes the connection
         * a browser happened to make — not whether this application insists on
         * one. The gap it closes is specific and common: behind a reverse proxy
         * that terminates TLS, the application sees a plain HTTP request and
         * will happily write `http://` into every link, form action and
         * password-reset email it generates. One misconfigured proxy header is
         * then the difference between a portal that is encrypted and one that
         * merely looks it.
         *
         * Left off locally on purpose — `php artisan serve` has no certificate,
         * and forcing the scheme there breaks every asset on the page.
         */
        if ($this->app->environment('production') || config('app.force_https', false)) {
            URL::forceScheme('https');
        }
    }
}
