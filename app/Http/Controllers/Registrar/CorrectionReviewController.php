<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DataCorrectionRequest;
use App\Models\Student;
use App\Support\PortalNotifier;
use App\Support\RealtimeSync;
use App\Support\Lrn;
use App\Support\StudentRecordsPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * The Registrar deciding a family's correction request.
 *
 * Approving is the only route by which a portal user's input ever reaches a
 * DepEd-matched column, and it still goes through the same per-field audit the
 * Registrar's own Edit Info form writes — the ticket records what was asked,
 * the audit log records what actually changed.
 *
 * A decided ticket is immutable. `decide()` refuses one that already carries a
 * decision rather than quietly overwriting it, because the ticket, its document
 * and its outcome are the evidence that the change was authorised.
 */
class CorrectionReviewController extends Controller
{
    public function approve(Request $request, DataCorrectionRequest $correction): JsonResponse
    {
        $this->assertPending($correction);

        // The Registrar may accept the correction while normalising it — a name
        // typed in all caps by a worried parent still needs to land in the
        // record properly cased.
        $validated = $request->validate([
            'applied_value' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $value = trim($validated['applied_value'] ?? '') ?: $correction->requested_value;

        $student = $correction->student;

        $before = DataCorrectionRequest::currentValue($student, $correction->field_key);

        $this->applyToRecord($student, $correction->field_key, $value);

        $correction->forceFill([
            'status' => DataCorrectionRequest::APPROVED,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
            'decision_note' => $validated['note'] ?? null,
            'applied_value' => $value,
        ])->save();

        AuditLog::record(
            'Correction approved — '.$correction->fieldLabel().' for '.$student->fullName().': '.($before ?: '—').' → '.$value,
            $student->student_no,
            'records',
            'warning'
        );

        $this->notify($correction->fresh('student'), true);

        RealtimeSync::registrar([RealtimeSync::CORRECTIONS, RealtimeSync::STUDENT_RECORDS]);
        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return response()->json([
            'ok' => true,
            'message' => $correction->fieldLabel().' updated and the family notified.',
            'queue' => self::queuePayload(),
            'record' => StudentRecordsPresenter::record($student->fresh()),
        ]);
    }

    public function reject(Request $request, DataCorrectionRequest $correction): JsonResponse
    {
        $this->assertPending($correction);

        // Required, and required with substance: "rejected" with no reason
        // leaves the family to guess, and they will simply file it again.
        $validated = $request->validate([
            'note' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'note.required' => 'Tell the family why, so they know what to fix.',
            'note.min' => 'Please give a little more detail so the family can act on it.',
        ]);

        $correction->forceFill([
            'status' => DataCorrectionRequest::REJECTED,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
            'decision_note' => $validated['note'],
        ])->save();

        AuditLog::record(
            'Correction rejected — '.$correction->fieldLabel().' for '.$correction->student->fullName().': '.$validated['note'],
            $correction->student->student_no,
            'records',
            'info'
        );

        $this->notify($correction->fresh('student'), false);

        RealtimeSync::registrar([RealtimeSync::CORRECTIONS]);
        RealtimeSync::family($correction->student->user, $correction->student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return response()->json([
            'ok' => true,
            'message' => 'Request rejected and the family notified with your reason.',
            'queue' => self::queuePayload(),
        ]);
    }

    /**
     * The uploaded PSA certificate / ID, for the review screen's viewer.
     *
     * Inline rather than a download so the Registrar can read it beside the
     * before/after values without leaving the screen.
     */
    public function document(DataCorrectionRequest $correction)
    {
        abort_unless(Storage::disk('local')->exists($correction->document_path), 404);

        return response()->file(Storage::disk('local')->path($correction->document_path));
    }

    /**
     * Writing an approved value onto the learner record.
     *
     * `full_name` is the one field that is not a column: names are stored as
     * parts because SF1 needs `Last, First, Middle` and parsing a typed full
     * name apart gets Filipino compound names wrong far too often to do
     * silently. So the Registrar is asked for the parts instead — the approval
     * form posts them — and a bare string is refused rather than guessed at.
     */
    private function applyToRecord(Student $student, string $fieldKey, string $value): void
    {
        if ($fieldKey === 'full_name') {
            $parts = request()->validate([
                'first_name' => ['required', 'string', 'max:100'],
                'middle_name' => ['nullable', 'string', 'max:100'],
                'last_name' => ['required', 'string', 'max:100'],
                'suffix' => ['nullable', 'string', 'max:20'],
            ], [
                'first_name.required' => 'Split the corrected name into its parts before approving.',
                'last_name.required' => 'Split the corrected name into its parts before approving.',
            ]);

            $student->forceFill([
                'first_name' => $parts['first_name'],
                // A blank middle name clears it — a learner may genuinely have none.
                'middle_name' => ($parts['middle_name'] ?? null) ?: null,
                'last_name' => $parts['last_name'],
                'suffix' => ($parts['suffix'] ?? null) ?: null,
            ])->save();

            return;
        }

        $column = DataCorrectionRequest::FIELDS[$fieldKey]['column'] ?? null;

        if ($column === null) {
            throw ValidationException::withMessages(['field_key' => 'That field cannot be updated automatically.']);
        }

        if ($fieldKey === 'lrn') {
            $value = Lrn::normalize($value);

            if ($value === null) {
                throw ValidationException::withMessages(['applied_value' => 'LRN is required']);
            }

            if (! preg_match('/^\d{12}$/', $value)) {
                throw ValidationException::withMessages(['applied_value' => 'An LRN is exactly 12 digits.']);
            }

            if (Lrn::taken($value, studentId: $student->id, applicationId: $student->admission_application_id)) {
                throw ValidationException::withMessages(['applied_value' => Lrn::message($value)]);
            }
        }

        $student->forceFill([$column => $value])->save();
    }

    private function assertPending(DataCorrectionRequest $correction): void
    {
        if (! $correction->isPending()) {
            throw ValidationException::withMessages([
                'request' => 'This request was already '.strtolower($correction->statusLabel()).' and cannot be decided again.',
            ]);
        }
    }

    /**
     * Best-effort, exactly like every other family notification: the decision
     * is already in the database and the audit log by the time this runs, so a
     * dead SMTP host is logged rather than thrown.
     */
    private function notify(DataCorrectionRequest $correction, bool $approved): void
    {
        PortalNotifier::correctionDecided($correction, $approved);
    }

    /**
     * @return array<string, mixed>
     */
    public static function queuePayload(): array
    {
        $rows = DataCorrectionRequest::queue()
            ->map(fn (DataCorrectionRequest $r) => [
                'id' => $r->id,
                'student_id' => $r->student_id,
                'learner' => $r->student->fullName(),
                'student_no' => $r->student->student_no,
                'grade' => $r->student->grade_level,
                'field' => $r->fieldLabel(),
                'field_key' => $r->field_key,
                'current_value' => $r->current_value ?: '—',
                'requested_value' => $r->requested_value,
                'reason' => $r->reason,
                'requester' => $r->requester_name,
                'requester_role' => ucfirst($r->requester_role),
                'document_name' => $r->document_name,
                'document_mime' => $r->document_mime,
                'document_url' => route('registrar.corrections.document', $r),
                'filed_on' => $r->created_at->format('d M Y'),
                'age_days' => (int) $r->created_at->diffInDays(now()),
            ])
            ->values()
            ->all();

        return ['rows' => $rows, 'count' => count($rows)];
    }
}
