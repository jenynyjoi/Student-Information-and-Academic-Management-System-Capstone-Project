<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Support\FamilyNotificationFeed;
use App\Support\FamilyPortalPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The background-refetch half of real-time sync for the Student and Parent
 * portals — one topic, `family:record`, since {@see FamilyPortalPresenter}
 * already returns everything either portal's dashboard, My Information,
 * clearance and request screens read in one payload.
 *
 * Deliberately does not accept a student id from the request on the parent
 * side either: it returns every linked child's payload at once, exactly as
 * {@see ParentPortalController::index()} does, so a refetch can never leave
 * the switcher showing a child the initial page load did not.
 */
class FamilySyncController extends Controller
{
    public function record(Request $request): JsonResponse
    {
        if ($request->user()->role === 'parent') {
            return response()->json(
                ParentPortalController::payload(ParentPortalController::childrenFor($request), $request->user())
            );
        }

        $student = StudentPortalController::studentFor($request);

        return response()->json([
            'record' => $student ? FamilyPortalPresenter::payload($student, 'student') : null,
            'notifications' => FamilyNotificationFeed::for($request->user()),
            'notification_count' => FamilyNotificationFeed::count($request->user()),
        ]);
    }
}
