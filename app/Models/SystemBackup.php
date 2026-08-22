<?php

namespace App\Models;

use App\Support\SystemHealth;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * One backup run.
 *
 * **`completed` and `verified` are different states on purpose.** A file that
 * exists is not a file anybody has confirmed restores, and a backup nobody has
 * ever tested is the classic way a school discovers it has none. The screen
 * shows both, and {@see SystemHealth} reads this table rather than
 * a marker file, so "when did we last back up" finally has a real answer.
 */
class SystemBackup extends Model
{
    public const PENDING = 'pending';

    public const COMPLETED = 'completed';

    public const VERIFIED = 'verified';

    public const FAILED = 'failed';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::PENDING => 'In progress',
        self::COMPLETED => 'Completed',
        self::VERIFIED => 'Verified',
        self::FAILED => 'Failed',
    ];

    /** @var array<string, array<string, string>> */
    public const STATUS_COLORS = [
        self::PENDING => ['bg' => '#dbeafe', 'fg' => '#1d4ed8'],
        self::COMPLETED => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::VERIFIED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::FAILED => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return array<string, string> */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::PENDING];
    }

    /**
     * Whether the file is still where the row says it is.
     *
     * Checked live rather than trusted from the row: a snapshot whose file has
     * been deleted is worse than no snapshot, because the list still promises
     * it. Same "derive, never store" rule the balances follow.
     */
    public function fileExists(): bool
    {
        return filled($this->path) && Storage::disk($this->disk ?: 'local')->exists($this->path);
    }

    /** A snapshot may only be restored from if its file is actually there. */
    public function isRestorable(): bool
    {
        return in_array($this->status, [self::COMPLETED, self::VERIFIED], true) && $this->fileExists();
    }

    public function sizeLabel(): string
    {
        $bytes = (int) $this->size_bytes;

        if ($bytes <= 0) {
            return '—';
        }

        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024 || $unit === 'GB') {
                return round($bytes, $unit === 'B' || $unit === 'KB' ? 0 : 1).' '.$unit;
            }

            $bytes /= 1024;
        }

        return (string) $bytes;
    }

    /**
     * Allocate the next reference, locked — same reason O.R. numbers and
     * admission reference codes are: two runs starting at once must not
     * collide.
     */
    public static function generateReference(): string
    {
        return DB::transaction(function () {
            $prefix = 'BK-'.now()->format('y').'-';

            $last = static::query()
                ->where('reference', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('reference')
                ->value('reference');

            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
