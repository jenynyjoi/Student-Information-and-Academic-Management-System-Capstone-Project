<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SectionTransferRequest;
use App\Support\PortalNotifier;
use App\Support\RealtimeSync;
use App\Support\SectioningPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The Registrar deciding a section transfer.
 *
 * Approving moves the learner, which is the one thing that makes this different
 * from the correction queue: it mutates a *finalized* roster. That is legitimate
 * — it is what the family asked for and the Registrar agreed to — but it means
 * the capacity check has to hold at the moment of approval rather than at the
 * moment the queue was rendered, so the move runs inside a transaction with the
 * target section locked, the same pattern reference-code and O.R. allocation use.
 */
class TransferReviewController extends Controller
{
    public function approve(Request $request, SectionTransferRequest $transfer): JsonResponse
    {
        $this->assertPending($transfer);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = $transfer->student;

        DB::transaction(function () use ($request, $transfer, $student, $validated) {
            $target = $transfer->toSection()->lockForUpdate()->first();

            if ($target === null || ! $target->is_finalized) {
                throw ValidationException::withMessages([
                    'transfer' => 'The target section is no longer a published section.',
                ]);
            }

            if (! $target->accepts($student)) {
                throw ValidationException::withMessages([
                    'transfer' => 'The learner\'s grade level no longer matches that section.',
                ]);
            }

            // Counted under the lock, so two Registrars approving into the last
            // seat of the same section cannot both succeed.
            if ($target->students()->count() >= $target->capacity) {
                throw ValidationException::withMessages([
                    'transfer' => $target->displayName().' is at capacity ('.$target->capacity.'). Reject with a reason, or raise the section\'s capacity first.',
                ]);
            }

            $from = $student->section?->displayName() ?? 'Unassigned';

            $student->forceFill(['section_id' => $target->id])->save();

            $transfer->forceFill([
                'status' => SectionTransferRequest::APPROVED,
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'decision_note' => $validated['note'] ?? null,
            ])->save();

            AuditLog::record(
                'Section transfer approved — '.$student->fullName().': '.$from.' → '.$target->displayName(),
                $student->student_no,
                'sectioning',
                'warning'
            );
        });

        PortalNotifier::transferDecided($transfer->fresh('student'), true);

        RealtimeSync::registrar([RealtimeSync::TRANSFERS, RealtimeSync::SECTIONING, RealtimeSync::STUDENT_RECORDS]);
        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return response()->json([
            'ok' => true,
            'message' => $student->fullName().' moved to '.$transfer->to_section_label.'.',
            'sectioning' => SectioningPresenter::payload(config('mmsc.academic_year', '2026-2027')),
        ]);
    }

    public function reject(Request $request, SectionTransferRequest $transfer): JsonResponse
    {
        $this->assertPending($transfer);

        $validated = $request->validate([
            'note' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'note.required' => 'Tell the family why the transfer was not granted.',
            'note.min' => 'Please give a little more detail so the family understands the decision.',
        ]);

        $transfer->forceFill([
            'status' => SectionTransferRequest::REJECTED,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
            'decision_note' => $validated['note'],
        ])->save();

        AuditLog::record(
            'Section transfer rejected — '.$transfer->student->fullName().' → '.$transfer->to_section_label.': '.$validated['note'],
            $transfer->student->student_no,
            'sectioning',
            'info'
        );

        PortalNotifier::transferDecided($transfer->fresh('student'), false);

        RealtimeSync::registrar([RealtimeSync::TRANSFERS]);
        RealtimeSync::family($transfer->student->user, $transfer->student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return response()->json([
            'ok' => true,
            'message' => 'Transfer request rejected and the family notified. The learner stays in '.($transfer->from_section_label ?: 'their current section').'.',
            'sectioning' => SectioningPresenter::payload(config('mmsc.academic_year', '2026-2027')),
        ]);
    }

    private function assertPending(SectionTransferRequest $transfer): void
    {
        if (! $transfer->isPending()) {
            throw ValidationException::withMessages([
                'transfer' => 'This request was already '.strtolower($transfer->statusLabel()).'.',
            ]);
        }
    }

    /**
     * The queue, with each target's live occupancy.
     *
     * The capacity badge is counted at render time and re-counted under a lock
     * at approval — a Registrar deciding on "32/35" needs that to be true now,
     * not when the page was opened an hour ago.
     *
     * @return array<string, mixed>
     */
    public static function queuePayload(): array
    {
        $rows = SectionTransferRequest::queue()
            ->map(function (SectionTransferRequest $r) {
                $target = $r->toSection;
                $count = $target?->students()->count() ?? 0;

                return [
                    'id' => $r->id,
                    'student_id' => $r->student_id,
                    'learner' => $r->student->fullName(),
                    'student_no' => $r->student->student_no,
                    'grade' => $r->student->grade_level,
                    'from' => $r->from_section_label ?: 'Unassigned',
                    'to' => $r->to_section_label,
                    'to_count' => $count,
                    'to_capacity' => $target?->capacity ?? 0,
                    'to_capacity_label' => $count.'/'.($target?->capacity ?? 0),
                    'to_full' => $target !== null && $count >= $target->capacity,
                    'reason' => $r->reason,
                    'requester' => $r->requester_name,
                    'requester_role' => ucfirst($r->requester_role),
                    'filed_on' => $r->created_at->format('d M Y'),
                    'age_days' => (int) $r->created_at->diffInDays(now()),
                ];
            })
            ->values()
            ->all();

        return ['rows' => $rows, 'count' => count($rows)];
    }
}
