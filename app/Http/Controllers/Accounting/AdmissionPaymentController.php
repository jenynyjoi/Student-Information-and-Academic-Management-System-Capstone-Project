<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AdmissionPayment;
use App\Models\AuditLog;
use App\Support\AdmissionAssessor;
use App\Support\AdmissionNotifier;
use App\Support\AdmissionPaymentPresenter;
use App\Support\RealtimeSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The Cashier's admission window.
 *
 * The office that takes the money is the office that says it arrived: nothing
 * here is available to the Registrar, and the Registrar's "Confirm Enrollment"
 * is gated on `payment_cleared`, which only {@see clear()} can set.
 */
class AdmissionPaymentController extends Controller
{
    /**
     * Draw up or revise the assessment.
     *
     * Re-assessing is allowed right up until payment is cleared, because a
     * parent can ask to switch plans at the counter — but never after, or a
     * settled account could be restated out from under its own receipts.
     */
    public function assess(Request $request, AdmissionApplication $application): JsonResponse
    {
        $this->assertAwaitingPayment($application);

        $validated = $request->validate([
            'grade_label' => ['nullable', Rule::in(AdmissionAssessor::gradeOptions($application))],
            'payment_plan' => ['nullable', Rule::in(array_keys((array) config('mmsc.fees.plans', [])))],
            'shs_voucher_category' => ['nullable', Rule::in(array_keys((array) config('mmsc.fees.subsidies.shs_voucher', [])))],
            'downpayment_required' => ['nullable', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $computed = AdmissionAssessor::compute($application, array_filter(
            $validated,
            fn ($value, $key) => $value !== null && $key !== 'remarks',
            ARRAY_FILTER_USE_BOTH
        ));

        // A down payment below the other fees leaves the school funding a
        // learner's miscellaneous costs out of pocket; above the net total is
        // simply collecting money that isn't owed.
        if ($computed['downpayment_required'] < $computed['other_fees'] && $computed['net_total'] > 0) {
            throw ValidationException::withMessages([
                'downpayment_required' => 'The down payment cannot be less than the other fees ('
                    .AdmissionPaymentPresenter::peso($computed['other_fees']).').',
            ]);
        }

        $assessment = $application->assessment()->updateOrCreate(
            ['admission_application_id' => $application->id],
            $computed + [
                'remarks' => $validated['remarks'] ?? null,
                'assessed_by' => $request->user()->id,
                'assessed_at' => now(),
            ]
        );

        $this->log($application, 'Assessment drawn up — '.$assessment->planLabel().', due '
            .AdmissionPaymentPresenter::peso($assessment->downpayment_required));

        return $this->fresh($application, 'Assessment saved');
    }

    /**
     * Receipt a payment. The O.R. number is generated here rather than typed,
     * so the sequence can't be duplicated or skipped by hand.
     */
    public function recordPayment(Request $request, AdmissionApplication $application): JsonResponse
    {
        $this->assertAwaitingPayment($application);

        $assessment = $application->assessment;

        if ($assessment === null) {
            throw ValidationException::withMessages([
                'assessment' => 'Draw up the assessment before receipting a payment.',
            ]);
        }

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::in(AdmissionPayment::METHODS)],
            'reference' => ['nullable', 'string', 'max:60'],
            'particular' => ['nullable', 'string', 'max:120'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'amount.min' => 'Enter the amount received.',
        ]);

        $outstanding = $assessment->outstanding();

        if ($validated['amount'] > $outstanding) {
            throw ValidationException::withMessages([
                'amount' => 'That is more than the account owes ('
                    .AdmissionPaymentPresenter::peso($outstanding).').',
            ]);
        }

        $payment = DB::transaction(fn () => $application->payments()->create([
            'admission_assessment_id' => $assessment->id,
            'or_number' => AdmissionPayment::generateOrNumber(),
            'amount' => $validated['amount'],
            'method' => $validated['method'],
            'reference' => $validated['reference'] ?? null,
            'particular' => $validated['particular'] ?? 'Admission down payment',
            'paid_at' => now(),
            'recorded_by' => $request->user()->id,
            'remarks' => $validated['remarks'] ?? null,
        ]));

        AdmissionNotifier::paymentReceived($application->fresh(['documents', 'assessment', 'payments']), $payment);

        $this->log($application, 'Payment received '.$payment->or_number.' — '
            .AdmissionPaymentPresenter::peso($payment->amount).' ('.$payment->method.')');

        return $this->fresh($application, 'Payment logged — O.R. '.$payment->or_number);
    }

    /**
     * Delete a mistaken receipt. Kept deliberately narrow: same-day only, and
     * never once the account has been cleared, because after that the entry is
     * part of why a learner was enrolled.
     */
    public function voidPayment(Request $request, AdmissionApplication $application, AdmissionPayment $payment): JsonResponse
    {
        $this->assertAwaitingPayment($application);

        if ($payment->admission_application_id !== $application->id) {
            abort(404);
        }

        if (! $payment->paid_at->isToday()) {
            throw ValidationException::withMessages([
                'payment' => 'Only today\'s receipts can be voided here. Ask Accounting to raise an adjustment instead.',
            ]);
        }

        $or = $payment->or_number;
        $payment->delete();

        $this->log($application, "Voided receipt {$or}", 'warning');

        return $this->fresh($application, "Receipt {$or} voided");
    }

    /**
     * Payment cleared — hand the applicant back to the Registrar.
     */
    public function clear(Request $request, AdmissionApplication $application): JsonResponse
    {
        $this->assertAwaitingPayment($application);

        $assessment = $application->assessment;

        if ($assessment === null || ! $assessment->isSettledForEnrollment()) {
            throw ValidationException::withMessages([
                'assessment' => 'The enrollment payment has not been fully received yet — '
                    .AdmissionPaymentPresenter::peso($assessment?->balanceOnDownpayment() ?? 0).' still due.',
            ]);
        }

        $assessment->forceFill([
            'cleared_at' => now(),
            'cleared_by' => $request->user()->id,
        ])->save();

        $application->forceFill([
            'review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED,
        ])->save();

        AdmissionNotifier::paymentCleared($application->fresh(['documents', 'assessment', 'payments']));

        $this->log($application, 'Payment cleared — released to the Registrar for final processing');

        // The one Accounting action the Registrar's queue actually depends
        // on — `confirmEnrollment` is gated on this exact status change.
        RealtimeSync::registrar($application->source === 'balik_aral'
            ? [RealtimeSync::REACTIVATIONS]
            : [RealtimeSync::ADMISSION_QUEUE]);

        return $this->fresh($application, 'Payment cleared — returned to the Registrar queue');
    }

    /* ------------------------------------------------------------------ */

    private function assertAwaitingPayment(AdmissionApplication $application): void
    {
        if ($application->review_status === AdmissionApplication::REVIEW_AWAITING_PAYMENT) {
            return;
        }

        throw ValidationException::withMessages([
            'application' => 'This applicant is at the "'.$application->reviewStatusLabel()
                .'" stage — the Finance window only handles applicants awaiting payment.',
        ]);
    }

    private function log(AdmissionApplication $application, string $action, string $severity = 'info'): void
    {
        AuditLog::record(
            $action,
            $application->reference_code.' — '.($application->full_name ?: $application->contactEmail()),
            'admission',
            $severity
        );
    }

    private function fresh(AdmissionApplication $application, ?string $message = null): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'message' => $message,
            'application' => AdmissionPaymentPresenter::application(
                $application->fresh(['assessment', 'payments'])
            ),
        ]);
    }
}
