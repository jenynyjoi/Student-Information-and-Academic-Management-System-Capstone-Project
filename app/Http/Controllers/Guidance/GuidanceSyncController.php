<?php

namespace App\Http\Controllers\Guidance;

use App\Http\Controllers\Controller;
use App\Support\GuidancePortalPresenter;
use Illuminate\Http\JsonResponse;

/**
 * The refetch half of the Guidance Office's real-time sync.
 *
 * Returns exactly what a fresh page load would seed — the same
 * {@see GuidancePortalPresenter::payload()} call `GuidancePortalController::index()`
 * makes — so a background refetch can never disagree with a real navigation.
 *
 * Reachable only behind `role:guidance`, which matters more here than
 * elsewhere: this response carries the confidential counseling log.
 */
class GuidanceSyncController extends Controller
{
    public function portal(): JsonResponse
    {
        return response()->json([
            'portal' => GuidancePortalPresenter::payload(GuidancePortalController::academicYear()),
        ]);
    }
}
