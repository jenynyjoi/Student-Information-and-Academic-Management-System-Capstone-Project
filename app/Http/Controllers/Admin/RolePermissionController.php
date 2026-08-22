<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RolePermission;
use App\Support\AdminPortalPresenter;
use App\Support\AdminScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What each role may do.
 *
 * Keyed by the **portal role key** — the value `User.role` holds and the `role`
 * middleware gates on — so a row here names something the application actually
 * enforces. The matrix used to be keyed by display labels from an earlier
 * staffing model (`Cashier`, `Teacher`, `Principal`), none of which was a role
 * the system had; see the realignment migration.
 *
 * **Admin cannot grant itself academic reach.** Grades, promotion and year-end
 * rollover are refused for the `admin` role whatever the request carries: a
 * correction is the Adviser's to request and the Registrar's to authorise, and
 * an administrator who could quietly widen their own access until they could
 * edit a mark would make every other boundary in the system advisory.
 */
class RolePermissionController extends Controller
{
    /**
     * Capabilities the Administrator may never hold, however the matrix is
     * edited. Not a UI convention — enforced here, on every request.
     */
    private const ADMIN_MAY_NOT_HOLD = ['grades', 'promotion', 'eosy_rollover'];

    public function update(Request $request): JsonResponse
    {
        $viewer = $request->user();

        /*
         * Checked before validation, so the two refusals stay distinguishable.
         *
         * A role this viewer cannot even SEE is a 404 — naming it would confirm
         * a Super Administrator exists. A role they can see but may not change
         * (an Administrator looking at the Administrator column) is a 422 that
         * says who can, because there is nothing to conceal and the answer is
         * useful.
         */
        foreach ((array) $request->input('changes', []) as $change) {
            $role = $change['role'] ?? null;

            if (! AdminScope::canSeeRole($viewer, $role)) {
                throw new NotFoundHttpException;
            }

            if (! AdminScope::canManageRole($viewer, $role)) {
                throw ValidationException::withMessages([
                    'changes' => 'Administrator permissions are set by the Super Administrator. '
                        .'You manage the operational roles.',
                ]);
            }
        }

        $roles = collect(AdminScope::visiblePermissionRoles($viewer, AdminPortalPresenter::portalRoles()))
            ->where('editable', true)
            ->pluck('key')
            ->all();

        $data = $request->validate([
            'changes' => ['required', 'array', 'min:1'],
            'changes.*.role' => ['required', Rule::in($roles)],
            'changes.*.capability_key' => ['required', 'string', 'exists:capabilities,key'],
            'changes.*.level' => ['required', Rule::in(array_keys(RolePermission::LEVELS))],
        ]);

        foreach ($data['changes'] as $change) {
            if ($change['role'] === 'admin'
                && in_array($change['capability_key'], self::ADMIN_MAY_NOT_HOLD, true)
                && $change['level'] !== 'none') {
                throw ValidationException::withMessages([
                    'changes' => 'The Administrator cannot be granted grades, promotion or year-end rollover. '
                        .'Those are academic decisions — a correction goes from the Adviser to the Registrar, and it is audited there.',
                ]);
            }
        }

        foreach ($data['changes'] as $change) {
            RolePermission::updateOrCreate(
                ['role' => $change['role'], 'capability_key' => $change['capability_key']],
                ['level' => $change['level']],
            );
        }

        $summary = collect($data['changes'])
            ->map(fn (array $c) => $c['role'].' · '.$c['capability_key'].' → '.$c['level'])
            ->implode('; ');

        AuditLog::record(
            count($data['changes']).' permission level(s) changed — '.$summary,
            'Admin — Roles & Permissions',
            'permission',
            // Changing what a role may do changes it for everybody holding it.
            'warning',
        );

        return response()->json([
            'ok' => true,
            'message' => count($data['changes']).' permission(s) updated.',
            'permissions' => AdminPortalPresenter::permissions($request->user()),
        ]);
    }
}
