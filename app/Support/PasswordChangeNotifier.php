<?php

namespace App\Support;

use App\Mail\PasswordChangedNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class PasswordChangeNotifier
{
    public static function notify(User $user, string $method, ?string $ipAddress = null): void
    {
        $occurredAt = now()->toDateTimeString();

        try {
            Mail::to($user->email)->send(new PasswordChangedNotification(
                userName: $user->name,
                userEmail: $user->email,
                occurredAt: $occurredAt,
            ));
        } catch (\Throwable $e) {
            Log::error('Password change confirmation email failed.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        AdminSystemNotifier::send(
            'Account password changed',
            'A user successfully changed their password.',
            [
                'Account name' => $user->name,
                'Account email' => $user->email,
                'Change method' => $method,
                'Occurred at' => $occurredAt,
                'IP address' => $ipAddress ?: 'Unavailable',
            ],
        );
    }
}
