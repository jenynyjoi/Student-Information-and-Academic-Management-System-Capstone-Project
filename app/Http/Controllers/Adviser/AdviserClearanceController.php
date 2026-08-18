<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Support\AdviserPortalPresenter;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The Class Adviser's clearance sign-off — one of the seven MMSC offices.
 *
 * This is the first thing anywhere in the application that actually *writes*
 * `student_clearances`. Everything reading that table until now — withdrawal
 * completion, the SF10 release hold, the per-document clearance gate on the
 * Document Requests module — has been reading a table nothing could fill, so
 * every gated question rested permanently at Pending.
 *
 * Two rules the endpoint enforces regardless of what the browser sends:
 *
 * THE CHECKLIST IS THE BOUNDARY, NOT THE BUTTON. Every configured item must be
 * ticked before a sign-off is written. The disabled button in the UI is a
 * convenience for the adviser; a replayed request that skipped it is refused
 * here.
 *
 * ONE OFFICE, NOT THE WHOLE CLEARANCE. This only ever touches the `adviser`
 * row. An adviser cannot clear Accounting, and clearing their own row does not
 * clear the learner — {@see Student::clearanceComplete()} still wants all seven.
 */
class AdviserClearanceController extends Controller
{
    public function toggleChecklist(Request $request, Student $student): JsonResponse
    {
        $student = AdviserPortalController::ownedStudent($request, $student);

        $keys = self::checklistKeys();

        $data = $request->validate([
            'key' => ['required', 'string', 'in:'.implode(',', $keys)],
            'value' => ['required', 'boolean'],
        ]);

        $row = self::row($student);

        // Editing the evidence behind a sign-off that has already been given
        // would leave the row saying Cleared with the reasoning changed under
        // it. Revert first — that is an explicit, audited act.
        if ($row->status === StudentClearance::CLEARED) {
            throw ValidationException::withMessages([
                'checklist' => 'This learner is already signed off. Revert the sign-off before changing the checklist.',
            ]);
        }

        $checklist = $row->checklist ?? [];
        $checklist[$data['key']] = (bool) $data['value'];

        $row->forceFill(['checklist' => $checklist, 'updated_by' => $request->user()->id])->save();

        return $this->fresh($request, $student, null);
    }

    public function clear(Request $request, Student $student): JsonResponse
    {
        $student = AdviserPortalController::ownedStudent($request, $student);

        $data = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $row = self::row($student);

        if ($row->status === StudentClearance::CLEARED) {
            throw ValidationException::withMessages([
                'clearance' => 'This learner is already signed off by the Class Adviser.',
            ]);
        }

        // Re-derived here, never taken from the request. The client cannot
        // assert its own completeness.
        $checklist = $row->checklist ?? [];
        $missing = collect(config('mmsc.adviser.clearance_checklist', []))
            ->reject(fn (array $item) => ! empty($checklist[$item['key']]))
            ->pluck('label')
            ->all();

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'checklist' => 'Complete every adviser item first — still outstanding: '.implode('; ', $missing).'.',
            ]);
        }

        $row->forceFill([
            'status' => StudentClearance::CLEARED,
            'reason' => $data['remarks'] ?? null,
            'updated_by' => $request->user()->id,
        ])->save();

        $this->log($student, 'Class Adviser clearance signed off');

        return $this->fresh(
            $request,
            $student,
            $student->fullName().' — Class Adviser clearance signed off.'
        );
    }

    /**
     * Undo a sign-off.
     *
     * Requires a reason and is logged at warning level: something downstream
     * may already have relied on the clearance — a document released, a
     * withdrawal advanced — so withdrawing it is a decision, not a correction.
     */
    public function revert(Request $request, Student $student): JsonResponse
    {
        $student = AdviserPortalController::ownedStudent($request, $student);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $row = self::row($student);

        if ($row->status !== StudentClearance::CLEARED) {
            throw ValidationException::withMessages([
                'clearance' => 'There is no Class Adviser sign-off to revert for this learner.',
            ]);
        }

        $row->forceFill([
            'status' => StudentClearance::UNCLEARED,
            'reason' => $data['reason'],
            'updated_by' => $request->user()->id,
        ])->save();

        $this->log($student, 'Class Adviser clearance reverted — '.$data['reason'], 'warning');

        return $this->fresh(
            $request,
            $student,
            $student->fullName().' — Class Adviser sign-off reverted.'
        );
    }

    /* ------------------------------------------------------------------ */

    /**
     * This learner's adviser row, created on first touch.
     *
     * Deliberately *not* pre-created for all seven offices at enrollment: a row
     * that exists before anybody looked would put "we have not decided" into
     * the database as though it were a decision. It is created here at the
     * moment the adviser first interacts, which is when there is genuinely
     * something to record.
     */
    private static function row(Student $student): StudentClearance
    {
        return StudentClearance::firstOrCreate(
            [
                'student_id' => $student->id,
                'academic_year' => $student->academic_year,
                'department' => 'adviser',
            ],
            ['status' => StudentClearance::PENDING],
        );
    }

    /** @return array<int, string> */
    private static function checklistKeys(): array
    {
        return collect(config('mmsc.adviser.clearance_checklist', []))->pluck('key')->all();
    }

    private function log(Student $student, string $action, string $severity = 'info'): void
    {
        AuditLog::record(
            $action,
            $student->student_no.' — '.$student->fullName(),
            'adviser',
            $severity,
        );
    }

    /**
     * One place for the response and the broadcast, so a new action inherits
     * both rather than having to remember them.
     *
     * Fires the Registrar's `student-records` topic too: an adviser sign-off
     * changes the release-hold and clearance indicators on the Registrar's own
     * record drawer, and a Registrar with it open should not be looking at a
     * stale answer.
     */
    private function fresh(Request $request, Student $student, ?string $message): JsonResponse
    {
        $student->load(['clearances', 'withdrawals']);

        RealtimeSync::adviser($request->user(), [RealtimeSync::ADVISER_CLEARANCE]);
        RealtimeSync::registrar([RealtimeSync::STUDENT_RECORDS, RealtimeSync::DOCUMENT_REQUESTS]);

        // The seventh signatory watches all six preceding offices, so a
        // sign-off here moves their board.
        RealtimeSync::schoolHead([RealtimeSync::SCHOOL_HEAD_CLEARANCE]);
        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'portal' => AdviserPortalPresenter::payload($request->user(), AdviserPortalController::academicYear()),
        ]);
    }
}
