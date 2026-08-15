<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Section;
use App\Models\SectionTransferRequest;
use App\Models\Student;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * A family asking to move their child to another section of the same grade.
 *
 * Every guardrail is re-derived here rather than trusted from the form: the
 * learner must be enrolled, their sectioning must be finalized (a draft
 * placement is not something to transfer *from*), the target must be a
 * published section of the same grade and strand, and they may only have one
 * request open at a time.
 */
class TransferRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $validated = $request->validate([
            'to_section_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'min:'.SectionTransferRequest::MIN_REASON_LENGTH, 'max:1000'],
        ], [
            'reason.min' => 'Please describe the reason in at least '.SectionTransferRequest::MIN_REASON_LENGTH.' characters.',
        ]);

        $eligibility = SectionTransferRequest::eligibility($student);

        if (! $eligibility['allowed']) {
            throw ValidationException::withMessages(['to_section_id' => $eligibility['reason']]);
        }

        $target = Section::find($validated['to_section_id']);

        // Grade-level boundary. The dropdown only offers matching sections, so
        // reaching this means the request did not come from the dropdown.
        if ($target === null || ! $target->is_finalized || ! $target->accepts($student)) {
            throw ValidationException::withMessages([
                'to_section_id' => 'That section is not available for this learner\'s grade level.',
            ]);
        }

        $current = $student->officialSection();

        if ($current && $target->id === $current->id) {
            throw ValidationException::withMessages([
                'to_section_id' => 'That is the section the learner is already in.',
            ]);
        }

        $transfer = SectionTransferRequest::create([
            'student_id' => $student->id,
            'requested_by' => $request->user()->id,
            'requester_role' => $request->user()->role,
            'requester_name' => $request->user()->name,
            'from_section_id' => $current?->id,
            'to_section_id' => $target->id,
            'from_section_label' => $current?->displayName(),
            'to_section_label' => $target->displayName(),
            'reason' => $validated['reason'],
            'status' => SectionTransferRequest::PENDING,
        ]);

        AuditLog::record(
            'Section transfer requested — '.$student->fullName().': '.($current?->displayName() ?? 'Unassigned').' → '.$target->displayName(),
            $student->student_no,
            'sectioning',
            'info'
        );

        RealtimeSync::registrar([RealtimeSync::TRANSFERS]);
        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return response()->json([
            'ok' => true,
            'message' => 'Your transfer request has been sent to the Registrar for review.',
            'request_id' => $transfer->id,
        ]);
    }

    private function resolveStudent(Request $request): Student
    {
        if ($request->user()->role === 'parent') {
            $request->validate(['student_id' => ['required', 'integer']]);

            return ParentPortalController::childFor($request, $request->integer('student_id'));
        }

        $student = StudentPortalController::studentFor($request);

        if ($student === null) {
            throw ValidationException::withMessages([
                'student' => 'Your learner record is not linked to this account yet.',
            ]);
        }

        return $student;
    }
}
