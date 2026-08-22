<?php

namespace App\Support;

use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\StudentReportCard;
use Illuminate\Support\Collection;

/**
 * Who the Class Adviser can sign off in one sweep at year end, and who they
 * cannot.
 *
 * WHY THIS OFFICE GETS A BATCH SIGN-OFF WHEN THE OTHER FIVE DO NOT. Guidance,
 * the Library, the Canteen, Accounting and the School Head all deliberately
 * have no bulk clear, and the route does not exist in any of them — a test in
 * each asserts it. That rule is right for those offices because their clearance
 * rests on **per-learner obligations that differ**: this learner's unreturned
 * book, that learner's ₱500 balance, another's open guidance case. "Clear
 * everyone eligible" there means "clear everyone the system found no obligation
 * against", which is the silence-is-consent mistake — nobody actually looked.
 *
 * The adviser's clearance is a different kind of thing. It rests on a checklist
 * of **the adviser's own responsibilities for the class** — property collected,
 * records updated, remarks written — which a class adviser genuinely performs
 * once, class-wide, at the end of the year. Making them re-tick the same three
 * boxes forty-two times does not produce forty-two acts of judgement; it
 * produces forty-two clicks and one act of judgement, and the clicking teaches
 * them to stop reading.
 *
 * So the batch keeps the judgement and drops the repetition:
 *
 *   - the adviser must still attest **every** configured checklist item, and
 *     the attestation is stored on each learner's row exactly as the individual
 *     sign-off stores it — the evidence is not weakened, just entered once;
 *   - it clears **eligible learners only**, never "all". Anything the adviser
 *     has to look at individually is held back and named; and
 *   - the exceptions are the point of the screen. A learner missing a final
 *     result, mid-withdrawal, or under a deliberate hold stays pending, and the
 *     adviser handles those few by hand.
 *
 * WHAT MAKES A LEARNER INELIGIBLE is only ever something the *adviser* owns or
 * must see. It is deliberately not "another office has not cleared them" — the
 * adviser signs one row of seven, and waiting on Accounting is not their
 * business. Nor is it the learner's promotion outcome: an academic result and a
 * clearance answer two different questions, and a learner can be Retained and
 * fully cleared, or Promoted with a book still out.
 */
final class AdviserClearance
{
    public const DEPARTMENT = 'adviser';

    /* ---- Why a learner was held back from the sweep ---- */

    public const HELD_EXIT_CASE = 'exit_case';

    public const HELD_LEFT = 'left';

    public const HELD_ON_HOLD = 'on_hold';

    public const HELD_NO_RESULT = 'no_result';

    /**
     * The year-end sweep for one adviser's roster.
     *
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    public static function sweep($students): array
    {
        $eligible = [];
        $exceptions = [];
        $cleared = [];

        foreach ($students as $student) {
            $row = $student->clearanceFor(self::DEPARTMENT);

            if ($row?->status === StudentClearance::CLEARED) {
                $cleared[] = self::brief($student);

                continue;
            }

            $reason = self::ineligibility($student, $row);

            if ($reason === null) {
                $eligible[] = self::brief($student);

                continue;
            }

            $exceptions[] = self::brief($student) + $reason;
        }

        return [
            'eligible' => $eligible,
            'eligible_count' => count($eligible),
            'exceptions' => $exceptions,
            'exception_count' => count($exceptions),
            'cleared' => $cleared,
            'cleared_count' => count($cleared),
            'total' => count($eligible) + count($exceptions) + count($cleared),
            'requires_result' => (bool) config('mmsc.adviser.year_end_requires_result', true),
        ];
    }

    /**
     * Whether one learner may be swept, and why not if not.
     *
     * Returns null when the learner is eligible. Re-derived server-side on
     * every call — the batch endpoint asks this again at the moment it writes,
     * so a result submitted or a withdrawal filed while the screen sat open is
     * caught rather than swept over.
     *
     * @return array<string, string>|null
     */
    public static function ineligibility(Student $student, ?StudentClearance $row = null): ?array
    {
        $row ??= $student->clearanceFor(self::DEPARTMENT);

        // A leaver's clearance is the Exit case, which the adviser handles one
        // at a time with the withdrawal in front of them.
        if ($student->pendingWithdrawal() !== null) {
            return [
                'held' => self::HELD_EXIT_CASE,
                'reason' => 'Withdrawal in progress — clear from the Exit tab',
            ];
        }

        if ($student->hasLeft()) {
            return [
                'held' => self::HELD_LEFT,
                'reason' => 'No longer on the active roster ('.$student->studentStatusLabel().')',
            ];
        }

        // A hold somebody placed deliberately does not lift itself in a sweep.
        if ($row?->status === StudentClearance::UNCLEARED) {
            return [
                'held' => self::HELD_ON_HOLD,
                'reason' => filled($row->reason)
                    ? 'On hold — '.$row->reason
                    : 'On hold — no reason recorded',
            ];
        }

        if (config('mmsc.adviser.year_end_requires_result', true)) {
            $cycle = AcademicTerm::cycleFor($student);
            $card = $student->reportCardFor($student->academic_year, $cycle['term']);

            // Draft is not submitted. A card the adviser is still editing is
            // work in progress, and clearing over it would sign off records the
            // adviser has not finished.
            if ($card === null || $card->status === StudentReportCard::DRAFT) {
                return [
                    'held' => self::HELD_NO_RESULT,
                    'reason' => 'No submitted result for '.$cycle['short'],
                ];
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    private static function brief(Student $student): array
    {
        return [
            'student_id' => $student->id,
            'name' => $student->fullName(),
            'student_no' => $student->student_no,
            'lrn' => $student->lrn,
        ];
    }

    /**
     * The checklist keys the school requires.
     *
     * @return array<int, string>
     */
    public static function checklistKeys(): array
    {
        return collect(config('mmsc.adviser.clearance_checklist', []))->pluck('key')->all();
    }

    /**
     * The labels of any item not attested, for the refusal message.
     *
     * @param  array<string, mixed>  $checklist
     * @return array<int, string>
     */
    public static function missingChecklist(array $checklist): array
    {
        return collect(config('mmsc.adviser.clearance_checklist', []))
            ->reject(fn (array $item) => ! empty($checklist[$item['key']]))
            ->pluck('label')
            ->all();
    }
}
