<?php

namespace App\Http\Controllers\Guidance;

use App\Http\Controllers\Controller;
use App\Models\GuidanceCase;
use App\Models\Student;
use App\Support\GuidanceClearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Guidance casework.
 *
 * Two things every action here is careful about:
 *
 * A CASE IS NOT A HOLD. `clearance_impact` defaults to `none` and only a
 * deliberate act changes that. Opening a case on a learner — for counseling,
 * for attendance, for anything — must never quietly cost them a certificate.
 *
 * `incident` AND `hold_reason` ARE PUBLIC FIELDS. They are the wording other
 * offices will read off a clearance line, so they are validated as short
 * administrative summaries. The counseling narrative belongs in a session's
 * confidential notes, which no other office can reach.
 */
class GuidanceCaseController extends Controller
{
    public function store(Request $request, Student $student): JsonResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:120'],

            // Short by design: this is the line another office sees, not the
            // place to write up what happened.
            'incident' => ['required', 'string', 'max:180'],
            'referred_by' => ['nullable', 'string', 'max:120'],
            'clearance_impact' => ['nullable', 'string', 'in:'.implode(',', array_keys(GuidanceCase::IMPACT_LABELS))],
            'hold_reason' => ['nullable', 'string', 'max:180'],
        ]);

        $impact = $data['clearance_impact'] ?? GuidanceCase::IMPACT_NONE;

        self::assertHoldHasReason($impact, $data['hold_reason'] ?? null);

        $case = GuidanceCase::create([
            'case_no' => GuidanceCase::generateCaseNo(),
            'student_id' => $student->id,
            'category' => $data['category'],
            'incident' => $data['incident'],
            'referred_by' => $data['referred_by'] ?? null,
            'counselor_id' => $request->user()->id,
            'status' => GuidanceCase::OPEN,
            'clearance_impact' => $impact,
            'hold_reason' => $data['hold_reason'] ?? null,
            'opened_at' => now(),
        ]);

        GuidancePortalController::log(
            $student,
            'Guidance case '.$case->case_no.' opened — '.$case->category
                .' ('.$case->impactLabel().')',
        );

        GuidanceClearance::sync($student, $request->user());

        return GuidancePortalController::fresh(
            $request,
            $case->case_no.' opened for '.$student->fullName().'.',
            $student,
        );
    }

    public function updateStatus(Request $request, GuidanceCase $case): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', array_keys(GuidanceCase::STATUS_LABELS))],
        ]);

        $was = $case->statusLabel();

        $case->forceFill([
            'status' => $data['status'],
            'resolved_at' => in_array($data['status'], [GuidanceCase::RESOLVED, GuidanceCase::CLOSED], true)
                ? now()
                : null,
            'resolved_by' => in_array($data['status'], [GuidanceCase::RESOLVED, GuidanceCase::CLOSED], true)
                ? $request->user()->id
                : null,
        ])->save();

        $student = $case->student;

        GuidancePortalController::log(
            $student,
            'Guidance case '.$case->case_no.': '.$was.' → '.$case->statusLabel(),
        );

        // Resolving the last blocking case lifts a requirement-driven hold by
        // itself — nothing else to remember to update.
        GuidanceClearance::sync($student, $request->user());

        return GuidancePortalController::fresh(
            $request,
            $case->case_no.' — '.strtolower($case->statusLabel()).'.',
            $student,
        );
    }

    /**
     * Change whether a case bears on clearance.
     *
     * Separated from status on purpose: "is this case finished?" and "does this
     * case stop the learner being cleared?" are different questions, and a
     * single control answering both is how routine records end up blocking
     * certificates.
     */
    public function updateImpact(Request $request, GuidanceCase $case): JsonResponse
    {
        $data = $request->validate([
            'clearance_impact' => ['required', 'string', 'in:'.implode(',', array_keys(GuidanceCase::IMPACT_LABELS))],
            'hold_reason' => ['nullable', 'string', 'max:180'],
        ]);

        self::assertHoldHasReason($data['clearance_impact'], $data['hold_reason'] ?? null);

        $was = $case->impactLabel();

        $case->forceFill([
            'clearance_impact' => $data['clearance_impact'],
            'hold_reason' => $data['clearance_impact'] === GuidanceCase::IMPACT_NONE
                ? null
                : ($data['hold_reason'] ?? $case->hold_reason),
        ])->save();

        $student = $case->student;

        GuidancePortalController::log(
            $student,
            'Guidance case '.$case->case_no.' clearance impact: '.$was.' → '.$case->impactLabel(),
            $data['clearance_impact'] === GuidanceCase::IMPACT_HOLD ? 'warning' : 'info',
        );

        GuidanceClearance::sync($student, $request->user());

        return GuidancePortalController::fresh(
            $request,
            $case->case_no.' — '.strtolower($case->impactLabel()).'.',
            $student,
        );
    }

    /**
     * A hold another office will see has to say something that office can act
     * on. "On hold" with nothing behind it sends a family to a counter that
     * cannot tell them what to do.
     */
    private static function assertHoldHasReason(string $impact, ?string $reason): void
    {
        if ($impact === GuidanceCase::IMPACT_HOLD && blank($reason)) {
            throw ValidationException::withMessages([
                'hold_reason' => 'A hold needs an administrative reason other offices can act on. Keep it free of counseling detail.',
            ]);
        }
    }
}
