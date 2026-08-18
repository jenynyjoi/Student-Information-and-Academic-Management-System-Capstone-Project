<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * One event at the canteen counter.
 *
 * **The amount is always stored positive.** Which way it moves the balance is
 * decided by {@see direction()} from `kind`, so a sign slipped into the amount
 * cannot silently invert a transaction — a mis-typed `-500` payment would
 * otherwise read as a ₱500 charge and the family would be chased for money they
 * had just handed over.
 *
 * `adjustment` is the one kind the Canteen cannot post. It is written only when
 * Accounting approves a {@see CanteenAdjustmentRequest}, which is what stops a
 * cashier at the canteen writing off a balance they are responsible for
 * collecting.
 */
class CanteenTransaction extends Model
{
    public const CHARGE = 'charge';

    public const PAYMENT = 'payment';

    public const TOPUP = 'topup';

    public const REFUND = 'refund';

    public const ADJUSTMENT = 'adjustment';

    /** @var array<string, string> */
    public const KIND_LABELS = [
        self::CHARGE => 'Meal / food charge',
        self::PAYMENT => 'Payment',
        self::TOPUP => 'Top-up',
        self::REFUND => 'Refund',
        self::ADJUSTMENT => 'Adjustment',
    ];

    /**
     * What the Canteen may post at the counter.
     *
     * `adjustment` is absent on purpose — see the class docblock.
     *
     * @var array<int, string>
     */
    public const COUNTER_KINDS = [self::CHARGE, self::PAYMENT, self::TOPUP, self::REFUND];

    /** @var array<string, array{bg: string, fg: string}> */
    public const KIND_COLORS = [
        self::CHARGE => ['bg' => '#fff7ed', 'fg' => '#c2410c'],
        self::PAYMENT => ['bg' => '#f0fdf4', 'fg' => '#15803d'],
        self::TOPUP => ['bg' => '#eff6ff', 'fg' => '#0d4c8f'],
        self::REFUND => ['bg' => '#fdf4ff', 'fg' => '#a21caf'],
        self::ADJUSTMENT => ['bg' => '#f1f5f9', 'fg' => '#475569'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'transacted_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CanteenAccount::class, 'canteen_account_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(AccountingCharge::class, 'accounting_charge_id');
    }

    /**
     * +1 increases what the learner owes, -1 reduces it.
     *
     * A refund is money handed back out of prepaid credit, so it *increases*
     * the balance — the school is holding less of the family's money than it
     * was. That is the one direction here people get backwards.
     */
    public function direction(): int
    {
        return match ($this->kind) {
            self::CHARGE, self::REFUND => 1,
            self::PAYMENT, self::TOPUP => -1,

            // An adjustment always reduces what is owed: it is a correction
            // Accounting approved or a balance the school wrote off. Nothing
            // in this module raises a debt except a meal actually served.
            self::ADJUSTMENT => -1,
            default => 0,
        };
    }

    /** What this row contributes to the running balance. */
    public function signedAmount(): int
    {
        return $this->isVoided() ? 0 : $this->direction() * $this->amount;
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * Same-day only, exactly as an Accounting receipt.
     *
     * Anything older goes through a correction request Accounting decides —
     * a canteen that could rewrite last week's tape is a canteen whose tape
     * proves nothing.
     */
    public function isVoidable(): bool
    {
        return ! $this->isVoided()
            && $this->kind !== self::ADJUSTMENT
            && $this->transacted_at?->isToday() === true;
    }

    public function kindLabel(): string
    {
        return self::KIND_LABELS[$this->kind] ?? 'Transaction';
    }

    /** @return array{bg: string, fg: string} */
    public function kindColor(): array
    {
        return self::KIND_COLORS[$this->kind] ?? self::KIND_COLORS[self::ADJUSTMENT];
    }

    /**
     * Whether this transaction was cash across the counter.
     *
     * Only these count toward "Today's Collections" — a charge is a meal
     * served, not money taken, and folding the two together would report the
     * canteen as having collected what it has actually only lent.
     */
    public function isCollection(): bool
    {
        return ! $this->isVoided() && in_array($this->kind, [self::PAYMENT, self::TOPUP], true);
    }

    /** @param  Builder<CanteenTransaction>  $query */
    public function scopeLive(Builder $query): void
    {
        $query->whereNull('voided_at');
    }

    /**
     * Locked allocation, same as every other numbered series in this system:
     * a ticket book with a duplicate or a gap is an audit problem.
     */
    public static function generateTicketNo(): string
    {
        $prefix = (string) config('mmsc.canteen.ticket_prefix', 'CT');
        $year = now()->format('y');

        return DB::transaction(function () use ($prefix, $year) {
            $last = static::query()
                ->where('ticket_no', 'like', "{$prefix}-{$year}-%")
                ->lockForUpdate()
                ->orderByDesc('ticket_no')
                ->value('ticket_no');

            $next = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

            return sprintf('%s-%s-%05d', $prefix, $year, $next);
        });
    }

    /** @return array<string, string> */
    public static function paymentModes(): array
    {
        return (array) config('mmsc.canteen.payment_modes', []);
    }
}
