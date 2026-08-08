<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends BaseResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reset Your myMMSC Portal Password')
            ->view('emails.reset-password', [
                'url' => $this->resetUrl($notifiable),
                'userName' => $notifiable->name,
                'logoSrc' => $this->logoDataUri(),
            ]);
    }

    /**
     * Inline the logo as a base64 data URI so it renders regardless of
     * whether the app is publicly reachable — email clients fetch remote
     * <img> URLs from the recipient's side, not the server's.
     */
    private function logoDataUri(): string
    {
        $path = public_path('images/messiah-logo-email.png');

        return 'data:image/png;base64,'.base64_encode(file_get_contents($path));
    }
}
