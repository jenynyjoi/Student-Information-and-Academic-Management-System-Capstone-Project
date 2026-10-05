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
                'logoPath' => $this->logoPath(),
            ]);
    }

    /**
     * Return the local image path for CID embedding by the email view.
     */
    private function logoPath(): ?string
    {
        $path = public_path('images/messiah-logo-email.png');

        return is_file($path) ? $path : null;
    }
}
