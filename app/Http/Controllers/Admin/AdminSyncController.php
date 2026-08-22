<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Registrar\RegistrarPortalController;
use App\Support\AdminPortalPresenter;
use App\Support\SystemHealth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The Admin portal's tabs, fetched on first open.
 *
 * Same rule the Registrar portal follows: the page seeds only the screen the
 * Administrator lands on, and every other tab asks for its own data when it is
 * opened. The database is remote and the cost of a page is the number of round
 * trips it makes — see the note on
 * {@see RegistrarPortalController}.
 */
class AdminSyncController extends Controller
{
    public function dashboard(): JsonResponse
    {
        return response()->json(AdminPortalPresenter::dashboard());
    }

    public function accounts(Request $request): JsonResponse
    {
        $viewer = $request->user();

        return response()->json(AdminPortalPresenter::accounts($viewer));
    }

    public function permissions(Request $request): JsonResponse
    {
        $viewer = $request->user();

        return response()->json(AdminPortalPresenter::permissions($viewer));
    }

    public function configuration(): JsonResponse
    {
        return response()->json([
            'configuration' => AdminPortalPresenter::configuration(),
            'fees' => AdminPortalPresenter::fees(),
        ]);
    }

    /**
     * The audit trail, filtered.
     *
     * Filtering runs on the server rather than in the browser because the log
     * is the one table that only grows — shipping every row to the client so it
     * can hide most of them gets slower every month the school operates.
     */
    public function audit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kind' => ['nullable', 'string', 'max:40'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        return response()->json(AdminPortalPresenter::auditLog(
            $validated['kind'] ?? null,
            $validated['q'] ?? null,
        ));
    }

    public function security(): JsonResponse
    {
        return response()->json(['security' => AdminPortalPresenter::security()]);
    }

    /** Re-runs every check rather than reading a cached verdict. */
    public function health(): JsonResponse
    {
        return response()->json(SystemHealth::snapshot());
    }
}
