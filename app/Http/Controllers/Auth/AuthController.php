<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Student;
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

        $user->forceFill(['last_login_at' => now()])->save();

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
}
