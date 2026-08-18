<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Support\LibraryPortalPresenter;
use Illuminate\Http\JsonResponse;

/**
 * What a background refetch reads.
 *
 * Built from the same presenter method the page's own controller seeds from, so
 * a refetch can never disagree with what a real page load would show — the rule
 * every sync endpoint in this app follows.
 */
class LibrarySyncController extends Controller
{
    public function portal(): JsonResponse
    {
        return response()->json([
            'portal' => LibraryPortalPresenter::payload(LibraryPortalController::academicYear()),
        ]);
    }
}
