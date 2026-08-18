<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * One non-tuition amount a learner owes the school, in Accounting's ledger.
 *
 * **This is the only place a library assessment becomes money.** The Library
 * raises the obligation and may state what it assesses; from that point the
 * peso figure belongs to Accounting, and the librarian can read its status but
 * never write it. That separation is the point of the whole Library/Accounting
 * connection: a school with two offices maintaining two records of the same
 * debt has two answers to "did they pay?" within a term.
 *
 * NOTHING ABOUT THE BALANCE IS STORED. `status()`, `amountPaid()` and
 * `balance()` are all derived from the payment rows. A stored running total is
 * the classic ledger bug — void one payment and the total disagrees with the
 * receipts, with nothing to say which is right. The same "counted, never
 * stored" rule the Enrollment Status counters follow, and for a much better
 * reason here.
 *
 * `origin` keeps this general. Today only the Library posts charges; the
 * Canteen is the next office that will need to, and it lands here rather than
 * growing a third ledger.
 */
class AccountingCharge extends Model
{
    public const UNPAID = 'unpaid';

    public const PARTIALLY_PAID = 'partially_paid';

    public const PAID = 'paid';

    public const WAIVED = 'waived';

    public const VOIDED = 'voided';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::UNPAID => 'Unpaid',
        self::PARTIALLY_PAID => 'Partially paid',
        self::PAID => 'Paid',
        self::WAIVED => 'Waived',
        self::VOIDED => 'Voided',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::UNPAID => ['bg' => '#fef2f2', 'fg' => '#b91c1c'],
        self::PARTIALLY_PAID => ['bg' => '#fffbeb', 'fg' => '#a16207'],
        self::PAID => ['bg' => '#f0fdf4', 'fg' => '#15803d'],
        self::WAIVED => ['bg' => '#f0fdf4', 'fg' => '#15803d'],
        self::VOIDED => ['bg' => '#f1f5f9', 'fg' => '#475569'],
    ];

    public const ORIGIN_LIBRARY = 'library';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'waived_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(AccountingChargePayment::class);
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function waivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    /**
     * Every payment that still counts. A voided receipt is kept — it is
     * evidence a receipt was issued and cancelled — but it settles nothing.
     */
    public function livePayments()
    {
        return $this->payments->whereNull('voided_at');
    }

    public function amountPaid(): int
    {
        return (int) $this->livePayments()->sum('amount');
    }

    public function balance(): int
    {
        return max(0, $this->amount - $this->amountPaid());
    }

    public function status(): string
    {
        if ($this->voided_at !== null) {
            return self::VOIDED;
        }

        if ($this->waived_at !== null) {
            return self::WAIVED;
        }

        if ($this->balance() <= 0) {
            return self::PAID;
        }

        return $this->amountPaid() > 0 ? self::PARTIALLY_PAID : self::UNPAID;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status()];
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status()];
    }

    /**
     * Whether the office that raised this may consider it closed.
     *
     * Paid, waived and voided all settle it. The Library asks this question and
     * never answers it — which is exactly the arrangement the module exists to
     * enforce.
     */
    public function isSettled(): bool
    {
        return in_array($this->status(), [self::PAID, self::WAIVED, self::VOIDED], true);
    }

    /**
     * Allocated inside a locking transaction, same as admission reference codes
     * and O.R. numbers: a ledger with a duplicate or a gap in its references is
     * an audit problem regardless of which office reads it.
     */
    public static function generateReference(): string
    {
        $prefix = (string) config('mmsc.accounting.charges.reference_prefix', 'CHG');
        $year = now()->format('y');

        return DB::transaction(function () use ($prefix, $year) {
            $last = static::query()
                ->where('reference', 'like', "{$prefix}-{$year}-%")
                ->lockForUpdate()
                ->orderByDesc('reference')
                ->value('reference');

            $next = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

            return sprintf('%s-%s-%05d', $prefix, $year, $next);
        });
    }

    /** @return array<string, string> */
    public static function methods(): array
    {
        return (array) config('mmsc.accounting.charges.methods', []);
    }

    /** @return array<string, string> */
    public static function origins(): array
    {
        return (array) config('mmsc.accounting.charges.origins', []);
    }
}
