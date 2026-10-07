<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use App\Models\AdmissionAssessment;
use App\Models\FeeSetting;

/**
 * Turns an application into the numbers the Cashier quotes at the counter.
 *
 * This class knows the arithmetic, never the rates — every peso figure comes
 * from `config('mmsc.fees')`, because tuition, subsidies and the down-payment
 * share are school policy that changes each year.
 *
 * The result is only a *proposal*: the Cashier reviews it, may correct the
 * entry grade or the voucher category, and may switch the payment plan at the
 * parent's request before anything is saved.
 */
final class AdmissionAssessor
{
    /**
     * Draw up (or re-draw) the assessment for an application.
     *
     * @param  array<string, mixed>  $overrides  grade_label, payment_plan,
     *                                           shs_voucher_category, downpayment_required
     * @return array<string, mixed>
     */
    public static function compute(AdmissionApplication $application, array $overrides = []): array
    {
        $grade = $overrides['grade_label'] ?? self::entryGrade($application);
        $plan = $overrides['payment_plan'] ?? config('mmsc.fees.default_plan', 'quarterly');

        /*
         * The rate the school configured for the year this application belongs
         * to, falling back to the config table when Admin has set none. The
         * application's own year rather than today's: an application filed for
         * next year is assessed at next year's rates.
         */
        $year = (string) ($application->academic_year ?: config('mmsc.academic_year', ''));

        $tuition = (int) (SchoolGovernance::fee($year, FeeSetting::TUITION, $grade)
            ?? config("mmsc.fees.tuition.{$grade}", 0));
        $otherFees = (int) (SchoolGovernance::fee($year, FeeSetting::OTHER_FEES, (string) $application->grade_level)
            ?? config("mmsc.fees.other_fees.{$application->grade_level}", 0));

        [$subsidyType, $subsidyAmount, $category] = self::subsidy($application, $tuition, $overrides);

        // A subsidy can zero the tuition but never turn into change: the SHS
        // voucher is a discount off tuition, not a payment to the family.
        $netTuition = max(0, $tuition - $subsidyAmount);
        $netTotal = $netTuition + $otherFees;

        $installments = (int) config("mmsc.fees.plans.{$plan}.installments", 0);

        // Annual is a one-time settlement of the full net bill. Do not let a
        // stale/manual down-payment value from the form turn it back into an
        // installment-style enrollment amount.
        $downpayment = $plan === 'annual'
            ? $netTotal
            : ($overrides['downpayment_required']
                ?? self::downpayment($plan, $netTuition, $otherFees, $netTotal, $subsidyType));

        $downpayment = min((int) $downpayment, $netTotal);

        // Whatever the enrollment payment leaves behind, split evenly. The
        // stored figure is the standard instalment; the remainder rides on the
        // last one (see AdmissionAssessment::finalInstallment) so the parts
        // always sum back to the balance instead of leaving a few pesos that
        // nobody is ever billed for.
        $balance = max(0, $netTotal - $downpayment);
        $installmentAmount = $installments > 0 ? intdiv($balance, $installments) : 0;

        return [
            'grade_label' => $grade,
            'tuition' => $tuition,
            'other_fees' => $otherFees,
            'subsidy_type' => $subsidyType,
            'subsidy_amount' => $subsidyAmount,
            'shs_voucher_category' => $category,
            'net_tuition' => $netTuition,
            'net_total' => $netTotal,
            'payment_plan' => $plan,
            'downpayment_required' => $downpayment,
            'installment_count' => $balance > 0 ? $installments : 0,
            'installment_amount' => $installmentAmount,
        ];
    }

    /**
     * What the Cashier collects at enrollment.
     *
     * Annual settles the year outright. Every other plan takes 100% of the
     * other fees plus a share of the net tuition — except where the subsidy
     * waives that share, which is why an ESC grantee walks away having paid
     * only their miscellaneous fees.
     */
    private static function downpayment(string $plan, int $netTuition, int $otherFees, int $netTotal, ?string $subsidyType): int
    {
        if ($plan === 'annual') {
            return $netTotal;
        }

        $waived = in_array($subsidyType, (array) config('mmsc.fees.downpayment_waived_for', []), true);

        if ($waived || $netTuition === 0) {
            return $otherFees;
        }

        $share = (float) config('mmsc.fees.tuition_downpayment_percent', 0.20);

        return $otherFees + (int) round($netTuition * $share);
    }

    /**
     * Which subsidy applies, and how much of it.
     *
     * Keyed off what the applicant declared in the Step 1 subsidy section and
     * matched by exact voucher key — "Private JHS Non-ESC Graduate (QVA
     * Applicant)" contains the substring "ESC", so a naive check misfiles a
     * voucher applicant as an ESC grantee and hands them the wrong discount.
     *
     * @param  array<string, mixed>  $overrides
     * @return array{0: ?string, 1: int, 2: ?string}
     */
    private static function subsidy(AdmissionApplication $application, int $tuition, array $overrides): array
    {
        if ($application->voucher_status !== 'yes' || blank($application->voucher_type)) {
            return [null, 0, null];
        }

        $kind = AdmissionApplication::VOUCHER_TYPES[$application->voucher_type] ?? null;

        if ($kind === 'esc') {
            $year = (string) config('mmsc.academic_year', '');

            return [
                AdmissionAssessment::SUBSIDY_ESC,
                (int) (SchoolGovernance::fee($year, FeeSetting::SUBSIDY, 'esc') ?? config('mmsc.fees.subsidies.esc', 0)),
                null,
            ];
        }

        if ($kind === 'voucher') {
            $category = $overrides['shs_voucher_category']
                ?? config('mmsc.fees.subsidies.shs_voucher_category', 'ABC');

            $cap = (int) config("mmsc.fees.subsidies.shs_voucher.{$category}", 0);

            // The voucher is capped at the tuition it is discounting.
            return [AdmissionAssessment::SUBSIDY_SHS_VOUCHER, min($cap, $tuition), $category];
        }

        return [null, 0, null];
    }

    /**
     * The specific grade being entered.
     *
     * The application form only captures a band (elem/jhs/shs) plus, for
     * transferees, the last grade completed — so a new applicant enters at the
     * foot of their band and a transferee enters the year after whatever they
     * finished. The Cashier can correct it; this is a starting point, not a
     * ruling.
     */
    public static function entryGrade(AdmissionApplication $application): string
    {
        if ($application->source === 'balik_aral' && filled($application->balik_aral_grade)) {
            return $application->balik_aral_grade;
        }
        if ($application->applicant_type === 'transferee' && filled($application->last_grade_completed)) {
            $completed = (int) filter_var($application->last_grade_completed, FILTER_SANITIZE_NUMBER_INT);

            if ($completed >= 1 && $completed < 12) {
                return 'Grade '.($completed + 1);
            }
        }

        return match ($application->grade_level) {
            'elem' => 'Grade 1',
            'jhs' => 'Grade 7',
            'shs' => 'Grade 11',
            default => 'Grade 1',
        };
    }

    /**
     * The grades the Cashier may pick from, limited to the applicant's own
     * band — an Elementary applicant is not silently re-assessed at SHS rates.
     *
     * @return array<int, string>
     */
    public static function gradeOptions(AdmissionApplication $application): array
    {
        $range = match ($application->grade_level) {
            'elem' => range(1, 6),
            'jhs' => range(7, 10),
            'shs' => range(11, 12),
            default => range(1, 12),
        };

        return array_map(fn (int $n) => 'Grade '.$n, $range);
    }

    /** @return array<int, array{value: string, label: string, installments: int}> */
    public static function planOptions(): array
    {
        return collect(config('mmsc.fees.plans', []))
            ->map(fn (array $plan, string $key) => [
                'value' => $key,
                'label' => $plan['label'],
                'installments' => $plan['installments'],
            ])
            ->values()
            ->all();
    }
}
