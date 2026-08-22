<?php

namespace App\Support;

use App\Models\FeeSetting;
use App\Models\Student;
use App\Models\StudentAssessmentItem;

/**
 * Proposes the line items for an enrolled learner's annual assessment.
 *
 * Knows the arithmetic, never the rates — every peso comes from
 * `config('mmsc.fees')`, the same split {@see AdmissionAssessor},
 * {@see WithdrawalCharge} and {@see LibraryCirculation} already follow. Tuition
 * and miscellaneous fees change every school year; this code should not.
 *
 * **WHAT THIS RETURNS IS A PROPOSAL, NOT A BILL.** Nothing here writes, nothing
 * here finalizes, and nothing anywhere calls it automatically. The Cashier
 * opens an assessment, reviews the proposed lines, edits or adds to them, and
 * finalizes — which is the act that makes it money owed. Batch import
 * deliberately does not touch this: an SF1 register carries no financial
 * assessment, so generating a ₱50,000 bill because a learner's name appeared on
 * a class list would be quoting a figure nobody at the school agreed.
 *
 * IT IS ALSO SEPARATE FROM {@see AdmissionAssessor} ON PURPOSE, though the two
 * read the same fee table. That one prices an *applicant's* entry — a
 * down payment, an instalment schedule, and a `payment_cleared` gate on an
 * application. This one prices a *learner's year*. Merging them would give one
 * class two sets of rules about who it is talking to.
 */
final class StudentAssessor
{
    /**
     * The line items the school would normally charge this learner.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function propose(Student $student): array
    {
        $items = [];
        $order = 0;

        $tuition = self::tuitionFor($student->grade_level);

        if ($tuition > 0) {
            $items[] = [
                'category' => StudentAssessmentItem::TUITION,
                'label' => 'Tuition Fee — '.$student->grade_level,
                'amount' => $tuition,
                'note' => null,
                'sort_order' => $order += 10,
            ];
        }

        $misc = self::miscellaneousFor($student->grade_level);

        if ($misc > 0) {
            $items[] = [
                'category' => StudentAssessmentItem::MISCELLANEOUS,
                'label' => 'Miscellaneous Fee',
                'amount' => $misc,
                'note' => null,
                'sort_order' => $order += 10,
            ];
        }

        /*
         * Any other authorised school fee the school has configured. Ships
         * empty — MMSC has approved no list, and a fee that appeared on every
         * learner's bill because a config file mentioned it is exactly the
         * "SOA nobody quoted" this module exists to avoid.
         */
        foreach ((array) config('mmsc.accounting.ledger.common_items', []) as $item) {
            $amount = (int) ($item['amount'] ?? 0);

            if ($amount <= 0) {
                continue;
            }

            $items[] = [
                'category' => $item['category'] ?? StudentAssessmentItem::OTHER,
                'label' => (string) ($item['label'] ?? 'Other School Fee'),
                'amount' => $amount,
                'note' => $item['note'] ?? null,
                'sort_order' => $order += 10,
            ];
        }

        return $items;
    }

    /**
     * Tuition for a grade, or zero where the school has published no rate.
     *
     * Zero rather than a guess: a grade level with no configured tuition means
     * the school has not set one, and inventing a figure from a neighbouring
     * grade would put a number on a bill that nobody approved. The Cashier sees
     * the line missing and types the real one.
     */
    /**
     * The school year these rates belong to.
     *
     * An enrolled learner is always being assessed for the year the school is
     * currently in, which is what Admin's fee table is keyed by.
     */
    private static function year(): string
    {
        return (string) config('mmsc.academic_year', '');
    }

    public static function tuitionFor(?string $gradeLevel): int
    {
        if (blank($gradeLevel)) {
            return 0;
        }

        return (int) (SchoolGovernance::fee(self::year(), FeeSetting::TUITION, (string) $gradeLevel)
            ?? config("mmsc.fees.tuition.{$gradeLevel}", 0));
    }

    /**
     * Miscellaneous fees, charged per band rather than per grade — which is how
     * `mmsc.fees.other_fees` is keyed.
     */
    public static function miscellaneousFor(?string $gradeLevel): int
    {
        $band = self::bandFor($gradeLevel);

        if ($band === null) {
            return 0;
        }

        return (int) (SchoolGovernance::fee(self::year(), FeeSetting::OTHER_FEES, $band)
            ?? config("mmsc.fees.other_fees.{$band}", 0));
    }

    /**
     * elem / jhs / shs for a "Grade N" label.
     *
     * Grade 1–6 Elementary, 7–10 Junior High, 11–12 Senior High. MMSC runs no
     * Kinder, so nothing below Grade 1 resolves.
     */
    public static function bandFor(?string $gradeLevel): ?string
    {
        if (blank($gradeLevel)) {
            return null;
        }

        $n = (int) filter_var($gradeLevel, FILTER_SANITIZE_NUMBER_INT);

        return match (true) {
            $n >= 1 && $n <= 6 => 'elem',
            $n >= 7 && $n <= 10 => 'jhs',
            $n >= 11 && $n <= 12 => 'shs',
            default => null,
        };
    }

    /**
     * Whether the school has published rates for this grade at all.
     *
     * Surfaced so the assessment screen can say *"no tuition rate is configured
     * for Grade 11 — set `mmsc.fees.tuition` or enter the amount by hand"*
     * rather than proposing a ₱0 bill that looks finished: "the school has not
     * set a rate" and "the rate is zero" are different facts, and rendering
     * them alike is how a learner goes unbilled.
     */
    public static function isConfigured(?string $gradeLevel): bool
    {
        return self::tuitionFor($gradeLevel) > 0;
    }

    /**
     * The proposal's total, for the preview above the line items.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public static function totalOf(array $items): int
    {
        $categories = (array) config('mmsc.accounting.ledger.categories', []);

        return array_reduce($items, function (int $carry, array $item) use ($categories): int {
            $sign = (int) ($categories[$item['category']]['sign'] ?? 1);

            return $carry + ($sign * (int) $item['amount']);
        }, 0);
    }
}
