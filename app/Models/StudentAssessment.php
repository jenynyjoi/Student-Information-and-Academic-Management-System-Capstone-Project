<?php

namespace App\Models;

use App\Support\AdmissionAssessor;
use App\Support\StudentLedger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * The school's bill to one enrolled learner for one school year.
 *
 * Distinct from {@see AdmissionAssessment}, which is an *applicant's* enrollment
 * quote and gates `payment_cleared` on an application. By the time this exists
 * the learner is on the roster and has no live application; the two share the
 * receipt book and nothing else.
 *
 * **A DRAFT IS NOT A BILL.** Only `finalized` contributes to a balance, to
 * {@see StudentLedger} or to a clearance. A half-prepared
 * assessment that already showed up as money owed would put a figure nobody had
 * agreed in front of the Registrar, and the family, before the Cashier had
 * finished typing it.
 *
 * NOTHING ABOUT THE TOTAL IS STORED — `total()`, `amountPaid()` and `balance()`
 * all derive from the line items and live allocations, the same rule
 * {@see AccountingCharge} follows.
 */
class StudentAssessment extends Model
{
    public const DRAFT = 'draft';

    public const FINALIZED = 'finalized';

    public const VOIDED = 'voided';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::DRAFT => 'Draft',
        self::FINALIZED => 'Assessed',
        self::VOIDED => 'Voided',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::DRAFT => ['bg' => '#f1f5f9', 'fg' => '#475569'],
        self::FINALIZED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::VOIDED => ['bg' => '#f1f5f9', 'fg' => '#94a3b8'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'subsidy_amount' => 'integer',
            'finalized_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StudentAssessmentItem::class);
    }

    public function assessedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /* ------------------------------------------------------------------
     | State
     |------------------------------------------------------------------ */

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function isFinalized(): bool
    {
        return $this->status === self::FINALIZED;
    }

    public function isVoided(): bool
    {
        return $this->status === self::VOIDED;
    }

    /** Whether this assessment actually represents money owed. */
    public function isLive(): bool
    {
        return $this->status === self::FINALIZED;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::DRAFT];
    }

    /* ------------------------------------------------------------------
     | Money — all derived
     |------------------------------------------------------------------ */

    /**
     * Everything charged, before discounts.
     */
    public function grossTotal(): int
    {
        return (int) $this->items
            ->filter(fn (StudentAssessmentItem $i) => $i->sign() > 0)
            ->sum('amount');
    }

    /** Everything taken off — subsidies, scholarships, adjustments. */
    public function discountTotal(): int
    {
        return (int) $this->items
            ->filter(fn (StudentAssessmentItem $i) => $i->sign() < 0)
            ->sum('amount');
    }

    /**
     * What the family owes for the year.
     *
     * Floored at zero: a discount larger than the charges zeroes a bill but
     * never turns into change the school hands back, exactly as
     * {@see AdmissionAssessor} caps the SHS voucher.
     */
    public function total(): int
    {
        return max(0, $this->grossTotal() - $this->discountTotal());
    }

    /** @return Collection<int, StudentAssessmentItem> */
    public function payableItems(): Collection
    {
        return $this->items->filter(fn (StudentAssessmentItem $i) => $i->sign() > 0)->values();
    }

    public function amountPaid(): int
    {
        return (int) $this->payableItems()->sum(fn (StudentAssessmentItem $i) => $i->amountPaid());
    }

    public function balance(): int
    {
        return (int) $this->payableItems()->sum(fn (StudentAssessmentItem $i) => $i->balance());
    }

    public function isSettled(): bool
    {
        return $this->balance() <= 0;
    }

    /* ------------------------------------------------------------------
     | Plans
     |------------------------------------------------------------------ */

    public function planLabel(): string
    {
        return (string) config("mmsc.fees.plans.{$this->payment_plan}.label", $this->payment_plan);
    }

    public function installmentCount(): int
    {
        return (int) config("mmsc.fees.plans.{$this->payment_plan}.installments", 0);
    }

    /** @return array<string, string> */
    public static function planOptions(): array
    {
        return collect(config('mmsc.fees.plans', []))
            ->map(fn (array $plan) => (string) $plan['label'])
            ->all();
    }
}
