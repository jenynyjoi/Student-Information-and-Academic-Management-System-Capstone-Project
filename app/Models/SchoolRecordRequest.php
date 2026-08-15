<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A school-to-school record transfer, in either direction.
 *
 * Direction is always read from MMSC's own position:
 *
 *   OUTBOUND  MMSC is requesting records FROM another school, because a
 *             learner is joining us. This is what keeps a transferee on
 *             Temporarily Enrolled, so the follow-up clock matters.
 *   INBOUND   Another school is requesting records FROM MMSC, because a
 *             learner is leaving us.
 *
 * "Outbound" therefore means an outgoing *request*, not outgoing records — the
 * records travel the opposite way. It reads backwards at first glance and is
 * still the right label, because the alternative (naming them after which way
 * the paper moves) makes every screen ambiguous about who is waiting on whom.
 *
 * One table, two status vocabularies. A status only ever means something within
 * its own direction, and flattening them into one shared list would invent
 * states that cannot occur — an inbound request is never "awaiting_response".
 */
class SchoolRecordRequest extends Model
{
    public const OUTBOUND = 'outbound';

    public const INBOUND = 'inbound';

    /* Outbound: MMSC chasing a previous school. */
    public const DRAFT = 'draft';

    public const SENT = 'sent';

    public const AWAITING = 'awaiting_response';

    public const FOLLOW_UP_DUE = 'follow_up_due';

    public const ESCALATED = 'escalated';

    public const RECEIVED = 'received';

    public const VERIFIED = 'verified';

    /* Inbound: another school asking MMSC. */
    public const LOGGED = 'logged';

    public const VERIFICATION = 'verification';

    public const CLEAR_TO_RELEASE = 'clear_to_release';

    public const BLOCKED = 'blocked';

    public const PREPARING = 'preparing';

    public const TRANSMITTED = 'transmitted';

    public const ACKNOWLEDGED = 'acknowledged';

    /* Both. */
    public const CLOSED = 'closed';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::DRAFT => 'Draft',
        self::SENT => 'Request Sent',
        self::AWAITING => 'Awaiting Response',
        self::FOLLOW_UP_DUE => 'Follow-up Due',
        self::ESCALATED => 'Escalated',
        self::RECEIVED => 'Record Received',
        self::VERIFIED => 'Verified',
        self::LOGGED => 'Received',
        self::VERIFICATION => 'Under Verification',
        self::CLEAR_TO_RELEASE => 'Clear to Release',
        self::BLOCKED => 'Blocked by Clearance',
        self::PREPARING => 'Preparing',
        self::TRANSMITTED => 'Transmitted',
        self::ACKNOWLEDGED => 'Acknowledged',
        self::CLOSED => 'Closed',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::DRAFT => ['bg' => '#f1f5f9', 'fg' => '#64748b'],
        self::SENT => ['bg' => '#eff6ff', 'fg' => '#2563eb'],
        self::AWAITING => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::FOLLOW_UP_DUE => ['bg' => '#ffedd5', 'fg' => '#c2410c'],
        self::ESCALATED => ['bg' => '#fee2e2', 'fg' => '#dc2626'],
        self::RECEIVED => ['bg' => '#dcfce7', 'fg' => '#16a34a'],
        self::VERIFIED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::LOGGED => ['bg' => '#eff6ff', 'fg' => '#2563eb'],
        self::VERIFICATION => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::CLEAR_TO_RELEASE => ['bg' => '#dcfce7', 'fg' => '#16a34a'],
        self::BLOCKED => ['bg' => '#fee2e2', 'fg' => '#dc2626'],
        self::PREPARING => ['bg' => '#eff6ff', 'fg' => '#2563eb'],
        self::TRANSMITTED => ['bg' => '#e0e7ff', 'fg' => '#4338ca'],
        self::ACKNOWLEDGED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::CLOSED => ['bg' => '#f1f5f9', 'fg' => '#64748b'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'documents' => 'array',
            'sent_at' => 'datetime',
            'next_followup_at' => 'datetime',
            'last_followup_at' => 'datetime',
            'received_at' => 'datetime',
            'record_received_at' => 'datetime',
            'verified_at' => 'datetime',
            'transmitted_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(SchoolRecordEvent::class)->orderBy('created_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeOutbound(Builder $query): Builder
    {
        return $query->where('direction', self::OUTBOUND);
    }

    public function scopeInbound(Builder $query): Builder
    {
        return $query->where('direction', self::INBOUND);
    }

    public function isOutbound(): bool
    {
        return $this->direction === self::OUTBOUND;
    }

    public function isClosed(): bool
    {
        return $this->status === self::CLOSED;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? ['bg' => '#f1f5f9', 'fg' => '#64748b'];
    }

    /** @return array<int, string> */
    public function documentLabels(): array
    {
        $catalog = config('mmsc.documents.transfer_documents', []);

        return collect($this->documents ?? [])
            ->map(fn (string $key) => $catalog[$key] ?? $key)
            ->values()
            ->all();
    }

    public function methodLabel(): ?string
    {
        return config('mmsc.documents.transfer_methods')[$this->method] ?? $this->method;
    }

    /**
     * Whether an outbound request has gone unanswered past its follow-up date.
     *
     * Computed, never stored — a stored "overdue" flag is a fact that goes
     * stale the moment the clock passes it, and would need a scheduled job to
     * stay honest about something a date comparison already knows.
     */
    public function isFollowUpDue(): bool
    {
        return $this->isOutbound()
            && $this->next_followup_at !== null
            && $this->record_received_at === null
            && $this->next_followup_at->isPast();
    }

    public function daysElapsed(): ?int
    {
        return $this->sent_at ? (int) $this->sent_at->diffInDays(now()) : null;
    }

    public function log(string $event, string $description, ?User $actor = null, ?string $channel = null, ?string $outcome = null): SchoolRecordEvent
    {
        return $this->events()->create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'event' => $event,
            'description' => $description,
            'channel' => $channel,
            'outcome' => $outcome,
        ]);
    }

    /** `OUT-26-0001` / `INB-26-0001`, allocated under a lock. */
    public static function generateReference(string $direction): string
    {
        return DB::transaction(function () use ($direction) {
            $prefix = ($direction === self::OUTBOUND ? 'OUT-' : 'INB-').now()->format('y').'-';

            $last = self::query()
                ->where('reference', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('reference')
                ->value('reference');

            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
