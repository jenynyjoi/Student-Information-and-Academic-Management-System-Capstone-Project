<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Support\GlobalSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The header search box — one query across every record the Registrar portal
 * holds.
 *
 * Read-only by construction: it returns pointers (which tab, which record) and
 * the portal navigates to the real screen, which is the one that knows how to
 * render and act on that record. There is no mutating route here and no reason
 * for one.
 */
class GlobalSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        return response()->json(GlobalSearch::run(
            (string) ($validated['q'] ?? ''),
            config('mmsc.academic_year', '2026-2027'),
        ));
    }
}
