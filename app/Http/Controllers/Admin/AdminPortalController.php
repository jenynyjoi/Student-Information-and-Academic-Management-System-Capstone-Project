<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RolePermission;
use App\Support\AdminPortalPresenter;
use App\Support\AdminScope;
use App\Support\SystemHealth;
use Illuminate\View\View;

/**
 * The Administrator's portal.
 *
 * **ADMIN GOVERNS THE SYSTEM; IT IS NOT ANOTHER OPERATIONAL DEPARTMENT.**
 * Accounts, roles, the school's configuration, security and the audit trail —
 * and a read-only view of the departments, never their work. What that rules
 * out, and why, is written up on {@see AdminPortalPresenter}.
 *
 * **Only the Dashboard is seeded; every other tab is fetched on first open**,
 * the same treatment the Registrar portal uses and for the same reason: the
 * database is remote, so a page costs what it costs in round trips.
 */
class AdminPortalController extends Controller
{
    public function index(): View
    {
        $viewer = request()->user();

        return view('portal.admin', [
            // The screen the Administrator lands on.
            'dashboardRaw' => AdminPortalPresenter::dashboard(),

            /* -------- Fetched on first open. -------- */
            'accountsRaw' => [
                'staff' => [], 'family' => [], 'statuses' => [],
                'staff_roles' => AdminPortalPresenter::staffRoleOptions($viewer),
                'role_filters' => [],
                'is_super' => AdminScope::isSuper($viewer),
                'scope_note' => AdminScope::scopeNote($viewer),
            ],
            'permissionsRaw' => ['roles' => [], 'levels' => RolePermission::LEVELS, 'rows' => []],
            'configurationRaw' => ['profile' => [], 'profile_fields' => [], 'grades' => [], 'capacity_bounds' => [], 'calendar' => ['academic_year' => '', 'terms' => [], 'term_based_grades' => []]],
            'feesRaw' => ['academic_year' => '', 'categories' => [], 'tuition' => [], 'other_fees' => [], 'subsidies' => [], 'configured_count' => 0],
            'auditRaw' => ['rows' => [], 'kinds' => ['All']],
            'securityRaw' => ['items' => [], 'counts' => ['locked' => 0, 'suspended' => 0, 'pending' => 0, 'no_mfa' => 0], 'recent' => []],
            'healthRaw' => ['overall' => SystemHealth::UNKNOWN, 'overall_label' => 'CHECKING', 'checked_at' => '', 'checks' => []],
        ]);
    }
}
