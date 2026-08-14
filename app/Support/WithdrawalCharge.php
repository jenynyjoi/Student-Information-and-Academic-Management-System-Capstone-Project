<?php

namespace App\Support;

use App\Models\Student;
use Carbon\Carbon;
use DateTimeInterface;

/**
 * What a withdrawing family may be charged, under Art. XIII Sec. 66 of the
 * Manual of Regulations for Private Schools.
 *
 * The rule keys off *when the written withdrawal is filed*, measured from the
 * first day of classes — not off how many days the learner actually attended.
 * A family that files in week one owes 10% whether or not the child ever sat
 * in the room, and that is deliberate on DepEd's part: the school committed a
 * slot and a teacher for the year.
 *
 * This class knows the arithmetic and never the rates. Every figure comes from
 * `config('mmsc.withdrawal')` and `config('mmsc.fees')`, because both change
 * every school year and the code should not.
 *
 * What it returns is what the school *may* charge. Finance can still waive or
 * discount it, so nothing here posts to a ledger — the Registrar is shown the
 * figure, and it is snapshotted onto the withdrawal record as quoted.
 */
final class WithdrawalCharge
{
    /**
     * @return array{amount: int, percent: float, band: string, basis: string, chargeable: int, classes_open_at: ?string}
     */
    public static function for(Student $student, DateTimeInterface|string $effectiveDate): array
    {
        $date = Carbon::parse($effectiveDate)->startOfDay();
        $opens = self::classesOpenAt();
        $band = self::band($date, $opens);

        // The full-year fees the percentage applies to. The assessment drawn up
        // at the cashier's window is authoritative when one exists — it is what
        // the family actually signed — and the fee table is the fallback.
        $chargeable = self::chargeableFees($student);

        $percent = (float) $band['percent'];

        return [
            'amount' => (int) round($chargeable * $percent / 100),
            'percent' => $percent,
            'band' => $band['label'],
            'basis' => self::basis($opens),
            'chargeable' => $chargeable,
            'classes_open_at' => $opens?->format('M j, Y'),
        ];
    }

    /**
     * @return array{within_days: ?int, percent: int|float, label: string}
     */
    private static function band(Carbon $date, ?Carbon $opens): array
    {
        $bands = (array) config('mmsc.withdrawal.bands', []);

        if ($bands === []) {
            return ['within_days' => null, 'percent' => 0, 'label' => 'No withdrawal charge configured'];
        }

        // Without a start of classes there is no clock to measure against, so
        // nothing is chargeable — better than quoting a family a figure derived
        // from a date the school never set.
        if ($opens === null) {
            return ['within_days' => 0, 'percent' => 0, 'label' => 'Start of classes not set'];
        }

        $daysIn = (int) $opens->diffInDays($date, false);

        if ($daysIn < 0) {
            return $bands[0];
        }

        foreach ($bands as $band) {
            if ($band['within_days'] === null) {
                return $band;
            }

            // Day 0 is the first day of classes, so "within the first week" is
            // days 0-6 against a `within_days` of 7.
            if ($band['within_days'] > 0 && $daysIn < $band['within_days']) {
                return $band;
            }
        }

        return end($bands);
    }

    /**
     * The year's fees the percentage is taken from.
     *
     * Net of any ESC or voucher subsidy: a school cannot charge a family a
     * share of money DepEd paid on their behalf.
     */
    private static function chargeableFees(Student $student): int
    {
        $assessment = $student->application?->assessment;

        if ($assessment !== null) {
            return (int) $assessment->net_total;
        }

        return (int) (config('mmsc.fees.tuition.'.$student->grade_level, 0));
    }

    private static function classesOpenAt(): ?Carbon
    {
        $value = config('mmsc.withdrawal.classes_open_at');

        return blank($value) ? null : Carbon::parse($value)->startOfDay();
    }

    private static function basis(?Carbon $opens): string
    {
        $basis = (string) config('mmsc.withdrawal.basis', '');

        return $opens === null
            ? $basis
            : $basis.' · classes opened '.$opens->format('M j, Y');
    }

    /** Whether this reason means Transferred Out rather than Withdrawn. */
    public static function outcomeFor(string $reason): string
    {
        return in_array($reason, (array) config('mmsc.withdrawal.transfer_reasons', []), true)
            ? Student::TRANSFERRED_OUT
            : Student::WITHDRAWN;
    }
}
