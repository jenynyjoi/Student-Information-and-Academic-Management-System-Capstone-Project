<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\StudentAssessment;
use App\Models\StudentAssessmentItem;
use App\Support\AccountingClearance;
use App\Support\AccountingPortalPresenter;
use App\Support\AdmissionPaymentPresenter;
use App\Support\RealtimeSync;
use App\Support\StudentAssessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Drawing up an enrolled learner's annual bill.
 *
 * **NOTHING CREATES AN ASSESSMENT EXCEPT A CASHIER PRESSING A BUTTON HERE.**
 * Not batch import, not enrollment, not sectioning. A register of names carries
 * no financial assessment, so a system that generated a ₱50,000 statement of
 * account because a learner appeared on an SF1 sheet would be quoting a figure
 * nobody at the school agreed — and the family would receive it. What import
 * does instead is make the learner visible in this queue as *Not Yet Assessed*,
 * which is true and actionable.
 *
 * DRAFT AND FINALIZED ARE DIFFERENT FACTS. A draft is the Cashier's working
 * copy: it moves no balance, blocks no clearance and appears to nobody outside
 * this office. Finalizing is what turns it into money owed. Splitting them
 * means a half-typed bill can be saved and resumed without the Registrar's
 * clearance matrix reacting to it, exactly as a draft section is invisible to
 * an adviser until it is finalized.
 *
 * VOIDING IS NOT EDITING. Once finalized, the way to change an assessment is to
 * void it — with a reason, audited — and draw up a replacement. A bill the
 * family has already been given, and may already have paid against, is not
 * something to quietly rewrite.
 */
class StudentAssessmentController extends Controller
{
    /**
     * Open a working assessment for a learner, pre-filled from the fee table.
     *
     * The proposal is advice: every line is editable and the Cashier may add or
     * remove any of them before finalizing. A grade with no configured tuition
     * proposes nothing rather than a ₱0 line that looks deliberate.
     */
    public function store(Request $request, Student $student): JsonResponse
    {
        $existing = $student->currentAssessment();

        if ($existing !== null) {
            throw ValidationException::withMessages([
                'assessment' => $existing->isDraft()
                    ? 'A draft assessment is already open for this learner — continue that one, or discard it first.'
                    : 'This learner is already assessed for '.$student->academic_year
                        .'. Void the existing assessment to draw up a replacement.',
            ]);
        }

        $validated = $request->validate([
            'payment_plan' => ['nullable', Rule::in(array_keys((array) config('mmsc.fees.plans', [])))],
            'subsidy_type' => ['nullable', 'string', 'max:40'],
            'subsidy_amount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'subsidy_reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $assessment = $student->assessments()->create([
            'academic_year' => $student->academic_year,
            // Snapshotted: a learner moved to another grade mid-year must not
            // silently restate what they were assessed at.
            'grade_level' => $student->grade_level,
            'strand' => $student->strand,
            'payment_plan' => $validated['payment_plan'] ?? config('mmsc.fees.default_plan', 'quarterly'),
            'subsidy_type' => $validated['subsidy_type'] ?? null,
            'subsidy_amount' => (int) ($validated['subsidy_amount'] ?? 0),
            'subsidy_reference' => $validated['subsidy_reference'] ?? null,
            'status' => StudentAssessment::DRAFT,
            'assessed_by' => $request->user()->id,
            'notes' => $validated['notes'] ?? null,
        ]);

        foreach (StudentAssessor::propose($student) as $item) {
            $assessment->items()->create($item);
        }

        // A declared subsidy becomes a discount line like any other, so the
        // ledger shows what was taken off and against what — rather than a
        // net figure with the reasoning lost.
        if (($validated['subsidy_amount'] ?? 0) > 0) {
            $assessment->items()->create([
                'category' => StudentAssessmentItem::DISCOUNT,
                'label' => trim(($validated['subsidy_type'] ?? 'Subsidy').' grant'),
                'note' => $validated['subsidy_reference'] ?? null,
                'amount' => (int) $validated['subsidy_amount'],
                'sort_order' => 900,
            ]);
        }

        $this->log($student, 'Assessment opened as draft for '.$student->academic_year);

        return $this->fresh($request, $student, 'Draft assessment opened for '.$student->fullName());
    }

    /** Change the plan, subsidy or notes on a draft. */
    public function update(Request $request, StudentAssessment $assessment): JsonResponse
    {
        $this->assertDraft($assessment);

        $validated = $request->validate([
            'payment_plan' => ['required', Rule::in(array_keys((array) config('mmsc.fees.plans', [])))],
            'subsidy_type' => ['nullable', 'string', 'max:40'],
            'subsidy_reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $assessment->forceFill($validated)->save();

        return $this->fresh($request, $assessment->student, 'Assessment updated');
    }

    /* ------------------------------------------------------------------
     | Line items
     |------------------------------------------------------------------ */

    public function addItem(Request $request, StudentAssessment $assessment): JsonResponse
    {
        $this->assertDraft($assessment);

        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(StudentAssessmentItem::categories()))],
            'label' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
        ], [
            'amount.min' => 'A line item must carry an amount — a ₱0 line is not a fee.',
        ]);

        $assessment->items()->create($validated + [
            'sort_order' => (int) $assessment->items()->max('sort_order') + 10,
        ]);

        $this->log(
            $assessment->student,
            'Assessment line added — '.$validated['label'].' '
                .AdmissionPaymentPresenter::peso((int) $validated['amount']),
        );

        return $this->fresh($request, $assessment->student, 'Line item added');
    }

    public function updateItem(Request $request, StudentAssessment $assessment, StudentAssessmentItem $item): JsonResponse
    {
        $this->assertDraft($assessment);
        $this->assertOwns($assessment, $item);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        $before = $item->label.' '.AdmissionPaymentPresenter::peso($item->amount);

        $item->forceFill($validated)->save();

        $this->log(
            $assessment->student,
            'Assessment line changed — '.$before.' → '.$validated['label'].' '
                .AdmissionPaymentPresenter::peso((int) $validated['amount']),
        );

        return $this->fresh($request, $assessment->student, 'Line item updated');
    }

    public function removeItem(Request $request, StudentAssessment $assessment, StudentAssessmentItem $item): JsonResponse
    {
        $this->assertDraft($assessment);
        $this->assertOwns($assessment, $item);

        $label = $item->label;
        $item->delete();

        $this->log($assessment->student, 'Assessment line removed — '.$label);

        return $this->fresh($request, $assessment->student, 'Line item removed');
    }

    /* ------------------------------------------------------------------
     | Finalize / void
     |------------------------------------------------------------------ */

    /**
     * Issue the bill.
     *
     * This is the act that turns a working copy into money owed, so it is where
     * the learner's Accounting clearance first reacts — a finalized assessment
     * with a balance places a `BALANCE DUE` hold by itself, and nobody has to
     * remember to.
     */
    public function finalize(Request $request, StudentAssessment $assessment): JsonResponse
    {
        $this->assertDraft($assessment);

        $assessment->load('items');

        if ($assessment->items->isEmpty()) {
            throw ValidationException::withMessages([
                'assessment' => 'An assessment with no line items is not a bill — add at least one fee first.',
            ]);
        }

        if ($assessment->total() <= 0) {
            throw ValidationException::withMessages([
                'assessment' => 'This assessment totals ₱0. Check the discount lines before issuing it.',
            ]);
        }

        $assessment->forceFill([
            'status' => StudentAssessment::FINALIZED,
            'finalized_at' => now(),
            'assessed_by' => $request->user()->id,
        ])->save();

        $this->log(
            $assessment->student,
            'Assessment issued — '.AdmissionPaymentPresenter::peso($assessment->total())
                .' for '.$assessment->academic_year.' on the '.$assessment->planLabel().' plan',
        );

        return $this->fresh(
            $request,
            $assessment->student,
            'Assessment issued — '.AdmissionPaymentPresenter::peso($assessment->total()),
        );
    }

    /**
     * Void an assessment.
     *
     * Refused once anything has been receipted against it: the instrument for
     * money already taken is a void on the *receipt*, not an erasure of the
     * bill it settled. The same rule {@see ChargeController::void()} follows,
     * and for the same reason.
     */
    public function void(Request $request, StudentAssessment $assessment): JsonResponse
    {
        if ($assessment->isVoided()) {
            throw ValidationException::withMessages([
                'assessment' => 'This assessment is already voided.',
            ]);
        }

        $assessment->load('items.allocations.payment');

        if ($assessment->amountPaid() > 0) {
            throw ValidationException::withMessages([
                'assessment' => 'Payments have been receipted against this assessment. Void the receipts first — an assessment with money against it cannot be erased.',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'reason.required' => 'Give a reason — voiding an issued assessment is accountable.',
            'reason.min' => 'Give a fuller reason than that.',
        ]);

        $assessment->forceFill([
            'status' => StudentAssessment::VOIDED,
            'voided_at' => now(),
            'voided_by' => $request->user()->id,
            'void_reason' => $validated['reason'],
        ])->save();

        $this->log(
            $assessment->student,
            'Assessment voided — '.AdmissionPaymentPresenter::peso($assessment->total())
                .' — '.$validated['reason'],
            'warning',
        );

        return $this->fresh($request, $assessment->student, 'Assessment voided');
    }

    /* ------------------------------------------------------------------ */

    private function assertDraft(StudentAssessment $assessment): void
    {
        if (! $assessment->isDraft()) {
            throw ValidationException::withMessages([
                'assessment' => $assessment->isVoided()
                    ? 'This assessment is voided.'
                    : 'This assessment has been issued. Void it to draw up a replacement — an issued bill is not edited in place.',
            ]);
        }
    }

    private function assertOwns(StudentAssessment $assessment, StudentAssessmentItem $item): void
    {
        abort_unless((int) $item->student_assessment_id === (int) $assessment->id, 404);
    }

    private function log(?Student $student, string $action, string $severity = 'info'): void
    {
        if ($student === null) {
            return;
        }

        AuditLog::record(
            $action,
            $student->student_no.' — '.$student->fullName(),
            'accounting',
            $severity,
        );
    }

    /**
     * Every mutation answers with the whole re-derived screen, and the
     * clearance re-sync sits here rather than at the end of each action — so a
     * newly added endpoint inherits it instead of having to remember.
     */
    private function fresh(Request $request, ?Student $student, string $message): JsonResponse
    {
        if ($student !== null) {
            AccountingClearance::sync($student->fresh(), $request->user());

            // The Registrar's clearance matrix and the family's own record both
            // read this office's row.
            RealtimeSync::registrar([RealtimeSync::STUDENT_RECORDS]);
            RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);
        }

        RealtimeSync::accounting([
            RealtimeSync::ACCOUNTING_LEDGER,
            RealtimeSync::ACCOUNTING_CLEARANCE,
        ]);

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
