<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Support\AccountingClearance;
use App\Support\AccountingPortalPresenter;
use App\Support\AdmissionPaymentPresenter;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Accounting's own sign-off — one of seven, and only ever its own.
 *
 * **THERE IS NO BULK CLEAR AND THE ROUTE DOES NOT EXIST.** The mockup this
 * replaces had a "clear all eligible" action driven by a computed
 * no-outstanding-balance default, which meant most of the roster read cleared
 * with nobody having looked at it. Guidance set the precedent when it was wired
 * (silence is not consent on a sign-off), the Library and Canteen followed, and
 * this is the last office to come into line. A test asserts the absence.
 *
 * **NOTHING HERE WRITES A DEPARTMENT OTHER THAN `accounting`.** Accounting does
 * not know whether Guidance, the Library, the Canteen or the Class Adviser have
 * signed, and it must not: consolidating the six is the Registrar's screen, and
 * the seventh signature is the School Head's.
 *
 * SIGNING OVER A BALANCE IS ALLOWED AND RECORDED. A school legitimately clears
 * a learner on an approved arrangement, or with a subsidy still to be credited
 * — refusing outright would only teach the office to work around the system.
 * What the override costs is a reason from the school's own list, the amount
 * snapshotted as it stood, and a warning-level audit entry.
 */
class AccountingClearanceController extends Controller
{
    /**
     * Sign a learner off.
     *
     * The gate is re-derived here from live money whatever the client posted:
     * a screen that showed a zero balance while another cashier was posting a
     * library charge is not authority to clear.
     */
    public function clear(Request $request, Student $student): JsonResponse
    {
        $state = AccountingClearance::state($student);
        $outstanding = $state['amount_outstanding'];
        $needsOverride = $state['obligations'] !== []
            && config('mmsc.accounting.clearance.require_override_reason', true);

        $validated = $request->validate([
            'override_reason' => [
                $needsOverride ? 'required' : 'nullable',
                'string',
                Rule::in(array_values((array) config('mmsc.accounting.clearance.override_reasons', []))),
            ],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'override_reason.required' => 'This learner still owes '
                .AdmissionPaymentPresenter::peso($outstanding)
                .'. Choose the authority for clearing them anyway.',
            'override_reason.in' => 'Choose one of the school\'s recognised override reasons.',
        ]);

        // With `require_zero_balance` on and no override offered, an
        // outstanding balance simply refuses — the config decides which of the
        // two behaviours the school gets.
        if (! $state['can_clear'] && ! $needsOverride) {
            throw ValidationException::withMessages([
                'clearance' => 'This learner still owes '.AdmissionPaymentPresenter::peso($outstanding)
                    .'. Settle or waive the balance first.',
            ]);
        }

        $override = $validated['override_reason'] ?? null;

        AccountingClearance::write(
            $student,
            StudentClearance::CLEARED,
            $validated['note'] ?? null,
            $request->user(),
            overrideReason: $override,
            overrideAmount: $override !== null ? $outstanding : null,
        );

        $this->log(
            $student,
            $override === null
                ? 'Financial clearance signed — no outstanding balance'
                : 'Financial clearance signed OVER an outstanding balance of '
                    .AdmissionPaymentPresenter::peso($outstanding).' — '.$override,
            $override === null ? 'info' : 'warning',
        );

        return $this->fresh($request, $student, $student->fullName().' is financially cleared');
    }

    /**
     * Place a deliberate hold with nothing outstanding behind it — a
     * documentary issue, a disputed figure, an arrangement that lapsed.
     *
     * Distinguished from a balance-driven hold by the `manual_hold` flag, and
     * it does not lift itself when the money settles: somebody placed it, and
     * somebody withdraws it on the record.
     */
    public function hold(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'reason.required' => 'Give a reason — another office will read this line and act on it.',
            'reason.min' => 'Give a fuller reason than that. "Accounting problem" tells the Registrar nothing they can use.',
        ]);

        AccountingClearance::write(
            $student,
            StudentClearance::UNCLEARED,
            $validated['reason'],
            $request->user(),
            manualHold: true,
        );

        $this->log($student, 'Accounting hold placed — '.$validated['reason'], 'warning');

        return $this->fresh($request, $student, 'Accounting hold placed on '.$student->fullName());
    }

    /**
     * Withdraw a decision — a sign-off given in error, or a hold no longer
     * warranted. Logged at warning level because something downstream may
     * already have relied on it: a document may have been released, or a
     * withdrawal chain advanced.
     */
    public function revert(Request $request, Student $student): JsonResponse
    {
        $row = $student->clearanceFor(AccountingClearance::DEPARTMENT);

        if ($row === null || $row->status === StudentClearance::PENDING) {
            throw ValidationException::withMessages([
                'clearance' => 'There is no Accounting decision on this learner to withdraw.',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'reason.required' => 'Give a reason — withdrawing a recorded decision is accountable.',
        ]);

        $previous = StudentClearance::STATUS_LABELS[$row->status] ?? $row->status;

        AccountingClearance::write(
            $student,
            StudentClearance::PENDING,
            null,
            $request->user(),
        );

        // Re-derive immediately: if money is still owed, the learner goes
        // straight back to Balance Due rather than resting at Pending Review
        // and reading as though nothing is outstanding.
        AccountingClearance::sync($student->fresh(), $request->user());

        $this->log(
            $student,
            "Accounting decision withdrawn — {$previous} → Pending — ".$validated['reason'],
            'warning',
        );

        return $this->fresh($request, $student, 'Accounting decision withdrawn');
    }

    /* ------------------------------------------------------------------ */

    private function log(Student $student, string $action, string $severity = 'info'): void
    {
        AuditLog::record(
            $action,
            $student->student_no.' — '.$student->fullName(),
            'clearance',
            $severity,
        );
    }

    private function fresh(Request $request, Student $student, string $message): JsonResponse
    {
        RealtimeSync::accounting([RealtimeSync::ACCOUNTING_CLEARANCE]);

        // Every office's clearance fires the School Head's board and the
        // Registrar's matrix — that is what makes "Accounting clears a learner,
        // the School Head Dashboard reflects it immediately" real.
        RealtimeSync::schoolHead([RealtimeSync::SCHOOL_HEAD_CLEARANCE]);
        RealtimeSync::registrar([RealtimeSync::STUDENT_RECORDS]);
        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'accounting' => AccountingPortalPresenter::payload(
                (string) config('mmsc.academic_year', '2026-2027'),
                $request->user(),
            ),
        ]);
    }
}
