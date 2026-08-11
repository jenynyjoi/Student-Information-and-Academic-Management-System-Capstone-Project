<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Support\AdmissionEnroller;
use App\Support\AdmissionNotifier;
use App\Support\AdmissionReviewPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Every Registrar action on an admission application.
 *
 * The workflow's central rule is enforced here, not in the view: each
 * transition re-checks the stage it is leaving. A Registrar cannot enroll an
 * applicant who was never verified onsite, approve one whose documents are
 * still unverified, or clear a "To Follow" whose affidavit is unsigned — even
 * by replaying a request the UI would never have offered.
 */
class AdmissionReviewController extends Controller
{
    /* ------------------------------------------------------------------
     | Document-level actions
     |----------------------------------------------------------------- */

    /** Accept the uploaded scan, or the hard copy presented at the counter. */
    public function verifyDocument(Request $request, AdmissionApplication $application): JsonResponse
    {
        $doc = $this->document($application, $request);

        $validated = $request->validate([
            'kind' => ['required', Rule::in(['digital', 'original'])],
        ]);

        if ($doc->status === AdmissionDocument::TO_FOLLOW_PENDING) {
            throw ValidationException::withMessages([
                'document' => 'Decide the "To Follow" request first — it cannot be verified while pending.',
            ]);
        }

        if ($validated['kind'] === 'digital' && blank($doc->path)) {
            throw ValidationException::withMessages([
                'document' => 'There is no uploaded scan to verify. Use "Verify Original" if the hard copy was presented.',
            ]);
        }

        $doc->forceFill([
            'status' => $validated['kind'] === 'original'
                ? AdmissionDocument::VERIFIED_ORIGINAL
                : AdmissionDocument::VERIFIED_DIGITAL,
            'to_follow' => false,
            'flag_reason' => null,
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ])->save();

        $this->clearResubmissionHold($application);

        $this->log($application, $validated['kind'] === 'original'
            ? 'Verified original copy of '.$doc->doc_key
            : 'Verified digital copy of '.$doc->doc_key);

        return $this->fresh($application);
    }

    /**
     * "For Resubmission" is a hold, not a destination: it means the Registrar
     * is waiting on the applicant. Once nothing is flagged any more — because
     * the applicant replaced it, or because the Registrar accepted the original
     * after all — the hold has to lift, or the application sits in a state that
     * tells the family to upload a replacement with nothing left to replace.
     */
    private function clearResubmissionHold(AdmissionApplication $application): void
    {
        $application->load('documents');

        if ($application->review_status !== AdmissionApplication::REVIEW_FOR_RESUBMISSION) {
            return;
        }

        if ($application->flaggedDocuments()->isNotEmpty()) {
            return;
        }

        $application->forceFill(['review_status' => AdmissionApplication::REVIEW_PENDING])->save();
    }

    /**
     * Verify every document still awaiting a decision in one action.
     *
     * Deferrals are deliberately skipped: a "To Follow" is a request the
     * Registrar must answer on its own terms, and sweeping it up here would
     * approve a deferral nobody looked at.
     */
    public function verifyAll(Request $request, AdmissionApplication $application): JsonResponse
    {
        $verified = 0;

        foreach ($application->documents as $doc) {
            if ($doc->isDeferred() || $doc->isVerified() || blank($doc->path)) {
                continue;
            }

            $doc->forceFill([
                'status' => AdmissionDocument::VERIFIED_DIGITAL,
                'flag_reason' => null,
                'verified_at' => now(),
                'verified_by' => $request->user()->id,
            ])->save();

            $verified++;
        }

        $this->clearResubmissionHold($application);

        $this->log($application, "Verified all digital documents ({$verified})");

        return $this->fresh($application, $verified.' document(s) verified');
    }

    /** Send a document back to the applicant for a readable replacement. */
    public function flagDocument(Request $request, AdmissionApplication $application): JsonResponse
    {
        $doc = $this->document($application, $request);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Pick a reason so the applicant knows what to fix.',
        ]);

        $doc->forceFill([
            'status' => AdmissionDocument::FOR_RESUBMISSION,
            'flag_reason' => $validated['reason'],
            'remarks' => $validated['message'] ?? null,
            'verified_at' => null,
            'verified_by' => null,
        ])->save();

        $application->forceFill([
            'review_status' => AdmissionApplication::REVIEW_FOR_RESUBMISSION,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        AdmissionNotifier::documentsFlagged(
            $application->fresh('documents'),
            collect([$doc]),
            $validated['message'] ?? null
        );

        $this->log($application, "Flagged {$doc->doc_key} for resubmission — {$validated['reason']}", 'warning');

        return $this->fresh($application, 'Applicant notified — document marked For Resubmission');
    }

    /* ------------------------------------------------------------------
     | "To Follow" decisions
     |----------------------------------------------------------------- */

    public function approveToFollow(Request $request, AdmissionApplication $application): JsonResponse
    {
        $doc = $this->document($application, $request);

        if ($doc->status !== AdmissionDocument::TO_FOLLOW_PENDING) {
            throw ValidationException::withMessages([
                'document' => 'There is no pending "To Follow" request on this document.',
            ]);
        }

        $validated = $request->validate([
            'deadline' => ['required', 'date', 'after:today'],
            'requires_affidavit' => ['nullable', 'boolean'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'deadline.required' => 'Set the official submission deadline.',
            'deadline.after' => 'The deadline must be a future date.',
        ]);

        $requiresAffidavit = (bool) ($validated['requires_affidavit'] ?? false);

        $doc->forceFill([
            'status' => AdmissionDocument::TO_FOLLOW_APPROVED,
            'to_follow' => true,
            // MMSC's official deadline, deliberately distinct from the date the
            // applicant estimated when filing the request.
            'to_follow_deadline' => $validated['deadline'],
            'to_follow_decline_reason' => null,
            'requires_affidavit' => $requiresAffidavit,
            'affidavit_status' => $requiresAffidavit ? AdmissionDocument::AFFIDAVIT_PENDING : null,
            'remarks' => $validated['remarks'] ?? null,
        ])->save();

        AdmissionNotifier::toFollowApproved($application->fresh('documents'), $doc);

        $this->log($application, "Approved To Follow for {$doc->doc_key} (due {$validated['deadline']})");

        return $this->fresh($application, 'To Follow approved — applicant notified');
    }

    public function declineToFollow(Request $request, AdmissionApplication $application): JsonResponse
    {
        $doc = $this->document($application, $request);

        if ($doc->status !== AdmissionDocument::TO_FOLLOW_PENDING) {
            throw ValidationException::withMessages([
                'document' => 'There is no pending "To Follow" request on this document.',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Give a reason — it is sent to the applicant.',
        ]);

        $doc->forceFill([
            'status' => AdmissionDocument::TO_FOLLOW_DECLINED,
            'to_follow' => false,
            'to_follow_decline_reason' => $validated['reason'],
            'requires_affidavit' => false,
            'affidavit_status' => null,
        ])->save();

        AdmissionNotifier::toFollowDeclined($application->fresh('documents'), $doc);

        $this->log($application, "Declined To Follow for {$doc->doc_key}", 'warning');

        return $this->fresh($application, 'To Follow declined — applicant notified');
    }

    /* ------------------------------------------------------------------
     | Affidavit of Undertaking
     |----------------------------------------------------------------- */

    public function verifyAffidavit(Request $request, AdmissionApplication $application): JsonResponse
    {
        $doc = $this->document($application, $request);

        if ($doc->affidavit_status !== AdmissionDocument::AFFIDAVIT_SUBMITTED) {
            throw ValidationException::withMessages([
                'document' => 'No submitted affidavit is waiting for review on this document.',
            ]);
        }

        $doc->forceFill([
            'affidavit_status' => AdmissionDocument::AFFIDAVIT_VERIFIED,
            'affidavit_remarks' => null,
        ])->save();

        $this->log($application, "Verified Affidavit of Undertaking for {$doc->doc_key}");

        return $this->fresh($application, 'Affidavit verified and filed');
    }

    public function requestAffidavitReplacement(Request $request, AdmissionApplication $application): JsonResponse
    {
        $doc = $this->document($application, $request);

        if (! $doc->requires_affidavit) {
            throw ValidationException::withMessages([
                'document' => 'No Affidavit of Undertaking was required for this document.',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Give a reason — it is sent to the applicant.',
        ]);

        $doc->forceFill([
            'affidavit_status' => AdmissionDocument::AFFIDAVIT_FOR_RESUBMISSION,
            'affidavit_remarks' => $validated['reason'],
        ])->save();

        AdmissionNotifier::affidavitReplacementRequested($application->fresh('documents'), $doc);

        $this->log($application, "Requested affidavit replacement for {$doc->doc_key}", 'warning');

        return $this->fresh($application, 'Replacement requested — applicant notified');
    }

    /* ------------------------------------------------------------------
     | Application-level transitions
     |----------------------------------------------------------------- */

    public function approveOnsite(Request $request, AdmissionApplication $application): JsonResponse
    {
        // Nothing flagged any more? Then the resubmission hold is stale and
        // must not be what stops this application moving forward.
        $this->clearResubmissionHold($application);

        $this->assertStatus($application, [AdmissionApplication::REVIEW_PENDING]);

        if ($application->hasPendingToFollow()) {
            throw ValidationException::withMessages([
                'application' => 'Decide the pending "To Follow" request before approving this application.',
            ]);
        }

        if (! $application->digitalScreeningComplete()) {
            throw ValidationException::withMessages([
                'application' => 'Every required document must be verified before scheduling onsite verification.',
            ]);
        }

        $validated = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'scheduled_at.required' => 'Set the onsite verification schedule.',
            'scheduled_at.after' => 'The schedule must be in the future.',
        ]);

        $application->forceFill([
            'review_status' => AdmissionApplication::REVIEW_AWAITING_ONSITE,
            'resubmission' => false,
            'onsite_scheduled_at' => $validated['scheduled_at'],
            'registrar_remarks' => $validated['remarks'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        AdmissionNotifier::onsiteScheduled($application->fresh('documents'));

        $this->log($application, 'Approved digital screening — onsite verification scheduled');

        return $this->fresh($application, 'Approved — schedule emailed to the applicant');
    }

    public function confirmOnsite(Request $request, AdmissionApplication $application): JsonResponse
    {
        $this->assertStatus($application, [AdmissionApplication::REVIEW_AWAITING_ONSITE]);

        $application->forceFill([
            'review_status' => AdmissionApplication::REVIEW_AWAITING_PAYMENT,
            'onsite_verified_at' => now(),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        AdmissionNotifier::onsiteVerified($application->fresh('documents'));

        $this->log($application, 'Confirmed onsite verification — released to Accounting');

        return $this->fresh($application, 'Onsite verification confirmed — applicant may now pay');
    }

    /**
     * The final step. Whether it lands on Temporarily or Officially Enrolled is
     * decided by what MMSC is still owed, never by which button was pressed —
     * an outstanding approved deferral always means temporary.
     */
    public function confirmEnrollment(Request $request, AdmissionApplication $application): JsonResponse
    {
        // Awaiting Payment is Accounting's stage, not the Registrar's. Only the
        // Cashier can set `payment_cleared`, so enrollment can no longer be
        // confirmed for a family that has not actually paid.
        $this->assertStatus($application, [
            AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED,
        ]);

        if (! $application->digitalScreeningComplete()) {
            throw ValidationException::withMessages([
                'application' => 'Some required documents are still unresolved — enrollment cannot be confirmed.',
            ]);
        }

        if ($application->enrollsTemporarily()) {
            // Already temporary and still owed the same document: pressing the
            // button again changes nothing, so don't re-send the family the
            // identical "you are temporarily enrolled" notice or re-log it.
            if ($application->review_status === AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED) {
                throw ValidationException::withMessages([
                    'application' => 'Already temporarily enrolled. The outstanding document must be submitted and verified before enrollment can be made official.',
                ]);
            }

            $application->forceFill([
                'review_status' => AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            AdmissionNotifier::temporarilyEnrolled($application->fresh('documents'));

            $this->log($application, 'Enrolled temporarily — outstanding document still tracked', 'warning');

            return $this->fresh($application, 'Temporarily enrolled — outstanding document still tracked');
        }

        $credentials = AdmissionEnroller::issuePortalAccounts($application);

        $application->forceFill([
            'review_status' => AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED,
            'enrolled_at' => now(),
            'expires_at' => null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        AdmissionNotifier::officiallyEnrolled($application->fresh('documents'), $credentials);

        $this->log($application, 'Officially enrolled — portal access issued');

        return $this->fresh($application, 'Officially enrolled — credentials emailed to the applicant');
    }

    public function reject(Request $request, AdmissionApplication $application): JsonResponse
    {
        if ($application->review_status === AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED) {
            throw ValidationException::withMessages([
                'application' => 'An officially enrolled learner cannot be rejected — use withdrawal instead.',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'A rejection reason is required — it is emailed and logged.',
        ]);

        $application->forceFill([
            'review_status' => AdmissionApplication::REVIEW_REJECTED,
            'rejection_reason' => $validated['reason'],
            'rejected_at' => now(),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        AdmissionNotifier::rejected($application->fresh('documents'));

        $this->log($application, 'Rejected application — '.$validated['reason'], 'critical');

        return $this->fresh($application, 'Application rejected — applicant notified');
    }

    /** Put an expired application back in play and restart its validity clock. */
    public function reactivate(Request $request, AdmissionApplication $application): JsonResponse
    {
        $this->assertStatus($application, [AdmissionApplication::REVIEW_EXPIRED]);

        $application->forceFill([
            'review_status' => AdmissionApplication::REVIEW_PENDING,
            'expires_at' => AdmissionApplication::validityDeadline(now()),
            'last_reminder_day' => null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        $this->log($application, 'Reactivated an expired application');

        return $this->fresh($application, 'Application reactivated — slot reserved again');
    }

    /* ------------------------------------------------------------------
     | Files
     |----------------------------------------------------------------- */

    /**
     * Stream an uploaded document inline so the Registrar can read it in the
     * preview panel. Served through the app, never from public storage —
     * these are PSA birth certificates.
     */
    public function previewDocument(Request $request, AdmissionApplication $application, string $docKey): BinaryFileResponse
    {
        $doc = $application->documents->firstWhere('doc_key', $docKey);
        $affidavit = $request->boolean('affidavit');

        $path = $affidavit ? $doc?->affidavit_path : $doc?->path;
        $name = $affidavit ? $doc?->affidavit_original_name : $doc?->original_name;

        abort_if($doc === null || blank($path), 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        // Inline, so the scan renders in the review panel's <iframe> rather
        // than downloading — the Registrar reads it side by side with the form.
        return response()->file($disk->path($path), [
            'Content-Disposition' => 'inline; filename="'.addslashes((string) $name).'"',
        ]);
    }

    /* ------------------------------------------------------------------ */

    private function document(AdmissionApplication $application, Request $request): AdmissionDocument
    {
        $request->validate(['doc_key' => ['required', 'string']]);

        $doc = $application->documents->firstWhere('doc_key', $request->input('doc_key'));

        if (! $doc) {
            throw ValidationException::withMessages([
                'doc_key' => 'That document has not been submitted for this application.',
            ]);
        }

        return $doc;
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function assertStatus(AdmissionApplication $application, array $allowed): void
    {
        if (in_array($application->review_status, $allowed, true)) {
            return;
        }

        throw ValidationException::withMessages([
            'application' => 'This action does not apply at the "'.$application->reviewStatusLabel().'" stage.',
        ]);
    }

    private function log(AdmissionApplication $application, string $action, string $severity = 'info'): void
    {
        AuditLog::record(
            $action,
            $application->reference_code.' — '.($application->full_name ?: $application->google_email),
            'admission',
            $severity
        );
    }

    private function fresh(AdmissionApplication $application, ?string $message = null): JsonResponse
    {
        $fresh = $application->fresh('documents');

        return response()->json([
            'ok' => true,
            'message' => $message,
            'application' => AdmissionReviewPresenter::application($fresh),
        ]);
    }
}
