<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One department's end-of-year sign-off on one learner.
 *
 * A row exists only once an office has actually said something. Absence reads
 * as Pending, never Cleared — silence is not consent on a clearance, and
 * pre-creating seven rows per learner would just move that assumption into the
 * database.
 *
 * Nothing here ever changes the learner's Student Status. An unpaid balance is
 * a fact about money; the child is still Active and still in class.
 */
class StudentClearance extends Model
{
    public const CLEARED = 'cleared';

    public const UNCLEARED = 'uncleared';

    public const PENDING = 'pending';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::CLEARED => 'Cleared',
        self::UNCLEARED => 'Uncleared',
        self::PENDING => 'Pending',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::CLEARED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::UNCLEARED => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        self::PENDING => ['bg' => '#fef3c7', 'fg' => '#a16207'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            // What the office ticked before signing. Stored with the row rather
            // than in a table of its own because it is not a separate fact — it
            // is *why* this row says Cleared, and it means nothing detached
            // from it.
            'checklist' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Pending';
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::PENDING];
    }

    /** @return array<string, string> */
    public static function departments(): array
    {
        return config('mmsc.clearance.departments', []);
    }
}
