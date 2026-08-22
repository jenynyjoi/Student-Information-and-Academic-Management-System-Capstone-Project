<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Support\AdviserClearance;
use App\Support\AdviserPortalPresenter;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
     * The year-end sweep: attest the checklist once for the class, clear
     * everyone eligible, and hold back everyone who needs looking at.
     *
     * **"Clear eligible", never "clear all".** The distinction is the whole
     * safeguard. A learner mid-withdrawal, off the roster, under a deliberate
     * hold, or with no submitted result stays pending and is named back to the
     * adviser — see {@see AdviserClearance} for why this office gets a batch at
     * all when the other five deliberately do not.
     *
     * Eligibility is **re-derived here**, per learner, at the moment of
     * writing. The screen's own count is a courtesy; a result submitted or a
     * withdrawal filed while the page sat open is caught by this pass rather
     * than swept over by a stale list the browser sent up.
     */
    public function batchClear(Request $request, Section $section): JsonResponse
    {
        AdviserPortalController::assertOwnSection($request, $section);

        $data = $request->validate([
            'checklist' => ['required', 'array'],
            'checklist.*' => ['boolean'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'checklist.required' => 'Attest the adviser checklist before clearing the class.',
        ]);

        // The attestation is re-checked against config, exactly as the
        // individual sign-off does: the client cannot assert its own
        // completeness by sending a shorter list.
        $attested = collect($data['checklist'])
            ->filter(fn ($v) => (bool) $v)
            ->keys()
            ->flip()
            ->map(fn () => true)
            ->all();

        $missing = AdviserClearance::missingChecklist($attested);

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'checklist' => 'Attest every adviser item first — still outstanding: '.implode('; ', $missing).'.',
            ]);
        }

        $section->load(['students.clearances', 'students.withdrawals', 'students.reportCards']);

        $signed = [];
        $skipped = [];

        DB::transaction(function () use ($section, $request, $attested, $data, &$signed, &$skipped) {
            foreach ($section->students as $student) {
                // Read, never create, until we know we are going to write. A
                // row conjured for a learner the sweep then skips would put
                // "we have not decided" into the database as though it were a
                // decision — the same reason nothing pre-creates the seven
                // office rows at enrollment.
                $existing = $student->clearanceFor(AdviserClearance::DEPARTMENT);

                if ($existing?->status === StudentClearance::CLEARED) {
                    continue;
                }

                $held = AdviserClearance::ineligibility($student, $existing);

                if ($held !== null) {
                    $skipped[] = ['name' => $student->fullName()] + $held;

                    continue;
                }

                $row = self::row($student);

                $row->forceFill([
                    'status' => StudentClearance::CLEARED,
                    'reason' => $data['remarks'] ?? null,
                    // The evidence is stored per learner, the same shape the
                    // individual sign-off writes — entered once, not weakened.
                    'checklist' => $attested,
                    'updated_by' => $request->user()->id,
                ])->save();

                $signed[] = $student->fullName();

                // Per learner as well as per batch: a learner's own audit trail
                // has to show who cleared them and when, and StudentRecords
                // reads that trail by student number.
                $this->log($student, 'Class Adviser clearance signed off (year-end sweep)');
            }
        });

        AuditLog::record(
            'Year-end adviser clearance swept '.$section->displayName().' — '
                .count($signed).' learner(s) cleared, '.count($skipped).' held for review',
            $section->displayName(),
            'adviser',
        );

        $message = $signed === []
            ? 'Nobody was eligible for sign-off — '.count($skipped).' learner(s) need attention first.'
            : count($signed).' learner(s) cleared'
                .($skipped === [] ? '.' : ', '.count($skipped).' held for review.');

        return $this->freshSection($request, $section, $message, $skipped);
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

    /**
     * The batch equivalent, plus the learners it held back.
     *
     * Deliberately does NOT fan a family broadcast out per learner: with
     * `SyncBroadcast` being `ShouldBroadcastNow`, a forty-two learner sweep
     * would fire forty-two synchronous channel calls inside one request — the
     * same reason Sectioning's bulk actions do not either. Families pick the
     * change up on their next load or their own next targeted sync.
     *
     * @param  array<int, array<string, string>>  $skipped
     */
    private function freshSection(Request $request, Section $section, string $message, array $skipped): JsonResponse
    {
        RealtimeSync::adviser($request->user(), [RealtimeSync::ADVISER_CLEARANCE]);
        RealtimeSync::registrar([RealtimeSync::STUDENT_RECORDS, RealtimeSync::DOCUMENT_REQUESTS]);
        RealtimeSync::schoolHead([RealtimeSync::SCHOOL_HEAD_CLEARANCE]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'skipped' => $skipped,
            'portal' => AdviserPortalPresenter::payload($request->user(), AdviserPortalController::academicYear()),
        ]);
    }
}
