<?php

namespace App\Models;

use App\Support\DocumentClearance;
use App\Support\DocumentTimeline;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A family asking the Registrar for a document about their own learner.
 *
 * The request is logged first and gated second. That ordering is deliberate:
 * a clearance hold means the document cannot be *released* yet, not that the
 * family failed to ask. A request that vanished at submission because of an
 * unpaid canteen balance would leave the Registrar with no record that anybody
 * ever wanted the certificate, and the family with nothing to point at.
 *
 * Which offices gate which document is {@see DocumentClearance}'s business,
 * driven by config. This class only knows how a request moves.
 */
class DocumentRequest extends Model
{
    /** Logged; required offices have not all answered yet. */
    public const SUBMITTED = 'submitted';

    /** At least one required office is Uncleared. */
    public const ON_HOLD = 'on_hold';

    /** Clearance satisfied (or never required) — the Registrar is preparing it. */
    public const PROCESSING = 'processing';

    public const READY = 'ready';

    public const CLAIMED = 'claimed';

    public const CANCELLED = 'cancelled';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::SUBMITTED => 'Clearance Check',
        self::ON_HOLD => 'On Hold — Clearance Pending',
        self::PROCESSING => 'Processing',
        self::READY => 'Ready to Claim',
        self::CLAIMED => 'Claimed',
        self::CANCELLED => 'Cancelled',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::SUBMITTED => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::ON_HOLD => ['bg' => '#fee2e2', 'fg' => '#dc2626'],
        self::PROCESSING => ['bg' => '#eff6ff', 'fg' => '#2563eb'],
        self::READY => ['bg' => '#dcfce7', 'fg' => '#16a34a'],
        self::CLAIMED => ['bg' => '#f1f5f9', 'fg' => '#64748b'],
        self::CANCELLED => ['bg' => '#f1f5f9', 'fg' => '#94a3b8'],
    ];

    /** Who a released document may be handed to. */
    public const RELEASE_TARGETS = ['Student', 'Parent', 'Authorized Representative'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'clearance_snapshot' => 'array',
            'override_holds' => 'array',
            'school_to_school' => 'boolean',
            'overridden_at' => 'datetime',
            'clearance_complete_at' => 'datetime',
            'prepare_due_at' => 'datetime',
            'ready_at' => 'datetime',
            'released_at' => 'datetime',
            'claimed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DocumentRequestEvent::class)->orderByDesc('created_at');
    }

    public function clearances(): HasMany
    {
        return $this->hasMany(DocumentRequestClearance::class);
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, [self::CLAIMED, self::CANCELLED], true);
    }

    public function isReleasable(): bool
    {
        return in_array($this->status, [self::PROCESSING, self::READY], true);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::SUBMITTED];
    }

    /** @return array<string, mixed> */
    public function catalogEntry(): array
    {
        return config("mmsc.documents.catalog.{$this->document_key}", []);
    }

    public function isGated(): bool
    {
        return DocumentClearance::isGated($this->document_key);
    }

    /**
     * Re-derive where this request stands, and move it if the answer changed.
     *
     * Called after filing and whenever clearance may have shifted, so a request
     * held on an unpaid balance releases itself the moment Accounting signs
     * rather than waiting for someone to notice. Never downgrades a request the
     * Registrar has already pushed past clearance — a released document cannot
     * un-release because an office later raised a hold.
     */
    public function refreshClearance(): self
    {
        if (! $this->isOpen() || $this->ready_at !== null || $this->overridden_at !== null) {
            return $this;
        }

        $evaluation = DocumentClearance::evaluate($this);

        $status = match ($evaluation['outcome']) {
            DocumentClearance::BLOCKED => self::ON_HOLD,
            DocumentClearance::CLEAR => self::PROCESSING,
            default => self::SUBMITTED,
        };

        $values = [
            'status' => $status,
        ];

        if ($evaluation['outcome'] === DocumentClearance::CLEAR && $this->clearance_complete_at === null) {
            $completedAt = now();
            $values['clearance_complete_at'] = $completedAt;
            $values['prepare_due_at'] = DocumentTimeline::prepareDueAt($this->document_key, $completedAt);
        }

        $this->forceFill($values)->save();

        return $this;
    }

    public function log(string $event, string $description, ?User $actor = null, bool $visibleToFamily = true): DocumentRequestEvent
    {
        return $this->events()->create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'event' => $event,
            'description' => $description,
            'visible_to_family' => $visibleToFamily,
        ]);
    }

    /**
     * `REQ-26-0001`, allocated under a lock.
     *
     * Same reasoning as admission reference codes and O.R. numbers: a family
     * quotes this number at the counter, so two requests sharing one — or a
     * gap that looks like a lost request — is a problem no amount of later
     * tidying fixes.
     */
    public static function generateReference(): string
    {
        return DB::transaction(function () {
            $year = now()->format('y');
            $prefix = "REQ-{$year}-";

            $last = self::query()
                ->where('reference', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('reference')
                ->value('reference');

            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * The catalog as a family sees it, with each entry already carrying its
     * gate so the portal never has to work out for itself which badge to show.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function catalog(): array
    {
        return collect(config('mmsc.documents.catalog', []))
            ->map(fn (array $meta, string $key) => [
                'key' => $key,
                'label' => $meta['label'],
                'note' => $meta['note'],
                'turnaround' => 'Typically '.DocumentTimeline::prepareTargetDays($key).' working days after clearance',
                'typically_working_days' => DocumentTimeline::prepareTargetDays($key),
                'gate' => $meta['gate'],
                'gated' => $meta['gate'] === 'clearance',
                'school_to_school' => $meta['gate'] === 'school_to_school',
                'copies' => $meta['copies'] ?? true,
                'clearance' => collect(DocumentClearance::requiredOffices($key))
                    ->map(fn (string $o) => StudentClearance::departments()[$o] ?? $o)
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
