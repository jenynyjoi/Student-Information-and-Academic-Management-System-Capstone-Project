<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordChangedNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $userName,
        public string $userEmail,
        public string $occurredAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'myMMSC Portal password changed');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-changed',
            text: 'emails.password-changed-text',
            with: [
                'userName' => $this->userName,
                'userEmail' => $this->userEmail,
                'occurredAt' => $this->occurredAt,
            ],
        );
    }
}
