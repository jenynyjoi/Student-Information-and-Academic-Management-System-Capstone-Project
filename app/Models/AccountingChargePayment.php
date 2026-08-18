<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * One receipt against an {@see AccountingCharge}.
 *
 * Only Accounting creates these. The Library — the office that raised the
 * charge — has no endpoint that reaches this table, which is the structural
 * form of the module rule that a librarian must never record a payment.
 *
 * Voiding keeps the row. A cancelled receipt is still evidence that a receipt
 * was issued, and deleting it would leave a gap in a numbered series with no
 * explanation.
 */
class AccountingChargePayment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(AccountingCharge::class, 'accounting_charge_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * Same-day only, exactly as admission payments. A receipt cancelled days
     * later is a credit note, which is a different transaction with its own
     * paper trail — not an edit to the original.
     */
    public function isVoidable(): bool
    {
        return ! $this->isVoided() && $this->paid_at?->isToday() === true;
    }

    /**
     * A distinct receipt series from admission's `OR-` book. Two tables
     * allocating from one series would collide the moment both are in use on
     * the same day, and a duplicate receipt number is an audit problem.
     */
    public static function generateOrNumber(): string
    {
        $prefix = (string) config('mmsc.accounting.charges.receipt_prefix', 'MR');
        $year = now()->format('y');

        return DB::transaction(function () use ($prefix, $year) {
            $last = static::query()
                ->where('or_number', 'like', "{$prefix}-{$year}-%")
                ->lockForUpdate()
                ->orderByDesc('or_number')
                ->value('or_number');

            $next = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

            return sprintf('%s-%s-%05d', $prefix, $year, $next);
        });
    }
}
