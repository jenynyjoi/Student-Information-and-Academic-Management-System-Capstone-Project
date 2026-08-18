<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\Student;
use App\Support\AdviserPortalPresenter;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * What the Class Adviser saw at orientation — and nothing more.
 *
 * A transferee arrives with their prior Form 138 / SF9 in hand and the adviser
 * is the person standing there. Recording that is genuinely useful: it is the
 * prompt that tells the Registrar there is a hard copy to collect and verify.
 *
 * But it is a *sighting*, not a verification, and the two are kept apart
 * deliberately. This controller never touches `status`, never sets
 * `verified_at`, and cannot move a learner from Temporarily to Officially
 * Enrolled. Had it written `verified_original` — the tempting one-line
 * shortcut — a classroom observation would satisfy
 * {@see Student::canBeMadeOfficial()} and a learner could reach Officially
 * Enrolled without the office responsible for their permanent record ever
 * handling the document.
 *
 * SF10 is absent from this controller entirely, by design. It moves
 * school-to-school under DepEd Order No. 54 s. 2016, is never collected from a
 * learner, and is the Registrar's workflow start to finish. The adviser sees
 * its status on screen and has no action against it anywhere.
 */
class AdviserVerificationController extends Controller
{
    public function recordSighting(Request $request, Student $student): JsonResponse
    {
        $student = AdviserPortalController::ownedStudent($request, $student);

        $data = $request->validate([
            'kind' => ['required', 'string', 'in:'.implode(',', array_keys(AdmissionDocument::PRESENTED_LABELS))],
            'note' => ['nullable', 'string', 'max:500'],

            // The three physical checks the adviser confirms before recording
            // an original. Required together — a partial confirmation is not a
            // sighting, it is a guess.
            'is_original' => ['required_if:kind,original', 'boolean'],
            'is_signed' => ['required_if:kind,original', 'boolean'],
            'is_eligible' => ['required_if:kind,original', 'boolean'],
        ]);

        $document = self::document($student);

        if ($document->isVerified()) {
            throw ValidationException::withMessages([
                'sighting' => 'The Registrar has already verified this document — there is nothing left to record.',
            ]);
        }

        if ($data['kind'] === AdmissionDocument::PRESENTED_ORIGINAL) {
            $confirmed = ($data['is_original'] ?? false)
                && ($data['is_signed'] ?? false)
                && ($data['is_eligible'] ?? false);

            if (! $confirmed) {
                throw ValidationException::withMessages([
                    'sighting' => 'Confirm all three checks on the physical document before recording it as an original.',
                ]);
            }
        }

        $document->forceFill([
            'adviser_presented_at' => now(),
            'adviser_presented_by' => $request->user()->id,
            'adviser_presented_kind' => $data['kind'],
            'adviser_presented_note' => $data['note'] ?? null,
        ])->save();

        AuditLog::record(
            'Adviser recorded report card '.strtolower(AdmissionDocument::PRESENTED_LABELS[$data['kind']])
                .' at orientation — for Registrar verification',
            $student->student_no.' — '.$student->fullName(),
            'adviser',
        );

        // The Registrar's Enrollment Status screen is where this lands as a
        // prompt, so tell it something arrived.
        RealtimeSync::registrar([RealtimeSync::ENROLLMENT_STATUS]);

        return $this->fresh(
            $request,
            $student->fullName().' — sighting recorded. The Registrar verifies and updates the enrollment status.'
        );
    }

    public function undoSighting(Request $request, Student $student): JsonResponse
    {
        $student = AdviserPortalController::ownedStudent($request, $student);

        $document = self::document($student);

        if ($document->adviser_presented_at === null) {
            throw ValidationException::withMessages([
                'sighting' => 'There is no sighting recorded for this learner.',
            ]);
        }

        if ($document->isVerified()) {
            throw ValidationException::withMessages([
                'sighting' => 'The Registrar has verified this document — the sighting behind it can no longer be withdrawn.',
            ]);
        }

        $document->forceFill([
            'adviser_presented_at' => null,
            'adviser_presented_by' => null,
            'adviser_presented_kind' => null,
            'adviser_presented_note' => null,
        ])->save();

        AuditLog::record(
            'Adviser withdrew a recorded report card sighting',
            $student->student_no.' — '.$student->fullName(),
            'adviser',
            'warning',
        );

        RealtimeSync::registrar([RealtimeSync::ENROLLMENT_STATUS]);

        return $this->fresh($request, 'Sighting withdrawn.');
    }

    /* ------------------------------------------------------------------ */

    private static function document(Student $student): AdmissionDocument
    {
        $document = $student->application?->documents->firstWhere('doc_key', 'sf9');

        if ($document === null) {
            throw ValidationException::withMessages([
                'sighting' => 'This learner has no report card requirement on file to record against.',
            ]);
        }

        return $document;
    }

    private function fresh(Request $request, ?string $message): JsonResponse
    {
        RealtimeSync::adviser($request->user(), [RealtimeSync::ADVISER_ROSTER]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'portal' => AdviserPortalPresenter::payload($request->user(), AdviserPortalController::academicYear()),
        ]);
    }
}
