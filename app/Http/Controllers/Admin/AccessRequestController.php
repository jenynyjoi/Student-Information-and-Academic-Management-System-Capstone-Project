<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccessRequest;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccessRequestController extends Controller
{
    private const KIND_FOR_TYPE = [
        'new_account' => 'account',
        'password_reset' => 'account',
        'role_change' => 'role',
        'deactivation' => 'account',
    ];

    private const ACTION_FOR_TYPE = [
        'new_account' => 'Account creation approved',
        'password_reset' => 'Password reset',
        'role_change' => 'Role change approved',
        'deactivation' => 'Deactivation approved',
    ];

    public function approve(Request $request, AccessRequest $accessRequest): JsonResponse
    {
        if ($accessRequest->status !== 'pending') {
            return response()->json(['message' => 'This request was already resolved.'], 409);
        }

        $tempPassword = null;

        if ($accessRequest->type === 'password_reset' && $accessRequest->subject_user_id) {
            $tempPassword = 'Mmsc'.random_int(1000, 9999).'!';
            $accessRequest->subject->update(['password' => Hash::make($tempPassword)]);
        }

        if ($accessRequest->type === 'deactivation' && $accessRequest->subject_user_id) {
            $accessRequest->subject->update(['status' => 'Suspended']);
        }

        $accessRequest->update([
            'status' => 'approved',
            'resolved_by_id' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        AuditLog::record(
            self::ACTION_FOR_TYPE[$accessRequest->type] ?? 'Request approved',
            "{$accessRequest->subject_name} — {$accessRequest->detail}",
            self::KIND_FOR_TYPE[$accessRequest->type] ?? 'account',
            'success'
        );

        return response()->json(['status' => 'approved', 'tempPassword' => $tempPassword]);
    }

    public function deny(Request $request, AccessRequest $accessRequest): JsonResponse
    {
        if ($accessRequest->status !== 'pending') {
            return response()->json(['message' => 'This request was already resolved.'], 409);
        }

        $accessRequest->update([
            'status' => 'rejected',
            'resolved_by_id' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        AuditLog::record(
            'Request denied',
            "{$accessRequest->subject_name} — {$accessRequest->detail}",
            self::KIND_FOR_TYPE[$accessRequest->type] ?? 'account',
            'warning'
        );

        return response()->json(['status' => 'rejected']);
    }
}
