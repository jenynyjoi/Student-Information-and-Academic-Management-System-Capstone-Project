<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * One guidance case — a referral, a records review, an intervention.
 *
 * `clearance_impact` is the field that matters most here, and it defaults to
 * `none`. A learner having a guidance record is not a learner with a problem,
 * and the existence of a counseling file must never on its own stop them
 * getting a certificate. Blocking is an explicit decision by a counselor,
 * recorded as one.
 *
 * `incident` and `hold_reason` are the administrative, cross-department-safe
 * fields. Whatever was actually discussed belongs on
 * {@see GuidanceSession::$confidential_notes} and never here.
 */
class GuidanceCase extends Model
{
    public const OPEN = 'open';

    public const UNDER_INTERVENTION = 'under_intervention';

    public const RESOLVED = 'resolved';

    public const CLOSED = 'closed';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::OPEN => 'Open',
        self::UNDER_INTERVENTION => 'Under Intervention',
        self::RESOLVED => 'Resolved',
        self::CLOSED => 'Closed',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::OPEN => ['bg' => '#fff7ed', 'fg' => '#c2410c'],
        self::UNDER_INTERVENTION => ['bg' => '#eff6ff', 'fg' => '#1d4ed8'],
        self::RESOLVED => ['bg' => '#f0fdf4', 'fg' => '#15803d'],
        self::CLOSED => ['bg' => '#f1f5f9', 'fg' => '#475569'],
    ];

    /* ---- Bearing on clearance, which is a separate question from status ---- */

    public const IMPACT_NONE = 'none';

    public const IMPACT_REVIEW = 'review_required';

    public const IMPACT_HOLD = 'hold';

    /** @var array<string, string> */
    public const IMPACT_LABELS = [
        self::IMPACT_NONE => 'No clearance impact',
        self::IMPACT_REVIEW => 'Clearance review required',
        self::IMPACT_HOLD => 'Guidance hold',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const IMPACT_COLORS = [
        self::IMPACT_NONE => ['bg' => '#f1f5f9', 'fg' => '#475569'],
        self::IMPACT_REVIEW => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::IMPACT_HOLD => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function counselor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counselor_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(GuidanceSession::class);
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(GuidanceRequirement::class);
    }

    /** Still live — neither resolved nor closed. */
    public function isOutstanding(): bool
    {
        return in_array($this->status, [self::OPEN, self::UNDER_INTERVENTION], true);
    }

    /**
     * Whether this case actually stands between the learner and a Guidance
     * sign-off.
     *
     * Two conditions, and both are required. A resolved case blocks nothing
     * however serious it was, and an open case blocks nothing unless somebody
     * marked it as bearing on clearance. This is the single place the
     * "routine counseling is not a hold" rule is enforced.
     */
    public function blocksClearance(): bool
    {
        return $this->isOutstanding() && $this->clearance_impact !== self::IMPACT_NONE;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::OPEN];
    }

    public function impactLabel(): string
    {
        return self::IMPACT_LABELS[$this->clearance_impact] ?? self::IMPACT_LABELS[self::IMPACT_NONE];
    }

    /** @return array{bg: string, fg: string} */
    public function impactColor(): array
    {
        return self::IMPACT_COLORS[$this->clearance_impact] ?? self::IMPACT_COLORS[self::IMPACT_NONE];
    }

    /**
     * The administrative line another office may be shown for this case.
     *
     * Never falls back to anything from a counseling session — if nobody wrote
     * a hold reason, the honest answer is the generic one, not a leak.
     */
    public function administrativeReason(): string
    {
        return $this->hold_reason ?: ($this->incident ?: 'Guidance case under review');
    }

    /**
     * Allocate the next case number for the year, e.g. GC-26-0118.
     *
     * Locked and sequential for the same reason admission reference codes and
     * O.R. numbers are: two counselors filing at once must never collide, and
     * a gap in a case log is something a school has to explain.
     */
    public static function generateCaseNo(): string
    {
        $prefix = 'GC-'.now()->format('y').'-';

        return DB::transaction(function () use ($prefix) {
            $last = static::query()
                ->where('case_no', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('case_no')
                ->value('case_no');

            $next = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

            return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
