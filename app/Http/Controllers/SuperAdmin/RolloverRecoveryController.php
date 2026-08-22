<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EnrollmentCandidate;
use App\Models\RolloverRun;
use App\Support\SuperAdminPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reversing a corrupted or duplicated year-end rollover.
 *
 * **THIS UNDOES DATA. IT NEVER RE-DECIDES A PROMOTION.** That distinction is
 * the entire justification for this screen existing, and it is enforced rather
 * than merely worded:
 *
 * - It removes candidacies **one recorded run created** — nothing else in
 *   `enrollment_candidates`, and never a row from a different run.
 * - It skips any candidacy somebody has acted on. A family that has confirmed
 *   they are returning, one that has declined, and a learner already enrolled
 *   into next year are all *decisions*, not artefacts of a bad run.
 * - It touches no `students` row, no report card, and no `eosy_status`. Whether
 *   a child was promoted is the Adviser's judgement and the Registrar's to
 *   accept; a technical restore of rows is a different act entirely.
 *
 * **The Registrar still owns the rollover.** Cancelling an unconfirmed
 * candidacy inside the normal window is their ordinary operation, on their own
 * screen. This exists for the case theirs cannot serve: the window has closed,
 * or a run went wrong technically and left rows nobody intended.
 *
 * It is the same shape as the rule the permission matrix already enforces —
 * *not even a Super Administrator can be granted grades, promotion or
 * rollover*, because that rule is about the nature of the work rather than who
 * is asking. Reversing rows is not that work.
 */
class RolloverRecoveryController extends Controller
{
    /**
     * Reverse a run.
     *
     * Everything is re-derived inside the transaction rather than trusted from
     * the screen: a family confirming while the page sat open must be caught,
     * which is the same "re-check at the moment of writing" rule the adviser's
     * batch clearance and the section transfer approval already follow.
     */
    public function reverse(Request $request, RolloverRun $run): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:20', 'max:1000'],
        ], [
            'reason.required' => 'Say why this run is being reversed — it goes on the record against your name.',
            'reason.min' => 'Give a real reason. This removes next-year candidacies the school can see.',
        ]);

        if ($run->isReversed()) {
            throw ValidationException::withMessages([
                'reason' => 'This run was already reversed on '.$run->reversed_at->format('M j, Y').'.',
            ]);
        }

        $removed = DB::transaction(function () use ($run, $request, $validated) {
            /*
             * Re-read inside the transaction. Only candidacies still untouched
             * are removed — anything a family or the Registrar has since acted
             * on is a decision and is left exactly where it is.
             */
            $reversible = $run->reversibleCandidates();

            if ($reversible->isEmpty()) {
                return 0;
            }

            EnrollmentCandidate::query()
                ->whereIn('id', $reversible->pluck('id'))
                ->where('status', EnrollmentCandidate::CANDIDATE)
                ->delete();

            $run->forceFill([
                'reversed_at' => now(),
                'reversed_by' => $request->user()->id,
                'reverse_reason' => $validated['reason'],
                'reversed_count' => $reversible->count(),
            ])->save();

            return $reversible->count();
        });

        if ($removed === 0) {
            throw ValidationException::withMessages([
                'reason' => 'Nothing from this run can be reversed — every candidacy it created has since been '
                    .'confirmed, declined or enrolled. Those are decisions, not artefacts of the run.',
            ]);
        }

        $left = $run->actedOnCount();

        AuditLog::record(
            'ROLLOVER RUN REVERSED — '.$run->reference.' ('.$run->from_academic_year.' → '.$run->to_academic_year.'): '
                .$removed.' untouched candidac'.($removed === 1 ? 'y' : 'ies').' removed'
                .($left > 0 ? ', '.$left.' left alone because somebody had acted on them' : '')
                .'. No learner record or promotion result was changed. Reason: '.$validated['reason'],
            'Super Admin — Rollover Recovery',
            'system',
            'warning',
        );

        return response()->json([
            'ok' => true,
            'message' => $removed.' candidac'.($removed === 1 ? 'y' : 'ies').' removed'
                .($left > 0 ? '. '.$left.' were left alone — somebody had already acted on them.' : '.'),
            'rollover' => SuperAdminPresenter::rolloverRuns(),
        ]);
    }
}
