<?php

namespace App\Support;

use App\Models\LibraryLoan;
use App\Models\LibraryMaterial;
use App\Models\Student;
use Illuminate\Support\Carbon;

/**
 * The Library's arithmetic — and none of its rates.
 *
 * Same split as {@see AdmissionAssessor} and {@see WithdrawalCharge}: every
 * peso figure and every day count comes from `config('mmsc.library')`, and this
 * class only composes them. What a school may charge for a lost book is that
 * school's approved policy under DepEd's private-school fee framework, not a
 * constant a developer picked.
 *
 * **Every rate here ships null.** MMSC has not confirmed a fine schedule, so
 * with the config untouched an overdue book produces a *non-monetary*
 * accountability — the learner owes the book, and the system claims no money it
 * was never authorised to claim. Set `overdue_fine_per_day` and the identical
 * event posts a charge to Accounting instead, with nothing else to change.
 */
final class LibraryCirculation
{
    /**
     * When a book borrowed today falls due.
     */
    public static function dueDate(?\DateTimeInterface $from = null): Carbon
    {
        $days = (int) config('mmsc.library.loan_period_days', 7);

        return Carbon::instance(
            $from ? Carbon::instance($from) : now()
        )->startOfDay()->addDays(max(1, $days));
    }

    /**
     * What a late return is assessed at, or null where the school has no fine
     * policy.
     *
     * Null and zero are different answers and the caller must keep them apart:
     * null means "no money is claimed for lateness at all", zero means "the
     * policy applies and it works out to nothing". Only the first should
     * produce a non-monetary accountability.
     */
    public static function overdueFine(LibraryLoan $loan): ?int
    {
        $rate = config('mmsc.library.overdue_fine_per_day');

        if ($rate === null) {
            return null;
        }

        $fine = $loan->daysLate() * (int) $rate;

        $cap = config('mmsc.library.max_overdue_fine');

        if ($cap !== null) {
            $fine = min($fine, (int) $cap);
        }

        return max(0, $fine);
    }

    /**
     * What replacing a lost copy is assessed at, or null where the school has
     * recorded no replacement value for it.
     *
     * A material with no value on file must not have one invented: the learner
     * still owes the book, and the accountability says so without asserting a
     * peso figure nobody approved.
     */
    public static function lostAssessment(LibraryMaterial $material): ?int
    {
        if ($material->replacement_value === null) {
            return null;
        }

        $processing = (int) config('mmsc.library.lost_processing_fee', 0);

        return (int) $material->replacement_value + max(0, $processing);
    }

    /**
     * Whether this learner may borrow right now, and why not if not.
     *
     * A circulation rule, deliberately separate from the clearance one. A
     * learner with an unreturned book is refused a *second* book long before
     * anybody thinks about end-of-year sign-off, and conflating the two would
     * mean a school that relaxes its clearance policy silently relaxes its
     * lending limit too.
     *
     * @return array{allowed: bool, reason: ?string}
     */
    public static function borrowingCheck(Student $student): array
    {
        $student->loadMissing(['libraryLoans.material', 'libraryAccountabilities.assessment.payments']);

        $open = $student->libraryLoans->filter(fn (LibraryLoan $l) => $l->isOutstanding());

        $max = config('mmsc.library.max_loans_per_learner');

        if ($max !== null && $open->count() >= (int) $max) {
            return [
                'allowed' => false,
                'reason' => 'This learner already holds '.$open->count().' of '.$max.' titles allowed at a time.',
            ];
        }

        if (! config('mmsc.library.block_borrowing_when_outstanding', true)) {
            return ['allowed' => true, 'reason' => null];
        }

        $overdue = $open->filter(fn (LibraryLoan $l) => $l->isOverdue());

        if ($overdue->isNotEmpty()) {
            return [
                'allowed' => false,
                'reason' => 'Borrowing is suspended while an item is overdue: '
                    .$overdue->map(fn (LibraryLoan $l) => $l->material?->title)->filter()->implode(', ').'.',
            ];
        }

        $owing = $student->libraryAccountabilities->filter(fn ($a) => $a->isOutstanding());

        if ($owing->isNotEmpty()) {
            return [
                'allowed' => false,
                'reason' => 'Borrowing is suspended while a library accountability is unresolved: '
                    .$owing->map(fn ($a) => $a->administrativeReason())->implode('; ').'.',
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public static function peso(?int $amount): string
    {
        return $amount === null ? '—' : '₱'.number_format($amount);
    }
}
