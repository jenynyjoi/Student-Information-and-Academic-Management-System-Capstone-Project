<?php

namespace App\Http\Controllers\Canteen;

use App\Http\Controllers\Controller;
use App\Models\CanteenAccount;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Support\CanteenClearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The Canteen's sign-off — one of the seven MMSC clearances, and never more
 * than one.
 *
 * The Canteen can move exactly its own row. It cannot clear Accounting even
 * though Accounting is holding the balance it escalated; it cannot clear the
 * Library, Guidance, the Class Adviser, the School Head or the Registrar. Its
 * only statement is *"this learner has no unresolved canteen liability"*, and
 * the screen shows all seven positions beside the one button that belongs here
 * so nobody mistakes it for the whole clearance.
 *
 * FOUR THINGS THIS CONTROLLER HOLDS TO:
 *
 * SIGNING OFF IS AN ACT. A settled account reads *Ready for Sign-Off*, never
 * *Cleared* — the original mockup treated a zero balance as already cleared, so
 * most of the roster read cleared with nobody having looked.
 *
 * **THERE IS NO OVERRIDE HERE.** The module spec is explicit that ordinary
 * canteen personnel must not bypass an outstanding balance, so unlike the
 * Library there is deliberately no Force Clear on this controller. The road
 * past a balance is a waiver request Accounting decides, which then removes the
 * obligation honestly instead of stepping over it.
 *
 * A PREPAID CREDIT IS NOT A DEBT, so a learner in credit clears normally.
 *
 * THE REASON IS ALWAYS SPECIFIC — never a bare "Canteen problem".
 */
class CanteenClearanceController extends Controller
{
    /**
     * Sign the learner off.
     *
     * Refuses while anything is outstanding, re-derived server-side. The
     * refusal names the figure and points at the waiver route rather than
     * offering a way round it.
     */
    public function clear(Request $request, Student $student): JsonResponse
    {
        $student->load(['canteenAccount.transactions', 'canteenAccount.adjustmentRequests', 'clearances']);

        $state = CanteenClearance::state($student);

        if ($state['state'] === CanteenClearance::STATE_CLEARED) {
            throw ValidationException::withMessages([
                'clearance' => 'This learner is already cleared by the Canteen.',
            ]);
        }

        if (! CanteenClearance::canClear($student)) {
            throw ValidationException::withMessages([
                'clearance' => $state['reason']
                    .'. Settle it at the counter, or raise a waiver request for Accounting to decide — '
                    .'the Canteen cannot sign off over an unresolved balance.',
            ]);
        }

        CanteenClearance::write(
            $student,
            StudentClearance::CLEARED,
            null,
            $request->user(),
            // Kept with the sign-off it justifies: what the account actually
            // said at the moment somebody confirmed it.
            evidence: [
                'balance_at_signoff' => $state['balance'],
                'confirmed_no_liability' => true,
            ],
        );

        CanteenPortalController::log(
            $student,
            'Canteen clearance signed off — balance '.CanteenAccount::peso($state['balance']),
        );

        return CanteenPortalController::fresh(
            $request,
            $student->fullName().' — Canteen clearance signed off.',
            $student,
        );
    }

    /**
     * Place a deliberate hold, distinct from a balance-driven one.
     *
     * Rare here — an unpaid balance already holds the learner by itself — but
     * legitimate for an unresolved matter that is not a peso figure. The reason
     * is mandatory and travels to other offices, so it has to name something a
     * family can act on.
     */
    public function hold(Request $request, Student $student): JsonResponse
    {
        $student->load(['canteenAccount.transactions', 'canteenAccount.adjustmentRequests', 'clearances']);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:180'],
        ]);

        CanteenClearance::write(
            $student,
            StudentClearance::UNCLEARED,
            $data['reason'],
            $request->user(),
            manualHold: true,
        );

        CanteenPortalController::log($student, 'Canteen hold placed — '.$data['reason'], 'warning');

        return CanteenPortalController::fresh(
            $request,
            $student->fullName().' — Canteen hold placed.',
            $student,
        );
    }

    /**
     * Withdraw a sign-off or lift a manual hold.
     *
     * Warning level: an exit clearance may already have moved on the strength
     * of it, so taking it back is a decision rather than a correction.
     */
    public function revert(Request $request, Student $student): JsonResponse
    {
        $student->load(['canteenAccount.transactions', 'canteenAccount.adjustmentRequests', 'clearances']);

        $row = $student->clearanceFor(CanteenClearance::DEPARTMENT);

        if ($row === null || $row->status === StudentClearance::PENDING) {
            throw ValidationException::withMessages([
                'clearance' => 'There is no Canteen decision to withdraw for this learner.',
            ]);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:180'],
        ]);

        $was = $row->statusLabel();

        CanteenClearance::write($student, StudentClearance::PENDING, $data['reason'], $request->user());

        // Anything still outstanding re-asserts itself at once, so the learner
        // does not land in Pending Review owing money.
        CanteenClearance::sync($student, $request->user());

        CanteenPortalController::log(
            $student,
            'Canteen decision withdrawn ('.$was.') — '.$data['reason'],
            'warning',
        );

        return CanteenPortalController::fresh(
            $request,
            $student->fullName().' — Canteen decision withdrawn.',
            $student,
        );
    }
}
