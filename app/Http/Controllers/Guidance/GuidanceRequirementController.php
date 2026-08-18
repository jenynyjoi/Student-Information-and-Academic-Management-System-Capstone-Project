<?php

namespace App\Http\Controllers\Guidance;

use App\Http\Controllers\Controller;
use App\Models\GuidanceRequirement;
use App\Models\Student;
use App\Support\GuidanceClearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * What a learner owes the Guidance Office: exit interviews, interventions and
 * community service.
 *
 * These are the *only* things besides a deliberately-flagged case that can
 * hold a Guidance clearance. Community service in particular appears solely
 * where it has actually been assigned under a school intervention — it is an
 * MMSC disciplinary measure, not a standing requirement every learner carries.
 *
 * Completing the last one lifts the hold on its own; nothing here has to
 * remember to also clear the learner, and nothing here ever does clear them.
 * Signing off stays a person's decision.
 */
class GuidanceRequirementController extends Controller
{
    public function store(Request $request, Student $student): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'string', 'in:'.implode(',', array_keys(GuidanceRequirement::KIND_LABELS))],
            'title' => ['required', 'string', 'max:180'],
            'guidance_case_id' => ['nullable', 'integer', 'exists:guidance_cases,id'],
            'assigned_hours' => ['nullable', 'integer', 'min:1', 'max:500'],
            'due_at' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:180'],
        ]);

        // Hours belong to community service. Attaching them to an exit
        // interview would make "3 of 8 hours" a sentence about an interview.
        if ($data['kind'] !== GuidanceRequirement::COMMUNITY_SERVICE && filled($data['assigned_hours'] ?? null)) {
            throw ValidationException::withMessages([
                'assigned_hours' => 'Only community service carries assigned hours.',
            ]);
        }

        // One open exit interview per learner: a second would leave the queue
        // showing a task nobody can close.
        if ($data['kind'] === GuidanceRequirement::EXIT_INTERVIEW) {
            $existing = $student->guidanceRequirements()
                ->where('kind', GuidanceRequirement::EXIT_INTERVIEW)
                ->whereIn('status', [GuidanceRequirement::PENDING, GuidanceRequirement::SCHEDULED])
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages([
                    'kind' => 'This learner already has an exit interview outstanding.',
                ]);
            }
        }

        $requirement = GuidanceRequirement::create([
            'student_id' => $student->id,
            'guidance_case_id' => $data['guidance_case_id'] ?? null,
            'kind' => $data['kind'],
            'title' => $data['title'],
            'status' => GuidanceRequirement::PENDING,
            'assigned_hours' => $data['assigned_hours'] ?? null,
            'rendered_hours' => filled($data['assigned_hours'] ?? null) ? 0 : null,
            'due_at' => $data['due_at'] ?? null,
            'remarks' => $data['remarks'] ?? null,
        ]);

        GuidancePortalController::log(
            $student,
            $requirement->kindLabel().' assigned — '.$requirement->title
                .($requirement->hasHours() ? ' ('.$requirement->assigned_hours.' hours)' : ''),
        );

        GuidanceClearance::sync($student, $request->user());

        return GuidancePortalController::fresh(
            $request,
            $requirement->kindLabel().' assigned to '.$student->fullName().'.',
            $student,
        );
    }

    public function complete(Request $request, GuidanceRequirement $requirement): JsonResponse
    {
        // Hours are the substance of a service requirement, so a status flip
        // cannot stand in for rendering them. Refusing here is what stops
        // "completed" and "3 hours still owed" being true at the same time.
        if ($requirement->hasHours() && $requirement->hoursOwed() > 0) {
            throw ValidationException::withMessages([
                'requirement' => $requirement->hoursOwed().' of '.$requirement->assigned_hours
                    .' hours are still outstanding. Record the hours rendered, or waive the requirement with a reason.',
            ]);
        }

        $requirement->forceFill([
            'status' => GuidanceRequirement::COMPLETED,
            'completed_at' => now(),
            'completed_by' => $request->user()->id,
        ])->save();

        $student = $requirement->student;

        GuidancePortalController::log($student, $requirement->kindLabel().' completed — '.$requirement->title);
        GuidanceClearance::sync($student, $request->user());

        return GuidancePortalController::fresh(
            $request,
            $requirement->kindLabel().' marked complete.',
            $student,
        );
    }

    /**
     * A waiver is a decision that the requirement no longer applies — which is
     * a different thing from ignoring it, and so it is recorded with a reason
     * and logged at warning level.
     */
    public function waive(Request $request, GuidanceRequirement $requirement): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:180'],
        ]);

        $requirement->forceFill([
            'status' => GuidanceRequirement::WAIVED,
            'completed_at' => now(),
            'completed_by' => $request->user()->id,
            'remarks' => $data['reason'],
        ])->save();

        $student = $requirement->student;

        GuidancePortalController::log(
            $student,
            $requirement->kindLabel().' waived — '.$data['reason'],
            'warning',
        );

        GuidanceClearance::sync($student, $request->user());

        return GuidancePortalController::fresh($request, $requirement->kindLabel().' waived.', $student);
    }

    /** Record service hours actually rendered. */
    public function recordHours(Request $request, GuidanceRequirement $requirement): JsonResponse
    {
        if (! $requirement->hasHours()) {
            throw ValidationException::withMessages([
                'hours' => 'This requirement does not carry service hours.',
            ]);
        }

        $data = $request->validate([
            'hours' => ['required', 'integer', 'min:0', 'max:'.$requirement->assigned_hours],
        ]);

        $requirement->forceFill(['rendered_hours' => $data['hours']])->save();

        // Rendering the last hour finishes the requirement. Making the
        // counselor click twice would leave a learner held by a requirement
        // they have demonstrably met.
        if ($requirement->hoursOwed() === 0 && $requirement->isOutstanding()) {
            $requirement->forceFill([
                'status' => GuidanceRequirement::COMPLETED,
                'completed_at' => now(),
                'completed_by' => $request->user()->id,
            ])->save();
        }

        $student = $requirement->student;

        GuidancePortalController::log(
            $student,
            'Service hours recorded — '.$requirement->rendered_hours.' of '.$requirement->assigned_hours,
        );

        GuidanceClearance::sync($student, $request->user());

        return GuidancePortalController::fresh(
            $request,
            $requirement->hoursOwed() === 0
                ? 'Hours complete — requirement settled.'
                : $requirement->hoursOwed().' hours still outstanding.',
            $student,
        );
    }
}
