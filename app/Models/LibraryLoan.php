<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One borrowing event: this learner, this copy, from this date to that one.
 *
 * **Overdue is not one of the stored statuses.** It is `borrowed` plus a due
 * date already past, derived every time it is asked for — the same rule the
 * Enrollment Status counters and `Student::sf10ReleaseOnHold()` follow. Storing
 * it would create a flag that silently becomes wrong at midnight and needs a
 * scheduled job to stay true, and a learner would read as on-time on a screen
 * the job had not reached yet.
 *
 * A loan never blocks a clearance by itself. What blocks is a
 * {@see LibraryAccountability}, which is a separate, deliberate record of
 * something still owed.
 */
class LibraryLoan extends Model
{
    public const BORROWED = 'borrowed';

    public const RETURNED = 'returned';

    public const LOST = 'lost';

    public const DAMAGED = 'damaged';

    /* The five display states, four stored plus the derived one. */
    public const STATE_BORROWED = 'borrowed';

    public const STATE_OVERDUE = 'overdue';

    public const STATE_RETURNED = 'returned';

    public const STATE_LOST = 'lost';

    public const STATE_DAMAGED = 'damaged';

    /** @var array<string, string> */
    public const STATE_LABELS = [
        self::STATE_BORROWED => 'Borrowed',
        self::STATE_OVERDUE => 'Overdue',
        self::STATE_RETURNED => 'Returned',
        self::STATE_LOST => 'Lost',
        self::STATE_DAMAGED => 'Damaged',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATE_COLORS = [
        self::STATE_BORROWED => ['bg' => '#eff6ff', 'fg' => '#0d4c8f'],
        self::STATE_OVERDUE => ['bg' => '#fef2f2', 'fg' => '#b91c1c'],
        self::STATE_RETURNED => ['bg' => '#f0fdf4', 'fg' => '#15803d'],
        self::STATE_LOST => ['bg' => '#fef2f2', 'fg' => '#b91c1c'],
        self::STATE_DAMAGED => ['bg' => '#fff7ed', 'fg' => '#c2410c'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'date',
            'due_at' => 'date',
            'returned_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(LibraryMaterial::class, 'library_material_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function accountabilities(): HasMany
    {
        return $this->hasMany(LibraryAccountability::class);
    }

    /** Still in the learner's hands — not returned, not written off. */
    public function isOutstanding(): bool
    {
        return $this->status === self::BORROWED;
    }

    public function isOverdue(): bool
    {
        return $this->isOutstanding() && $this->due_at?->isPast() === true;
    }

    public function daysLate(): int
    {
        if ($this->due_at === null) {
            return 0;
        }

        $against = $this->returned_at ?? now();

        return $this->due_at->isBefore($against)
            ? $this->due_at->startOfDay()->diffInDays($against->copy()->startOfDay())
            : 0;
    }

    /** The five-way display state — derived, never stored. */
    public function state(): string
    {
        return match ($this->status) {
            self::RETURNED => self::STATE_RETURNED,
            self::LOST => self::STATE_LOST,
            self::DAMAGED => self::STATE_DAMAGED,
            default => $this->isOverdue() ? self::STATE_OVERDUE : self::STATE_BORROWED,
        };
    }

    public function stateLabel(): string
    {
        return self::STATE_LABELS[$this->state()];
    }

    /** @return array{bg: string, fg: string} */
    public function stateColor(): array
    {
        return self::STATE_COLORS[$this->state()];
    }

    /** @param  Builder<LibraryLoan>  $query */
    public function scopeOutstanding(Builder $query): void
    {
        $query->where('status', self::BORROWED);
    }

    /** @param  Builder<LibraryLoan>  $query */
    public function scopeOverdue(Builder $query): void
    {
        $query->where('status', self::BORROWED)->whereDate('due_at', '<', now()->toDateString());
    }
}
