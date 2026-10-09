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
                'logoUrl' => asset('images/messiah-logo-email.png'),
            ]);
    }
}
