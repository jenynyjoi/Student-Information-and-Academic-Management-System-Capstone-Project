<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One cashier's takings for one day, opened and reconciled.
 *
 * **THE DRAWER NEVER REFUSES A PAYMENT.** Reconciliation is a control over the
 * day's cash, not over whether a parent standing at the window may pay their
 * child's tuition; `student_payments.cashier_drawer_session_id` is nullable
 * precisely so a receipt is never blocked for want of an opened drawer. What
 * closing does is make the day's cash accountable, which is a different job.
 *
 * EXPECTED CASH IS COUNTED, NEVER STORED. It sums the live receipts belonging
 * to the session, so voiding one moves the expected figure with it rather than
 * leaving the drawer reconciled against money the school no longer has.
 */
class CashierDrawerSession extends Model
{
    public const OPEN = 'open';

    public const CLOSED = 'closed';

    public const SUBMITTED = 'submitted';

    public const REVIEWED = 'reviewed';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::OPEN => 'Open',
        self::CLOSED => 'Closed',
        self::SUBMITTED => 'Submitted',
        self::REVIEWED => 'Reviewed',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::OPEN => ['bg' => '#dbeafe', 'fg' => '#1d4ed8'],
        self::CLOSED => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::SUBMITTED => ['bg' => '#ede9fe', 'fg' => '#6d28d9'],
        self::REVIEWED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'opening_float' => 'integer',
            'counted_cash' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StudentPayment::class, 'cashier_drawer_session_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::OPEN;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::OPEN];
    }

    /** Receipts still standing against this session. */
    public function livePayments()
    {
        return $this->payments->whereNull('voided_at');
    }

    /**
     * What the system says was taken. Cash only would be the strictly correct
     * figure to count a drawer against, so the two are reported separately —
     * see {@see expectedCash()}.
     */
    public function collected(): int
    {
        return (int) $this->livePayments()->sum('amount');
    }

    /**
     * What should physically be in the drawer: the opening float plus the cash
     * receipts alone. A GCash or bank transfer receipt is real money the school
     * received and no money in the till, and counting it here would report a
     * shortage every single day.
     */
    public function expectedCash(): int
    {
        $cash = (int) $this->livePayments()->where('method', 'cash')->sum('amount');

        return $this->opening_float + $cash;
    }

    /**
     * Counted minus expected. Positive is an overage, negative a shortage, and
     * null while nothing has been counted — which is not the same as a
     * variance of zero.
     */
    public function variance(): ?int
    {
        if ($this->counted_cash === null) {
            return null;
        }

        return $this->counted_cash - $this->expectedCash();
    }

    /**
     * Whether the close has to carry an explanation. A tolerance of zero — the
     * default — means any variance at all must be explained.
     */
    public function varianceNeedsExplanation(): bool
    {
        $variance = $this->variance();

        if ($variance === null) {
            return false;
        }

        return abs($variance) > (int) config('mmsc.accounting.drawer.variance_tolerance', 0);
    }
}
