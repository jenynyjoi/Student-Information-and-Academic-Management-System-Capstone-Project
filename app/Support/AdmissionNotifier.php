<?php

namespace App\Support;

use App\Mail\AdmissionNotice;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AdmissionPayment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Every email the admission workflow sends an applicant, in one place.
 *
 * Delivery is best-effort on purpose: a Registrar's decision is already
 * recorded in the database and the audit log by the time we get here, so an
 * unreachable SMTP host must not roll it back or 500 the request. Failures are
 * logged instead, and the Registrar can re-send from the application's detail
 * panel.
 */
final class AdmissionNotifier
{
    public static function documentsFlagged(AdmissionApplication $application, Collection $documents, ?string $message = null): void
    {
        $names = $documents->map(fn (AdmissionDocument $doc) => $doc->doc_key)->all();

        $details = $documents->mapWithKeys(fn (AdmissionDocument $doc) => [
            self::documentName($application, $doc->doc_key) => $doc->flag_reason ?: 'Please upload a clearer replacement.',
        ])->all();

        self::send($application, new AdmissionNotice(
            subjectLine: 'Action needed on your MMSC application — document resubmission',
            heading: 'A document needs to be replaced',
            greeting: self::greeting($application),
            paragraphs: array_values(array_filter([
                'The Office of the Registrar has reviewed your online application and found '
                    .(count($names) === 1 ? 'a document that cannot be accepted as submitted' : 'documents that cannot be accepted as submitted')
                    .'. Your application stays open — only the item(s) below need to be uploaded again.',
                $message ? e($message) : null,
            ])),
            details: $details,
            callout: 'Sign in again at the <strong>Online Admission</strong> page with the same Google account you used to apply, then replace the document from your requirements checklist. Your application returns to review automatically once you do.',
            action: ['label' => 'Open my application', 'url' => route('apply.now')],
            referenceCode: $application->reference_code,
            tone: 'warning',
        ));
    }

    public static function onsiteScheduled(AdmissionApplication $application): void
    {
        self::send($application, new AdmissionNotice(
            subjectLine: 'Your MMSC application is approved — onsite verification schedule',
            heading: 'Approved — please visit the campus',
            greeting: self::greeting($application),
            paragraphs: [
                'Your digital documents have passed the Registrar\'s preliminary screening. The next step is onsite verification, where we sight the original copies of what you uploaded.',
                'This is not yet an enrollment confirmation — enrollment is completed after onsite verification and payment.',
            ],
            details: array_filter([
                'Schedule' => $application->onsite_scheduled_at?->format('l, F j, Y — g:i A'),
                'Where' => 'Office of the Registrar, My Messiah School of Cavite',
                'Please bring' => 'The original copies of every document you uploaded, plus your printed Application Form.',
                'Applying for' => self::programLine($application),
            ]),
            callout: $application->registrar_remarks ? e($application->registrar_remarks) : null,
            referenceCode: $application->reference_code,
            tone: 'success',
        ));
    }

    public static function onsiteVerified(AdmissionApplication $application): void
    {
        self::send($application, new AdmissionNotice(
            subjectLine: 'MMSC onsite verification complete — proceed to payment',
            heading: 'Documents verified — proceed to the cashier',
            greeting: self::greeting($application),
            paragraphs: [
                'Your original documents have been verified at the Office of the Registrar. You may now proceed to the Accounting / Cashier window to settle the enrollment requirements.',
                'Your slot is held while payment is being processed. Enrollment is finalised once the cashier confirms it.',
            ],
            details: array_filter([
                'Applying for' => self::programLine($application),
                'Status' => 'Awaiting Payment',
            ]),
            referenceCode: $application->reference_code,
            tone: 'success',
        ));
    }

    public static function toFollowApproved(AdmissionApplication $application, AdmissionDocument $document): void
    {
        $needsAffidavit = (bool) $document->requires_affidavit;

        self::send($application, new AdmissionNotice(
            subjectLine: 'MMSC: your "To Follow" request has been approved',
            heading: '"To Follow" approved',
            greeting: self::greeting($application),
            paragraphs: array_values(array_filter([
                'The Office of the Registrar has approved your request to submit '
                    .e(self::documentName($application, $document->doc_key)).' at a later date.',
                $needsAffidavit
                    ? 'Because this document is required for your records, MMSC also asks for a signed <strong>Affidavit of Undertaking</strong> before your temporary enrollment can be finalised. Upload the signed affidavit through your online application.'
                    : null,
            ])),
            details: array_filter([
                'Document' => self::documentName($application, $document->doc_key),
                'Submission deadline' => $document->to_follow_deadline?->format('F j, Y'),
                'Affidavit of Undertaking' => $needsAffidavit ? 'Required' : 'Not required',
                'Registrar remarks' => $document->remarks,
            ]),
            callout: 'This deadline is MMSC\'s official one and replaces the date you estimated when you filed the request. Records may be withheld if the document is not submitted by then.',
            action: $needsAffidavit ? ['label' => 'Upload my affidavit', 'url' => route('apply.now')] : null,
            referenceCode: $application->reference_code,
            tone: 'warning',
        ));
    }

    public static function toFollowDeclined(AdmissionApplication $application, AdmissionDocument $document): void
    {
        self::send($application, new AdmissionNotice(
            subjectLine: 'MMSC: your "To Follow" request was not approved',
            heading: '"To Follow" request declined',
            greeting: self::greeting($application),
            paragraphs: [
                'The Office of the Registrar was unable to approve your request to defer '
                    .e(self::documentName($application, $document->doc_key)).'.',
                'Please upload the document through your online application so your review can continue.',
            ],
            details: array_filter([
                'Document' => self::documentName($application, $document->doc_key),
                'Reason' => $document->to_follow_decline_reason,
            ]),
            action: ['label' => 'Open my application', 'url' => route('apply.now')],
            referenceCode: $application->reference_code,
            tone: 'warning',
        ));
    }

    public static function affidavitReplacementRequested(AdmissionApplication $application, AdmissionDocument $document): void
    {
        self::send($application, new AdmissionNotice(
            subjectLine: 'MMSC: your Affidavit of Undertaking needs to be replaced',
            heading: 'Affidavit replacement requested',
            greeting: self::greeting($application),
            paragraphs: [
                'The signed Affidavit of Undertaking you submitted for '
                    .e(self::documentName($application, $document->doc_key)).' could not be accepted.',
                'Please upload a corrected, signed copy through your online application.',
            ],
            details: array_filter([
                'Document' => self::documentName($application, $document->doc_key),
                'Reason' => $document->affidavit_remarks,
                'Submission deadline' => $document->to_follow_deadline?->format('F j, Y'),
            ]),
            action: ['label' => 'Upload a replacement', 'url' => route('apply.now')],
            referenceCode: $application->reference_code,
            tone: 'warning',
        ));
    }

    public static function paymentReceived(AdmissionApplication $application, AdmissionPayment $payment): void
    {
        $assessment = $application->assessment;

        self::send($application, new AdmissionNotice(
            subjectLine: 'MMSC payment received — O.R. '.$payment->or_number,
            heading: 'Payment received',
            greeting: self::greeting($application),
            paragraphs: [
                'This confirms that the Cashier\'s Office has received your payment. Keep this email with your official receipt.',
            ],
            details: array_filter([
                'Official Receipt No.' => $payment->or_number,
                'Amount received' => AdmissionPaymentPresenter::peso($payment->amount),
                'Payment method' => $payment->method,
                'Date' => $payment->paid_at?->format('F j, Y'),
                'Payment plan' => $assessment?->planLabel(),
                'Remaining balance for the year' => $assessment
                    ? AdmissionPaymentPresenter::peso($assessment->outstanding())
                    : null,
            ]),
            referenceCode: $application->reference_code,
            tone: 'success',
        ));
    }

    public static function paymentCleared(AdmissionApplication $application): void
    {
        $assessment = $application->assessment;

        // Only worth spelling out the instalment plan when something is left
        // to pay — an annual settlement has no schedule to describe.
        $schedule = $assessment?->installmentSummary()
            ? $assessment->installmentSummary().' ('.$assessment->planLabel().')'
            : null;

        self::send($application, new AdmissionNotice(
            subjectLine: 'MMSC: your enrollment payment is cleared',
            heading: 'Payment cleared',
            greeting: self::greeting($application),
            paragraphs: [
                'Your enrollment payment has been cleared by the Cashier\'s Office. Your application has been returned to the Office of the Registrar for final processing and class sectioning.',
                'We will email you once your enrollment is confirmed.',
            ],
            details: array_filter([
                'Total received' => $assessment
                    ? AdmissionPaymentPresenter::peso($assessment->totalPaid())
                    : null,
                'Balance for the year' => $assessment
                    ? AdmissionPaymentPresenter::peso($assessment->outstanding())
                    : null,
                'Remaining instalments' => $schedule,
            ]),
            referenceCode: $application->reference_code,
            tone: 'success',
        ));
    }

    public static function temporarilyEnrolled(AdmissionApplication $application): void
    {
        $outstanding = $application->outstandingToFollow()
            ->mapWithKeys(fn (AdmissionDocument $doc) => [
                self::documentName($application, $doc->doc_key) => 'Due '.($doc->to_follow_deadline?->format('F j, Y') ?? 'on the agreed date'),
            ])->all();

        self::send($application, new AdmissionNotice(
            subjectLine: 'MMSC: you are temporarily enrolled',
            heading: 'Temporarily enrolled',
            greeting: self::greeting($application),
            paragraphs: [
                'Your enrollment has been recorded as <strong>Temporarily Enrolled</strong>. You may attend classes and appear on the class roster while the outstanding document below is still with your previous school.',
                'Enrollment becomes official once the document is submitted and verified by the Registrar.',
            ],
            details: $outstanding,
            callout: 'MMSC will keep reminding you until the outstanding document is submitted. Records such as the SF10 cannot be released while it is pending.',
            referenceCode: $application->reference_code,
            tone: 'warning',
        ));
    }

    /**
     * @param  array<int, array{portal: string, email: string, password: string}>  $credentials
     */
    public static function officiallyEnrolled(AdmissionApplication $application, array $credentials): void
    {
        $details = ['Learner' => $application->full_name, 'Program' => self::programLine($application)];

        foreach ($credentials as $account) {
            $details[ucfirst($account['portal']).' Portal username'] = $account['email'];
            $details[ucfirst($account['portal']).' Portal temporary password'] = $account['password'];
        }

        self::send($application, new AdmissionNotice(
            subjectLine: 'Welcome to MMSC — you are officially enrolled',
            heading: 'Officially enrolled',
            greeting: self::greeting($application),
            paragraphs: array_values(array_filter([
                'All admission requirements have been satisfied. '.e($application->full_name).' is now <strong>officially enrolled</strong> at My Messiah School of Cavite.',
                $credentials !== []
                    ? 'Your myMMSC Portal account has been created for you — there is no separate sign-up. Use the credentials below to sign in, and change the temporary password after your first login.'
                    // Accounts still exist; they just aren't switched on yet.
                    // Promising a login that cannot be used would be worse than
                    // saying nothing, so say exactly what is true.
                    : 'Your myMMSC Portal account has been reserved. We will email your sign-in details as soon as portal access opens — there is nothing you need to do, and no separate sign-up.',
            ])),
            details: $details,
            callout: $credentials !== []
                ? 'Keep these credentials private. If you did not expect this email, contact the Office of the Registrar.'
                : null,
            action: $credentials !== [] ? ['label' => 'Sign in to myMMSC', 'url' => route('portal.login')] : null,
            referenceCode: $application->reference_code,
            tone: 'success',
        ));
    }

    public static function rejected(AdmissionApplication $application): void
    {
        self::send($application, new AdmissionNotice(
            subjectLine: 'MMSC admission decision on your application',
            heading: 'Application not accepted',
            greeting: self::greeting($application),
            paragraphs: [
                'After review, the Office of the Registrar is unable to accept this application for '
                    .e(self::programLine($application)).'.',
                'You may contact the Office of the Registrar if you would like to discuss the decision or reapply in a future intake.',
            ],
            details: array_filter(['Reason' => $application->rejection_reason]),
            referenceCode: $application->reference_code,
            tone: 'danger',
        ));
    }

    public static function expiryReminder(AdmissionApplication $application, int $daysLeft): void
    {
        self::send($application, new AdmissionNotice(
            subjectLine: 'Reminder: your MMSC application is still pending',
            heading: 'Your application is still open',
            greeting: self::greeting($application),
            paragraphs: [
                'This is a reminder that your admission application has not yet been completed.',
                $daysLeft > 0
                    ? 'Your reserved slot is held for <strong>'.$daysLeft.' more '.($daysLeft === 1 ? 'day' : 'days').'</strong>. After that the application is forfeited and the slot is released.'
                    : 'Your application reaches the end of its validity period today.',
            ],
            details: array_filter([
                'Current status' => $application->reviewStatusLabel(),
                'Valid until' => $application->expires_at?->format('F j, Y'),
                'Applying for' => self::programLine($application),
            ]),
            action: ['label' => 'Open my application', 'url' => route('apply.now')],
            referenceCode: $application->reference_code,
            tone: 'warning',
        ));
    }

    public static function expired(AdmissionApplication $application): void
    {
        self::send($application, new AdmissionNotice(
            subjectLine: 'Your MMSC application has expired',
            heading: 'Application expired / forfeited',
            greeting: self::greeting($application),
            paragraphs: [
                'Your admission application has reached the end of its validity period without being completed, so the reserved slot has been released.',
                'If you still wish to enroll, please contact the Office of the Registrar — an expired application can be reactivated while slots remain.',
            ],
            details: array_filter([
                'Applying for' => self::programLine($application),
                'Expired on' => $application->expires_at?->format('F j, Y'),
            ]),
            referenceCode: $application->reference_code,
            tone: 'danger',
        ));
    }

    /* ------------------------------------------------------------------ */

    private static function send(AdmissionApplication $application, AdmissionNotice $notice): void
    {
        $recipient = $application->guardian_email ?: $application->google_email;

        if (blank($recipient)) {
            return;
        }

        try {
            Mail::to($recipient)->send($notice);
        } catch (Throwable $e) {
            Log::warning('Admission email could not be delivered', [
                'application_id' => $application->id,
                'recipient' => $recipient,
                'subject' => $notice->subjectLine,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private static function greeting(AdmissionApplication $application): string
    {
        $name = $application->guardian_name ?: $application->google_name;

        return $name ? "Dear {$name}," : 'Dear Parent / Guardian,';
    }

    /**
     * The checklist name for a document key — the SF9's label varies by the
     * grade being entered, so it can only be resolved through the application.
     */
    private static function documentName(AdmissionApplication $application, string $key): string
    {
        return collect($application->documentChecklist())->firstWhere('key', $key)['name']
            ?? AdmissionApplication::DOCUMENT_DEFS[$key]['name']
            ?? $key;
    }

    private static function programLine(AdmissionApplication $application): string
    {
        $grade = AdmissionApplication::GRADE_LEVELS[$application->grade_level] ?? 'Not specified';
        $type = AdmissionApplication::APPLICANT_TYPES[$application->applicant_type] ?? null;

        return $type ? "{$grade} ({$type})" : $grade;
    }
}
