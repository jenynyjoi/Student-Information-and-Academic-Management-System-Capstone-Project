<?php

namespace App\Support;

use App\Mail\AdmissionNotice;
use App\Models\DataCorrectionRequest;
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
