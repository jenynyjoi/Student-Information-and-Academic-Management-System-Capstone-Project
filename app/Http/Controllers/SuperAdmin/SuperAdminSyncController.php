<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Support\SuperAdminPresenter;
use App\Support\SystemHealth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The Super Administrator portal's screens, fetched on first open.
 *
 * Same rule the Registrar and Admin portals follow: the page seeds only the
 * screen the owner lands on, because the database is remote and a page costs
 * what it costs in round trips.
 */
class SuperAdminSyncController extends Controller
{
    public function overview(): JsonResponse
    {
        return response()->json(SuperAdminPresenter::overview());
    }

    public function system(): JsonResponse
    {
        return response()->json(SuperAdminPresenter::systemInformation());
    }

    public function policy(): JsonResponse
    {
        return response()->json(SuperAdminPresenter::securityPolicy());
    }

    public function backups(): JsonResponse
    {
        return response()->json(SuperAdminPresenter::backups());
    }

    public function rollover(): JsonResponse
    {
        return response()->json(SuperAdminPresenter::rolloverRuns());
    }

    public function accounts(Request $request): JsonResponse
    {
        return response()->json(SuperAdminPresenter::accounts($request->user()));
    }

    /** A filtered view of the one audit trail — never a second store. */
    public function log(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kind' => ['nullable', 'string', 'max:40'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        return response()->json(SuperAdminPresenter::securityLog(
            $validated['kind'] ?? null,
            $validated['q'] ?? null,
        ));
    }

    public function incidents(): JsonResponse
    {
        return response()->json(SuperAdminPresenter::incidents());
    }

    /** Re-runs every check rather than reading a cached verdict. */
    public function health(): JsonResponse
    {
        return response()->json(SystemHealth::snapshot());
    }
}
