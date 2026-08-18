<?php

namespace App\Http\Controllers\Canteen;

use App\Http\Controllers\Controller;
use App\Support\CanteenPortalPresenter;
use Illuminate\Http\JsonResponse;

/**
 * What a background refetch reads.
 *
 * Built from the same presenter method the page's own controller seeds from, so
 * a refetch can never disagree with what a real page load would show.
 */
class CanteenSyncController extends Controller
{
    public function portal(): JsonResponse
    {
        return response()->json([
            'portal' => CanteenPortalPresenter::payload(CanteenPortalController::academicYear()),
        ]);
    }
}
