<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something the learner still owes the Guidance Office.
 *
 * Three kinds share one table because they answer one question — "does this
 * learner owe Guidance anything?" — and splitting them would mean asking it
 * three times and hoping the three answers agree.
 *
 * The exit interview is one of them rather than a table of its own. Its
 * lifecycle (Pending → Scheduled → Completed, or Waived) is exactly what the
 * other kinds need, and "Not Required" is simply the absence of a row: a
 * learner nobody has to interview has nothing recorded, rather than a row
 * asserting a negative.
 *
 * Hours are nullable, not zero-defaulted. Only community service involves
 * them, and "this requirement has no hours" is a different fact from "zero
 * hours have been rendered so far".
 */
class GuidanceRequirement extends Model
{
    public const EXIT_INTERVIEW = 'exit_interview';

    public const INTERVENTION = 'intervention';

    public const COMMUNITY_SERVICE = 'community_service';

    /** @var array<string, string> */
    public const KIND_LABELS = [
        self::EXIT_INTERVIEW => 'Exit Interview',
        self::INTERVENTION => 'Intervention',
        self::COMMUNITY_SERVICE => 'Community Service',
    ];

    public const PENDING = 'pending';

    public const SCHEDULED = 'scheduled';

    public const COMPLETED = 'completed';

    public const WAIVED = 'waived';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::PENDING => 'Pending',
        self::SCHEDULED => 'Scheduled',
        self::COMPLETED => 'Completed',
        self::WAIVED => 'Waived',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::PENDING => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::SCHEDULED => ['bg' => '#eff6ff', 'fg' => '#1d4ed8'],
        self::COMPLETED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::WAIVED => ['bg' => '#f1f5f9', 'fg' => '#475569'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'assigned_hours' => 'integer',
            'rendered_hours' => 'integer',
            'due_at' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(GuidanceCase::class, 'guidance_case_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * Whether this still stands between the learner and a Guidance sign-off.
     *
     * Waived counts as settled: a waiver is a decision that the requirement no
     * longer applies, which is a different thing from ignoring it.
     *
     * Service hours are checked on top of status, so a requirement cannot read
     * as satisfied while hours remain owed — the two would otherwise be able
     * to disagree.
     */
    public function isOutstanding(): bool
    {
        if (in_array($this->status, [self::COMPLETED, self::WAIVED], true)) {
            return false;
        }

        return true;
    }

    /** Hours still to be rendered, or zero where hours do not apply. */
    public function hoursOwed(): int
    {
        if ($this->assigned_hours === null) {
            return 0;
        }

        return max(0, $this->assigned_hours - (int) $this->rendered_hours);
    }

    public function hasHours(): bool
    {
        return $this->assigned_hours !== null;
    }

    /** Whether hours are the only thing left to settle. */
    public function hoursSatisfied(): bool
    {
        return $this->hoursOwed() === 0;
    }

    public function kindLabel(): string
    {
        return self::KIND_LABELS[$this->kind] ?? $this->kind;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::PENDING];
    }

    /** Administrative wording, safe for another office to read. */
    public function administrativeReason(): string
    {
        if ($this->kind === self::EXIT_INTERVIEW) {
            return 'Exit interview pending';
        }

        if ($this->hasHours() && $this->hoursOwed() > 0) {
            return $this->kindLabel().' — '.$this->hoursOwed().' of '
                .$this->assigned_hours.' hours outstanding';
        }

        return $this->kindLabel().' pending'.($this->title ? ' — '.$this->title : '');
    }
}
