<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']], [
            'email.required' => 'Email is required.',
            'email.email' => 'Enter a valid email.',
        ]);

        // Always report success, whether or not the address is registered,
        // so this form can't be used to enumerate accounts.
        Password::sendResetLink($request->only('email'));

        return back()->with('status', 'sent');
    }
}
