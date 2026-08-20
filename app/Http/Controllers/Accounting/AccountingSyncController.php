<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Support\AccountingPortalPresenter;
use App\Support\CashierDrawer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Background refetches for the Accounting portal.
 *
 * Built from the same presenter methods `AccountingPortalController::index()`
 * seeds the page with, so a socket-triggered refresh can never disagree with
 * what a real page load would have shown — the rule every sync controller in
 * this codebase follows.
 */
class AccountingSyncController extends Controller
{
    /** Ledger, clearance and dashboard — one payload, as the page loads it. */
    public function portal(Request $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'accounting' => AccountingPortalPresenter::payload(
                (string) config('mmsc.academic_year', '2026-2027'),
                $request->user(),
            ),
        ]);
    }

    /**
     * The drawer alone.
     *
     * Its own endpoint because the day's collection changes on every receipt
     * anybody takes, and refetching the whole roster's ledger for that would
     * be a full re-derivation of every learner's balance to move one total.
     */
    public function drawer(Request $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'drawer' => CashierDrawer::payload(
                $request->user(),
                $request->query('date') ? (string) $request->query('date') : null,
            ),
        ]);
    }
}
