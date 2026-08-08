<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RolePermission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RolePermissionController extends Controller
{
    private const PERM_ROLES = ['Admin', 'Registrar', 'Principal', 'Teacher', 'Cashier', 'Guidance'];

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'changes' => ['required', 'array', 'min:1'],
            'changes.*.role' => ['required', Rule::in(self::PERM_ROLES)],
            'changes.*.capability_key' => ['required', 'string', 'exists:capabilities,key'],
            'changes.*.level' => ['required', Rule::in(['full', 'own', 'view', 'none'])],
        ]);

        foreach ($data['changes'] as $change) {
            RolePermission::updateOrCreate(
                ['role' => $change['role'], 'capability_key' => $change['capability_key']],
                ['level' => $change['level']]
            );
        }

        $count = count($data['changes']);
        $roles = collect($data['changes'])->pluck('role')->unique()->implode(', ');

        AuditLog::record(
            'Permission changed',
            "{$count} capability level(s) updated for: {$roles}",
            'permission',
            'info'
        );

        return response()->json(['ok' => true]);
    }
}
