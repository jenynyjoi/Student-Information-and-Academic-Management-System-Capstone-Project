<?php

namespace App\Http\Controllers\Guidance;

use App\Http\Controllers\Controller;
use App\Models\GuidanceRequirement;
use App\Models\GuidanceSession;
use App\Models\Student;
use App\Support\GuidanceClearance;
use App\Support\GuidancePortalPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Logging a counseling or intervention session.
 *
 * Note what this endpoint does **not** do: it never touches clearance. A
 * session is a record of a service rendered, not evidence against the learner,
 * and logging one must never move them closer to or further from a sign-off.
 * The single exception is administrative — an exit interview session satisfies
 * the exit-interview *requirement*, which is a task the school raised, not a
 * judgement about the child.
 *
 * `confidential_notes` is written here and read back only by
 * {@see GuidancePortalPresenter}. The audit entry this writes
 * deliberately records that a session happened and of what type, never its
 * content — the audit log is read by administrators outside this office.
 */
class GuidanceSessionController extends Controller
{
    public function store(Request $request, Student $student): JsonResponse
    {
        $data = $request->validate([
            'session_type' => ['required', 'string', 'in:'.implode(',', GuidanceSession::types())],
            'session_date' => ['nullable', 'date'],
            'guidance_case_id' => ['nullable', 'integer', 'exists:guidance_cases,id'],
            'service_classification' => ['nullable', 'string', 'max:120'],
            'follow_up_required' => ['nullable', 'boolean'],
            'next_action_at' => ['nullable', 'date'],
            'confidential_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $session = GuidanceSession::create([
            'student_id' => $student->id,
            'guidance_case_id' => $data['guidance_case_id'] ?? null,
            'session_type' => $data['session_type'],
            'session_date' => $data['session_date'] ?? now()->toDateString(),
            'counselor_id' => $request->user()->id,
            'service_classification' => $data['service_classification'] ?? null,
            'follow_up_required' => (bool) ($data['follow_up_required'] ?? false),
            'next_action_at' => $data['next_action_at'] ?? null,
            'confidential_notes' => $data['confidential_notes'] ?? null,
        ]);

        // An exit interview session closes the exit-interview requirement if
        // one is open. The two are the same event recorded from two angles —
        // the service rendered and the task the school was tracking — and
        // leaving them to drift apart would have Guidance chasing an interview
        // it had already conducted.
        if ($session->isExitInterview()) {
            $student->guidanceRequirements()
                ->where('kind', GuidanceRequirement::EXIT_INTERVIEW)
                ->whereIn('status', [GuidanceRequirement::PENDING, GuidanceRequirement::SCHEDULED])
                ->update([
                    'status' => GuidanceRequirement::COMPLETED,
                    'completed_at' => now(),
                    'completed_by' => $request->user()->id,
                ]);
        }

        // Type only — never the notes.
        GuidancePortalController::log(
            $student,
            'Guidance session logged — '.$session->session_type,
        );

        GuidanceClearance::sync($student, $request->user());

        return GuidancePortalController::fresh(
            $request,
            'Session logged for '.$student->fullName().'.',
            $student,
        );
    }
}
