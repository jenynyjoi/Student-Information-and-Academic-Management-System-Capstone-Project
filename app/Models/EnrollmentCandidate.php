<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One learner's candidacy for next school year.
 *
 * See the migration for why this exists rather than the rollover writing next
 * year's `students` row directly. In short: a promotion says what a learner
 * achieved, not that they are coming back — and a register listing children who
 * never returned is the failure this table prevents.
 */
class EnrollmentCandidate extends Model
{
    public const CANDIDATE = 'candidate';

    public const INTENT_CONFIRMED = 'intent_confirmed';

    public const DECLINED = 'declined';

    public const ENROLLED = 'enrolled';

    public const CANCELLED = 'cancelled';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::CANDIDATE => 'Awaiting family confirmation',
        self::INTENT_CONFIRMED => 'Intent confirmed',
        self::DECLINED => 'Not returning',
        self::ENROLLED => 'Enrolled',
        self::CANCELLED => 'Cancelled',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::CANDIDATE => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::INTENT_CONFIRMED => ['bg' => '#dbeafe', 'fg' => '#1d4ed8'],
        self::DECLINED => ['bg' => '#f1f5f9', 'fg' => '#475569'],
        self::ENROLLED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::CANCELLED => ['bg' => '#f1f5f9', 'fg' => '#94a3b8'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'needs_strand_choice' => 'boolean',
            'intent_confirmed_at' => 'datetime',
            'finalized_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    /* ------------------------------------------------------------------
     | State
     |------------------------------------------------------------------ */

    /** Still somewhere in the pipeline — not declined, enrolled or cancelled. */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::CANDIDATE, self::INTENT_CONFIRMED], true);
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::INTENT_CONFIRMED;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::CANDIDATE];
    }

    /**
     * Everything still missing before the Registrar could finalize this.
     *
     * Deliberately does NOT include clearance. Clearance is read live at the
     * moment of finalizing, from `student_clearances`, because a snapshot taken
     * here would be stale the instant the Cashier receipted a payment — and
     * because an unpaid balance is an administrative matter, not something that
     * should make a promoted learner's candidacy look malformed.
     *
     * @return array<int, string>
     */
    public function blockers(): array
    {
        $blockers = [];

        if ($this->to_grade_level === null) {
            $blockers[] = 'No next grade level determined';
        }

        // Senior High streams by strand and nobody but the family can say
        // which. A candidate finalized without it would seat a learner in a
        // curriculum somebody guessed at.
        if ($this->needs_strand_choice && blank($this->strand)) {
            $blockers[] = 'Senior High track and strand not yet chosen';
        }

        if (! $this->isConfirmed()) {
            $blockers[] = 'Family has not confirmed their intent to return';
        }

        return $blockers;
    }

    public function isReady(): bool
    {
        return $this->blockers() === [];
    }

    /** The learner's next placement in words, for a screen or an email. */
    public function destinationLabel(): string
    {
        if ($this->to_grade_level === null) {
            return 'Not yet determined';
        }

        return trim($this->to_grade_level.' '.($this->strand ? strtoupper($this->strand) : ''));
    }
}
