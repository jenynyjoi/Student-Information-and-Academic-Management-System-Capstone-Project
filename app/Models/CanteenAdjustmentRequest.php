<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * The two things the Canteen must ask for rather than simply do.
 *
 *   correction  a transaction was posted wrongly and is older than the day it
 *               was rung up, so it can no longer be voided at the counter
 *   waiver      a balance the school has decided not to collect
 *
 * Both are Accounting's call. That is the module's security rule made
 * structural: a cashier who could write off the balance they are responsible
 * for collecting is not a control, and "the canteen fixed its own tape" is not
 * an audit trail. Approving one writes a single `adjustment` transaction onto
 * the canteen tape, so the correction is visible in the same place as the
 * mistake.
 *
 * A waiver additionally records **who authorised it** rather than only who
 * typed it, for the same reason an Accounting charge waiver does: writing off
 * money is above the Cashier's own authority.
 */
class CanteenAdjustmentRequest extends Model
{
    public const CORRECTION = 'correction';

    public const WAIVER = 'waiver';

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const DECLINED = 'declined';

    /** @var array<string, string> */
    public const KIND_LABELS = [
        self::CORRECTION => 'Correction',
        self::WAIVER => 'Waiver',
    ];

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::PENDING => 'Awaiting Accounting',
        self::APPROVED => 'Approved',
        self::DECLINED => 'Declined',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::PENDING => ['bg' => '#fffbeb', 'fg' => '#a16207'],
        self::APPROVED => ['bg' => '#f0fdf4', 'fg' => '#15803d'],
        self::DECLINED => ['bg' => '#fef2f2', 'fg' => '#b91c1c'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'decided_at' => 'datetime',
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

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(CanteenTransaction::class, 'canteen_transaction_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function kindLabel(): string
    {
        return self::KIND_LABELS[$this->kind] ?? 'Adjustment';
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Awaiting Accounting';
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::PENDING];
    }

    /**
     * The line another office may read.
     *
     * A pending request is a real reason a canteen balance is unresolved, and
     * saying so beats leaving a family to wonder why nothing is moving.
     */
    public function administrativeReason(): string
    {
        return $this->kindLabel().' '.CanteenAccount::peso($this->amount)
            .' — '.strtolower($this->statusLabel());
    }

    public static function generateReference(): string
    {
        $year = now()->format('y');

        return DB::transaction(function () use ($year) {
            $last = static::query()
                ->where('reference', 'like', "CA-{$year}-%")
                ->lockForUpdate()
                ->orderByDesc('reference')
                ->value('reference');

            $next = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

            return sprintf('CA-%s-%04d', $year, $next);
        });
    }
}
