<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CashierDrawerSession;
use App\Support\AccountingPortalPresenter;
use App\Support\AdmissionPaymentPresenter;
use App\Support\CashierDrawer;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Open the drawer, count it, close it, submit the day's collection.
 *
 * **NOTHING IN HERE CAN REFUSE A PAYMENT**, and that is deliberate:
 * `student_payments.cashier_drawer_session_id` is nullable, so a receipt is
 * never blocked for want of an opened drawer. A school that turned its own
 * bookkeeping into a gate on collection would be sending families home over a
 * control that exists to protect them.
 *
 * A CLOSED DRAWER IS NOT AN EDITED DRAWER. Closing records the count and the
 * variance; submitting hands it to a supervisor. Neither rewrites a receipt —
 * a receipt is voided through {@see StudentPaymentController::void()}, on its
 * own day, with its own reason, and the expected figure moves with it because
 * it was never stored.
 *
 * THE VARIANCE IS THE POINT. Expected cash counts *cash receipts only* — a
 * GCash or bank transfer is money the school received and no money in the till
 * — because a report that showed a shortage every day the school took a
 * transfer would teach cashiers to ignore the one number the exercise exists to
 * surface.
 */
class CashierDrawerController extends Controller
{
    public function open(Request $request): JsonResponse
    {
        $existing = CashierDrawer::openSessionFor($request->user());

        if ($existing !== null) {
            throw ValidationException::withMessages([
                'drawer' => 'You already have a drawer open for '
                    .$existing->business_date?->format('M d, Y').'. Close it before opening another.',
            ]);
        }

        $validated = $request->validate([
            'opening_float' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        $session = CashierDrawerSession::create([
            'user_id' => $request->user()->id,
            'business_date' => now()->toDateString(),
            'opening_float' => (int) ($validated['opening_float']
                ?? config('mmsc.accounting.drawer.default_opening_float', 0)),
            'opened_at' => now(),
            'status' => CashierDrawerSession::OPEN,
        ]);

        $this->log(
            'Cashier drawer opened with a float of '
                .AdmissionPaymentPresenter::peso($session->opening_float)
        );

        return $this->fresh($request, 'Drawer opened');
    }

    /**
     * Count the drawer and close it.
     *
     * A variance beyond the school's tolerance has to carry an explanation —
     * which is the whole reason to count at all. The default tolerance is zero,
     * so any difference at all is explained.
     */
    public function close(Request $request, CashierDrawerSession $session): JsonResponse
    {
        $this->assertOwn($request, $session);

        if (! $session->isOpen()) {
            throw ValidationException::withMessages([
                'drawer' => 'This drawer is already '.strtolower($session->statusLabel()).'.',
            ]);
        }

        $validated = $request->validate([
            'counted_cash' => ['required', 'integer', 'min:0', 'max:100000000'],
            'closing_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'counted_cash.required' => 'Enter the cash actually counted — a drawer closed without a count reconciles nothing.',
        ]);

        $session->forceFill([
            'counted_cash' => (int) $validated['counted_cash'],
            'closing_notes' => $validated['closing_notes'] ?? null,
        ])->save();

        // Re-read through the model so the variance is computed against live
        // receipts, not against whatever the screen was showing.
        $session->load('payments');

        if ($session->varianceNeedsExplanation() && blank($validated['closing_notes'] ?? null)) {
            // Not saved-and-refused: the count itself is real and worth keeping.
            // What is refused is closing over an unexplained discrepancy.
            throw ValidationException::withMessages([
                'closing_notes' => 'The count is '
                    .AdmissionPaymentPresenter::peso(abs((int) $session->variance()))
                    .' '.($session->variance() > 0 ? 'over' : 'short')
                    .' the expected '.AdmissionPaymentPresenter::peso($session->expectedCash())
                    .'. Explain the difference before closing.',
            ]);
        }

        $session->forceFill([
            'status' => CashierDrawerSession::CLOSED,
            'closed_at' => now(),
        ])->save();

        $variance = (int) $session->variance();

        $this->log(
            'Cashier drawer closed — expected '.AdmissionPaymentPresenter::peso($session->expectedCash())
                .', counted '.AdmissionPaymentPresenter::peso((int) $session->counted_cash)
                .', variance '.($variance > 0 ? '+' : '').AdmissionPaymentPresenter::peso(abs($variance)),
            $variance === 0 ? 'info' : 'warning',
        );

        return $this->fresh($request, 'Drawer closed');
    }

    /** Hand the closed drawer to a supervisor. */
    public function submit(Request $request, CashierDrawerSession $session): JsonResponse
    {
        $this->assertOwn($request, $session);

        if ($session->status !== CashierDrawerSession::CLOSED) {
            throw ValidationException::withMessages([
                'drawer' => $session->isOpen()
                    ? 'Close and count the drawer before submitting the collection report.'
                    : 'This collection report has already been submitted.',
            ]);
        }

        $session->forceFill([
            'status' => CashierDrawerSession::SUBMITTED,
            'submitted_at' => now(),
        ])->save();

        $this->log('Daily collection report submitted for '.$session->business_date?->format('M d, Y'));

        return $this->fresh($request, 'Collection report submitted');
    }

    /* ------------------------------------------------------------------ */

    /**
     * A cashier reconciles their own drawer. 404 rather than 403 — another
     * cashier's session is not this one's business to know about.
     */
    private function assertOwn(Request $request, CashierDrawerSession $session): void
    {
        abort_unless((int) $session->user_id === (int) $request->user()->id, 404);
    }

    private function log(string $action, string $severity = 'info'): void
    {
        AuditLog::record($action, 'Accounting — Daily Collection', 'accounting', $severity);
    }

    private function fresh(Request $request, string $message): JsonResponse
    {
        RealtimeSync::accounting([RealtimeSync::ACCOUNTING_DRAWER]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'accounting' => AccountingPortalPresenter::payload(
                (string) config('mmsc.academic_year', '2026-2027'),
                $request->user(),
            ),
        ]);
    }
}
