<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Support\AdmissionSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    private const TRACKING_RETURN_KEY = 'admission_google_return_to_tracking';

    public function redirect(Request $request): RedirectResponse
    {
        if ($request->query('return') === 'tracking') {
            $request->session()->put(self::TRACKING_RETURN_KEY, true);
        } else {
            $request->session()->forget(self::TRACKING_RETURN_KEY);
        }

        if (! config('services.google.client_id')) {
            return redirect()
                ->route($request->query('return') === 'tracking' ? 'admission.track' : 'apply.now')
                ->withErrors(['google' => 'Google sign-in is not configured yet. Please contact the Registrar\'s Office.']);
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $returnToTracking = $request->session()->pull(self::TRACKING_RETURN_KEY, false) === true;
        $destination = $returnToTracking ? 'admission.track' : 'apply.now';

        if ($request->filled('error')) {
            return redirect()->route($destination)
                ->withErrors(['google' => 'Google sign-in was cancelled.']);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route($destination)
                ->withErrors(['google' => 'We could not complete Google sign-in. Please try again.']);
        }

        if (! $googleUser->getId() || ! $googleUser->getEmail()) {
            return redirect()->route($destination)
                ->withErrors(['google' => 'Google did not return an email address for this account.']);
        }

        // Rotate the session ID on sign-in to prevent session fixation.
        $request->session()->regenerate();

        AdmissionSession::put([
            'google_id' => $googleUser->getId(),
            'email' => $googleUser->getEmail(),
            'name' => $googleUser->getName(),
            'avatar' => $googleUser->getAvatar(),
        ]);

        return redirect()->route($destination);
    }

    public function logout(Request $request): RedirectResponse
    {
        AdmissionSession::forget();
        $request->session()->regenerate();

        return redirect()->route('school.landing');
    }
}
