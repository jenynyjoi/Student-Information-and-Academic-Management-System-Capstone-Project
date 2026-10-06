<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use Illuminate\Support\Str;

// AdmissionEnroller decides which accounts a family is owed; the panel only reports it.

/**
 * Turns an application into the row shape the Registrar's Alpine component
 * consumes — queue line, detail panel, document cards, and the context-specific
 * primary action, all in one payload.
 *
 * Deriving the available actions here rather than in the view is deliberate:
 * the rule that a Registrar must not reach "Confirm Enrollment" while digital
 * screening is unfinished is a workflow rule, and it is re-checked server-side
 * on every transition. The flags below only decide what the UI *offers*.
 */
final class AdmissionReviewPresenter
{
    /**
     * @param  array<string, mixed>|null  $onsiteRecommendation  computed once
     *                                                           per portal page load by RegistrarPortalController (never per row —
     *                                                           it involves several count queries and would N+1 otherwise), and
     *                                                           only meaningful while the application is still eligible for
     *                                                           "Approve & Schedule Onsite".
     * @return array<string, mixed>
     */
    public static function application(AdmissionApplication $application, ?array $onsiteRecommendation = null): array
    {
        $documents = $application->reviewChecklist()
            ->map(fn (array $entry) => self::document($application, $entry['definition'], $entry['row']))
            ->values();

        $cleared = $documents->where('cleared', true)->count();
        $screeningComplete = $application->digitalScreeningComplete();
        $pendingToFollow = $application->hasPendingToFollow();
        $missingRequiredUploads = $application->missingRequiredDocuments() !== [];
        $hasVerifiableDigitalDocuments = $application->documents->contains(
            fn (AdmissionDocument $document) => filled($document->path)
                && ! $document->isDeferred()
                && ! $document->isVerified()
        );
        $canVerifyAll = ! $screeningComplete
            && ! $missingRequiredUploads
            && $hasVerifiableDigitalDocuments;

        $ageDays = $application->submitted_at ? (int) $application->submitted_at->startOfDay()->diffInDays(now()->startOfDay()) : 0;
        $daysLeft = $application->expires_at ? (int) now()->startOfDay()->diffInDays($application->expires_at->startOfDay(), false) : null;

        return [
            'id' => $application->id,
            'reference_code' => $application->reference_code,
            'name' => StudentText::uppercase($application->full_name ?: ($application->google_name ?: 'Unnamed applicant')),

            'level' => self::programLabel($application),
            'grade_band' => $application->grade_level,
            'grade_filter' => self::gradeFilter($application),
            'type' => AdmissionApplication::APPLICANT_TYPES[$application->applicant_type] ?? '—',

            'submitted' => $application->submitted_at?->format('M j, Y'),
            'submitted_iso' => $application->submitted_at?->toIso8601String(),
            'age_days' => $ageDays,
            'age_label' => $ageDays === 1 ? '1 day' : $ageDays.' days',
            'age_color' => $ageDays >= 7 ? '#dc2626' : '#94a3b8',

            'review_status' => $application->review_status,
            'status_label' => $application->reviewStatusLabel(),
            'chip_bg' => $application->reviewStatusColor()['bg'],
            'chip_fg' => $application->reviewStatusColor()['fg'],
            'resubmission' => (bool) $application->resubmission,
            'is_walk_in' => (bool) $application->is_walk_in,

            'docs_cleared' => $cleared,
            'docs_total' => $documents->count(),
            'docs_label' => $cleared.'/'.$documents->count(),
            'docs_color' => $cleared === $documents->count() ? '#16a34a' : '#a16207',

            'voucher_label' => self::voucherLabel($application),

            'expires_at' => $application->expires_at?->format('M j, Y'),
            'days_left' => $daysLeft,
            'lifecycle_label' => self::lifecycleLabel($application),
            'lifecycle_bg' => ($application->last_reminder_day ?? 0) >= 7 ? '#fef3c7' : '#f1f5f9',
            'lifecycle_fg' => ($application->last_reminder_day ?? 0) >= 7 ? '#a16207' : '#64748b',
            'shows_lifecycle' => in_array($application->review_status, AdmissionApplication::EXPIRABLE_REVIEW_STATUSES, true),

            'guardian_name' => StudentText::uppercase($application->guardian_name),
            'guardian_email' => $application->guardian_email ?: $application->google_email,
            'guardian_line' => trim(($application->guardian_name ? StudentText::uppercase($application->guardian_name).' — ' : '')
                .($application->guardian_email ?: $application->google_email)),

            'fields' => self::fields($application),
            'documents' => $documents->all(),

            'timeline_index' => self::timelineIndex($application),
            'terminal' => $application->isTerminal(),

            'onsite_schedule' => $application->onsite_scheduled_at?->format('l, F j, Y'),
            'onsite_schedule_input' => $application->onsite_scheduled_at?->format('Y-m-d'),
            'rejection_reason' => $application->rejection_reason,
            'registrar_remarks' => $application->registrar_remarks,

            // Only offered while the application could still use it — see the
            // param docblock above.
            'onsite_recommendation' => in_array($application->review_status, [
                AdmissionApplication::REVIEW_PENDING,
                AdmissionApplication::REVIEW_FOR_RESUBMISSION,
            ], true) ? $onsiteRecommendation : null,

            'outstanding' => $application->outstandingToFollow()
                ->map(fn (AdmissionDocument $doc) => [
                    'name' => self::documentName($application, $doc->doc_key),
                    'deadline' => $doc->to_follow_deadline?->format('M j, Y'),
                    'overdue' => $doc->isOverdue(),
                ])->values()->all(),

            'portal' => [
                'student_issued' => $application->student_user_id !== null,
                'parent_issued' => $application->parent_user_id !== null,
                // What this family will actually get: the grade band's default,
                // as overridden by the choice they made on the tracking portal.
                'types' => AdmissionEnroller::accountTypesFor($application),
                'student_opt_in' => $application->student_portal_opt_in,
                // Accounts are created at enrollment either way; while this is
                // off they are held as "Pending Activation" and no credentials
                // are emailed, so the panel must not claim access was issued.
                'access_enabled' => AdmissionEnroller::accessEnabled(),
            ],

            // What the Registrar may do right now. See the class docblock: the
            // primary action always names the current stage so nobody enrolls an
            // applicant who has not been verified onsite.
            'can' => [
                'screen' => in_array($application->review_status, [
                    AdmissionApplication::REVIEW_PENDING,
                    AdmissionApplication::REVIEW_FOR_RESUBMISSION,
                ], true),
                'verify_all' => in_array($application->review_status, [
                    AdmissionApplication::REVIEW_PENDING,
                    AdmissionApplication::REVIEW_FOR_RESUBMISSION,
                ], true) && $canVerifyAll,
                'approve_onsite' => $application->review_status === AdmissionApplication::REVIEW_PENDING
                    && $screeningComplete && ! $pendingToFollow,
                'confirm_onsite' => $application->review_status === AdmissionApplication::REVIEW_AWAITING_ONSITE,
                'confirm_enrollment' => in_array($application->review_status, [
                    AdmissionApplication::REVIEW_PAYMENT_CLEARED,
                    AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED,
                ], true),
                'reject' => ! $application->isTerminal()
                    && $application->review_status !== AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED,
                'reactivate' => $application->review_status === AdmissionApplication::REVIEW_EXPIRED,
            ],
            'blockers' => self::blockers($application, $screeningComplete, $pendingToFollow),
            'primary_action' => self::primaryAction(
                $application,
                $screeningComplete,
                $pendingToFollow,
                $canVerifyAll,
                $missingRequiredUploads
            ),
        ];
    }

    /**
     * The single button that names the current stage. "Confirm Enrollment" is
     * deliberately never a generic label here — using it during screening is
     * exactly how an applicant gets enrolled before onsite verification.
     *
     * @return array{key: string, label: string, enabled: bool, hint: string}
     */
    private static function primaryAction(
        AdmissionApplication $application,
        bool $screeningComplete,
        bool $pendingToFollow,
        bool $canVerifyAll,
        bool $missingRequiredUploads
    ): array {
        return match ($application->review_status) {
            AdmissionApplication::REVIEW_PENDING, AdmissionApplication::REVIEW_FOR_RESUBMISSION => match (true) {
                $pendingToFollow => [
                    'key' => 'to_follow',
                    'label' => 'Resolve To Follow Requests',
                    'enabled' => false,
                    'hint' => 'Approve or decline the pending "To Follow" request below before continuing.',
                ],
                ! $screeningComplete => [
                    'key' => 'verify_all',
                    'label' => 'Verify All Digital Documents',
                    'enabled' => $canVerifyAll,
                    'hint' => $canVerifyAll
                        ? 'Review each uploaded scan, then verify them in one action.'
                        : ($missingRequiredUploads
                            ? 'Upload or replace the required documents before verifying them.'
                            : 'There are no uploaded scans awaiting verification.'),
                ],
                default => [
                    'key' => 'approve_onsite',
                    'label' => 'Approve & Schedule Onsite',
                    // Offered from either screening state: "For Resubmission"
                    // with nothing actually flagged is a stale hold, and the
                    // transition lifts it rather than being blocked by it.
                    'enabled' => $application->flaggedDocuments()->isEmpty(),
                    'hint' => $application->flaggedDocuments()->isEmpty()
                        ? 'Digital screening is complete — set the applicant\'s onsite verification schedule.'
                        : 'Waiting for the applicant to replace the flagged document.',
                ],
            },
            AdmissionApplication::REVIEW_AWAITING_ONSITE => [
                'key' => 'confirm_onsite',
                'label' => 'Confirm Onsite Verification',
                'enabled' => true,
                'hint' => 'Record that the original documents were sighted at the counter.',
            ],
            // Accounting's stage. The Registrar can see it but not act on it —
            // only the Cashier's window can say the money arrived.
            AdmissionApplication::REVIEW_AWAITING_PAYMENT => [
                'key' => 'awaiting_cashier',
                'label' => 'Awaiting Cashier',
                'enabled' => false,
                'hint' => 'With the Accounting Office. This returns to you as "Payment Cleared" once the enrollment payment is received.',
            ],
            AdmissionApplication::REVIEW_PAYMENT_CLEARED, AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED => [
                'key' => 'confirm_enrollment',
                'label' => 'Confirm Enrollment',
                'enabled' => true,
                'hint' => $application->enrollsTemporarily()
                    ? 'An approved "To Follow" document is still outstanding — this enrolls the learner temporarily.'
                    : 'Payment is cleared and all requirements are satisfied — this enrolls the learner officially.',
            ],
            AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED => [
                'key' => 'done',
                'label' => 'Officially Enrolled',
                'enabled' => false,
                'hint' => 'This learner is enrolled and available to Sectioning.',
            ],
            AdmissionApplication::REVIEW_EXPIRED => [
                'key' => 'reactivate',
                'label' => 'Reactivate Application',
                'enabled' => true,
                'hint' => 'Restore the application and restart its validity period.',
            ],
            AdmissionApplication::REVIEW_REJECTED => [
                'key' => 'rejected',
                'label' => 'Application Rejected',
                'enabled' => false,
                'hint' => 'This application was rejected and is closed.',
            ],
            default => ['key' => 'none', 'label' => 'No action available', 'enabled' => false, 'hint' => ''],
        };
    }

    /** @return array<int, string> */
    private static function blockers(AdmissionApplication $application, bool $screeningComplete, bool $pendingToFollow): array
    {
        $blockers = [];

        if ($pendingToFollow) {
            $blockers[] = 'A "To Follow" request is waiting for your decision.';
        }

        if (! $screeningComplete && in_array($application->review_status, [
            AdmissionApplication::REVIEW_PENDING,
            AdmissionApplication::REVIEW_FOR_RESUBMISSION,
        ], true)) {
            $blockers[] = 'Not every required document has been verified.';
        }

        // Only while something is actually flagged: "For Resubmission" with an
        // empty flag list is a stale hold that the next transition lifts, and
        // saying otherwise contradicts the enabled button right beside it.
        if ($application->flaggedDocuments()->isNotEmpty()) {
            $blockers[] = 'Waiting for the applicant to upload a replacement document.';
        }

        foreach ($application->outstandingToFollow() as $doc) {
            if ($doc->isOverdue()) {
                $blockers[] = self::documentName($application, $doc->doc_key).' is past its submission deadline.';
            }
        }

        return $blockers;
    }

    /** @return array<string, mixed> */
    private static function document(AdmissionApplication $application, array $definition, ?AdmissionDocument $row): array
    {
        $status = $row?->status ?? AdmissionDocument::PENDING;
        $colors = $row?->statusColor() ?? AdmissionDocument::STATUS_COLORS[AdmissionDocument::PENDING];

        $awaitingAffidavit = (bool) ($row?->requires_affidavit ?? false)
            && $row?->affidavit_status !== AdmissionDocument::AFFIDAVIT_VERIFIED;

        return [
            'key' => $definition['key'],
            'name' => $definition['name'],
            'note' => $definition['note'],
            'required' => $definition['required'],
            'requirement_label' => $definition['required'] ? 'Required' : 'Conditional',
            'requirement_color' => $definition['required'] ? '#b91c1c' : '#c2410c',
            'allow_to_follow' => $definition['allow_to_follow'],

            'file' => $row?->original_name,
            'has_file' => filled($row?->path),
            'size_label' => $row?->size ? self::fileSize((int) $row->size) : null,
            'uploaded_at' => $row?->updated_at?->format('M j, Y'),
            'mime' => $row?->mime_type,

            'status' => $status,
            'status_label' => AdmissionDocument::STATUS_LABELS[$status] ?? 'Pending Review',
            'status_bg' => $colors['bg'],
            'status_fg' => $colors['fg'],

            'original_verified' => $status === AdmissionDocument::VERIFIED_ORIGINAL,
            'original_label' => $status === AdmissionDocument::VERIFIED_ORIGINAL
                ? 'Original copy sighted at the counter'
                : 'Original copy not yet presented',

            'remarks' => $row?->remarks,
            'flag_reason' => $row?->flag_reason,

            'to_follow_reason' => $row?->to_follow_reason,
            'to_follow_expected' => $row?->to_follow_expected_at?->format('M j, Y'),
            'to_follow_deadline' => $row?->to_follow_deadline?->format('M j, Y'),
            'to_follow_deadline_input' => $row?->to_follow_deadline?->format('Y-m-d'),
            'to_follow_declined_reason' => $row?->to_follow_decline_reason,
            'requires_affidavit' => (bool) ($row?->requires_affidavit ?? false),
            'affidavit_default' => in_array($definition['key'], (array) config('mmsc.admission.affidavit_default_for', []), true),

            'affidavit_status' => $row?->affidavit_status,
            'affidavit_label' => $row?->affidavitLabel(),
            'affidavit_file' => $row?->affidavit_original_name,
            'affidavit_remarks' => $row?->affidavit_remarks,
            'has_affidavit_file' => filled($row?->affidavit_path),

            'cleared' => (bool) $row?->isCleared(),
            'overdue' => (bool) $row?->isOverdue(),

            // Context-specific actions, per the workflow's UI rule.
            'can_verify' => filled($row?->path) && ! in_array($status, [
                AdmissionDocument::VERIFIED_ORIGINAL,
                AdmissionDocument::TO_FOLLOW_PENDING,
            ], true),
            'can_verify_original' => $status !== AdmissionDocument::VERIFIED_ORIGINAL
                && $status !== AdmissionDocument::TO_FOLLOW_PENDING,
            'can_flag' => filled($row?->path) && $status !== AdmissionDocument::FOR_RESUBMISSION,
            'can_decide_to_follow' => $status === AdmissionDocument::TO_FOLLOW_PENDING,
            'can_review_affidavit' => $status === AdmissionDocument::TO_FOLLOW_APPROVED
                && $awaitingAffidavit
                && $row?->affidavit_status === AdmissionDocument::AFFIDAVIT_SUBMITTED,
            'awaiting_affidavit' => $status === AdmissionDocument::TO_FOLLOW_APPROVED
                && $awaitingAffidavit
                && $row?->affidavit_status !== AdmissionDocument::AFFIDAVIT_SUBMITTED,
        ];
    }

    /**
     * The detail panel's identity grid — kept short on purpose. Everything else
     * lives in the full Application Form, one click away.
     *
     * @return array<int, array{label: string, value: string}>
     */
    private static function fields(AdmissionApplication $application): array
    {
        $isTransferee = $application->applicant_type === 'transferee';

        return collect([
            ['label' => 'LRN', 'value' => $application->lrn ?: 'Requesting new LRN'],
            ['label' => 'Date of birth', 'value' => $application->date_of_birth?->format('M j, Y')],
            ['label' => 'Sex', 'value' => $application->gender],
            ['label' => $isTransferee ? 'School last attended' : 'School graduated from', 'value' => $application->prev_school_name],
            ['label' => 'Guardian', 'value' => $application->guardian_name],
            ['label' => 'Contact', 'value' => self::mobile($application->guardian_mobile)],
            ['label' => 'Email on file', 'value' => $application->guardian_email ?: $application->google_email],
            ['label' => 'Address', 'value' => collect([
                $application->address_street, $application->address_barangay,
                $application->address_city, $application->address_province,
            ])->filter()->implode(', ')],
        ])
            ->map(fn (array $field) => [
                'label' => $field['label'],
                'value' => filled($field['value'])
                    ? ($field['label'] === 'Email on file' ? $field['value'] : StudentText::uppercase($field['value']))
                    : '—',
            ])
            ->all();
    }

    /** Five stages: Submitted, Digital Screening, Onsite, Payment, Enrolled. */
    private static function timelineIndex(AdmissionApplication $application): int
    {
        return match ($application->review_status) {
            AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED => 5,
            AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED,
            AdmissionApplication::REVIEW_PAYMENT_CLEARED => 4,
            AdmissionApplication::REVIEW_AWAITING_PAYMENT => 3,
            AdmissionApplication::REVIEW_AWAITING_ONSITE => 2,
            default => 1,
        };
    }

    private static function programLabel(AdmissionApplication $application): string
    {
        $grade = match ($application->grade_level) {
            'elem' => $application->applicant_type === 'transferee' ? 'Elementary' : 'Grade 1',
            'jhs' => $application->applicant_type === 'transferee' ? 'Junior High School' : 'Grade 7',
            'shs' => $application->applicant_type === 'transferee' ? 'Grade 12' : 'Grade 11',
            default => 'Not specified',
        };

        if ($application->grade_level !== 'shs' || blank($application->shs_strand)) {
            return $grade;
        }

        $strand = collect(AdmissionApplication::SHS_STRANDS[$application->shs_track] ?? [])
            ->firstWhere('value', $application->shs_strand);

        return $strand ? $grade.' — '.Str::before($strand['label'], ' — ') : $grade;
    }

    private static function gradeFilter(AdmissionApplication $application): string
    {
        return AdmissionApplication::GRADE_LEVELS[$application->grade_level] ?? 'Not specified';
    }

    public static function voucherLabel(AdmissionApplication $application): string
    {
        if ($application->voucher_status !== 'yes' || blank($application->voucher_type)) {
            return 'NON-VOUCHER';
        }

        return AdmissionApplication::VOUCHER_TYPES[$application->voucher_type] === 'esc'
            ? 'ESC GRANTEE'
            : 'SHS VOUCHER / QVA';
    }

    private static function lifecycleLabel(AdmissionApplication $application): string
    {
        if ($application->last_reminder_day) {
            return 'Day '.$application->last_reminder_day.' reminder sent';
        }

        return 'No reminder yet';
    }

    private static function documentName(AdmissionApplication $application, string $key): string
    {
        return collect($application->documentChecklist())->firstWhere('key', $key)['name']
            ?? AdmissionApplication::DOCUMENT_DEFS[$key]['name']
            ?? $key;
    }

    private static function mobile(?string $digits): ?string
    {
        if (blank($digits) || strlen($digits) !== 11) {
            return $digits;
        }

        return substr($digits, 0, 4).' '.substr($digits, 4, 3).' '.substr($digits, 7);
    }

    private static function fileSize(int $bytes): string
    {
        return $bytes >= 1048576
            ? round($bytes / 1048576, 1).' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }
}
