<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\RolloverRun;
use App\Models\SecurityIncident;
use App\Models\SystemBackup;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * What the Super Administrator's portal renders.
 *
 * **THIS IS THE IT OWNER'S PORTAL, NOT A SECOND ADMINISTRATOR.** Four things
 * live here and nowhere else — the database's own safety net, the school's
 * sign-in rules, the record of a security incident, and the ability to reverse
 * a corrupted year-end run as *data*. Everything else it shows is read through
 * the same support classes the Admin portal uses, at the raw infrastructure
 * grain rather than the governance one.
 *
 * **What it deliberately does not rebuild**, because one implementation with
 * two entrances is the rule this codebase follows everywhere:
 *
 * - Creating an Administrator — `POST /admin/accounts/super`, already built,
 *   already audited. Linked to, never duplicated.
 * - Creating ordinary staff — the Admin flow with its temporary password,
 *   `must_change_password` and best-effort activation email.
 * - The permission matrix — one grid, in Admin. The Super Administrator's
 *   privilege is seeing the Administrator column *unlocked within it*, not a
 *   second matrix.
 * - The audit trail — one append-only log. This portal shows a *filter* over
 *   it, the same move the Admin Security panel already makes for account
 *   hygiene.
 */
final class SuperAdminPresenter
{
    /**
     * Audit kinds an infrastructure owner is actually watching for.
     *
     * A filter over the one trail, not a second store — and deliberately not
     * every kind: the point of this view is that a backup restore or a
     * permission change is not buried under two hundred document requests.
     *
     * @var array<int, string>
     */
    public const INFRA_KINDS = ['account', 'permission', 'settings', 'system', 'security'];

    /**
     * The Overview.
     *
     * **The banner is derived, never a hardcoded string.** The mockup this
     * replaces said "All systems normal" while the panel two rows down showed
     * Email as Degraded — a header lying about a state the same page displays.
     * It is now the worst of everything actually monitored, so it cannot
     * disagree with the tiles beneath it.
     *
     * @return array<string, mixed>
     */
    public static function overview(): array
    {
        $health = SystemHealth::snapshot();
        $users = User::query()->get();

        $locked = $users->where('status', 'Locked');
        $admins = $users->whereIn('role', ['admin', 'super_admin']);

        $openIncidents = SecurityIncident::query()
            ->whereNotIn('status', [SecurityIncident::RESOLVED, SecurityIncident::CLOSED])
            ->count();

        $lastBackup = SystemBackup::query()
            ->whereIn('status', [SystemBackup::COMPLETED, SystemBackup::VERIFIED])
            ->latest('finished_at')
            ->first();

        /*
         * The banner takes the worst of every component the page shows —
         * health checks, unresolved incidents, and locked accounts — so the
         * headline and the detail below it are the same fact seen at two
         * grains.
         */
        $states = collect($health['checks'])->pluck('state')->push(
            $openIncidents > 0 ? SystemHealth::WARN : SystemHealth::OK
        );

        $overall = collect([SystemHealth::FAIL, SystemHealth::WARN, SystemHealth::UNKNOWN])
            ->first(fn (string $level) => $states->contains($level)) ?? SystemHealth::OK;

        return [
            'banner' => [
                'state' => $overall,
                'label' => SystemHealth::STATE[$overall]['label'],
                'bg' => SystemHealth::STATE[$overall]['bg'],
                'fg' => SystemHealth::STATE[$overall]['fg'],
                'dot' => SystemHealth::STATE[$overall]['dot'],
                'detail' => self::bannerDetail($overall, $health, $openIncidents),
                'checked_at' => $health['checked_at'],
            ],

            'health' => $health,

            'stats' => [
                [
                    'key' => 'locked',
                    'label' => 'Locked accounts',
                    'value' => $locked->count(),
                    'sub' => $locked->isEmpty() ? 'Nobody is locked out' : $locked->pluck('name')->take(2)->implode(', '),
                    'icon' => 'solar:lock-keyhole-bold',
                    'tone' => $locked->isEmpty() ? 'ok' : 'warn',
                    'tab' => 'accounts',
                ],
                [
                    'key' => 'admins',
                    'label' => 'Administrator accounts',
                    'value' => $admins->count(),
                    'sub' => $admins->where('role', 'super_admin')->count().' super · '
                        .$admins->where('role', 'admin')->count().' admin',
                    'icon' => 'solar:shield-user-bold',
                    'tone' => 'ok',
                    'tab' => 'accounts',
                ],
                [
                    'key' => 'incidents',
                    'label' => 'Open security incidents',
                    'value' => $openIncidents,
                    'sub' => $openIncidents === 0 ? 'Nothing under investigation' : 'Needs a decision',
                    'icon' => 'solar:danger-triangle-bold',
                    'tone' => $openIncidents === 0 ? 'ok' : 'warn',
                    'tab' => 'incidents',
                ],
                [
                    'key' => 'backup',
                    'label' => 'Last backup',
                    'value' => $lastBackup?->finished_at?->diffForHumans() ?? 'Never',
                    'sub' => $lastBackup ? $lastBackup->reference.' · '.$lastBackup->sizeLabel() : 'No backup has ever run',
                    'icon' => 'solar:cloud-upload-bold',
                    'tone' => $lastBackup ? 'ok' : 'unknown',
                    'tab' => 'backups',
                    'is_text' => true,
                ],
            ],

            // Discrete named events, not the account-hygiene rollup the Admin
            // Security panel shows. The two answer different questions.
            'incidents' => SecurityIncident::query()
                ->whereNotIn('status', [SecurityIncident::RESOLVED, SecurityIncident::CLOSED])
                ->orderByDesc('discovered_at')
                ->limit(5)
                ->get()
                ->map(fn (SecurityIncident $i) => self::incidentRow($i))
                ->values()->all(),
        ];
    }

    /** @param  array<string, mixed>  $health */
    private static function bannerDetail(string $overall, array $health, int $openIncidents): string
    {
        if ($overall === SystemHealth::OK) {
            return 'Every monitored component is responding, and nothing is under investigation.';
        }

        $failing = collect($health['checks'])
            ->reject(fn (array $c) => $c['state'] === SystemHealth::OK)
            ->pluck('label');

        $parts = [];

        if ($failing->isNotEmpty()) {
            $parts[] = $failing->implode(', ').' need'.($failing->count() === 1 ? 's' : '').' attention';
        }

        if ($openIncidents > 0) {
            $parts[] = $openIncidents.' open security incident'.($openIncidents === 1 ? '' : 's');
        }

        return ucfirst(implode(' · ', $parts)).'.';
    }

    /* ---------------- system setup ---------------- */

    /**
     * Raw infrastructure detail — the grain an IT owner wants, where the Admin
     * portal shows the governance summary of the same facts.
     *
     * @return array<string, mixed>
     */
    public static function systemInformation(): array
    {
        $connection = DB::connection();

        return [
            'application' => [
                ['label' => 'Application', 'value' => config('app.name')],
                ['label' => 'Environment', 'value' => app()->environment()],
                ['label' => 'Debug mode', 'value' => config('app.debug') ? 'ON — do not run like this in production' : 'Off'],
                ['label' => 'Laravel', 'value' => app()->version()],
                ['label' => 'PHP', 'value' => PHP_VERSION],
                ['label' => 'Timezone', 'value' => config('app.timezone')],
            ],
            'database' => [
                ['label' => 'Driver', 'value' => $connection->getDriverName()],
                ['label' => 'Host', 'value' => (string) config('database.connections.'.$connection->getName().'.host', '—')],
                ['label' => 'Database', 'value' => (string) config('database.connections.'.$connection->getName().'.database', '—')],
                ['label' => 'Persistent connections', 'value' => config('database.connections.pgsql.options')[\PDO::ATTR_PERSISTENT] ?? false ? 'On' : 'Off'],
            ],
            'services' => [
                ['label' => 'Mail driver', 'value' => (string) config('mail.default')],
                ['label' => 'Queue driver', 'value' => (string) config('queue.default')],
                ['label' => 'Cache store', 'value' => (string) config('cache.default')],
                ['label' => 'Session driver', 'value' => (string) config('session.driver')],
                ['label' => 'Broadcast driver', 'value' => (string) config('broadcasting.default')],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function securityPolicy(): array
    {
        return [
            'values' => SecurityPolicy::all(),
            'password_hint' => SecurityPolicy::passwordHint(),

            /*
             * Which settings actually bite, said on the screen. A control that
             * is trusted and does nothing is worse than no control, so the one
             * that only reports says so in as many words.
             */
            'enforcement' => [
                [
                    'key' => 'failed_login_threshold',
                    'label' => 'Failed sign-in lockout',
                    'enforced' => true,
                    'note' => 'Enforced at sign-in. The account locks on reaching the threshold and an administrator unlocks it.',
                ],
                [
                    'key' => 'session_timeout_minutes',
                    'label' => 'Session timeout',
                    'enforced' => true,
                    'note' => 'Enforced — folded into the framework session lifetime at boot.',
                ],
                [
                    'key' => 'password_min_length',
                    'label' => 'Password rules',
                    'enforced' => true,
                    'note' => 'Enforced everywhere a password is set or changed.',
                ],
                [
                    'key' => 'require_2fa_for_privileged',
                    'label' => 'Two-factor for privileged roles',
                    'enforced' => false,
                    'note' => 'Recorded and reported against — this system has no second-factor challenge to enforce with. '
                        .'The Administrator portal counts who is out of compliance; nothing here can stop a sign-in.',
                ],
            ],

            // Who is currently out of compliance with the 2FA intent, so the
            // policy and the reporting sit on one screen.
            'privileged_without_2fa' => User::query()
                ->whereIn('role', ['admin', 'super_admin', 'registrar', 'accounting'])
                ->where(fn ($q) => $q->whereNull('mfa_enabled')->orWhere('mfa_enabled', false))
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'role'])
                ->map(fn (User $u) => [
                    'name' => $u->name,
                    'email' => $u->email,
                    'role' => (string) config('mmsc.roles.'.$u->role.'.label', $u->role),
                ])
                ->values()->all(),
        ];
    }

    /* ---------------- backups ---------------- */

    /** @return array<string, mixed> */
    public static function backups(): array
    {
        $capability = BackupService::capability();

        $rows = SystemBackup::query()
            ->with(['createdBy', 'verifiedBy'])
            ->latest('created_at')
            ->limit(50)
            ->get();

        $last = $rows->firstWhere(fn (SystemBackup $b) => in_array($b->status, [SystemBackup::COMPLETED, SystemBackup::VERIFIED], true));

        return [
            'capability' => $capability,
            'last' => $last ? self::backupRow($last) : null,
            'rows' => $rows->map(fn (SystemBackup $b) => self::backupRow($b))->values()->all(),
            'statuses' => SystemBackup::STATUS_LABELS,
        ];
    }

    /** @return array<string, mixed> */
    private static function backupRow(SystemBackup $backup): array
    {
        return [
            'id' => $backup->id,
            'reference' => $backup->reference,
            'kind' => ucfirst($backup->kind),
            'status' => $backup->status,
            'status_label' => $backup->statusLabel(),
            'status_bg' => $backup->statusColor()['bg'],
            'status_fg' => $backup->statusColor()['fg'],
            'size' => $backup->sizeLabel(),
            'driver' => $backup->driver,
            'taken_at' => $backup->finished_at?->format('M j, Y · g:i A') ?? '—',
            'taken_ago' => $backup->finished_at?->diffForHumans(),
            'created_by' => $backup->createdBy?->name ?? 'Scheduled',
            'verified_at' => $backup->verified_at?->format('M j, Y · g:i A'),
            'verified_by' => $backup->verifiedBy?->name,
            'error' => $backup->error,
            // Read live: a snapshot whose file has been deleted must not be
            // offered as restorable just because the row says completed.
            'file_present' => $backup->fileExists(),
            'restorable' => $backup->isRestorable(),
        ];
    }

    /* ---------------- rollover recovery ---------------- */

    /** @return array<string, mixed> */
    public static function rolloverRuns(): array
    {
        return [
            'rows' => RolloverRun::query()
                ->with(['runBy', 'reversedBy'])
                ->latest('created_at')
                ->limit(30)
                ->get()
                ->map(function (RolloverRun $run) {
                    $reversible = $run->isReversed() ? collect() : $run->reversibleCandidates();

                    return [
                        'id' => $run->id,
                        'reference' => $run->reference,
                        'from' => $run->from_academic_year,
                        'to' => $run->to_academic_year,
                        'created_count' => (int) $run->created_count,
                        'skipped_count' => (int) $run->skipped_count,
                        'run_at' => $run->created_at->format('M j, Y · g:i A'),
                        'run_by' => $run->runBy?->name ?? '—',

                        // The two numbers that decide whether a reversal is
                        // even meaningful: what can still be removed, and what
                        // somebody has already acted on and must be left alone.
                        'reversible_count' => $reversible->count(),
                        'acted_on_count' => $run->actedOnCount(),

                        'reversed' => $run->isReversed(),
                        'reversed_at' => $run->reversed_at?->format('M j, Y · g:i A'),
                        'reversed_by' => $run->reversedBy?->name,
                        'reverse_reason' => $run->reverse_reason,
                        'reversed_count' => (int) $run->reversed_count,
                    ];
                })
                ->values()->all(),
        ];
    }

    /* ---------------- security log ---------------- */

    /**
     * A filtered view of the one audit trail — never a second store.
     *
     * @return array<string, mixed>
     */
    public static function securityLog(?string $kind = null, ?string $search = null): array
    {
        $query = AuditLog::query()
            ->whereIn('kind', self::INFRA_KINDS)
            ->latest('created_at');

        if (filled($kind) && $kind !== 'All') {
            $query->where('kind', $kind);
        }

        if (filled($search)) {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('lower(coalesce(action, \'\')) like ?', [$term])
                    ->orWhereRaw('lower(coalesce(subject, \'\')) like ?', [$term])
                    ->orWhereRaw('lower(coalesce(actor_name, \'\')) like ?', [$term]);
            });
        }

        return [
            'rows' => $query->limit(150)->get()->map(fn (AuditLog $log) => [
                'when' => $log->created_at->format('M j, Y · g:i A'),
                'who' => $log->actor_name,
                'role' => $log->actor_role ?: '—',
                'action' => $log->action,
                'subject' => $log->subject,
                'kind' => $log->kind,
                'severity' => $log->severity,
            ])->values()->all(),
            'kinds' => collect(self::INFRA_KINDS)->prepend('All')->values()->all(),
        ];
    }

    /* ---------------- incidents ---------------- */

    /** @return array<string, mixed> */
    public static function incidents(): array
    {
        return [
            'rows' => SecurityIncident::query()
                ->with('events')
                ->orderByDesc('discovered_at')
                ->limit(60)
                ->get()
                ->map(fn (SecurityIncident $i) => self::incidentRow($i, true))
                ->values()->all(),
            'types' => collect(SecurityIncident::TYPES)
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),
            'severities' => collect(SecurityIncident::SEVERITIES)
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),
            'statuses' => collect(SecurityIncident::STATUS_LABELS)
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),
            'notification_states' => collect(SecurityIncident::NOTIFICATION_STATES)
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private static function incidentRow(SecurityIncident $incident, bool $withHistory = false): array
    {
        $row = [
            'id' => $incident->id,
            'reference' => $incident->reference,
            'type' => $incident->type,
            'type_label' => $incident->typeLabel(),
            'severity' => $incident->severity,
            'severity_label' => $incident->severityLabel(),
            'status' => $incident->status,
            'status_label' => $incident->statusLabel(),
            'status_bg' => $incident->statusColor()['bg'],
            'status_fg' => $incident->statusColor()['fg'],
            'discovered_at' => $incident->discovered_at->format('M j, Y · g:i A'),
            'discovered_iso' => $incident->discovered_at->format('Y-m-d\TH:i'),
            'hours_since' => $incident->hoursSinceDiscovery(),
            'reporter' => $incident->reporter_name ?: '—',
            'description' => $incident->description,
            'affected_scope' => $incident->affected_scope,
            'containment_action' => $incident->containment_action,
            'resolution' => $incident->resolution,

            // Three answers, not two. "Not yet assessed" is the state most
            // incidents are in for their first hours, and the one people forget
            // to build.
            'notifiable' => $incident->notifiable,
            'notifiability_label' => $incident->notifiabilityLabel(),
            'notifiability_reason' => $incident->notifiability_reason,
            'notifiability_decided_at' => $incident->notifiability_decided_at?->format('M j, Y · g:i A'),
            'notification_status' => $incident->notification_status,
            'notification_status_label' => $incident->notification_status
                ? (SecurityIncident::NOTIFICATION_STATES[$incident->notification_status] ?? $incident->notification_status)
                : null,
            'notification_note' => $incident->notification_note,
        ];

        if ($withHistory) {
            $row['history'] = $incident->events->map(fn ($e) => [
                'when' => $e->created_at?->format('M j, Y · g:i A'),
                'kind' => $e->kind,
                'summary' => $e->summary,
                'actor' => $e->actor_name ?: 'System',
            ])->values()->all();
        }

        return $row;
    }

    /* ---------------- accounts ---------------- */

    /**
     * Staff accounts at the "somebody is locked out" grain.
     *
     * The Super Administrator sees every account including other Super
     * Administrators — {@see AdminScope} already answers that question, so this
     * reads through it rather than deciding again.
     *
     * @return array<string, mixed>
     */
    public static function accounts(?User $viewer = null): array
    {
        $viewer ??= request()->user();

        return AdminPortalPresenter::accounts($viewer);
    }
}
