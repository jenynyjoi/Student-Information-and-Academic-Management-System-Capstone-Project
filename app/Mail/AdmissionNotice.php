<?php

namespace App\Mail;

use App\Support\AdmissionNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Every admission-workflow email MMSC sends an applicant.
 *
 * One mailable rather than a class per event: the messages differ only in
 * their words, and applicants judge them as one voice — a shared shell keeps
 * the branding, footer, and reference-code line from drifting apart as the
 * workflow grows. {@see AdmissionNotifier} composes the copy.
 */
class AdmissionNotice extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, string>  $paragraphs  body copy, one <p> each
     * @param  array<string, string>  $details  label => value rows in the summary box
     * @param  array{label: string, url: string}|null  $action  optional button
     * @param  array<int, array{path: string, as?: string}>  $attachmentPaths
     */
    public function __construct(
        // Not `$subject`: Mailable already declares an untyped property by that
        // name, and redeclaring it with a type is a fatal error.
        public string $subjectLine,
        public string $heading,
        public string $greeting,
        public array $paragraphs = [],
        public array $details = [],
        public ?string $callout = null,
        public ?array $action = null,
        public ?string $referenceCode = null,
        public string $tone = 'info',
        public array $attachmentPaths = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        return collect($this->attachmentPaths)
            ->map(fn (array $att) => Attachment::fromPath($att['path'])->as($att['as'] ?? basename($att['path'])))
            ->all();
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admission-notice',
            with: [
                'heading' => $this->heading,
                'greeting' => $this->greeting,
                'paragraphs' => $this->paragraphs,
                'details' => $this->details,
                'callout' => $this->callout,
                'action' => $this->action,
                'referenceCode' => $this->referenceCode,
                'contact' => [
                    'registrar_email' => config('mmsc.school.registrar_email'),
                    'registrar_phone' => config('mmsc.school.registrar_phone'),
                    'it_support_email' => config('mmsc.school.it_support_email'),
                    'office_hours' => config('mmsc.school.office_hours'),
                ],
                'accent' => match ($this->tone) {
                    'warning' => '#B45309',
                    'danger' => '#B91C1C',
                    'success' => '#15803D',
                    default => '#0D4C8F',
                },
                'logoSrc' => $this->logoDataUri(),
            ],
        );
    }

    /**
     * Inlined, not linked: email clients fetch remote images from the
     * recipient's side, where an asset() URL pointing at this server may not
     * resolve at all. Same reasoning as the password-reset email.
     */
    private function logoDataUri(): string
    {
        $path = public_path('images/messiah-logo-email.png');

        if (! is_file($path)) {
            return '';
        }

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($path));
    }
}
