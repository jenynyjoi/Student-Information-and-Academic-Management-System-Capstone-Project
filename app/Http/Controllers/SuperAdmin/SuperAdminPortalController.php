<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Support\SuperAdminPresenter;
use App\Support\SystemHealth;
use Illuminate\View\View;

/**
 * The Super Administrator's portal — the IT owner's ground.
 *
 * Four things live here and nowhere else: the database's own safety net, the
 * school's sign-in rules, the security-incident record, and reversing a
 * corrupted year-end run as data. Everything else it shows reads through the
 * same support classes the Admin portal uses.
 *
 * **What it links to rather than rebuilds**, because one implementation with two
 * entrances is the rule this codebase follows everywhere: creating an
 * Administrator, creating ordinary staff, and the permission matrix all live in
 * the Admin portal, which a Super Administrator already reaches with strictly
 * more visible than an Administrator has.
 *
 * Only the Overview is seeded; every other screen is fetched on first open.
 */
class SuperAdminPortalController extends Controller
{
    public function index(): View
    {
        return view('portal.superadmin', [
            'overviewRaw' => SuperAdminPresenter::overview(),

            /* -------- Fetched on first open. -------- */
            'systemRaw' => ['application' => [], 'database' => [], 'services' => []],
            // The blank skeleton carries the identical key set with the data
            // emptied — an absent key is a runtime error in Alpine and takes the
            // whole portal down with it, where an empty one is an empty panel.
            'policyRaw' => [
                'values' => [],
                'password_hint' => '',
                'enforcement' => [],
                'privileged_without_2fa' => [],
                'two_factor_rollout' => [
                    'enforced' => false,
                    'privileged_total' => 0,
                    'enrolled_count' => 0,
                    'unenrolled_count' => 0,
                    'owners_ready' => false,
                    'steps' => [],
                    'not_enrolled' => [],
                ],
            ],
            'backupsRaw' => ['capability' => ['supported' => false, 'driver' => '', 'reason' => null], 'last' => null, 'rows' => [], 'statuses' => []],
            'rolloverRaw' => ['rows' => []],
            'accountsRaw' => ['staff' => [], 'family' => [], 'statuses' => [], 'staff_roles' => [], 'role_filters' => [], 'is_super' => true, 'scope_note' => ''],
            'logRaw' => ['rows' => [], 'kinds' => ['All']],
            'incidentsRaw' => ['rows' => [], 'types' => [], 'severities' => [], 'statuses' => [], 'notification_states' => []],
            'healthRaw' => ['overall' => SystemHealth::UNKNOWN, 'overall_label' => 'CHECKING', 'checked_at' => '', 'checks' => []],
        ]);
    }
}
