<?php

namespace App\Http\Controllers\SchoolHead;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Support\AcademicTerm;
use App\Support\RealtimeSync;
use App\Support\SchoolHeadClearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The seventh and final signature.
 *
 * **THIS CONTROLLER WRITES EXACTLY ONE DEPARTMENT ROW: `school_head`.** There is
 * no endpoint here that clears Accounting, the Library, the Canteen, Guidance,
 * the Class Adviser or the Registrar, and there must never be one. The module
 * spec's rule is that the responsible department clears its own requirement; the
 * School Head's authority is to *approve an exception* (which unblocks that
 * department) and then to sign last. A single "clear everything" button would
 * dissolve six offices' accountability into one click.
 *
 * **AND THERE IS NO FORCE CLEAR.** `sign()` refuses while any of the six is
 * outstanding, re-derived server-side whatever the screen showed. The module
 * spec is explicit — a normal sign-off must not be possible over a pending
 * clearance, and the authorised road past a stuck office is an approved
 * escalation, which removes the obligation honestly rather than stepping over
 * it. That is the same shape the Canteen module took, and for the same reason.
 *
 * A sign-off is an act, not a computed default. Six offices clear reads *Ready
 * for Sign-Off*, never *Cleared* — the original mockup treated "no blockers" as
 * already signed, so most of its roster read cleared with nobody having looked.
 */
class SchoolHeadClearanceController extends Controller
{
    /**
     * Issue the School Head clearance.
     *
     * Records the cycle it was issued for, so a Senior High learner cleared for
     * Term 1 is not silently treated as cleared for Term 2 or Term 3.
     */
    public function sign(Request $request, Student $student): JsonResponse
    {
        $student = SchoolHeadPortalController::ownedStudent($request, $student);
        $state = SchoolHeadClearance::state($student);

        if ($state['state'] === SchoolHeadClearance::STATE_CLEARED) {
            throw ValidationException::withMessages([
                'clearance' => 'This learner already carries the School Head sign-off for the '
                    .$state['cycle']['label'].'.',
            ]);
        }

        if (! SchoolHeadClearance::canSign($student)) {
            throw ValidationException::withMessages([
                'clearance' => $state['reason']
                    .'. The responsible office must clear its own requirement — approve an exception for it '
                    .'if the case warrants one. The School Head sign-off cannot be issued over a pending clearance.',
            ]);
        }

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        SchoolHeadClearance::write(
            $student,
            StudentClearance::CLEARED,
            $data['note'] ?? null,
            $request->user(),
            // Stored with the sign-off it justifies: which cycle it covers, and
            // what the six offices actually said at the moment it was issued.
            evidence: [
                'cycle' => $state['cycle']['term'],
                'preceding_cleared' => $state['cleared_count'],
                'preceding_total' => $state['preceding_count'],
                'confirmed_all_offices' => true,
            ],
        );

        SchoolHeadPortalController::log(
            $student,
            'School Head clearance signed off — '.$state['cycle']['cycle_label']
                .' ('.$state['progress_label'].' preceding offices)',
        );

        return SchoolHeadPortalController::fresh(
            $request,
            $student->fullName().' — School Head clearance issued. The Registrar may now proceed.',
            $student,
        );
    }

    /**
     * Withdraw the signature.
     *
     * Warning level and a required reason: a document release or a withdrawal
     * finalization may already have moved on the strength of it, so taking it
     * back is a decision rather than a correction.
     */
    public function revert(Request $request, Student $student): JsonResponse
    {
        $student = SchoolHeadPortalController::ownedStudent($request, $student);

        $row = $student->clearanceFor(SchoolHeadClearance::DEPARTMENT);

        if ($row === null || $row->status !== StudentClearance::CLEARED) {
            throw ValidationException::withMessages([
                'clearance' => 'There is no School Head sign-off to withdraw for this learner.',
            ]);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        SchoolHeadClearance::write(
            $student,
            StudentClearance::PENDING,
            $data['reason'],
            $request->user(),
        );

        SchoolHeadPortalController::log(
            $student,
            'School Head sign-off withdrawn — '.$data['reason'],
            'warning',
        );

        return SchoolHeadPortalController::fresh(
            $request,
            $student->fullName().' — School Head sign-off withdrawn.',
            $student,
        );
    }

    /**
     * Nudge the offices still holding a learner.
     *
     * Deliberately the only thing the School Head can do *to* another office
     * from the monitoring screen. It changes no clearance row anywhere — it
     * fires the office's own real-time topic so the pending item surfaces on
     * their queue, and records that the reminder was sent. A School Head who
     * could clear the office instead would never need to send one.
     */
    public function remind(Request $request, Student $student): JsonResponse
    {
        $student = SchoolHeadPortalController::ownedStudent($request, $student);

        $pending = SchoolHeadClearance::pendingOffices($student);

        if ($pending === []) {
            throw ValidationException::withMessages([
                'clearance' => 'Every preceding office has cleared this learner — there is nobody to remind.',
            ]);
        }

        $labels = collect($pending)->pluck('label');

        foreach ($pending as $office) {
            self::nudge($office['key']);
        }

        SchoolHeadPortalController::log(
            $student,
            'School Head reminder sent to '.$labels->implode(', '),
        );

        return SchoolHeadPortalController::fresh(
            $request,
            'Reminder sent to '.$labels->implode(', ').'.',
            $student,
        );
    }

    /**
     * Refresh the named office's own workspace.
     *
     * Only the offices with a live portal are listed — the Registrar and
     * Accounting sign-off screens are still mockups, so there is nothing
     * authoritative for them to refetch and firing a topic at them would be
     * noise. They pick the item up on their next page load.
     */
    private static function nudge(string $office): void
    {
        match ($office) {
            'adviser' => null, // per-adviser channel; the roster refetch is theirs, not ours to target
            'guidance' => null,
            'library' => RealtimeSync::library([RealtimeSync::LIBRARY_CLEARANCE]),
            'canteen' => RealtimeSync::canteen([RealtimeSync::CANTEEN_CLEARANCE]),
            'accounting' => RealtimeSync::accounting([RealtimeSync::ACCOUNTING_CHARGES]),
            'registrar' => RealtimeSync::registrar([RealtimeSync::STUDENT_RECORDS]),
            default => null,
        };
    }

    /**
     * The applicable cycle for a learner — used by the portal when the School
     * Head switches an SHS learner between terms on screen.
     */
    public function cycle(Request $request, Student $student): JsonResponse
    {
        $student = SchoolHeadPortalController::ownedStudent($request, $student);

        return response()->json(['cycle' => AcademicTerm::cycleFor($student)]);
    }
}
