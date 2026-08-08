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
    public function redirect(): RedirectResponse
    {
        if (! config('services.google.client_id')) {
            return redirect()
                ->route('apply.now')
                ->withErrors(['google' => 'Google sign-in is not configured yet. Please contact the Registrar\'s Office.']);
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('apply.now')
                ->withErrors(['google' => 'Google sign-in was cancelled.']);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('apply.now')
                ->withErrors(['google' => 'We could not complete Google sign-in. Please try again.']);
        }

        if (! $googleUser->getId() || ! $googleUser->getEmail()) {
            return redirect()->route('apply.now')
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

        return redirect()->route('apply.now');
    }

    public function logout(Request $request): RedirectResponse
    {
        AdmissionSession::forget();
        $request->session()->regenerate();

        return redirect()->route('school.landing');
    }
}
