<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminPasswordReset extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $userName,
        public string $userEmail,
        public string $temporaryPassword,
        public string $resetBy,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.system_from.address'),
                config('mail.system_from.name'),
            ),
            subject: 'Your myMMSC Portal password was reset',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-password-reset',
            text: 'emails.admin-password-reset-text',
            with: [
                'userName' => $this->userName,
                'userEmail' => $this->userEmail,
                'temporaryPassword' => $this->temporaryPassword,
                'resetBy' => $this->resetBy,
                'loginUrl' => route('portal.login'),
            ],
        );
    }
}
