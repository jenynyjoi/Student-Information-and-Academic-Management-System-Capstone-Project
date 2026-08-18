<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\AccountingCharge;
use App\Models\LibraryAccountability;
use App\Models\LibraryMaterial;
use App\Models\Student;
use App\Support\LibraryCirculation;
use App\Support\LibraryClearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Closing a Library Accountability — and the one case where the Library cannot.
 *
 * THE RULE THIS CONTROLLER EXISTS TO ENFORCE: **a monetary accountability is
 * not the Library's to close.** `resolve()` refuses outright when an Accounting
 * charge stands against the item, and it refuses on the server whatever the
 * screen showed. A librarian who could tick a ₱500 lost-book charge closed
 * would be recording a payment, which is precisely the thing the module
 * separates the two offices to prevent — and the school would then hold two
 * disagreeing answers to whether the money ever arrived.
 *
 * What the Library *can* close is the material question: the copy turned up, or
 * the family brought a replacement in kind. Both are things a librarian can see
 * from behind the desk, which is why they belong here.
 */
class LibraryAccountabilityController extends Controller
{
    /**
     * The material question is settled — the copy came back, or a replacement
     * was accepted in kind.
     */
    public function resolve(Request $request, LibraryAccountability $accountability): JsonResponse
    {
        if (! $accountability->isOutstanding()) {
            throw ValidationException::withMessages([
                'accountability' => 'This accountability is already closed.',
            ]);
        }

        $charge = $accountability->accountingCharge();

        if ($charge !== null) {
            throw ValidationException::withMessages([
                'accountability' => $accountability->reference.' carries an Accounting assessment of '
                    .LibraryCirculation::peso($charge->amount).' ('.strtolower($charge->statusLabel())
                    .'). The Library cannot close it — it clears by itself once Accounting records the '
                    .'payment or waives the charge.',
            ]);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:180'],
            'restore_material' => ['nullable', 'boolean'],
        ]);

        $student = $accountability->student;

        DB::transaction(function () use ($accountability, $data, $request) {
            $accountability->forceFill([
                'status' => LibraryAccountability::RESOLVED,
                'resolved_at' => now(),
                'resolved_by' => $request->user()?->id,
                'resolution_reason' => $data['reason'],
            ])->save();

            // A located copy goes back on the shelf. A replacement accepted in
            // kind does not resurrect the original, so this is a tick rather
            // than something inferred from the resolution.
            if (($data['restore_material'] ?? false) && $accountability->loan?->material !== null) {
                $accountability->loan->material
                    ->forceFill(['status' => LibraryMaterial::AVAILABLE])
                    ->save();
            }
        });

        LibraryClearance::sync($student->fresh(), $request->user());

        LibraryPortalController::log(
            $student,
            'Library resolved '.$accountability->reference.' — '.$data['reason'],
        );

        return LibraryPortalController::fresh(
            $request,
            $accountability->reference.' resolved.',
            $student,
        );
    }

    /**
     * Raise an accountability that has no loan behind it.
     *
     * A reference book damaged in the reading room, a periodical taken from the
     * shelf — real obligations with no borrowing record to hang off. Rare, but
     * without this the librarian's only route would be to invent a loan, which
     * would put a fictitious borrowing event in a learner's history.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'kind' => ['required', 'string', 'in:'.implode(',', array_keys(LibraryAccountability::KIND_LABELS))],
            'description' => ['required', 'string', 'max:180'],
            'details' => ['nullable', 'string', 'max:400'],
            'assessed_amount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $amount = $data['assessed_amount'] ?? null;

        $item = DB::transaction(function () use ($student, $data, $amount, $request) {
            $item = LibraryAccountability::create([
                'reference' => LibraryAccountability::generateReference(),
                'student_id' => $student->id,
                'academic_year' => $student->academic_year,
                'kind' => $data['kind'],
                'description' => $data['description'],
                'details' => $data['details'] ?? null,
                'status' => LibraryAccountability::OUTSTANDING,
                'raised_by' => $request->user()?->id,
            ]);

            if ($amount !== null && $amount > 0) {
                AccountingCharge::create([
                    'reference' => AccountingCharge::generateReference(),
                    'student_id' => $student->id,
                    'academic_year' => $student->academic_year,
                    'origin' => AccountingCharge::ORIGIN_LIBRARY,
                    'origin_id' => $item->id,
                    'description' => $item->description,
                    'amount' => $amount,
                    'posted_by' => $request->user()?->id,
                ]);
            }

            return $item;
        });

        LibraryClearance::sync($student->fresh(), $request->user());

        LibraryPortalController::log(
            $student,
            'Library raised '.$item->reference.' — '.$item->description
                .($amount ? ' — assessed '.LibraryCirculation::peso((int) $amount) : ' — no monetary assessment'),
            'warning',
        );

        return LibraryPortalController::fresh(
            $request,
            $item->reference.' raised against '.$student->first_name.'.',
            $student,
            touchedAccounting: (bool) $amount,
        );
    }
}
