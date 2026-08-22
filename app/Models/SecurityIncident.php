<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A security incident, and whether it is a personal-data breach.
 *
 * **A SECURITY ALERT IS NOT AUTOMATICALLY A BREACH.** A burst of failed logins,
 * a failed backup, an unusual export — most logged events will never meet the
 * threshold for notification, and treating them as if they did would either
 * flood a regulator or teach the school to ignore the flag. So `notifiable` is
 * **nullable**: "nobody has assessed this yet" is a real and common state, and
 * the assessment is a reasoned human act with the reason on the record.
 *
 * **Nothing here files anything with anybody.** The system documents and
 * supports the school's own process; a notification is sent by a person,
 * through the regulator's own channel, outside this application. There is
 * deliberately no auto-escalation on `critical` either — matching the rest of
 * this codebase, where no severity threshold on its own triggers a consequence.
 *
 * **This is the one deliberate exception to "Security is a filter over the
 * audit trail, not a second store."** An incident has a lifecycle the audit log
 * cannot carry: containment, investigation, resolution, and a notifiability
 * decision that can be revisited. The audit trail still records that each of
 * those happened; this table is what they happened *to*.
 */
class SecurityIncident extends Model
{
    public const OPEN = 'open';

    public const INVESTIGATING = 'investigating';

    public const CONTAINED = 'contained';

    public const RESOLVED = 'resolved';

    public const CLOSED = 'closed';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::OPEN => 'Open',
        self::INVESTIGATING => 'Investigating',
        self::CONTAINED => 'Contained',
        self::RESOLVED => 'Resolved',
        self::CLOSED => 'Closed',
    ];

    /** @var array<string, array<string, string>> */
    public const STATUS_COLORS = [
        self::OPEN => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        self::INVESTIGATING => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::CONTAINED => ['bg' => '#dbeafe', 'fg' => '#1d4ed8'],
        self::RESOLVED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::CLOSED => ['bg' => '#f1f5f9', 'fg' => '#64748b'],
    ];

    /**
     * The same three levels the rest of the system uses for a void, a Force
     * Clear, reopening a section or reverting a clearance. No new scale.
     *
     * @var array<string, string>
     */
    public const SEVERITIES = [
        'info' => 'Info',
        'warning' => 'Warning',
        'critical' => 'Critical',
    ];

    /** @var array<string, string> */
    public const TYPES = [
        'failed_login_burst' => 'Repeated failed sign-ins',
        'account_compromise' => 'Suspected account compromise',
        'unusual_export' => 'Unusual data export',
        'unauthorised_access' => 'Unauthorised access attempt',
        'data_loss' => 'Data loss or corruption',
        'malware' => 'Malware or ransomware',
        'physical' => 'Lost or stolen device',
        'other' => 'Other',
    ];

    /** What the school did about reporting it. Never set by the system itself. */
    public const NOTIFICATION_STATES = [
        'not_required' => 'Not required',
        'preparing' => 'Preparing the report',
        'reported' => 'Reported to the regulator',
        'data_subjects_notified' => 'Affected people notified',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'discovered_at' => 'datetime',
            'notifiability_decided_at' => 'datetime',
            'notifiable' => 'boolean',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(SecurityIncidentEvent::class)->orderBy('created_at');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return array<string, string> */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::OPEN];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function severityLabel(): string
    {
        return self::SEVERITIES[$this->severity] ?? $this->severity;
    }

    /**
     * How the notifiability question stands.
     *
     * Three answers, not two — "not yet assessed" is the one people forget to
     * build, and it is the state most incidents are in for their first hours.
     */
    public function notifiabilityLabel(): string
    {
        if ($this->notifiable === null) {
            return 'Not yet assessed';
        }

        return $this->notifiable ? 'Notifiable' : 'Not notifiable';
    }

    /**
     * Hours since the school knew.
     *
     * Measured from `discovered_at` and not `created_at`, because the clock a
     * regulator cares about starts when the school knew — not when somebody got
     * round to typing it in.
     */
    public function hoursSinceDiscovery(): int
    {
        return (int) $this->discovered_at->diffInHours(now());
    }

    /** Append a line to the history. The story is evidence; nothing overwrites. */
    public function recordEvent(string $kind, string $summary, ?User $actor = null): void
    {
        $this->events()->create([
            'kind' => $kind,
            'summary' => $summary,
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'created_at' => now(),
        ]);
    }

    public static function generateReference(): string
    {
        return DB::transaction(function () {
            $prefix = 'SI-'.now()->format('y').'-';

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
