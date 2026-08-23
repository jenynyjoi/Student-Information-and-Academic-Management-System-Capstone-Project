<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Support\AnnouncementFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * One endpoint, read by the shared `<x-staff-announcements-widget>` in every
 * staff portal that carries it.
 *
 * Deliberately fetched rather than seeded into any portal's own `index()`
 * payload — the same "a payload belongs in index() only if the dashboard's
 * first screen renders it" rule the Registrar page's performance work
 * established. This is decorative supplementary content on six different
 * portals' dashboards; blocking any of their page loads on it, or threading it
 * through six different controllers' own presenters, would be exactly the
 * mistake that rule exists to prevent.
 *
 * Band-scoping is entirely `AnnouncementFeed`'s job — this controller does not
 * know an Adviser from a School Head, which is the point of having one place
 * that knows the scoping rules.
 */
class StaffAnnouncementsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'announcements' => AnnouncementFeed::announcementRows(Announcement::AUDIENCE_STAFF, 5),
            'calendar' => AnnouncementFeed::calendarRows(AnnouncementFeed::calendarFor($user, 5)),
        ]);
    }
}
