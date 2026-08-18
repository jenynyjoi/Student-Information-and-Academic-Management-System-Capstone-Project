<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A department asking for something above its own authority.
 *
 * **AN APPROVAL IS AN AUTHORISATION, NOT AN INSTRUCTION.** Approving one of
 * these never writes another office's clearance row, never waives a charge and
 * never signs a learner off. It records that the School Head has authorised the
 * exception; the raising department then completes its own clearance citing the
 * reference. That is the flow the module spec lays out, and it is what keeps the
 * escalation channel from becoming a way around every departmental boundary the
 * rest of the system enforces.
 *
 * Three states. `pending` is a hold in its own right — a learner with an
 * undecided request is not simply un-cleared, they are waiting on a decision,
 * and the School Head's own screens say which.
 */
class ClearanceEscalation extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const DECLINED = 'declined';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::PENDING => 'Pending',
        self::APPROVED => 'Approved',
        self::DECLINED => 'Declined',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::PENDING => ['bg' => '#fffbeb', 'fg' => '#a16207'],
        self::APPROVED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::DECLINED => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
            'acted_at' => 'datetime',
            'decision_snapshot' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /* ------------------------------------------------------------------
     | State
     |----------------------------------------------------------------- */

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::APPROVED;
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

    public function kindLabel(): string
    {
        return (string) (config('mmsc.school_head.escalation_kinds.'.$this->kind.'.label') ?? $this->title);
    }

    public function departmentLabel(): string
    {
        return (string) (config('mmsc.clearance.departments.'.$this->department) ?? Str::title($this->department));
    }

    /** Whether this kind of exception carries a peso figure at all. */
    public function carriesMoney(): bool
    {
        return (bool) config('mmsc.school_head.escalation_kinds.'.$this->kind.'.money', false);
    }

    public function amountLabel(): string
    {
        if (! $this->carriesMoney() || $this->amount === null) {
            return 'No charge';
        }

        return '₱'.number_format((int) $this->amount);
    }

    public function hasAttachment(): bool
    {
        return filled($this->attachment_path);
    }

    /* ------------------------------------------------------------------
     | Policy
     |----------------------------------------------------------------- */

    /**
     * The kinds a given office may raise.
     *
     * A department cannot raise another department's exception — the Library
     * asking for a promissory arrangement on tuition would be the Library making
     * a decision about money it does not handle.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function kindsFor(string $department): array
    {
        return collect(config('mmsc.school_head.escalation_kinds', []))
            ->filter(fn (array $k) => ($k['department'] ?? null) === $department)
            ->all();
    }

    /**
     * Allocate ESC-26-0001.
     *
     * Locked for the same reason O.R. and reference-code allocation is: this is
     * the audit trail for every exception granted under School Head authority,
     * and a duplicate reference in it is worse than no reference at all.
     */
    public static function generateReference(): string
    {
        return DB::transaction(function () {
            $prefix = 'ESC-'.now()->format('y').'-';

            $last = static::query()
                ->where('reference', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('reference')
                ->value('reference');

            $next = $last === null ? 1 : ((int) substr($last, strlen($prefix))) + 1;

            return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
