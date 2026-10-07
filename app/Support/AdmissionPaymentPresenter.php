<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use App\Models\AdmissionAssessment;
use App\Models\AdmissionPayment;

/**
 * The Cashier's view of an applicant: what they owe, what they have paid, and
 * whether that is enough to release them back to the Registrar.
 *
 * A third presenter alongside the Registrar's and the applicant's, for the
 * same reason those two are separate — the Finance window asks a different
 * question of the same application than either of them does.
 */
final class AdmissionPaymentPresenter
{
    /** @return array<string, mixed> */
    public static function application(AdmissionApplication $application): array
    {
        $assessment = $application->assessment;
        $paid = (int) $application->payments->sum('amount');

        return [
            'id' => $application->id,
            'reference_code' => $application->reference_code,
            'name' => StudentText::uppercase($application->full_name ?: ($application->google_name ?: 'Applicant')),
            'level' => AdmissionApplication::GRADE_LEVELS[$application->grade_level] ?? '—',
            'grade_band' => $application->grade_level,
            'type' => $application->source === 'balik_aral' ? 'Returning' : (AdmissionApplication::APPLICANT_TYPES[$application->applicant_type] ?? '—'),
            'is_returning' => $application->source === 'balik_aral',
            'guardian' => StudentText::uppercase($application->guardian_name),
            'guardian_email' => $application->guardian_email ?: $application->google_email,

            'review_status' => $application->review_status,
            'status_label' => $application->reviewStatusLabel(),
            'chip_bg' => $application->reviewStatusColor()['bg'],
            'chip_fg' => $application->reviewStatusColor()['fg'],
            'onsite_verified' => $application->onsite_verified_at?->format('M j, Y'),

            // Options the Cashier may change before saving the assessment.
            'grade_options' => AdmissionAssessor::gradeOptions($application),
            'plan_options' => collect(AdmissionAssessor::planOptions())
                ->map(function (array $plan) use ($application, $assessment): array {
                    $plan['required_at_enrollment'] = AdmissionAssessor::compute($application, array_filter([
                        'grade_label' => $assessment?->grade_label,
                        'payment_plan' => $plan['value'],
                        'shs_voucher_category' => $assessment?->shs_voucher_category,
                    ], fn ($value) => $value !== null))['downpayment_required'];

                    return $plan;
                })
                ->all(),
            'voucher_categories' => array_keys((array) config('mmsc.fees.subsidies.shs_voucher', [])),
            'declared_subsidy' => $application->voucher_status === 'yes' ? $application->voucher_type : null,

            'assessment' => $assessment ? self::assessment($assessment, $paid) : null,
            // What the assessment *would* say if drawn up now — lets the screen
            // show figures before anything is committed.
            'proposed' => $assessment ? null : self::money(AdmissionAssessor::compute($application)),

            'payments' => $application->payments->map(fn (AdmissionPayment $p) => [
                'id' => $p->id,
                'or_number' => $p->or_number,
                // Only today's entries can be voided, so the button knows.
                'voidable' => $p->paid_at?->isToday() ?? false,
                'amount' => $p->amount,
                'amount_label' => self::peso($p->amount),
                'method' => $p->method,
                'reference' => $p->reference,
                'particular' => $p->particular,
                'paid_at' => $p->paid_at?->format('M j, Y'),
                'remarks' => $p->remarks,
            ])->all(),

            'total_paid' => $paid,
            'total_paid_label' => self::peso($paid),

            'can' => [
                'assess' => $application->review_status === AdmissionApplication::REVIEW_AWAITING_PAYMENT,
                'record_payment' => $application->review_status === AdmissionApplication::REVIEW_AWAITING_PAYMENT
                    && $assessment !== null,
                // Clearing is what hands the applicant back to the Registrar,
                // so it needs the enrollment payment actually satisfied.
                'clear' => $application->review_status === AdmissionApplication::REVIEW_AWAITING_PAYMENT
                    && $assessment !== null
                    && $assessment->isSettledForEnrollment(),
            ],
            'cleared' => $application->review_status !== AdmissionApplication::REVIEW_AWAITING_PAYMENT,
        ];
    }

    /** @return array<string, mixed> */
    private static function assessment(AdmissionAssessment $a, int $paid): array
    {
        $shortfall = max(0, $a->downpayment_required - $paid);

        return self::money([
            'grade_label' => $a->grade_label,
            'tuition' => $a->tuition,
            'other_fees' => $a->other_fees,
            'gross_total' => $a->grossTotal(),
            'subsidy_type' => $a->subsidy_type,
            'subsidy_label' => $a->subsidyLabel(),
            'subsidy_amount' => $a->subsidy_amount,
            'shs_voucher_category' => $a->shs_voucher_category,
            'net_tuition' => $a->net_tuition,
            'net_total' => $a->net_total,
            'payment_plan' => $a->payment_plan,
            'plan_label' => $a->planLabel(),
            'downpayment_required' => $a->downpayment_required,
            'installment_count' => $a->installment_count,
            'installment_amount' => $a->installment_amount,
            'installment_summary' => $a->installmentSummary(),
            'outstanding' => max(0, $a->net_total - $paid),
            'shortfall' => $shortfall,
            'settled' => $shortfall === 0,
            'remarks' => $a->remarks,
            'assessed_at' => $a->assessed_at?->format('M j, Y'),
            'cleared_at' => $a->cleared_at?->format('M j, Y'),
        ]);
    }

    /**
     * Add a formatted twin for every peso amount, so the view never has to
     * format money itself and every screen shows it the same way.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function money(array $row): array
    {
        foreach ($row as $key => $value) {
            if (is_int($value) && ! in_array($key, ['installment_count'], true)) {
                $row[$key.'_label'] = self::peso($value);
            }
        }

        return $row;
    }

    public static function peso(int $amount): string
    {
        return '₱'.number_format($amount);
    }
}
