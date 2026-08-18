<?php

namespace App\Http\Controllers\Guidance;

use App\Http\Controllers\Controller;
use App\Models\GuidanceSession;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Support\GuidanceClearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The Guidance Office's sign-off — one of the seven MMSC clearances.
 *
 * Three things this controller holds to:
 *
 * SIGNING OFF IS AN ACT, NOT A DEFAULT. The original mockup treated "no
 * blockers" as already cleared, so most of the roster read Cleared with nobody
 * having looked. Here the absence of a decision is Pending Review, and every
 * clearance is a person's recorded act — the same rule
 * {@see StudentClearance} states for every office.
 *
 * THERE IS NO BULK CLEAR. Not hidden in the UI — absent. For an office holding
 * sensitive cases, a button that clears everyone eligible is the one that gets
 * pressed without reading anything.
 *
 * A REASON LEAVES THIS OFFICE, SO IT IS WRITTEN FOR THAT. Holds and overrides
 * demand administrative wording. The counseling record behind a decision stays
 * in {@see GuidanceSession::$confidential_notes} and is never
 * copied into a clearance reason.
 */
class GuidanceClearanceController extends Controller
{
    public function clear(Request $request, Student $student): JsonResponse
    {
        $student->load(['guidanceCases', 'guidanceRequirements', 'clearances']);

        $state = GuidanceClearance::state($student);

        if ($state['state'] === GuidanceClearance::STATE_CLEARED) {
            throw ValidationException::withMessages([
                'clearance' => 'This learner is already cleared by Guidance.',
            ]);
        }

        $data = $request->validate([
            'override_reason' => ['nullable', 'string', 'max:180'],
        ]);

        $override = $data['override_reason'] ?? null;

        // Re-derived server-side, never taken from the request.
        if (! GuidanceClearance::canClear($student)) {
            $needsReason = (bool) config('mmsc.guidance.require_override_reason', true);

            if ($needsReason && blank($override)) {
                throw ValidationException::withMessages([
                    'override_reason' => 'This learner still has an outstanding Guidance requirement: '
                        .$state['reason'].'. Settle it, or select an override reason.',
                ]);
            }

            if (! $needsReason && blank($override)) {
                $override = 'Cleared over an outstanding requirement';
            }
        }

        GuidanceClearance::write(
            $student,
            StudentClearance::CLEARED,
            $override,
            $request->user(),
        );

        GuidancePortalController::log(
            $student,
            'Guidance clearance signed off'.($override ? ' (override: '.$override.')' : ''),
            $override ? 'warning' : 'info',
        );

        return GuidancePortalController::fresh(
            $request,
            $student->fullName().' — Guidance clearance signed off.',
            $student,
        );
    }

    /**
     * Place a deliberate hold, distinct from a requirement-driven one.
     *
     * The reason is mandatory and cross-department-visible: another office
     * reading "Guidance Hold" with nothing behind it can only send the family
     * away again.
     */
    public function hold(Request $request, Student $student): JsonResponse
    {
        $student->load(['guidanceCases', 'guidanceRequirements', 'clearances']);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:180'],
        ]);

        GuidanceClearance::write(
            $student,
            StudentClearance::UNCLEARED,
            $data['reason'],
            $request->user(),
            manualHold: true,
        );

        GuidancePortalController::log(
            $student,
            'Guidance hold placed — '.$data['reason'],
            'warning',
        );

        return GuidancePortalController::fresh(
            $request,
            $student->fullName().' — Guidance hold placed.',
            $student,
        );
    }

    /**
     * Withdraw a sign-off or lift a manual hold.
     *
     * Requires a reason and logs at warning level: a released certificate or an
     * advanced withdrawal may already have relied on the clearance, so taking
     * it back is a decision rather than a correction.
     */
    public function revert(Request $request, Student $student): JsonResponse
    {
        $student->load(['guidanceCases', 'guidanceRequirements', 'clearances']);

        $row = $student->clearanceFor(GuidanceClearance::DEPARTMENT);

        if ($row === null || $row->status === StudentClearance::PENDING) {
            throw ValidationException::withMessages([
                'clearance' => 'There is no Guidance decision to withdraw for this learner.',
            ]);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:180'],
        ]);

        $was = $row->statusLabel();

        GuidanceClearance::write(
            $student,
            StudentClearance::PENDING,
            $data['reason'],
            $request->user(),
        );

        // Any requirement still standing immediately re-asserts itself, so the
        // learner does not land in Pending Review with an unmet obligation.
        GuidanceClearance::sync($student, $request->user());

        GuidancePortalController::log(
            $student,
            'Guidance decision withdrawn ('.$was.') — '.$data['reason'],
            'warning',
        );

        return GuidancePortalController::fresh(
            $request,
            $student->fullName().' — Guidance decision withdrawn.',
            $student,
        );
    }
}
