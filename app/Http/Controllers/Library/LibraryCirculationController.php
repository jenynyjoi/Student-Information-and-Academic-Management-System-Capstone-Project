<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\AccountingCharge;
use App\Models\LibraryAccountability;
use App\Models\LibraryLoan;
use App\Models\LibraryMaterial;
use App\Models\Student;
use App\Support\LibraryCirculation;
use App\Support\LibraryClearance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The Circulation Desk: issuing, returning, and declaring a copy lost or
 * damaged.
 *
 * TWO RULES RUN THROUGH EVERY ACTION HERE.
 *
 * **Declaring is not charging.** A declaration always creates a
 * {@see LibraryAccountability} — the record that the learner owes the school a
 * book. Whether it *also* posts money to Accounting depends entirely on whether
 * the school has a value on file for the copy and, for lateness, whether it has
 * adopted a fine at all. A material with no replacement value produces an
 * accountability with no peso figure, which is honest: the book is still owed
 * and no amount has been invented.
 *
 * **Nothing here touches a payment.** The most this office can do with money is
 * post an assessment into Accounting's ledger. Receipting it belongs to
 * Accounting's own ChargeController, and there is no route from this controller
 * to that table.
 */
class LibraryCirculationController extends Controller
{
    /**
     * Issue a copy to a learner.
     *
     * Refuses over the borrowing rules rather than the clearance ones — a
     * learner with an unreturned book is stopped from taking a second long
     * before anyone thinks about end-of-year sign-off, and the two rules are
     * configured separately so relaxing one never quietly relaxes the other.
     */
    public function issue(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'library_material_id' => ['required', 'integer', 'exists:library_materials,id'],
            'remarks' => ['nullable', 'string', 'max:180'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $material = LibraryMaterial::findOrFail($data['library_material_id']);

        if (! $material->isLendable()) {
            throw ValidationException::withMessages([
                'library_material_id' => $material->accession_no.' is '
                    .strtolower($material->statusLabel()).' and cannot be issued.',
            ]);
        }

        $check = LibraryCirculation::borrowingCheck($student);

        if (! $check['allowed']) {
            throw ValidationException::withMessages([
                'student_id' => $check['reason'],
            ]);
        }

        $due = LibraryCirculation::dueDate();

        DB::transaction(function () use ($student, $material, $due, $data, $request) {
            $material->forceFill(['status' => LibraryMaterial::ON_LOAN])->save();

            LibraryLoan::create([
                'student_id' => $student->id,
                'library_material_id' => $material->id,
                'academic_year' => $student->academic_year,
                'borrowed_at' => now()->toDateString(),
                'due_at' => $due->toDateString(),
                'status' => LibraryLoan::BORROWED,
                'issued_by' => $request->user()?->id,
                'remarks' => $data['remarks'] ?? null,
            ]);
        });

        // A book in a learner's hands is an unreturned material, and "no
        // unreturned materials" is the first line of the clearance rule — so
        // issuing one legitimately moves a cleared learner back to Requirement
        // Due. That is the policy, not an accident of the sync.
        LibraryClearance::sync($student, $request->user());

        LibraryPortalController::log(
            $student,
            'Library issued '.$material->accession_no.' ('.$material->title.') — due '.$due->format('M d, Y'),
        );

        return LibraryPortalController::fresh(
            $request,
            $material->title.' issued to '.$student->first_name.' — due '.$due->format('M d, Y').'.',
            $student,
        );
    }

    /**
     * Take a copy back.
     *
     * An overdue return raises an accountability **only where the school has
     * adopted a fine**. With `overdue_fine_per_day` unset — which is how this
     * ships, because MMSC has not confirmed one — a late return is simply a
     * late return: the book is back, nothing is owed, and no charge appears.
     */
    public function markReturned(Request $request, LibraryLoan $loan): JsonResponse
    {
        if (! $loan->isOutstanding()) {
            throw ValidationException::withMessages([
                'loan' => 'This loan is already closed ('.strtolower($loan->stateLabel()).').',
            ]);
        }

        $data = $request->validate([
            'remarks' => ['nullable', 'string', 'max:180'],
        ]);

        $student = $loan->student;
        $material = $loan->material;
        $daysLate = $loan->daysLate();

        $accountability = DB::transaction(function () use ($loan, $material, $data, $request, $student) {
            $loan->forceFill([
                'status' => LibraryLoan::RETURNED,
                'returned_at' => now(),
                'received_by' => $request->user()?->id,
                'remarks' => $data['remarks'] ?? $loan->remarks,
            ])->save();

            if ($material !== null && $material->status === LibraryMaterial::ON_LOAN) {
                $material->forceFill(['status' => LibraryMaterial::AVAILABLE])->save();
            }

            $fine = LibraryCirculation::overdueFine($loan);

            if ($fine === null || $fine <= 0) {
                return null;
            }

            $item = self::raise(
                $student,
                $loan,
                LibraryAccountability::KIND_OVERDUE,
                'Overdue return: '.($material?->title ?? 'library material')
                    .' ('.$loan->daysLate().' '.($loan->daysLate() === 1 ? 'day' : 'days').' late)',
                $request,
            );

            self::assess($item, $student, $fine, $request);

            return $item;
        });

        LibraryClearance::sync($student->fresh(), $request->user());

        LibraryPortalController::log(
            $student,
            'Library received '.($material?->accession_no ?? 'material')
                .($daysLate > 0 ? ' — '.$daysLate.' day(s) late' : ' — on time')
                .($accountability !== null ? ' — assessed '.$accountability->reference : ''),
        );

        return LibraryPortalController::fresh(
            $request,
            ($material?->title ?? 'Material').' returned'
                .($accountability !== null ? ' — overdue charge posted to Accounting.' : '.'),
            $student,
            touchedAccounting: $accountability !== null,
        );
    }

    /**
     * Declare a copy lost.
     *
     * The assessment defaults to the material's replacement value plus any
     * configured processing fee, and the librarian may correct it — a school
     * does negotiate a replacement in kind, and the counter is where that is
     * agreed. Setting it to nothing is a legitimate answer: the accountability
     * stands, no money is claimed.
     */
    public function declareLost(Request $request, LibraryLoan $loan): JsonResponse
    {
        return $this->declare($request, $loan, LibraryAccountability::KIND_LOST);
    }

    /**
     * Declare a copy damaged. Same shape as a loss, with the damage level
     * recorded as the administrative detail.
     */
    public function declareDamaged(Request $request, LibraryLoan $loan): JsonResponse
    {
        return $this->declare($request, $loan, LibraryAccountability::KIND_DAMAGED);
    }

    private function declare(Request $request, LibraryLoan $loan, string $kind): JsonResponse
    {
        if (! $loan->isOutstanding()) {
            throw ValidationException::withMessages([
                'loan' => 'This loan is already closed ('.strtolower($loan->stateLabel()).').',
            ]);
        }

        $lost = $kind === LibraryAccountability::KIND_LOST;

        $data = $request->validate([
            'details' => [$lost ? 'nullable' : 'required', 'string', 'max:400'],

            // Nullable on purpose. Null means "no money assessed", which is a
            // real outcome and not a missing field — see the class docblock.
            'assessed_amount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        $student = $loan->student;
        $material = $loan->material;

        // The default the modal was seeded with, recomputed here so a replayed
        // request cannot smuggle a figure the screen never offered.
        $amount = array_key_exists('assessed_amount', $data)
            ? $data['assessed_amount']
            : ($lost && $material !== null ? LibraryCirculation::lostAssessment($material) : null);

        $item = DB::transaction(function () use ($loan, $material, $kind, $lost, $data, $amount, $student, $request) {
            $loan->forceFill([
                'status' => $lost ? LibraryLoan::LOST : LibraryLoan::DAMAGED,
                'received_by' => $request->user()?->id,
                'returned_at' => $lost ? null : now(),
            ])->save();

            if ($material !== null) {
                $material->forceFill([
                    'status' => $lost ? LibraryMaterial::LOST : LibraryMaterial::DAMAGED,
                ])->save();
            }

            $item = self::raise(
                $student,
                $loan,
                $kind,
                ($lost ? 'Lost: ' : 'Damaged: ').($material?->title ?? 'library material'),
                $request,
                $data['details'] ?? null,
            );

            if ($amount !== null && $amount > 0) {
                self::assess($item, $student, (int) $amount, $request);
            }

            return $item;
        });

        LibraryClearance::sync($student->fresh(), $request->user());

        LibraryPortalController::log(
            $student,
            'Library declared '.($material?->accession_no ?? 'material').' '.$kind
                .' — '.$item->reference
                .($amount ? ' — assessed '.LibraryCirculation::peso((int) $amount).' to Accounting' : ' — no monetary assessment'),
            'warning',
        );

        return LibraryPortalController::fresh(
            $request,
            ($material?->title ?? 'Material').' declared '.$kind.' — '.$item->reference
                .($amount ? ', '.LibraryCirculation::peso((int) $amount).' posted to Accounting.' : ', no charge assessed.'),
            $student,
            touchedAccounting: (bool) $amount,
        );
    }

    /**
     * Create the obligation. Always — this is the Library's own record, and it
     * exists whether or not money is involved.
     */
    private static function raise(
        Student $student,
        ?LibraryLoan $loan,
        string $kind,
        string $description,
        Request $request,
        ?string $details = null,
    ): LibraryAccountability {
        return LibraryAccountability::create([
            'reference' => LibraryAccountability::generateReference(),
            'student_id' => $student->id,
            'library_loan_id' => $loan?->id,
            'academic_year' => $student->academic_year,
            'kind' => $kind,
            'description' => $description,
            'details' => $details,
            'status' => LibraryAccountability::OUTSTANDING,
            'raised_by' => $request->user()?->id,
        ]);
    }

    /**
     * Post the money into Accounting's ledger.
     *
     * This is the entire extent of the Library's reach into finance: it states
     * an amount, and Accounting owns everything after. Note what is *not* here
     * — no payment row, no status, no balance. Those are Accounting's to write
     * and the Library's only to read.
     */
    private static function assess(
        LibraryAccountability $item,
        Student $student,
        int $amount,
        Request $request,
    ): AccountingCharge {
        return AccountingCharge::create([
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
}
