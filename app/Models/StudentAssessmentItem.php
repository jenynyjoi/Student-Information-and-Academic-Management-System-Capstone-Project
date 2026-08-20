<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One line on a learner's assessment — and, for a payable line, one liability a
 * receipt can be allocated against.
 *
 * THE LINE ITEM IS THE UNIT OF LIABILITY, not the category. Two "Other School
 * Fee" lines are two separate things a family owes, and a payment settles one
 * of them; allocating to a category instead would make "₱500 against Other
 * Fees" ambiguous the moment a second one exists.
 *
 * AMOUNTS ARE ALWAYS POSITIVE and {@see sign()} decides direction, taken from
 * the category's config. The same rule the canteen tape follows: a minus sign
 * that slipped into an amount would silently invert a line, and nothing on
 * screen would look wrong.
 */
class StudentAssessmentItem extends Model
{
    public const TUITION = 'tuition';

    public const MISCELLANEOUS = 'miscellaneous';

    public const OTHER = 'other';

    public const DISCOUNT = 'discount';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(StudentAssessment::class, 'student_assessment_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StudentPaymentAllocation::class, 'student_assessment_item_id');
    }

    /* ------------------------------------------------------------------
     | Category
     |------------------------------------------------------------------ */

    /** @return array<string, array<string, mixed>> */
    public static function categories(): array
    {
        return (array) config('mmsc.accounting.ledger.categories', []);
    }

    /** @return array<string, string> */
    public static function categoryOptions(): array
    {
        return collect(self::categories())
            ->sortBy('order')
            ->map(fn (array $c) => (string) $c['label'])
            ->all();
    }

    /**
     * Which way this line moves the total: +1 charges, -1 discounts.
     *
     * An unrecognised category charges rather than discounts — the conservative
     * direction. A typo that silently *reduced* a family's bill would be found
     * much later than one that raised it.
     */
    public function sign(): int
    {
        return (int) (self::categories()[$this->category]['sign'] ?? 1);
    }

    public function categoryLabel(): string
    {
        return (string) (self::categories()[$this->category]['label'] ?? ucfirst((string) $this->category));
    }

    /** Whether a receipt can be taken against this line at all. */
    public function isPayable(): bool
    {
        return $this->sign() > 0;
    }

    /* ------------------------------------------------------------------
     | Money — derived from live allocations only
     |------------------------------------------------------------------ */

    /**
     * Allocations from receipts that still stand. A voided receipt is kept as
     * evidence one was issued and cancelled, but settles nothing.
     */
    public function liveAllocations()
    {
        return $this->allocations->filter(
            fn (StudentPaymentAllocation $a) => $a->payment !== null && $a->payment->voided_at === null
        );
    }

    public function amountPaid(): int
    {
        if (! $this->isPayable()) {
            return 0;
        }

        return (int) $this->liveAllocations()->sum('amount');
    }

    public function balance(): int
    {
        if (! $this->isPayable()) {
            return 0;
        }

        return max(0, $this->amount - $this->amountPaid());
    }

    public function isSettled(): bool
    {
        return $this->balance() <= 0;
    }
}
