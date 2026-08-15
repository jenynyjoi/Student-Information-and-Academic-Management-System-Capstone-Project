<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The family's own portal-access choice.
 *
 * Through Elementary the Parent Portal is not theirs to decline — the guardian
 * is the only party the school transacts with at that level. From Junior High
 * up the learner has an account of their own, so a guardian who does not want a
 * second one is not being cut off, and the choice becomes real.
 *
 * It is only offered *after* enrollment because before that there is no portal
 * to opt out of, and the admission tracking portal is itself reached through
 * the guardian's Google account.
 */
class PortalPreferenceController extends Controller
{
    public function updateParentAccess(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $request->validate(['enabled' => ['required', 'boolean']]);

        /*
         * Only a currently-enrolled learner.
         *
         * A `students` row only exists once enrollment lands, so the row itself
         * is most of that condition — what it does not cover is a learner who
         * has since left. Withdrawing does not delete the record (deliberately:
         * the school still holds it), so without this a withdrawn family could
         * still be toggling portal access they no longer have.
         */
        $enrolled = in_array($student->enrollment_status, [Student::TEMPORARILY_ENROLLED, Student::OFFICIALLY_ENROLLED], true);

        if (! $enrolled || $student->hasLeft()) {
            throw ValidationException::withMessages([
                'enabled' => 'This can only be changed while the learner is enrolled.',
            ]);
        }

        if ($student->parentPortalRequired()) {
            throw ValidationException::withMessages([
                'enabled' => 'A Parent / Guardian Portal account is required at this grade level.',
            ]);
        }

        $enabled = $request->boolean('enabled');

        $student->forceFill(['parent_portal_opt_in' => $enabled])->save();

        AuditLog::record(
            'Parent Portal access '.($enabled ? 'enabled' : 'declined').' by the family — '.$student->fullName(),
            $student->student_no,
            'records',
            'info'
        );

        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return response()->json([
            'ok' => true,
            'enabled' => $enabled,
            'message' => $enabled
                ? 'The Parent / Guardian Portal is switched on for this learner.'
                : 'The Parent / Guardian Portal has been switched off. You can turn it back on here at any time.',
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
            throw ValidationException::withMessages(['student' => 'No learner record is linked to this account.']);
        }

        return $student;
    }
}
