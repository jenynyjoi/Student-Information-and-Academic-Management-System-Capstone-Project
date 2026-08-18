<?php

namespace App\Http\Controllers\SchoolHead;

use App\Http\Controllers\Controller;
use App\Support\SchoolHeadPortalPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The School Head portal's background refetch.
 *
 * Built from the same presenter method `index()` seeds the page with, so a
 * refetch can never disagree with what a real page load would show — the rule
 * every sync controller in this app follows. The client never trusts the socket
 * payload for anything beyond "go and refetch".
 *
 * This one matters more than most: the module spec requires the dashboard,
 * Clearance Monitoring and School Head Clearance to always read the same
 * clearance records, so that a Library sign-off is visible on all three at once.
 * One payload out of one presenter is what makes that structural.
 */
class SchoolHeadSyncController extends Controller
{
    public function portal(Request $request): JsonResponse
    {
        return response()->json([
            'portal' => SchoolHeadPortalPresenter::payload(
                $request->user(),
                SchoolHeadPortalController::academicYear(),
            ),
        ]);
    }
}
