<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminSystemNotification extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, string>  $details
     */
    public function __construct(
        public string $subjectLine,
        public string $event,
        public array $details = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.system_from.address'),
                config('mail.system_from.name'),
            ),
            subject: '[MMSC System] '.$this->subjectLine,
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.admin-system-notification',
            with: [
                'event' => $this->event,
                'details' => $this->details,
                'occurredAt' => now()->toDateTimeString(),
            ],
        );
    }
}
