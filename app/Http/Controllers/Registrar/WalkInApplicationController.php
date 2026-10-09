<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Admission\AdmissionApplicationController;
use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Support\AdmissionNotifier;
use App\Support\AdmissionReviewPresenter;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Walk-in intake: the Registrar fills in the application at the counter for a
 * family with no Google account tied to it. Same fields, same validation, same
 * document checklist as the online form — {@see AdmissionApplicationController}
 * is the single source of truth for all three, called here statically rather
 * than duplicated.
 *
 * Deliberately its own controller, keyed by `{application}` on every request,
 * rather than reusing the online flow's session-based identity: `apply-now`
 * resolves "the current applicant" from an ambient session key
 * (`admission_applicant`), which would let two walk-ins handled in two
 * browser tabs silently cross-write into each other's application the moment
 * the second tab's session write lands. Binding to the application id in the
 * URL avoids that entirely.
 *
 * A walk-in has no scanned documents — the family is at the counter with the
 * originals, so each required document is simply ticked "presented in
 * person" and lands as `verified_original` with no file, the same "hard copy
 * sighted" meaning that status carries everywhere else in the system. That is
 * also why a walk-in skips onsite verification on submit: being physically at
 * the counter already satisfies the one thing that stage exists to check.
 */
class WalkInApplicationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $application = AdmissionApplication::create([
            'google_id' => 'walkin-'.Str::uuid(),
            'google_email' => null,
            'is_walk_in' => true,
            'walked_in_by' => $request->user()->id,
            'walked_in_at' => now(),
            'status' => AdmissionApplication::STATUS_DRAFT,
            'current_step' => 0,
            'voucher_status' => 'no',
            'academic_year' => config('mmsc.academic_year'),
        ]);

        $application->setRelation('documents', collect());

        return response()->json([
            'ok' => true,
            // present() has no `id` key — it's the shared applicant-facing
            // contract, which has no reason to expose the internal row id.
            // The walk-in modal needs it to address every later request.
            'id' => $application->id,
            'application' => AdmissionApplicationController::present($application),
            'options' => AdmissionApplication::formOptions(),
        ]);
    }

    public function saveStep(Request $request, AdmissionApplication $application): JsonResponse
    {
        $this->assertWalkIn($application);
        $this->guardEditable($application);

        $step = (int) $request->input('step', 0);

        $data = match ($step) {
            0 => AdmissionApplicationController::validateProgramStep($request, $application),
            1 => AdmissionApplicationController::validatePersonalStep($request, $application),
            default => [],
        };

        $application->fill($data)->save();

        AdmissionApplicationController::validateStepsForAdvance($application, $step, (int) $request->input('target_step', $step));

        $application->forceFill([
            'current_step' => max((int) $application->current_step, min($step + 1, 3)),
        ])->save();

        return response()->json([
            'ok' => true,
            'application' => AdmissionApplicationController::present($application->fresh('documents')),
        ]);
    }

    /** Toggle a required document between "not yet presented" and "presented in person". */
    public function toggleDocument(Request $request, AdmissionApplication $application): JsonResponse
    {
        $this->assertWalkIn($application);
        $this->guardEditable($application);

        $allowedKeys = collect($application->documentChecklist())->pluck('key')->all();

        $request->validate([
            'doc_key' => ['required', Rule::in($allowedKeys)],
        ]);

        $docKey = $request->string('doc_key')->toString();
        $existing = $application->documents->firstWhere('doc_key', $docKey);

        if ($existing?->status === AdmissionDocument::VERIFIED_ORIGINAL) {
            $existing->delete();
        } else {
            $application->documents()->updateOrCreate(
                ['doc_key' => $docKey],
                [
                    'status' => AdmissionDocument::VERIFIED_ORIGINAL,
                    'to_follow' => false,
                    'verified_at' => now(),
                    'verified_by' => $request->user()->id,
                ]
            );
        }

        return response()->json([
            'ok' => true,
            'application' => AdmissionApplicationController::present($application->fresh('documents')),
        ]);
    }

    public function submit(Request $request, AdmissionApplication $application): JsonResponse
    {
        $this->assertWalkIn($application);
        $this->guardEditable($application);

        if (! $request->boolean('consent')) {
            throw ValidationException::withMessages([
                'consent' => 'The applicant/guardian must confirm these details before submitting.',
            ]);
        }

        AdmissionApplicationController::validateForSubmission($application);
        $application->assertWalkInContactEmail();

        DB::transaction(function () use ($application, $request) {
            $submittedAt = now();

            $application->forceFill([
                'reference_code' => $application->reference_code
                    ?: AdmissionApplication::generateReferenceCode($application->academic_year),
                'status' => AdmissionApplication::STATUS_SUBMITTED,
                'consent_at' => $submittedAt,
                'submitted_at' => $submittedAt,
                'current_step' => 3,
                'expires_at' => AdmissionApplication::validityDeadline($submittedAt),

                // Skips pending_review/approved_awaiting_onsite entirely — the
                // Registrar already sighted every original during intake.
                'review_status' => AdmissionApplication::REVIEW_AWAITING_PAYMENT,
                'resubmission' => false,
                'onsite_verified_at' => $submittedAt,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => $submittedAt,
            ])->save();
        });

        $fresh = $application->fresh('documents');

        AdmissionNotifier::onsiteVerified($fresh);

        AuditLog::record(
            'Walk-in application submitted — moved directly to Awaiting Payment',
            $fresh->reference_code.' — '.($fresh->full_name ?: 'Unnamed applicant'),
            'admission',
            'info'
        );

        // First moment this application exists in the shared review queue —
        // before submit() it was a private draft only this Registrar's own
        // tab could see.
        RealtimeSync::registrar([RealtimeSync::ADMISSION_QUEUE]);

        return response()->json([
            'ok' => true,
            'application' => AdmissionApplicationController::present($fresh),
            // The Registrar Portal's queue/detail panel is shaped by
            // AdmissionReviewPresenter, not the applicant-facing present()
            // above — this is what lets the new submission drop straight
            // into the queue without a full page reload.
            'review_row' => AdmissionReviewPresenter::application($fresh),
        ]);
    }

    public function destroy(AdmissionApplication $application): JsonResponse
    {
        $this->assertWalkIn($application);

        if ($application->isSubmitted()) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been submitted and can no longer be cancelled.',
            ]);
        }

        $application->delete();

        return response()->json(['ok' => true]);
    }

    private function assertWalkIn(AdmissionApplication $application): void
    {
        abort_unless($application->is_walk_in, 404);
    }

    private function guardEditable(AdmissionApplication $application): void
    {
        if ($application->isSubmitted()) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been submitted and can no longer be edited.',
            ]);
        }
    }
}
