<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * One unresolved responsibility a learner has to the Library.
 *
 * This — not a loan — is what the Library clearance reads. A loan records that
 * something happened; an accountability records that something is still owed,
 * and the two are not the same question. A returned book leaves a loan on file
 * forever and no accountability at all.
 *
 * **WHO GETS TO SAY IT IS RESOLVED DEPENDS ON WHETHER MONEY IS INVOLVED**, and
 * that is enforced in {@see isOutstanding()} rather than left to the endpoints
 * to remember:
 *
 *   - **Non-monetary** (an unreturned book, an overdue item with no fine
 *     policy): the Library resolves it, because the Library is the office that
 *     can see the book back on the shelf.
 *   - **Monetary** (a lost copy assessed at its replacement value): Accounting
 *     resolves it, by taking the money or waiving it. The librarian cannot
 *     close one by editing a status here, and there is no endpoint that lets
 *     them try.
 *
 * The monetary answer is read live off the charge rather than copied here. A
 * cached "paid" flag on this row would be a second copy of Accounting's fact,
 * and the first voided receipt would put the two out of step.
 */
class LibraryAccountability extends Model
{
    public const OUTSTANDING = 'outstanding';

    public const RESOLVED = 'resolved';

    public const WAIVED = 'waived';

    /* What created the obligation. */
    public const KIND_OVERDUE = 'overdue';

    public const KIND_UNRETURNED = 'unreturned';

    public const KIND_LOST = 'lost';

    public const KIND_DAMAGED = 'damaged';

    public const KIND_REPLACEMENT = 'replacement';

    /** @var array<string, string> */
    public const KIND_LABELS = [
        self::KIND_OVERDUE => 'Overdue item',
        self::KIND_UNRETURNED => 'Unreturned material',
        self::KIND_LOST => 'Lost material',
        self::KIND_DAMAGED => 'Damaged material',
        self::KIND_REPLACEMENT => 'Replacement obligation',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(LibraryLoan::class, 'library_loan_id');
    }

    public function raisedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by');
    }

    /**
     * The Accounting charge this accountability was assessed at, if any.
     *
     * Matched on `origin`/`origin_id` rather than a foreign key on this table,
     * so the ledger stays the general-purpose thing it is: Accounting owns the
     * charge and knows which office raised it, and the raising office looks its
     * own charges up. A `charge_id` column here would make the ledger a library
     * table with extra steps.
     *
     * Declared as a real relation so a caller listing a hundred learners can
     * `with('accountabilities.assessment')` and pay one query instead of a
     * hundred — the resolved/outstanding question below asks for it on every
     * single row.
     */
    public function assessment(): HasOne
    {
        return $this->hasOne(AccountingCharge::class, 'origin_id')
            ->where('origin', AccountingCharge::ORIGIN_LIBRARY)
            ->whereNull('voided_at')
            ->with('payments');
    }

    public function accountingCharge(): ?AccountingCharge
    {
        return $this->assessment;
    }

    public function isMonetary(): bool
    {
        return $this->accountingCharge() !== null;
    }

    /**
     * Whether this still stands between the learner and a Library sign-off.
     *
     * The branch is the module's central rule made structural — see the class
     * docblock. Note a *voided* charge does not resurrect the obligation as
     * non-monetary: voiding an assessment is Accounting saying the amount
     * should never have been claimed, and `isSettled()` treats it as closed.
     */
    public function isOutstanding(): bool
    {
        if ($this->status === self::WAIVED) {
            return false;
        }

        $charge = $this->accountingCharge();

        if ($charge !== null) {
            return ! $charge->isSettled();
        }

        return $this->status !== self::RESOLVED;
    }

    public function kindLabel(): string
    {
        return self::KIND_LABELS[$this->kind] ?? 'Library accountability';
    }

    /**
     * The one line another office is shown.
     *
     * Names what is owed and, when money is involved, where it stands — so a
     * Registrar reading "Library: Requirement Due" can tell a family what to do
     * instead of sending them to find out.
     */
    public function administrativeReason(): string
    {
        $charge = $this->accountingCharge();

        if ($charge === null) {
            return $this->description;
        }

        return $this->description.' — '.self::peso($charge->amount).' '.strtolower($charge->statusLabel());
    }

    public static function peso(int $amount): string
    {
        return '₱'.number_format($amount);
    }

    /** @param  Builder<LibraryAccountability>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', self::OUTSTANDING);
    }

    /**
     * Locked allocation, same as everything else in this system that hands a
     * family a reference number they may quote back.
     */
    public static function generateReference(): string
    {
        $year = now()->format('y');

        return DB::transaction(function () use ($year) {
            $last = static::query()
                ->where('reference', 'like', "LA-{$year}-%")
                ->lockForUpdate()
                ->orderByDesc('reference')
                ->value('reference');

            $next = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

            return sprintf('LA-%s-%04d', $year, $next);
        });
    }
}
