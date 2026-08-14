<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use Illuminate\Support\Str;

/**
 * The applicant's view of their own application — the Admission Tracking
 * Portal.
 *
 * MMSC issues no portal account until the Registrar enrolls the learner, so
 * this page is the only place a family can see where they stand, and the only
 * place they can answer what the Registrar has asked for. It reads the same
 * `review_status` the Registrar writes; nothing here is a second source of
 * truth.
 *
 * Deliberately separate from {@see AdmissionReviewPresenter}: that one speaks
 * to a Registrar deciding what to do next, this one speaks to a parent asking
 * "what is happening, and what do I have to do?" The same status needs
 * different words on each side.
 */
final class AdmissionTracker
{
    /** The four stages a family recognises, which is not the same as the eight the Registrar tracks. */
    private const STEPS = ['Submitted', 'Digital Review', 'Onsite Visit', 'Payment & Enrollment'];

    /** @return array<string, mixed> */
    public static function present(AdmissionApplication $application): array
    {
        $status = $application->review_status ?? AdmissionApplication::REVIEW_PENDING;
        $archived = $application->isTerminal();

        return [
            'reference_code' => $application->reference_code,
            'name' => $application->full_name ?: ($application->google_name ?: 'Applicant'),
            'grade_label' => self::gradeLabel($application),
            'submitted' => $application->submitted_at?->format('M j, Y'),
            'email' => $application->guardian_email ?: $application->google_email,

            'status' => $status,
            'status_label' => $application->reviewStatusLabel(),
            'status_color' => $application->reviewStatusColor(),
            'status_note' => self::statusNote($application),

            'archived' => $archived,
            'rejected' => $status === AdmissionApplication::REVIEW_REJECTED,
            'expired' => $status === AdmissionApplication::REVIEW_EXPIRED,
            'archived_message' => self::archivedMessage($application),

            'steps' => self::steps($status, $archived),

            // Every applicant on a given day shares the same operating-hours
            // window, not a personal appointment time — so no time is shown.
            'onsite_schedule' => $application->onsite_scheduled_at?->format('l, F j, Y'),
            // The window is anchored to the date actually scheduled, not to
            // "today" — recomputing it live off config alone would drift
            // from what the family was told when the visit was approved.
            'onsite_window_label' => $application->onsite_scheduled_at
                ? OnsiteScheduler::formatWindowDates(OnsiteScheduler::windowDates($application->onsite_scheduled_at))
                : null,
            'registrar_remarks' => $application->registrar_remarks,
            'expires_at' => $application->expires_at?->format('F j, Y'),
            'days_left' => $application->expires_at && ! $archived
                ? max(0, (int) now()->startOfDay()->diffInDays($application->expires_at->startOfDay(), false))
                : null,

            'actions' => self::actionItems($application),
            'outstanding' => self::outstanding($application),

            // The hard copies to bring on the campus visit. Pointless once the
            // learner is enrolled and everything has been sighted.
            'show_prep_docs' => ! in_array($status, [
                AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED,
                AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED,
            ], true) && ! $archived,
            'prep_docs' => self::prepDocs($application),

            'enrolled' => in_array($status, [
                AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED,
                AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED,
            ], true),
            'enrolled_headline' => $status === AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED
                ? 'Temporarily Enrolled (undertaking on file)'
                : 'Officially Enrolled',

            'portal' => self::portal($application),
            'billing' => self::billing($application),
        ];
    }

    /**
     * The fee assessment, once the Cashier has drawn one up.
     *
     * Shown from Awaiting Payment onwards so a family arrives at the window
     * already knowing the figure — and stays visible afterwards as the record
     * of what they were charged and what they still owe for the year.
     *
     * @return array<string, mixed>|null
     */
    private static function billing(AdmissionApplication $application): ?array
    {
        $assessment = $application->assessment;

        if ($assessment === null) {
            return null;
        }

        $paid = $assessment->totalPaid();

        return [
            'grade_label' => $assessment->grade_label,
            'tuition' => AdmissionPaymentPresenter::peso($assessment->tuition),
            'other_fees' => AdmissionPaymentPresenter::peso($assessment->other_fees),
            'gross_total' => AdmissionPaymentPresenter::peso($assessment->grossTotal()),
            'subsidy_label' => $assessment->subsidyLabel(),
            'subsidy_amount' => $assessment->subsidy_amount
                ? '−'.AdmissionPaymentPresenter::peso($assessment->subsidy_amount)
                : null,
            'net_total' => AdmissionPaymentPresenter::peso($assessment->net_total),
            'plan_label' => $assessment->planLabel(),
            'due_now' => AdmissionPaymentPresenter::peso(max(0, $assessment->downpayment_required - $paid)),
            'due_now_amount' => max(0, $assessment->downpayment_required - $paid),
            'paid' => AdmissionPaymentPresenter::peso($paid),
            'outstanding' => AdmissionPaymentPresenter::peso($assessment->outstanding()),
            'installments' => $assessment->installmentSummary(),
            'cleared' => $assessment->isCleared(),
            'receipts' => $application->payments->map(fn ($payment) => [
                'or_number' => $payment->or_number,
                'amount' => AdmissionPaymentPresenter::peso($payment->amount),
                'method' => $payment->method,
                'paid_at' => $payment->paid_at?->format('M j, Y'),
            ])->all(),
        ];
    }

    /**
     * Progress dots. An archived application shows no current step — its
     * journey stopped rather than paused, and a pulsing "you are here" on a
     * forfeited slot reads as a promise.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function steps(string $status, bool $archived): array
    {
        $current = match ($status) {
            AdmissionApplication::REVIEW_AWAITING_ONSITE => 2,
            AdmissionApplication::REVIEW_AWAITING_PAYMENT,
            AdmissionApplication::REVIEW_PAYMENT_CLEARED => 3,
            AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED,
            AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED => 4,
            default => 1,
        };

        return collect(self::STEPS)->map(fn (string $label, int $i) => [
            'label' => $label,
            'done' => ! $archived && $i < $current,
            'current' => ! $archived && $i === $current,
            'number' => $i + 1,
        ])->all();
    }

    /**
     * What the status means, in the family's terms. Every line answers
     * "is anything expected of me right now?" — because that is the only
     * question this page exists to answer.
     */
    private static function statusNote(AdmissionApplication $application): string
    {
        return match ($application->review_status) {
            AdmissionApplication::REVIEW_PENDING => $application->resubmission
                ? 'Thank you — your replacement has been received and your application is back with the Registrar for review. No campus visit is needed yet.'
                : 'Your application has been received and is being reviewed by the Registrar. Nothing is required from you right now, and no campus visit is needed yet.',
            AdmissionApplication::REVIEW_FOR_RESUBMISSION => 'One or more of your documents could not be accepted as submitted. Upload a replacement below and your application returns to review automatically.',
            AdmissionApplication::REVIEW_AWAITING_ONSITE => 'Your documents have passed the Registrar\'s review. The next step is your campus visit, where the original copies are checked. This is not yet an enrollment confirmation.',
            AdmissionApplication::REVIEW_AWAITING_PAYMENT => 'Your original documents have been verified at the Registrar\'s Office. Please settle the enrollment payment at the Cashier\'s Office to complete your enrollment.',
            AdmissionApplication::REVIEW_PAYMENT_CLEARED => 'Your enrollment payment has been received. Your application is back with the Registrar for final processing and class sectioning.',
            AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED => 'Enrollment is confirmed while one approved document is still outstanding. The learner is on the class roster; enrollment becomes official once that document is submitted and verified.',
            AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED => 'Enrollment is complete. Nothing further is required.',
            AdmissionApplication::REVIEW_REJECTED => 'This application was not accepted. Please contact the Office of the Registrar if you would like to discuss the decision.',
            AdmissionApplication::REVIEW_EXPIRED => 'This application reached the end of its validity period and the reserved slot was released.',
            default => 'Your application is being processed.',
        };
    }

    private static function archivedMessage(AdmissionApplication $application): ?string
    {
        return match ($application->review_status) {
            AdmissionApplication::REVIEW_REJECTED => $application->rejection_reason
                ? 'Reason given: '.$application->rejection_reason
                : 'The Office of the Registrar was unable to accept this application.',
            AdmissionApplication::REVIEW_EXPIRED => 'Your slot for '.self::gradeLabel($application)
                .' (Ref '.$application->reference_code.') was forfeited because the application was not completed within its validity period.',
            default => null,
        };
    }

    /**
     * Everything the Registrar is waiting on from this family, in one list.
     *
     * This is the whole reason the page exists — an applicant with no portal
     * account has nowhere else to answer a flag or hand in a deferred document.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function actionItems(AdmissionApplication $application): array
    {
        $names = collect($application->documentChecklist())->keyBy('key');

        return $application->documents
            ->filter(fn (AdmissionDocument $doc) => in_array($doc->status, [
                AdmissionDocument::FOR_RESUBMISSION,
                AdmissionDocument::TO_FOLLOW_DECLINED,
                AdmissionDocument::TO_FOLLOW_APPROVED,
            ], true))
            ->map(function (AdmissionDocument $doc) use ($names) {
                $needsAffidavit = $doc->requires_affidavit && in_array($doc->affidavit_status, [
                    AdmissionDocument::AFFIDAVIT_PENDING,
                    AdmissionDocument::AFFIDAVIT_FOR_RESUBMISSION,
                ], true);

                return [
                    'key' => $doc->doc_key,
                    'name' => $names[$doc->doc_key]['name'] ?? $doc->doc_key,
                    'kind' => match (true) {
                        $doc->status === AdmissionDocument::FOR_RESUBMISSION => 'replace',
                        $doc->status === AdmissionDocument::TO_FOLLOW_DECLINED => 'upload',
                        default => 'outstanding',
                    },
                    'status_label' => $doc->statusLabel(),
                    'status_color' => $doc->statusColor(),
                    'reason' => match ($doc->status) {
                        AdmissionDocument::FOR_RESUBMISSION => collect([$doc->flag_reason, $doc->remarks])->filter()->implode(' — '),
                        AdmissionDocument::TO_FOLLOW_DECLINED => $doc->to_follow_decline_reason,
                        default => null,
                    },
                    'deadline' => $doc->to_follow_deadline?->format('F j, Y'),
                    'overdue' => $doc->isOverdue(),

                    'needs_affidavit' => $needsAffidavit,
                    'affidavit_label' => $doc->affidavitLabel(),
                    'affidavit_reason' => $doc->affidavit_remarks,
                ];
            })
            ->values()
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private static function outstanding(AdmissionApplication $application): array
    {
        $names = collect($application->documentChecklist())->keyBy('key');

        return $application->outstandingToFollow()
            ->map(fn (AdmissionDocument $doc) => [
                'name' => $names[$doc->doc_key]['name'] ?? $doc->doc_key,
                'deadline' => $doc->to_follow_deadline?->format('F j, Y'),
                'overdue' => $doc->isOverdue(),
                'affidavit_label' => $doc->requires_affidavit ? $doc->affidavitLabel() : null,
            ])
            ->values()
            ->all();
    }

    /**
     * The hard copies to bring on the campus visit, derived from the family's
     * own checklist rather than a fixed list — no applicant should be told to
     * bring paperwork MMSC never asked them for.
     *
     * @return array<int, string>
     */
    private static function prepDocs(AdmissionApplication $application): array
    {
        return collect($application->documentChecklist())
            ->pluck('name')
            ->prepend('Printed copy of your E-Application Form, signed')
            ->all();
    }

    /** @return array<string, mixed> */
    private static function portal(AdmissionApplication $application): array
    {
        $types = AdmissionEnroller::accountTypesFor($application);
        $offered = in_array($application->grade_level, ['jhs', 'shs'], true);

        return [
            // Only Junior and Senior High are asked; Elementary is run through
            // the parent and a separate learner login isn't offered there.
            'choice_offered' => $offered,
            'student_opt_in' => $application->student_portal_opt_in ?? in_array('student', $application->portalAccountTypes(), true),
            'student_issued' => $application->student_user_id !== null,
            'parent_issued' => $application->parent_user_id !== null,
            'will_issue_student' => in_array('student', $types, true),
            'access_enabled' => AdmissionEnroller::accessEnabled(),
        ];
    }

    private static function gradeLabel(AdmissionApplication $application): string
    {
        $grade = AdmissionApplication::GRADE_LEVELS[$application->grade_level] ?? 'Applicant';

        if ($application->grade_level !== 'shs' || blank($application->shs_strand)) {
            return $grade;
        }

        $strand = collect(AdmissionApplication::SHS_STRANDS[$application->shs_track] ?? [])
            ->firstWhere('value', $application->shs_strand);

        return $strand ? $grade.' — '.Str::before($strand['label'], ' — ') : $grade;
    }
}
