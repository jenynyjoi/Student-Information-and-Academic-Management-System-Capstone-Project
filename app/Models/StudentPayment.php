<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * One official receipt taken at the window against an enrolled learner's
 * assessment.
 *
 * **THE O.R. SERIES IS SHARED WITH ADMISSION, AND THAT IS WHY THIS ALLOCATOR
 * READS BOTH TABLES.** A school issues one book of official receipts. Letting
 * `admission_payments` and `student_payments` each allocate from `OR-` on their
 * own would hand out the same number twice the first day both windows took
 * money — the precise failure the locked allocation exists to prevent, arrived
 * at from a different direction. `AccountingChargePayment` avoids the problem
 * instead by using a series of its own (`MR-`), because a non-tuition charge
 * receipt is genuinely a different document.
 *
 * Voiding keeps the row: a cancelled receipt is still evidence one was issued,
 * and deleting it leaves an unexplained gap in a numbered series.
 */
class StudentPayment extends Model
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

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StudentPaymentAllocation::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function drawerSession(): BelongsTo
    {
        return $this->belongsTo(CashierDrawerSession::class, 'cashier_drawer_session_id');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * Same-day only, exactly as admission payments and charge receipts. A
     * receipt cancelled days later is a credit note — a different transaction
     * with its own paper trail, not an edit to the original.
     */
    public function isVoidable(): bool
    {
        return ! $this->isVoided() && $this->paid_at?->isToday() === true;
    }

    public function methodLabel(): string
    {
        return (string) (AccountingCharge::methods()[$this->method] ?? $this->method);
    }

    /**
     * The next number in the school's official receipt book.
     *
     * Scans `admission_payments` as well as this table under one transaction,
     * so the two windows share one series without ever colliding.
     */
    public static function generateOrNumber(): string
    {
        $prefix = (string) config('mmsc.accounting.ledger.or_prefix', config('mmsc.fees.or_prefix', 'OR'));
        $year = now()->format('y');
        $like = "{$prefix}-{$year}-%";

        return DB::transaction(function () use ($prefix, $year, $like) {
            $mine = static::query()
                ->where('or_number', 'like', $like)
                ->lockForUpdate()
                ->orderByDesc('or_number')
                ->value('or_number');

            $admission = AdmissionPayment::query()
                ->where('or_number', 'like', $like)
                ->lockForUpdate()
                ->orderByDesc('or_number')
                ->value('or_number');

            $highest = max(
                self::sequenceOf($mine),
                self::sequenceOf($admission),
            );

            return sprintf('%s-%s-%05d', $prefix, $year, $highest + 1);
        });
    }

    private static function sequenceOf(?string $orNumber): int
    {
        if ($orNumber === null) {
            return 0;
        }

        return (int) substr($orNumber, strrpos($orNumber, '-') + 1);
    }
}
