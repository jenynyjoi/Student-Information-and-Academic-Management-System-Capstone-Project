<?php

namespace App\Support;

use App\Mail\AdminPasswordReset;
use App\Mail\AdmissionNotice;
use App\Models\DataCorrectionRequest;
use App\Models\DocumentRequest;
use App\Models\DocumentRequestClearance;
use App\Models\NotificationSetting;
use App\Models\SectionTransferRequest;
use App\Models\Student;
use App\Models\User;
use App\Notifications\DocumentRequestNotification;
use Illuminate\Support\Collection;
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
        ), 'account_invitation');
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
        ), 'record_request');

        self::notifyFamily($student, [
            'kind' => 'document_request_ready_for_pickup',
            'title' => 'Document ready for pickup',
            'body' => $documentRequest->document_label.' is ready to claim at the Registrar.',
            'reference' => $documentRequest->reference,
            'request_id' => $documentRequest->id,
            'student_id' => $student->id,
            'screen' => 'documents',
        ]);
    }

    public static function documentRequestReady(DocumentRequest $documentRequest): void
    {
        $student = $documentRequest->student;

        self::send($student, new AdmissionNotice(
            subjectLine: 'MMSC: clearance completed for your '.$documentRequest->document_label,
            heading: 'Your request is moving forward',
            greeting: self::greeting($student),
            paragraphs: [
                'Every required office has signed for your <strong>'.e($documentRequest->document_label)
                    .'</strong> request ('.e($documentRequest->reference).'). The Registrar is preparing it now.',
                'The preparation target is typically '.DocumentTimeline::prepareTargetDays($documentRequest->document_key)
                    .' working days after clearance. The Registrar will notify you when it is ready to claim.',
            ],
            details: [
                'Reference' => $documentRequest->reference,
                'Document' => $documentRequest->document_label,
                'Learner' => $student->fullName(),
            ],
            action: ['label' => 'Open myMMSC', 'url' => route('portal.login')],
            tone: 'success',
        ), 'record_request');

        self::notifyFamily($student, [
            'kind' => 'document_request_ready',
            'title' => 'Clearance completed',
            'body' => $documentRequest->document_label.' is being prepared by the Registrar.',
            'reference' => $documentRequest->reference,
            'request_id' => $documentRequest->id,
            'student_id' => $student->id,
            'screen' => 'documents',
        ]);
    }

    public static function documentRequestFiled(DocumentRequest $documentRequest): void
    {
        $student = $documentRequest->student;

        self::notifyFamily($student, [
            'kind' => 'document_request_filed',
            'title' => 'Document request filed',
            'body' => $documentRequest->document_label.' request '.$documentRequest->reference.' was received.',
            'reference' => $documentRequest->reference,
            'request_id' => $documentRequest->id,
            'student_id' => $student->id,
            'screen' => 'documents',
        ]);

        foreach (DocumentClearance::requiredOffices($documentRequest->document_key) as $department) {
            $users = self::officeRecipients($department, $student);
            foreach ($users as $user) {
                $user->notify(new DocumentRequestNotification([
                    'kind' => 'document_request_filed',
                    'title' => 'Document request needs your sign-off',
                    'body' => $documentRequest->document_label.' for '.$student->fullName()
                        .' ('.$documentRequest->reference.').',
                    'reference' => $documentRequest->reference,
                    'clearance_id' => $documentRequest->clearances->firstWhere('department', $department)?->id,
                    'student_id' => $student->id,
                    'screen' => 'document_requests',
                ]));
            }
        }
    }

    public static function documentRequestOfficeSigned(DocumentRequest $documentRequest, string $department): void
    {
        self::notifyFamily($documentRequest->student, [
            'kind' => 'document_request_office_signed',
            'title' => 'Office sign-off recorded',
            'body' => StudentOfficeLabel::for($department).' signed your '.$documentRequest->document_label.' request.',
            'reference' => $documentRequest->reference,
            'request_id' => $documentRequest->id,
            'student_id' => $documentRequest->student_id,
            'screen' => 'documents',
        ]);
    }

    public static function documentRequestOverdue(DocumentRequestClearance $clearance): void
    {
        $clearance->loadMissing('documentRequest.student.section.adviser');
        $request = $clearance->documentRequest;
        $student = $request->student;
        $familyNotice = [
            'kind' => 'document_request_overdue',
            'title' => 'Document request taking longer than usual',
            'body' => 'Your '.$request->document_label.' request is taking longer than the typical office target. Check its status in your portal.',
            'reference' => $request->reference,
            'request_id' => $request->id,
            'student_id' => $student->id,
            'screen' => 'documents',
        ];

        foreach (collect([$student->user, $student->parentUser])->filter()->unique('id') as $user) {
            self::notifyOnce($user, $familyNotice, 'document_request_overdue', 'request_id', $request->id);
        }

        $department = $clearance->department;
        $officeNotice = [
            'kind' => 'document_request_overdue',
            'title' => 'Document request overdue',
            'body' => $request->document_label.' for '.$student->fullName().' ('.$request->reference.') is overdue.',
            'reference' => $request->reference,
            'request_id' => $request->id,
            'clearance_id' => $clearance->id,
            'student_id' => $student->id,
            'screen' => 'document-requests',
        ];

        foreach (self::officeRecipients($department, $student) as $user) {
            self::notifyOnce($user, $officeNotice, 'document_request_overdue', 'clearance_id', $clearance->id);
        }
    }

    /** @param  array<string, mixed>  $data */
    public static function notifyFamily(Student $student, array $data): void
    {
        collect([$student->user, $student->parentUser])
            ->filter()
            ->unique('id')
            ->each(fn (User $user) => $user->notify(new DocumentRequestNotification($data)));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function notifyOnce(User $user, array $data, string $kind, string $key, int $value): void
    {
        $exists = $user->notifications()
            ->where('type', DocumentRequestNotification::class)
            ->where('data->kind', $kind)
            ->where('data->'.$key, $value)
            ->exists();

        if (! $exists) {
            $user->notify(new DocumentRequestNotification($data));
        }
    }

    /** @return Collection<int, User> */
    private static function officeRecipients(string $department, Student $student): Collection
    {
        if ($department === 'adviser') {
            $adviser = $student->officialSection()?->adviser;

            return $adviser ? collect([$adviser]) : collect();
        }

        $users = User::query()->where('role', $department)->where('status', 'active')->get();

        if ($department !== 'school_head') {
            return $users;
        }

        return $users->filter(fn (User $user) => SchoolHeadScope::covers($user, $student));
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

        $evaluation = DocumentClearance::evaluate($documentRequest);

        $holds = array_map(fn (array $office) => $office['label'].(
            DocumentClearance::familyReason($office)
                ? ' — '.DocumentClearance::familyReason($office)
                : ''
        ), $evaluation['holds']);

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
        ), 'record_request');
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

    /**
     * @param  string|null  $settingKey  the Settings switch governing this
     *                                   notice, when one does. Null means the
     *                                   school cannot turn it off.
     */
    private static function send(Student $student, AdmissionNotice $mail, ?string $settingKey = null): void
    {
        if ($settingKey !== null && ! NotificationSetting::enabled($settingKey)) {
            return;
        }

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

    /* ------------------------------------------------------------------ */

    /**
     * The activation email a new staff member receives.
     *
     * Separate from every method above because a staff account has **no learner
     * behind it** — a Registrar or a Cashier is not somebody's guardian, so
     * there is no `Student` to resolve recipients from and no child to name.
     * It addresses the person directly, at the address the account was created
     * with.
     *
     * **Delivery is best-effort, and the administrator keeps the credential
     * either way.** The account already exists in the database by the time this
     * runs, so a dead SMTP host must not roll that back — it reports failure so
     * the screen can say "hand this to them directly" instead of implying an
     * email is on its way that never left.
     *
     * @return array{delivered: bool, error: ?string}
     */
    public static function staffAccountCreated(User $user, string $temporaryPassword, ?string $createdBy = null): array
    {
        // The same switch that governs a family's invitation. An account
        // created with nobody told how to reach it is the failure mode either
        // way, so the school gets one control over both.
        if (! NotificationSetting::enabled('account_invitation')) {
            return ['delivered' => false, 'error' => 'Portal account invitations are switched off in Settings.'];
        }

        if (blank($user->email)) {
            return ['delivered' => false, 'error' => 'No email address on the account.'];
        }

        $roleLabel = $user->role
            ? (string) config('mmsc.roles.'.$user->role.'.label', $user->role)
            : 'No portal access';

        $notice = new AdmissionNotice(
            subjectLine: 'Your myMMSC staff account is ready',
            heading: 'Your staff account is ready',
            greeting: 'Dear '.($user->name ?: 'Colleague').',',
            paragraphs: array_values(array_filter([
                'An account has been created for you on the <strong>myMMSC</strong> portal'
                    .($createdBy ? ' by '.e($createdBy) : '').'. Sign in with the details below.',
                'You will be asked to set your own password the first time you sign in — the one below works once and only for that.',
            ])),
            details: array_filter([
                'Portal' => $roleLabel,
                'Staff title' => $user->staff_title,
                'Office' => $user->department,
                'Username' => $user->email,
                'Temporary password' => $temporaryPassword,
            ]),
            callout: 'Keep these details private. If you were not expecting this email, tell the Office of the Registrar — do not sign in.',
            action: ['label' => 'Sign in to myMMSC', 'url' => route('portal.login')],
            tone: 'success',
        );

        try {
            Mail::to($user->email)->send($notice);
        } catch (\Throwable $e) {
            Log::warning('Staff activation email could not be delivered', [
                'user' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return ['delivered' => false, 'error' => $e->getMessage()];
        }

        return ['delivered' => true, 'error' => null];
    }

    /**
     * A password reset is not a new account invitation: it gets its own copy
     * and email layout, while delivery remains best-effort.
     *
     * @return array{delivered: bool, error: ?string}
     */
    public static function accountPasswordReset(User $user, string $temporaryPassword, string $resetBy): array
    {
        if (blank($user->email)) {
            return ['delivered' => false, 'error' => 'No email address on the account.'];
        }

        try {
            Mail::mailer('system')->to($user->email)->send(new AdminPasswordReset(
                userName: $user->name,
                userEmail: $user->email,
                temporaryPassword: $temporaryPassword,
                resetBy: $resetBy,
            ));
        } catch (\Throwable $e) {
            Log::warning('Account password reset email could not be delivered', [
                'user' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return ['delivered' => false, 'error' => $e->getMessage()];
        }

        return ['delivered' => true, 'error' => null];
    }
}
