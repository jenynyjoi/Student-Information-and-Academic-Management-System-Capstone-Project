<?php

namespace App\Support;

use App\Mail\AdmissionNotice;
use App\Models\DataCorrectionRequest;
use App\Models\DocumentRequest;
use App\Models\SectionTransferRequest;
use App\Models\Student;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Email for decisions made about an *enrolled* learner, as opposed to an
 * applicant.
 *
 * Kept apart from {@see AdmissionNotifier} because the audience is different:
 * that one writes to an applicant identified by their admission row and signs
 * off with a reference code, while by the time these fire the family has a
 * student number, a portal account, and no live application. The mailable is
 * shared so the branding stays one voice.
 *
 * Delivery is best-effort, the same rule the admission mail follows: the
 * decision is already in the database and the audit log by the time this runs,
 * so a dead SMTP host is logged rather than thrown back at the Registrar who
 * has already made the call.
 */
final class PortalNotifier
{
    /**
     * One or more accounts that were created but held back — because they were
     * issued while `portal_access_enabled` was still off — are now switched on.
     *
     * A learner's student and parent accounts were created *together* at
     * enrollment, so if both were held back they are activated and mailed
     * together too, in one message, the same shape as the original enrollment
     * email — never as two separate emails arriving minutes apart over one event.
     *
     * The original passwords from enrollment were never sent anywhere (they
     * exist only as hashes nobody was told), so this always carries *freshly
     * generated* ones following the same pattern every other credential email
     * uses. `must_change_password` was already set at creation, so the first
     * login still lands on the set-password screen exactly like a same-day
     * activation would.
     *
     * @param  array<int, array{portal: string, username: string, password: string}>  $credentials
     */
    public static function accountsActivated(Student $student, array $credentials): void
    {
        if ($credentials === []) {
            return;
        }

        $details = ['Learner' => $student->fullName(), 'Student number' => $student->student_no];

        foreach ($credentials as $account) {
            $label = $account['portal'] === 'parent' ? 'Parent / Guardian Portal' : 'Student Portal';
            $details[$label.' — username'] = $account['username'];
            $details[$label.' — temporary password'] = $account['password'];
        }

        self::send($student, new AdmissionNotice(
            subjectLine: 'Your myMMSC portal is now open',
            heading: 'Portal access is open',
            greeting: self::greeting($student),
            paragraphs: [
                'Your myMMSC Portal account'.(count($credentials) > 1 ? 's are' : ' is').' now active for '.e($student->fullName()).'. Use the credentials below to sign in — you will be asked to set your own password on first login.',
            ],
            details: $details,
            callout: 'Keep these credentials private. If you did not expect this email, contact the Office of the Registrar.',
            action: ['label' => 'Sign in to myMMSC', 'url' => route('portal.login')],
            tone: 'success',
        ));
    }

    public static function correctionDecided(DataCorrectionRequest $correction, bool $approved): void
    {
        $student = $correction->student;

        $details = [
            'Learner' => $student->fullName(),
            'Student number' => $student->student_no,
            'Field' => $correction->fieldLabel(),
            'Previously on file' => $correction->current_value ?: '—',
            $approved ? 'Now on file' : 'You requested' => $approved
                ? ($correction->applied_value ?: $correction->requested_value)
                : $correction->requested_value,
        ];

        self::send($student, new AdmissionNotice(
            subjectLine: $approved
                ? 'MMSC: your record correction has been approved'
                : 'MMSC: your record correction needs another look',
            heading: $approved ? 'Correction approved' : 'Correction not approved',
            greeting: self::greeting($student),
            paragraphs: array_values(array_filter([
                $approved
                    ? 'The Registrar has verified your supporting document and updated the learner record.'
                    : 'The Registrar has reviewed your request and is not able to make this change yet.',
                $correction->decision_note
                    ? '<strong>'.($approved ? 'Note from the Registrar' : 'Reason').':</strong> '.e($correction->decision_note)
                    : null,
                $approved
                    ? 'The corrected details are visible in your portal now. No further action is needed.'
                    : 'You can file the request again from your portal once you have addressed the reason above.',
            ])),
            details: $details,
            action: ['label' => 'Open myMMSC', 'url' => route('portal.login')],
            tone: $approved ? 'success' : 'warning',
        ));
    }

    public static function transferDecided(SectionTransferRequest $transfer, bool $approved): void
    {
        $student = $transfer->student;

        self::send($student, new AdmissionNotice(
            subjectLine: $approved
                ? 'MMSC: section transfer approved'
                : 'MMSC: section transfer not approved',
            heading: $approved ? 'Section transfer approved' : 'Section transfer not approved',
            greeting: self::greeting($student),
            paragraphs: array_values(array_filter([
                $approved
                    ? e($student->fullName()).' has been moved to <strong>'.e($transfer->to_section_label).'</strong>. The new class adviser and roster have been updated.'
                    : e($student->fullName()).' will stay in <strong>'.e($transfer->from_section_label ?: 'their current section').'</strong>.',
                $transfer->decision_note
                    ? '<strong>'.($approved ? 'Note from the Registrar' : 'Reason').':</strong> '.e($transfer->decision_note)
                    : null,
            ])),
            details: [
                'Learner' => $student->fullName(),
                'Student number' => $student->student_no,
                'Requested section' => $transfer->to_section_label,
                'Outcome' => $approved ? 'Approved' : 'Not approved',
            ],
            action: ['label' => 'Open myMMSC', 'url' => route('portal.login')],
            tone: $approved ? 'success' : 'warning',
        ));
    }

    /**
     * A document request has moved far enough for the family to care.
     *
     * Only fired on release — the family does not need an email every time an
     * office signs, and a status they can already watch in the portal is not
     * news. "Your certificate is waiting at the counter" is.
     */
    public static function documentRequestUpdated(DocumentRequest $documentRequest): void
    {
        $student = $documentRequest->student;

        self::send($student, new AdmissionNotice(
            subjectLine: 'MMSC: your '.$documentRequest->document_label.' is ready',
            heading: 'Ready to claim',
            greeting: self::greeting($student),
            paragraphs: [
                'The <strong>'.e($documentRequest->document_label).'</strong> you requested for '
                    .e($student->fullName()).' has been prepared and signed.',
                'Claim it at the Registrar\'s Office, Ground Floor — Monday to Friday, 8:00 AM to 4:00 PM. '
                    .'Please bring a valid ID.',
            ],
            details: [
                'Reference' => $documentRequest->reference,
                'Document' => $documentRequest->document_label,
                'Learner' => $student->fullName(),
                'Copies' => (string) $documentRequest->copies,
                'Release to' => $documentRequest->released_to ?: 'Student',
            ],
            action: ['label' => 'Open myMMSC', 'url' => route('portal.login')],
            tone: 'success',
        ));
    }

    /**
     * The Registrar nudging a family about a request that is stuck.
     *
     * The default text names the holds so the message is actionable — telling
     * a family a request is "on hold" without saying what is holding it just
     * moves the question to the phone.
     */
    public static function documentRequestReminder(DocumentRequest $documentRequest, ?string $message = null): void
    {
        $student = $documentRequest->student;

        $evaluation = $documentRequest->isGated()
            ? DocumentClearance::evaluate($student, $documentRequest->document_key)
            : null;

        $holds = array_map(fn (array $o) => $o['label'].($o['reason'] ? ' — '.$o['reason'] : ''), $evaluation['holds'] ?? []);

        self::send($student, new AdmissionNotice(
            subjectLine: 'MMSC: an update on your '.$documentRequest->document_label.' request',
            heading: 'Update on your document request',
            greeting: self::greeting($student),
            paragraphs: array_values(array_filter([
                $message ? e($message) : null,
                $message === null
                    ? 'This is a reminder about your request for a <strong>'.e($documentRequest->document_label)
                        .'</strong> ('.e($documentRequest->reference).').'
                    : null,
                $holds !== []
                    ? 'It is currently on hold pending: <strong>'.e(implode('; ', $holds)).'</strong>.'
                    : null,
            ])),
            details: [
                'Reference' => $documentRequest->reference,
                'Document' => $documentRequest->document_label,
                'Learner' => $student->fullName(),
                'Status' => $documentRequest->statusLabel(),
            ],
            action: ['label' => 'Open myMMSC', 'url' => route('portal.login')],
            tone: $holds !== [] ? 'warning' : 'info',
        ));
    }

    /**
     * Who hears about a decision.
     *
     * The guardian always, because they are the party the school corresponds
     * with; the learner as well when they have their own account, since from
     * Junior High up they are the one actually using the portal. Duplicates are
     * dropped rather than mailed twice.
     *
     * @return array<int, string>
     */
    private static function recipients(Student $student): array
    {
        return collect([
            $student->parentUser?->email,
            $student->guardian_email,
            $student->user?->email,
        ])
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private static function send(Student $student, AdmissionNotice $mail): void
    {
        $recipients = self::recipients($student);

        if ($recipients === []) {
            Log::warning('Portal notice not sent — no address on file', ['student' => $student->student_no]);

            return;
        }

        try {
            Mail::to($recipients)->send($mail);
        } catch (\Throwable $e) {
            Log::error('Portal notice failed to send', [
                'student' => $student->student_no,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private static function greeting(Student $student): string
    {
        $name = $student->guardian_name ?: $student->first_name;

        return 'Dear '.($name ?: 'Parent / Guardian').',';
    }
}
