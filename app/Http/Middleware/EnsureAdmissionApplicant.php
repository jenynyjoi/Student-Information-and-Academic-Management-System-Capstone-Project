<?php

namespace App\Http\Middleware;

use App\Support\AdmissionSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the admission endpoints. Admission applicants sign in with Google
 * into their own session bag rather than Laravel's `auth` guard — see
 * {@see AdmissionSession}.
 */
class EnsureAdmissionApplicant
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! AdmissionSession::check()) {
            if ($request->expectsJson()) {
                abort(401, 'Your session has expired. Please sign in with Google again.');
            }

            return redirect()->route('apply.now');
        }

        return $next($request);
    }
}
