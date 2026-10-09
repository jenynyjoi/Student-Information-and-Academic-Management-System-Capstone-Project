<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\Student;
use App\Support\AdmissionEnroller;
use App\Support\AdmissionNotifier;
use App\Support\AdmissionReviewPresenter;
use App\Support\OnsiteScheduler;
use App\Support\RealtimeSync;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    /**
     * The Registrar determined the applicant does not actually qualify for the
     * subsidy route they declared — e.g. they could not produce proof on
     * request. Revoking clears the declaration, which drops the `esc`/
     * `voucher` document off the checklist the same live way any other
     * no-longer-relevant requirement does, and is audited like a flag.
     */
    public function revokeVoucher(Request $request, AdmissionApplication $application): JsonResponse
    {
        if ($application->voucher_status !== 'yes') {
            throw ValidationException::withMessages([
                'application' => 'This applicant has no subsidy declaration to revoke.',
            ]);
        }

        // Once the pipeline has reached Accounting, a fee assessment may
        // already have been drawn up against this declaration — revoking it
        // out from under an assessment already quoted to the family is a
        // Cashier re-assessment matter, not this screen's.
        if (in_array($application->review_status, [
            AdmissionApplication::REVIEW_AWAITING_PAYMENT,
            AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED,
            AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED,
        ], true)) {
            throw ValidationException::withMessages([
                'application' => 'This application has already reached Accounting — the subsidy can no longer be revoked here.',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Give a reason — it is written to the audit log.',
        ]);

        $previousLabel = AdmissionReviewPresenter::voucherLabel($application);

        $application->forceFill([
            'voucher_status' => 'no',
            'voucher_type' => null,
        ])->save();

        $this->log($application, "Revoked subsidy declaration ({$previousLabel}) — {$validated['reason']}", 'warning');

        return $this->fresh($application, 'Subsidy declaration revoked — the ESC/voucher requirement no longer applies');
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
            'requires_affidavit' => ['nullable', 'boolean'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $requiresAffidavit = (bool) ($validated['requires_affidavit'] ?? false);
        $deadline = config('mmsc.admission.to_follow_deadline');

        $doc->forceFill([
            'status' => AdmissionDocument::TO_FOLLOW_APPROVED,
            'to_follow' => true,
            // MMSC's one fixed deadline for the school year — every deferred
            // document is held to the same date, not a per-applicant choice.
            // It still carries an author/timestamp, since the Enrollment
            // Status screen has to be able to say when it was set.
            'to_follow_deadline' => $deadline,
            'to_follow_deadline_set_by' => $request->user()->id,
            'to_follow_deadline_set_at' => now(),
            'last_reminder_day' => null,
            'to_follow_decline_reason' => null,
            'requires_affidavit' => $requiresAffidavit,
            'affidavit_status' => $requiresAffidavit ? AdmissionDocument::AFFIDAVIT_PENDING : null,
            'remarks' => $validated['remarks'] ?? null,
        ])->save();

        AdmissionNotifier::toFollowApproved($application->fresh('documents'), $doc);

        $this->log($application, "Approved To Follow for {$doc->doc_key} (due {$deadline})");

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

    /**
     * The day-by-day availability the "Approve & Schedule Onsite" modal
     * checks against as the Registrar picks a date — see OnsiteScheduler for
     * the actual rules (buffer, operating days, calendar, daily cap).
     */
    public function onsiteCapacity(Request $request, AdmissionApplication $application): JsonResponse
    {
        $validated = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        $date = CarbonImmutable::createFromFormat('Y-m-d', $validated['date'])->startOfDay();

        $operational = OnsiteScheduler::isOperationalDay($date);
        $bufferOk = ! $date->lt(OnsiteScheduler::bufferFloor());
        $capacity = OnsiteScheduler::capacityFor($date);
        $eligible = $bufferOk && $operational && $capacity['remaining'] > 0;

        return response()->json([
            'scheduled' => $capacity['scheduled'],
            'max' => $capacity['max'],
            'remaining' => $capacity['remaining'],
            'is_operational' => $operational,
            'is_eligible' => $eligible,
            'reason_if_blocked' => match (true) {
                ! $bufferOk => 'Before the required preparation lead time.',
                ! $operational => 'This is not an available configured appointment date.',
                $capacity['remaining'] <= 0 => 'Fully booked.',
                default => null,
            },
        ]);
    }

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
            'scheduled_at' => ['nullable', 'date_format:Y-m-d'],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ]);

        $startTime = (string) config('mmsc.admission.onsite_scheduling.operating_hours.start', '07:00');
        $instructions = ($validated['instructions'] ?? null) ?: config('mmsc.admission.onsite_scheduling.default_instructions');
        $selectedDate = isset($validated['scheduled_at'])
            ? CarbonImmutable::createFromFormat('Y-m-d', $validated['scheduled_at'])->startOfDay()
            : null;

        $date = DB::transaction(function () use ($application, $startTime, $instructions, $request, $selectedDate) {
            $lockedApplication = AdmissionApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            $this->assertStatus($lockedApplication, [AdmissionApplication::REVIEW_PENDING]);

            if ($lockedApplication->hasPendingToFollow() || ! $lockedApplication->digitalScreeningComplete()) {
                throw ValidationException::withMessages([
                    'application' => 'Digital screening is no longer complete. Refresh the application before scheduling.',
                ]);
            }

            if ($selectedDate !== null) {
                try {
                    OnsiteScheduler::validateSelection($selectedDate);
                    $date = $selectedDate;
                } catch (ValidationException) {
                    $date = OnsiteScheduler::lockEarliestAvailableDate();
                }
            } else {
                $date = OnsiteScheduler::lockEarliestAvailableDate();
            }

            [$hour, $minute] = array_pad(explode(':', $startTime), 2, '0');

            $lockedApplication->forceFill([
                'review_status' => AdmissionApplication::REVIEW_AWAITING_ONSITE,
                'resubmission' => false,
                'onsite_scheduled_at' => $date->setTime((int) $hour, (int) $minute),
                'registrar_remarks' => $instructions,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            return $date;
        });

        OnsiteScheduler::forgetOccupancy();
        AdmissionNotifier::onsiteScheduled($application->fresh('documents'));

        $this->log($application, 'Approved digital screening — automatically assigned onsite verification for '.$date->format('F j, Y'));

        return $this->fresh($application, 'Approved — '.$date->format('F j, Y').' automatically assigned and emailed to the applicant');
    }

    public function confirmOnsite(Request $request, AdmissionApplication $application): JsonResponse
    {
        $application->assertWalkInContactEmail();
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
        abort_if($application->source === 'balik_aral', 404);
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

            // A temporary enrollee is on the class roster and attending, so the
            // student record is created here too — the outstanding document
            // changes its status, not whether the learner exists.
            $credentials = AdmissionEnroller::enroll($application, Student::TEMPORARILY_ENROLLED);

            $application->forceFill([
                'review_status' => AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            AdmissionNotifier::temporarilyEnrolled($application->fresh('documents'), $credentials);

            $this->log($application, 'Enrolled temporarily — outstanding document still tracked', 'warning');

            return $this->fresh(
                $application,
                'Temporarily enrolled — added to the roster, outstanding document still tracked',
                [RealtimeSync::STUDENT_RECORDS, RealtimeSync::ENROLLMENT_STATUS, RealtimeSync::SECTIONING]
            );
        }

        $credentials = AdmissionEnroller::enroll($application, Student::OFFICIALLY_ENROLLED);

        $application->forceFill([
            'review_status' => AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED,
            'enrolled_at' => now(),
            'expires_at' => null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        AdmissionNotifier::officiallyEnrolled($application->fresh('documents'), $credentials);

        $this->log($application, 'Officially enrolled — student record created, portal access issued');

        return $this->fresh(
            $application,
            'Officially enrolled — the learner is now available to Sectioning',
            [RealtimeSync::STUDENT_RECORDS, RealtimeSync::ENROLLMENT_STATUS, RealtimeSync::SECTIONING]
        );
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
            $application->reference_code.' — '.($application->full_name ?: $application->contactEmail()),
            'admission',
            $severity
        );
    }

    /**
     * Every mutating action in this controller returns through here, which
     * makes it the one place a real-time sync trigger has to be added — see
     * App\Support\RealtimeSync. `$extraTopics` covers the handful of actions
     * (confirming enrollment) whose effect reaches beyond the review queue
     * itself, into Student Records or Enrollment Status.
     *
     * @param  array<int, string>  $extraTopics
     */
    private function fresh(AdmissionApplication $application, ?string $message = null, array $extraTopics = []): JsonResponse
    {
        $fresh = $application->fresh('documents');

        RealtimeSync::registrar([RealtimeSync::ADMISSION_QUEUE, ...$extraTopics]);

        // Recomputed on every single-row refresh, not just the initial portal
        // load — otherwise the very first mutating action after page load
        // (typically "Verify All", the step right before "Approve & Schedule
        // Onsite") would wipe the recommendation the modal depends on.
        return response()->json([
            'ok' => true,
            'message' => $message,
            'application' => AdmissionReviewPresenter::application($fresh, OnsiteScheduler::recommendation()),
        ]);
    }
}
