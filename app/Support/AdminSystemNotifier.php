<?php

namespace App\Support;

use App\Mail\AdminSystemNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class AdminSystemNotifier
{
    /**
     * Send a concise infrastructure alert without affecting the operation
     * that raised it if the mail transport is unavailable.
     *
     * @param  array<string, string>  $details
     */
    public static function send(string $subject, string $event, array $details = []): void
    {
        $recipient = config('mmsc.system.admin_email');

        if (blank($recipient)) {
            Log::warning('System administrator notification was not sent: no recipient is configured.', [
                'subject' => $subject,
            ]);

            return;
        }

        try {
            Mail::mailer('system')->to($recipient)->send(new AdminSystemNotification($subject, $event, $details));
        } catch (\Throwable $e) {
            Log::error('System administrator notification mail failed.', [
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
