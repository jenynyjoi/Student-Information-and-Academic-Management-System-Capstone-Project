<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One learner's canteen account for one school year.
 *
 * **NO BALANCE IS STORED.** It is summed from the transactions on every read —
 * the same rule the Accounting charge ledger follows. A stored running total
 * is the classic till bug: void one mis-rung meal and the total disagrees with
 * the tape, with nothing to say which is right.
 *
 * THE DISTINCTION THIS CLASS EXISTS TO PROTECT: **a prepaid credit is not a
 * debt.** A family that loaded ₱500 and has eaten ₱200 of it is owed ₱300 by
 * the school, not the other way round. {@see outstanding()} therefore floors at
 * zero and {@see credit()} reports the other side separately, so a learner in
 * credit can never appear on a clearance screen as though they owed something.
 */
class CanteenAccount extends Model
{
    public const CHARGE = 'charge';

    public const PREPAID = 'prepaid';

    public const ACTIVE = 'active';

    public const CLOSED = 'closed';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'credit_limit' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CanteenTransaction::class);
    }

    public function adjustmentRequests(): HasMany
    {
        return $this->hasMany(CanteenAdjustmentRequest::class);
    }

    /**
     * The signed running balance. Positive is owed to the school, negative is
     * credit the school is holding for the family.
     */
    public function balance(): int
    {
        return (int) $this->transactions->sum(fn (CanteenTransaction $t) => $t->signedAmount());
    }

    /** What the learner actually owes — never negative. */
    public function outstanding(): int
    {
        return max(0, $this->balance());
    }

    /** Unused prepaid credit. The school's liability, not the family's. */
    public function credit(): int
    {
        return max(0, -$this->balance());
    }

    public function totalCharges(): int
    {
        return (int) $this->transactions
            ->where('kind', CanteenTransaction::CHARGE)
            ->reject(fn (CanteenTransaction $t) => $t->isVoided())
            ->sum('amount');
    }

    public function totalSettled(): int
    {
        return (int) $this->transactions
            ->whereIn('kind', [CanteenTransaction::PAYMENT, CanteenTransaction::TOPUP])
            ->reject(fn (CanteenTransaction $t) => $t->isVoided())
            ->sum('amount');
    }

    public function typeLabel(): string
    {
        return config('mmsc.canteen.account_types')[$this->type] ?? 'Charge account';
    }

    /**
     * How much more the counter will let this account run up, or null for no
     * limit. The per-account figure wins over the school default, so a family
     * on a tighter arrangement can be held to it.
     */
    public function creditLimit(): ?int
    {
        return $this->credit_limit ?? config('mmsc.canteen.credit_limit');
    }

    /**
     * Whether another charge of this size may be rung up.
     *
     * A counter rule, deliberately not the clearance rule — that one lives in
     * App\Support\CanteenClearance. A learner over their limit is refused a
     * meal today; whether that holds their exit clearance is a separate
     * question the school answers separately.
     *
     * @return array{allowed: bool, reason: ?string}
     */
    public function canCharge(int $amount): array
    {
        if ($this->status === self::CLOSED) {
            return ['allowed' => false, 'reason' => 'This canteen account is closed.'];
        }

        $limit = $this->creditLimit();

        if ($limit === null) {
            return ['allowed' => true, 'reason' => null];
        }

        $after = $this->balance() + $amount;

        if ($after > $limit) {
            return [
                'allowed' => false,
                'reason' => 'This would take the account to '.self::peso($after)
                    .', past its '.self::peso($limit).' credit limit.',
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public static function peso(int $amount): string
    {
        return ($amount < 0 ? '-₱' : '₱').number_format(abs($amount));
    }

    /**
     * The account for a learner, created on first use.
     *
     * Opened lazily rather than seeded for every enrollee: a learner who has
     * never bought anything has no canteen account, and a screen full of empty
     * accounts would make the ones that matter harder to find.
     */
    public static function openFor(Student $student): self
    {
        return static::firstOrCreate(
            ['student_id' => $student->id, 'academic_year' => $student->academic_year],
            [
                'type' => (string) config('mmsc.canteen.default_account_type', self::CHARGE),
                'status' => self::ACTIVE,
            ],
        );
    }

    /** @return array<string, string> */
    public static function types(): array
    {
        return (array) config('mmsc.canteen.account_types', []);
    }
}
