<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What one applicant owes for the school year, as quoted at the counter.
 *
 * The figures are a snapshot taken when the assessment was drawn up, never
 * re-derived from config — a fee agreement a parent signed must not restate
 * itself the next time MMSC changes its rates.
 */
class AdmissionAssessment extends Model
{
    public const SUBSIDY_ESC = 'esc';

    public const SUBSIDY_SHS_VOUCHER = 'shs_voucher';

    /** @var array<string, string> */
    public const SUBSIDY_LABELS = [
        self::SUBSIDY_ESC => 'ESC Grant',
        self::SUBSIDY_SHS_VOUCHER => 'SHS Voucher',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tuition' => 'integer',
            'other_fees' => 'integer',
            'subsidy_amount' => 'integer',
            'net_tuition' => 'integer',
            'net_total' => 'integer',
            'downpayment_required' => 'integer',
            'installment_count' => 'integer',
            'installment_amount' => 'integer',
            'assessed_at' => 'datetime',
            'cleared_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(AdmissionPayment::class, 'admission_assessment_id');
    }

    public function grossTotal(): int
    {
        return $this->tuition + $this->other_fees;
    }

    public function subsidyLabel(): ?string
    {
        return $this->subsidy_type
            ? (self::SUBSIDY_LABELS[$this->subsidy_type] ?? $this->subsidy_type)
                .($this->shs_voucher_category ? " (Cat. {$this->shs_voucher_category})" : '')
            : null;
    }

    public function planLabel(): string
    {
        return config("mmsc.fees.plans.{$this->payment_plan}.label", ucfirst((string) $this->payment_plan));
    }

    /**
     * Everything received against this assessment. Counted from the payment
     * rows rather than kept as a running total, so a mistaken entry can be
     * deleted without leaving a balance that no receipt accounts for.
     */
    public function totalPaid(): int
    {
        return (int) $this->payments()->sum('amount');
    }

    public function balanceOnDownpayment(): int
    {
        return max(0, $this->downpayment_required - $this->totalPaid());
    }

    /** What is still owed across the rest of the school year. */
    public function outstanding(): int
    {
        return max(0, $this->net_total - $this->totalPaid());
    }

    /**
     * The last instalment, which carries whatever the even split left over.
     *
     * A ₱17,600 balance over three terms is ₱5,866 each with ₱2 unaccounted
     * for; billing that ₱2 on the final term is what makes the fee agreement
     * add up to the amount the parent actually signed for.
     */
    public function finalInstallment(): int
    {
        if ($this->installment_count < 1) {
            return 0;
        }

        $balance = max(0, $this->net_total - $this->downpayment_required);

        return $balance - ($this->installment_amount * ($this->installment_count - 1));
    }

    /** e.g. "3 × ₱5,866 (final ₱5,868)" */
    public function installmentSummary(): ?string
    {
        if ($this->installment_count < 1) {
            return null;
        }

        $standard = '₱'.number_format($this->installment_amount);
        $final = $this->finalInstallment();

        return $this->installment_count.' × '.$standard
            .($final !== $this->installment_amount ? ' (final ₱'.number_format($final).')' : '');
    }

    public function isCleared(): bool
    {
        return $this->cleared_at !== null;
    }

    /** Whether enough has been received to release the applicant to the Registrar. */
    public function isSettledForEnrollment(): bool
    {
        return $this->totalPaid() >= $this->downpayment_required;
    }
}
