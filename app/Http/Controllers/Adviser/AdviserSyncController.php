<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Support\AdviserPortalPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The refetch half of the adviser's real-time sync.
 *
 * A `sync` broadcast carries a topic name and nothing else, so the client comes
 * back here for the authoritative state. This returns exactly what a fresh page
 * load would seed — the same {@see AdviserPortalPresenter::payload()} call
 * `AdviserPortalController::index()` makes — so a background refetch can never
 * disagree with a real navigation.
 *
 * All three adviser topics resolve to the same payload today: the presenter
 * derives roster, clearance and academics from one pass over the adviser's
 * sections, so splitting the endpoint would mean three round-trips fetching
 * three slices of one query. The topics stay distinct on the *broadcast* side,
 * which is what actually matters — a clearance sign-off does not invalidate an
 * adviser's half-typed academic form.
 */
class AdviserSyncController extends Controller
{
    public function portal(Request $request): JsonResponse
    {
        return response()->json([
            'portal' => AdviserPortalPresenter::payload(
                $request->user(),
                AdviserPortalController::academicYear(),
            ),
        ]);
    }
}
