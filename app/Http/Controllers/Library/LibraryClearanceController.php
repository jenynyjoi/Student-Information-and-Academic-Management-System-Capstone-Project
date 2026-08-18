<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Support\LibraryCirculation;
use App\Support\LibraryClearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The Library's sign-off — one of the seven MMSC clearances, and never more
 * than one.
 *
 * The Library can move exactly its own row. It cannot clear Accounting even
 * though it raised the charge Accounting is holding; it cannot clear Canteen,
 * Guidance, the Class Adviser, the School Head or the Registrar. A learner with
 * every book returned is Library-cleared and still not cleared overall, and the
 * screen says so by showing all seven positions beside the one button that
 * belongs here.
 *
 * FOUR THINGS THIS CONTROLLER HOLDS TO:
 *
 * SIGNING OFF IS AN ACT. The original mockup treated "no blockers" as already
 * Cleared, so most of the roster read cleared with nobody having looked. Here
 * the absence of a decision is Pending Review.
 *
 * THERE IS NO BULK CLEAR, following the precedent Guidance set. A button that
 * clears everyone eligible is the one pressed without reading anything, and the
 * whole value of a sign-off is that somebody looked.
 *
 * A MONETARY HOLD IS NOT BYPASSABLE BY TICKING IT. It lifts when Accounting
 * receipts or waives the charge, and until then the only route past it is
 * Force Clear — which is an exception, recorded as one.
 *
 * FORCE CLEAR IS ONLY ACCEPTABLE BECAUSE OF WHAT IT RECORDS: a reason of real
 * length, the obligations it bypassed snapshotted alongside it, a warning-level
 * audit entry, and the original accountabilities left standing rather than
 * silently deleted.
 */
class LibraryClearanceController extends Controller
{
    /**
     * The ordinary sign-off — everything is settled and the librarian says so.
     *
     * Refuses while anything is outstanding. The way past that is Force Clear,
     * deliberately a different endpoint with a different audit trail, so an
     * exception can never be made by accident on the ordinary path.
     */
    public function clear(Request $request, Student $student): JsonResponse
    {
        $student->load(['libraryLoans.material', 'libraryAccountabilities.assessment.payments', 'clearances']);

        $state = LibraryClearance::state($student);

        if ($state['state'] === LibraryClearance::STATE_CLEARED) {
            throw ValidationException::withMessages([
                'clearance' => 'This learner is already cleared by the Library.',
            ]);
        }

        // Re-derived server-side, never taken from the request.
        if (! LibraryClearance::canClear($student)) {
            throw ValidationException::withMessages([
                'clearance' => 'This learner still owes the Library: '.$state['reason']
                    .'. Settle it, or use Force Clear with an authorised reason.',
            ]);
        }

        LibraryClearance::write($student, StudentClearance::CLEARED, null, $request->user());

        LibraryPortalController::log($student, 'Library clearance signed off');

        return LibraryPortalController::fresh(
            $request,
            $student->fullName().' — Library clearance signed off.',
            $student,
        );
    }

    /**
     * The authorised exception.
     *
     * A School Head waives a replacement, a family brings a copy in kind after
     * the charge was already posted, the material turns up in a storeroom. All
     * real, all reasons a learner should not be held — and none of them a
     * reason to quietly erase what was owed. The obligations being bypassed are
     * snapshotted onto the clearance row, and the accountabilities themselves
     * are left exactly as they are.
     */
    public function forceClear(Request $request, Student $student): JsonResponse
    {
        $student->load(['libraryLoans.material', 'libraryAccountabilities.assessment.payments', 'clearances']);

        $state = LibraryClearance::state($student);

        if ($state['state'] === LibraryClearance::STATE_CLEARED) {
            throw ValidationException::withMessages([
                'clearance' => 'This learner is already cleared by the Library.',
            ]);
        }

        if ($state['obligations'] === []) {
            throw ValidationException::withMessages([
                'clearance' => 'There is nothing to force past — this learner can be cleared normally.',
            ]);
        }

        $rules = [
            'reason' => ['required', 'string', 'min:10', 'max:200'],
            'authority_reference' => ['nullable', 'string', 'max:80'],
        ];

        // The reason must come from the approved list when the school says so,
        // which keeps the audit log countable rather than a field of prose.
        if (config('mmsc.library.require_override_reason', true)) {
            $allowed = (array) config('mmsc.library.force_clear_reasons', []);

            if ($allowed !== []) {
                $rules['override_reason'] = ['required', 'string', 'in:'.implode(',', $allowed)];
            }
        }

        $data = $request->validate($rules);

        $named = $data['override_reason'] ?? null;
        $full = trim(($named ? $named.' — ' : '').$data['reason']);

        $bypassed = collect($state['obligations'])->pluck('reason')->filter()->implode('; ');

        LibraryClearance::write(
            $student,
            StudentClearance::CLEARED,
            $full,
            $request->user(),
            forceReason: $full.($bypassed ? ' | bypassed: '.$bypassed : ''),
        );

        LibraryPortalController::log(
            $student,
            'Library clearance FORCE CLEARED — '.$full
                .($data['authority_reference'] ?? null ? ' (ref '.$data['authority_reference'].')' : '')
                .' | bypassed: '.$bypassed
                .($state['amount_outstanding'] > 0
                    ? ' | '.LibraryCirculation::peso($state['amount_outstanding']).' still unsettled with Accounting'
                    : ''),
            'warning',
        );

        return LibraryPortalController::fresh(
            $request,
            $student->fullName().' — Library clearance force cleared and logged.',
            $student,
        );
    }

    /**
     * A deliberate hold, distinct from an obligation-driven one.
     *
     * The reason is mandatory and travels to other offices, so it has to say
     * something a family could act on. "Library hold" with nothing behind it
     * only sends them back and forth.
     */
    public function hold(Request $request, Student $student): JsonResponse
    {
        $student->load(['libraryLoans.material', 'libraryAccountabilities.assessment.payments', 'clearances']);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:180'],
        ]);

        LibraryClearance::write(
            $student,
            StudentClearance::UNCLEARED,
            $data['reason'],
            $request->user(),
            manualHold: true,
        );

        LibraryPortalController::log($student, 'Library hold placed — '.$data['reason'], 'warning');

        return LibraryPortalController::fresh(
            $request,
            $student->fullName().' — Library hold placed.',
            $student,
        );
    }

    /**
     * Withdraw a sign-off or lift a manual hold.
     *
     * Warning level, because a released certificate or an advanced withdrawal
     * may already have relied on the clearance — taking it back is a decision,
     * not a correction.
     */
    public function revert(Request $request, Student $student): JsonResponse
    {
        $student->load(['libraryLoans.material', 'libraryAccountabilities.assessment.payments', 'clearances']);

        $row = $student->clearanceFor(LibraryClearance::DEPARTMENT);

        if ($row === null || $row->status === StudentClearance::PENDING) {
            throw ValidationException::withMessages([
                'clearance' => 'There is no Library decision to withdraw for this learner.',
            ]);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:180'],
        ]);

        $was = $row->statusLabel();

        LibraryClearance::write($student, StudentClearance::PENDING, $data['reason'], $request->user());

        // Anything still outstanding re-asserts itself immediately, so the
        // learner does not land in Pending Review holding three library books.
        LibraryClearance::sync($student, $request->user());

        LibraryPortalController::log(
            $student,
            'Library decision withdrawn ('.$was.') — '.$data['reason'],
            'warning',
        );

        return LibraryPortalController::fresh(
            $request,
            $student->fullName().' — Library decision withdrawn.',
            $student,
        );
    }
}
