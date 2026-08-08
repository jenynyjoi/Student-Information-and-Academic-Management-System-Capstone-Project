<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserAccountController extends Controller
{
    private const ROLE_TO_PORTAL_ROLE = [
        'Registrar' => 'registrar',
        'Cashier' => 'accounting',
        'Librarian' => 'library',
        'Guidance' => 'guidance',
        'Teacher' => null,
        'Principal' => null,
        'Property Custodian' => null,
    ];

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(self::ROLE_TO_PORTAL_ROLE))],
            'assignment' => ['required', 'string', 'max:255'],
        ]);

        $tempPassword = 'Mmsc'.random_int(1000, 9999).'!';

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'staff_title' => $data['role'],
            'department' => $data['assignment'],
            'role' => self::ROLE_TO_PORTAL_ROLE[$data['role']],
            'status' => 'Pending Activation',
            'mfa_enabled' => false,
            'password' => Hash::make($tempPassword),
        ]);

        AuditLog::record(
            'Account created',
            "{$user->name} — {$data['role']}, {$data['assignment']}",
            'account',
            'success'
        );

        return response()->json([
            'account' => [$user->name, $user->email, $user->staff_title, $user->department, $user->status, false, 'Never signed in', $user->id],
            'tempPassword' => $tempPassword,
        ]);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['Active', 'Locked', 'Suspended'])],
        ]);

        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'You can\'t change your own account status.'], 422);
        }

        $user->update(['status' => $data['status']]);

        AuditLog::record(
            $data['status'] === 'Active' ? 'Account restored' : 'Account '.Str::lower($data['status']),
            "{$user->name} — {$user->staff_title}",
            'account',
            $data['status'] === 'Active' ? 'success' : 'warning'
        );

        return response()->json(['status' => $user->status]);
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $tempPassword = 'Mmsc'.random_int(1000, 9999).'!';

        $user->update(['password' => Hash::make($tempPassword)]);

        AuditLog::record('Password reset', "{$user->name} — {$user->staff_title}", 'account', 'info');

        return response()->json(['tempPassword' => $tempPassword]);
    }
}
