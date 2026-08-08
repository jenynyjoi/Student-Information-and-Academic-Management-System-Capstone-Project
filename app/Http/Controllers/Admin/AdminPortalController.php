<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccessRequest;
use App\Models\AuditLog;
use App\Models\Capability;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminPortalController extends Controller
{
    private const PERM_ROLES = ['Admin', 'Registrar', 'Principal', 'Teacher', 'Cashier', 'Guidance'];

    public function index(): View
    {
        $staff = User::whereNotIn('staff_title', ['Student', 'Parent'])
            ->orderBy('name')
            ->get();

        $parents = User::where('staff_title', 'Parent')
            ->orderBy('name')
            ->get();

        return view('portal.admin', [
            'accountsRaw' => $staff->map(fn (User $u) => $this->toAccountRow($u))->values(),
            'parentsRaw' => $parents->map(fn (User $u) => $this->toAccountRow($u))->values(),
            'permRoles' => self::PERM_ROLES,
            'permsRaw' => $this->buildPermsRaw(),
            'roleCardsMeta' => $this->buildRoleCardsMeta($staff),
            'auditLog' => $this->buildAuditLog(),
            'requests' => $this->buildRequests(),
        ]);
    }

    private function toAccountRow(User $u): array
    {
        return [
            $u->name,
            $u->email,
            $u->staff_title,
            $u->department ?? '—',
            $u->status,
            (bool) $u->mfa_enabled,
            $this->formatWhen($u->last_login_at),
            $u->id,
        ];
    }

    private function buildPermsRaw(): array
    {
        $capabilities = Capability::orderBy('sort_order')->get();
        $rows = RolePermission::whereIn('role', self::PERM_ROLES)->get()
            ->groupBy('capability_key');

        return $capabilities->map(function (Capability $capability) use ($rows) {
            $byRole = $rows->get($capability->key, collect())->keyBy('role');

            return [
                $capability->label,
                $capability->description,
                collect(self::PERM_ROLES)->map(fn ($role) => $byRole->get($role)?->level ?? 'none')->values()->all(),
                $capability->key,
            ];
        })->values()->all();
    }

    private function buildRoleCardsMeta($staff): array
    {
        $meta = [
            'Registrar' => ['icon' => 'solar:notebook-bold', 'tileBg' => '#eff6ff', 'tileFg' => '#0d4c8f', 'scope' => 'Owns admission review, records, sectioning, clearance consolidation, and year-end rollover. Cannot post grades or create accounts.'],
            'Teacher' => ['icon' => 'solar:notes-bold', 'tileBg' => '#f0fdf4', 'tileFg' => '#15803d', 'scope' => 'Posts grades for assigned classes and signs off adviser clearance for their own section only. Read-only elsewhere.'],
            'Cashier' => ['icon' => 'solar:wallet-money-bold', 'tileBg' => '#fff7ed', 'tileFg' => '#c2410c', 'scope' => 'Handles tuition and fee collections, issues receipts, applies approved discounts, and manages financial clearances. Cannot edit grades or enrollment status.'],
        ];

        return collect($meta)->map(function ($m, $role) use ($staff) {
            $members = $staff->where('staff_title', $role);
            $count = $members->count();
            $names = $members->pluck('name')->take(1)->implode(', ');
            $countLabel = $count === 1
                ? "1 member · {$names}"
                : "{$count} members".($names ? " · {$names}, +".($count - 1)." more" : '');

            return ['key' => $role, 'role' => $role === 'Cashier' ? 'Cashier / Finance' : $role, 'count' => $countLabel, ...$m];
        })->values()->all();
    }

    private function buildAuditLog(): array
    {
        return AuditLog::latest('created_at')->limit(50)->get()->map(fn (AuditLog $log) => [
            't' => $log->created_at->format('M j, Y \\· g:i A'),
            'who' => $log->actor_name,
            'role' => $log->actor_role ?? '—',
            'act' => $log->action,
            'obj' => $log->subject,
            'kind' => $log->kind,
            'severity' => $log->severity,
        ])->values()->all();
    }

    private function buildRequests(): array
    {
        $iconFor = [
            'new_account' => 'solar:user-plus-bold',
            'password_reset' => 'solar:key-minimalistic-square-bold',
            'role_change' => 'solar:shield-user-bold',
            'deactivation' => 'solar:user-block-bold',
        ];
        $approveLabelFor = [
            'new_account' => 'Create',
            'password_reset' => 'Send link',
            'role_change' => 'Grant',
            'deactivation' => 'Revoke',
        ];
        $kindLabelFor = [
            'new_account' => 'NEW ACCOUNT',
            'password_reset' => 'PASSWORD RESET',
            'role_change' => 'ROLE CHANGE',
            'deactivation' => 'DEACTIVATION',
        ];

        return AccessRequest::where('status', 'pending')->latest()->get()->map(fn (AccessRequest $r) => [
            'id' => $r->id,
            'kind' => $kindLabelFor[$r->type] ?? strtoupper($r->type),
            'name' => $r->subject_name,
            'detail' => $r->detail,
            'by' => $r->requested_by,
            'when' => $r->created_at->diffForHumans(),
            'icon' => $iconFor[$r->type] ?? 'solar:inbox-in-bold',
            'approveLabel' => $approveLabelFor[$r->type] ?? 'Approve',
        ])->values()->all();
    }

    private function formatWhen(?Carbon $when): string
    {
        if (! $when) {
            return 'Never signed in';
        }

        if ($when->isToday()) {
            return 'Today, '.$when->format('g:i A');
        }

        if ($when->isYesterday()) {
            return 'Yesterday, '.$when->format('g:i A');
        }

        return $when->format('d M, g:i A');
    }
}
