<?php

namespace Tests\Feature;

use App\Models\AccountingCharge;
use App\Models\AccountingChargePayment;
use App\Models\AuditLog;
use App\Models\LibraryAccountability;
use App\Models\LibraryLoan;
use App\Models\LibraryMaterial;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;
use App\Support\DocumentClearance;
use App\Support\FamilyPortalPresenter;
use App\Support\LibraryClearance;
use App\Support\LibraryPortalPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Library, and its connection to Accounting.
 *
 * The thing these tests exist to protect is the boundary between the two
 * offices. It is easy to write a Library module that quietly keeps its own
 * record of who has paid, and the school only finds out it has two disagreeing
 * answers when a parent produces a receipt for a debt the library screen still
 * shows outstanding. So several tests below assert what the Library
 * *cannot* do, and one asserts the route does not exist at all.
 */
class LibraryPortalTest extends TestCase
{
    use RefreshDatabase;

    /** Memoised — several tests act as the same office more than once. */
    private function staff(string $name, string $email, string $role): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'role' => $role, 'status' => 'Active'],
        );
    }

    private function librarian(): User
    {
        return $this->staff('Marilou Salas', 'library@mmsc.edu.ph', 'library');
    }

    private function cashier(): User
    {
        return $this->staff('Grace Bautista', 'accounting@mmsc.edu.ph', 'accounting');
    }

    private function registrar(): User
    {
        return $this->staff('Ma. Rosario Cruz', 'registrar@mmsc.edu.ph', 'registrar');
    }

    private function learner(array $attributes = []): Student
    {
        static $n = 0;
        $n++;

        return Student::create(array_merge([
            'student_no' => '2026-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'lrn' => '10733829'.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
            'first_name' => 'Juan'.$n,
            'last_name' => 'Cruz',
            'gender' => $n % 2 ? 'Male' : 'Female',
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 10',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
        ], $attributes));
    }

    private function material(array $attributes = []): LibraryMaterial
    {
        static $n = 0;
        $n++;

        return LibraryMaterial::create(array_merge([
            'accession_no' => 'MMSC-'.str_pad((string) (5000 + $n), 5, '0', STR_PAD_LEFT),
            'title' => 'Earth and Life Science '.$n,
            'author' => 'DepEd',
            'category' => 'Textbook',
            'replacement_value' => 500,
            'status' => LibraryMaterial::AVAILABLE,
        ], $attributes));
    }

    /** Issue a copy directly, bypassing the endpoint, for arranging a fixture. */
    private function lend(Student $student, LibraryMaterial $material, ?string $due = null): LibraryLoan
    {
        $material->forceFill(['status' => LibraryMaterial::ON_LOAN])->save();

        return LibraryLoan::create([
            'student_id' => $student->id,
            'library_material_id' => $material->id,
            'academic_year' => $student->academic_year,
            'borrowed_at' => now()->subDays(10)->toDateString(),
            'due_at' => $due ?? now()->subDays(3)->toDateString(),
            'status' => LibraryLoan::BORROWED,
        ]);
    }

    private function state(Student $student): array
    {
        return LibraryClearance::state($student->fresh([
            'libraryLoans.material', 'libraryAccountabilities.assessment.payments', 'clearances',
        ]));
    }

    /* ------------------------------------------------------------------
     | Access
     |------------------------------------------------------------------ */

    public function test_the_portal_is_closed_to_every_other_role(): void
    {
        foreach ([$this->registrar(), $this->cashier()] as $user) {
            $this->actingAs($user)->get('/library')->assertForbidden();
        }
    }

    public function test_the_librarian_reaches_their_own_portal(): void
    {
        $this->actingAs($this->librarian())->get('/library')
            ->assertOk()
            ->assertSee('notificationMenuOpen', false)
            ->assertSee('Overdue library loans', false);
    }

    /* ------------------------------------------------------------------
     | Circulation
     |------------------------------------------------------------------ */

    public function test_issuing_a_copy_marks_it_on_loan_and_dates_it_from_the_configured_period(): void
    {
        config()->set('mmsc.library.loan_period_days', 7);

        $student = $this->learner();
        $material = $this->material();

        $this->actingAs($this->librarian())
            ->postJson('/library/loans', [
                'student_id' => $student->id,
                'library_material_id' => $material->id,
            ])
            ->assertOk();

        $loan = LibraryLoan::first();

        $this->assertSame(LibraryLoan::BORROWED, $loan->status);
        $this->assertSame(now()->addDays(7)->toDateString(), $loan->due_at->toDateString());
        $this->assertSame(LibraryMaterial::ON_LOAN, $material->fresh()->status);
    }

    public function test_a_copy_already_out_cannot_be_issued_again(): void
    {
        $material = $this->material();
        $this->lend($this->learner(), $material);

        $this->actingAs($this->librarian())
            ->postJson('/library/loans', [
                'student_id' => $this->learner()->id,
                'library_material_id' => $material->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('library_material_id');
    }

    public function test_borrowing_is_suspended_while_an_item_is_overdue(): void
    {
        $student = $this->learner();
        $this->lend($student, $this->material(), now()->subDay()->toDateString());

        $this->actingAs($this->librarian())
            ->postJson('/library/loans', [
                'student_id' => $student->id,
                'library_material_id' => $this->material()->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_id');
    }

    public function test_the_loan_limit_is_enforced_from_config(): void
    {
        config()->set('mmsc.library.max_loans_per_learner', 1);

        $student = $this->learner();
        // Not yet due, so only the limit can be what refuses the second.
        $this->lend($student, $this->material(), now()->addDays(5)->toDateString());

        $this->actingAs($this->librarian())
            ->postJson('/library/loans', [
                'student_id' => $student->id,
                'library_material_id' => $this->material()->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_id');
    }

    public function test_overdue_is_derived_from_the_due_date_and_never_stored(): void
    {
        $loan = $this->lend($this->learner(), $this->material(), now()->addDay()->toDateString());

        $this->assertSame(LibraryLoan::STATE_BORROWED, $loan->state());

        // Nothing is written; the same row simply reads differently tomorrow.
        $loan->forceFill(['due_at' => now()->subDays(2)->toDateString()])->save();

        $this->assertSame(LibraryLoan::STATE_OVERDUE, $loan->fresh()->state());
        $this->assertSame(LibraryLoan::BORROWED, $loan->fresh()->status);
    }

    /* ------------------------------------------------------------------
     | Returning, and the fine that only exists if the school adopted one
     |------------------------------------------------------------------ */

    public function test_a_late_return_raises_no_charge_where_the_school_has_adopted_no_fine(): void
    {
        // How this ships. MMSC has confirmed no fine schedule.
        config()->set('mmsc.library.overdue_fine_per_day', null);

        $student = $this->learner();
        $loan = $this->lend($student, $this->material(), now()->subDays(5)->toDateString());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/return")
            ->assertOk();

        $this->assertSame(LibraryLoan::RETURNED, $loan->fresh()->status);
        $this->assertSame(0, LibraryAccountability::count());
        $this->assertSame(0, AccountingCharge::count());

        // Book back, nothing owed — so the clearance is open again.
        $this->assertSame(LibraryClearance::READY, $this->state($student)['readiness']);
    }

    public function test_a_late_return_posts_a_charge_once_a_fine_is_configured(): void
    {
        config()->set('mmsc.library.overdue_fine_per_day', 5);

        $student = $this->learner();
        $loan = $this->lend($student, $this->material(), now()->subDays(4)->toDateString());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/return")
            ->assertOk();

        $charge = AccountingCharge::first();

        $this->assertNotNull($charge);
        $this->assertSame(20, $charge->amount);
        $this->assertSame(AccountingCharge::ORIGIN_LIBRARY, $charge->origin);
        $this->assertSame(LibraryAccountability::KIND_OVERDUE, LibraryAccountability::first()->kind);
    }

    public function test_the_overdue_fine_is_capped_where_a_cap_is_configured(): void
    {
        config()->set('mmsc.library.overdue_fine_per_day', 5);
        config()->set('mmsc.library.max_overdue_fine', 30);

        $student = $this->learner();
        $loan = $this->lend($student, $this->material(), now()->subDays(90)->toDateString());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/return")
            ->assertOk();

        $this->assertSame(30, AccountingCharge::first()->amount);
    }

    public function test_a_returned_loan_cannot_be_returned_twice(): void
    {
        $loan = $this->lend($this->learner(), $this->material());
        $loan->forceFill(['status' => LibraryLoan::RETURNED, 'returned_at' => now()])->save();

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/return")
            ->assertStatus(422);
    }

    /* ------------------------------------------------------------------
     | Declaring lost and damaged
     |------------------------------------------------------------------ */

    public function test_declaring_lost_raises_an_accountability_and_assesses_the_replacement_value(): void
    {
        $student = $this->learner();
        $material = $this->material(['replacement_value' => 500]);
        $loan = $this->lend($student, $material);

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $item = LibraryAccountability::first();

        $this->assertSame(LibraryAccountability::KIND_LOST, $item->kind);
        $this->assertStringStartsWith('LA-', $item->reference);
        $this->assertSame(LibraryMaterial::LOST, $material->fresh()->status);
        $this->assertSame(500, AccountingCharge::first()->amount);
        $this->assertTrue($item->fresh()->isMonetary());
    }

    public function test_a_copy_with_no_replacement_value_is_declared_lost_with_no_money_asserted(): void
    {
        $student = $this->learner();
        $material = $this->material(['replacement_value' => null]);
        $loan = $this->lend($student, $material);

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost")
            ->assertOk();

        $item = LibraryAccountability::first();

        // The book is still owed. No peso figure was invented for it.
        $this->assertTrue($item->isOutstanding());
        $this->assertFalse($item->isMonetary());
        $this->assertSame(0, AccountingCharge::count());
    }

    public function test_a_lost_processing_fee_is_added_on_top_of_the_replacement_value(): void
    {
        config()->set('mmsc.library.lost_processing_fee', 50);

        $material = $this->material(['replacement_value' => 500]);
        $loan = $this->lend($this->learner(), $material);

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost")
            ->assertOk();

        $this->assertSame(550, AccountingCharge::first()->amount);
    }

    public function test_declaring_damaged_requires_the_damage_to_be_described(): void
    {
        $loan = $this->lend($this->learner(), $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/damaged", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('details');
    }

    /* ------------------------------------------------------------------
     | The boundary: what the Library cannot do
     |------------------------------------------------------------------ */

    public function test_the_library_cannot_close_a_monetary_accountability(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $item = LibraryAccountability::first();

        $this->actingAs($this->librarian())
            ->postJson("/library/accountabilities/{$item->id}/resolve", [
                'reason' => 'Family says they already paid at the window',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('accountability');

        $this->assertTrue($item->fresh()->isOutstanding());
    }

    public function test_the_library_can_close_a_non_monetary_accountability(): void
    {
        $student = $this->learner();
        $material = $this->material(['replacement_value' => null]);
        $loan = $this->lend($student, $material);

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost")
            ->assertOk();

        $item = LibraryAccountability::first();

        $this->actingAs($this->librarian())
            ->postJson("/library/accountabilities/{$item->id}/resolve", [
                'reason' => 'Replacement copy accepted in kind at the desk',
                'restore_material' => false,
            ])
            ->assertOk();

        $this->assertFalse($item->fresh()->isOutstanding());
        $this->assertSame(LibraryClearance::READY, $this->state($student)['readiness']);
    }

    public function test_there_is_no_library_route_that_records_a_payment(): void
    {
        $names = collect(app('router')->getRoutes())
            ->map(fn ($r) => $r->getName())
            ->filter()
            ->filter(fn (string $n) => str_starts_with($n, 'library.'))
            ->values();

        foreach ($names as $name) {
            $this->assertStringNotContainsString('payment', $name);
            $this->assertStringNotContainsString('waive', $name);
        }

        // And the ledger's own endpoints are closed to the librarian.
        $charge = AccountingCharge::create([
            'reference' => AccountingCharge::generateReference(),
            'student_id' => $this->learner()->id,
            'academic_year' => '2026-2027',
            'origin' => AccountingCharge::ORIGIN_LIBRARY,
            'description' => 'Lost: Earth and Life Science',
            'amount' => 500,
        ]);

        $this->actingAs($this->librarian())
            ->postJson("/accounting/charges/{$charge->id}/payments", ['amount' => 500, 'method' => 'cash'])
            ->assertForbidden();
    }

    public function test_there_is_no_bulk_clear_route(): void
    {
        $names = collect(app('router')->getRoutes())
            ->map(fn ($r) => $r->getName())
            ->filter()
            ->filter(fn (string $n) => str_starts_with($n, 'library.'))
            ->values()
            ->all();

        foreach ($names as $name) {
            $this->assertStringNotContainsString('bulk', $name);
        }
    }

    /* ------------------------------------------------------------------
     | Library → Accounting → Library
     |------------------------------------------------------------------ */

    public function test_recording_the_payment_settles_the_accountability_and_opens_the_clearance(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $charge = AccountingCharge::first();

        // Before: the Library is held, and it is held on money it cannot touch.
        $before = $this->state($student);
        $this->assertSame(LibraryClearance::STATE_REQUIREMENT_DUE, $before['state']);
        $this->assertTrue($before['awaiting_accounting']);
        $this->assertSame(500, $before['amount_outstanding']);

        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/payments", [
                'amount' => 500,
                'method' => 'cash',
            ])
            ->assertOk();

        // After: nothing was ticked in the Library and the hold is gone.
        $after = $this->state($student);
        $this->assertSame(LibraryClearance::READY, $after['readiness']);
        $this->assertFalse($after['awaiting_accounting']);
        $this->assertFalse(LibraryAccountability::first()->isOutstanding());

        $this->assertSame(
            StudentClearance::PENDING,
            $student->fresh(['clearances'])->clearanceFor('library')->status,
        );
    }

    public function test_a_library_assessment_reaches_the_cashier_queue(): void
    {
        $student = $this->learner(['first_name' => 'Rafael']);
        $loan = $this->lend($student, $this->material(['title' => 'General Mathematics']));

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        // The Cashier's screen renders it without anybody carrying a slip over.
        $this->actingAs($this->cashier())
            ->get('/accounting')
            ->assertOk()
            ->assertSee('General Mathematics', false)
            ->assertSee(AccountingCharge::first()->reference, false);
    }

    public function test_a_part_payment_leaves_the_accountability_outstanding(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $charge = AccountingCharge::first();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/payments", ['amount' => 300, 'method' => 'cash'])
            ->assertOk();

        $this->assertSame(AccountingCharge::PARTIALLY_PAID, $charge->fresh()->load('payments')->status());
        $this->assertTrue(LibraryAccountability::first()->isOutstanding());
        $this->assertSame(200, $this->state($student)['amount_outstanding']);
    }

    public function test_a_payment_cannot_exceed_the_balance(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $this->actingAs($this->cashier())
            ->postJson('/accounting/charges/'.AccountingCharge::first()->id.'/payments', [
                'amount' => 600, 'method' => 'cash',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');
    }

    public function test_receipt_numbers_are_sequential_and_kept_apart_from_the_admission_series(): void
    {
        $student = $this->learner();

        foreach (range(1, 2) as $i) {
            $loan = $this->lend($student, $this->material());
            $this->actingAs($this->librarian())
                ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 100])
                ->assertOk();
        }

        foreach (AccountingCharge::all() as $charge) {
            $this->actingAs($this->cashier())
                ->postJson("/accounting/charges/{$charge->id}/payments", ['amount' => 100, 'method' => 'cash'])
                ->assertOk();
        }

        $numbers = AccountingChargePayment::orderBy('id')->pluck('or_number')->all();

        $this->assertSame(
            ['MR-'.now()->format('y').'-00001', 'MR-'.now()->format('y').'-00002'],
            $numbers,
        );
    }

    public function test_voiding_a_receipt_reopens_the_accountability(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $charge = AccountingCharge::first();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/payments", ['amount' => 500, 'method' => 'cash'])
            ->assertOk();

        $this->assertFalse(LibraryAccountability::first()->isOutstanding());

        $payment = AccountingChargePayment::first();

        $this->actingAs($this->cashier())
            ->deleteJson("/accounting/charges/{$charge->id}/payments/{$payment->id}", [
                'reason' => 'Cheque returned unpaid by the bank',
            ])
            ->assertOk();

        // The receipt row survives — a cancelled receipt is still evidence.
        $this->assertNotNull($payment->fresh()->voided_at);
        $this->assertSame(1, AccountingChargePayment::count());
        $this->assertTrue(LibraryAccountability::first()->isOutstanding());
    }

    public function test_a_receipt_cannot_be_voided_after_the_day_it_was_issued(): void
    {
        $charge = AccountingCharge::create([
            'reference' => AccountingCharge::generateReference(),
            'student_id' => $this->learner()->id,
            'academic_year' => '2026-2027',
            'origin' => AccountingCharge::ORIGIN_LIBRARY,
            'description' => 'Lost material',
            'amount' => 500,
        ]);

        $payment = AccountingChargePayment::create([
            'or_number' => AccountingChargePayment::generateOrNumber(),
            'accounting_charge_id' => $charge->id,
            'amount' => 500,
            'method' => 'cash',
            'paid_at' => now()->subDays(2),
        ]);

        $this->actingAs($this->cashier())
            ->deleteJson("/accounting/charges/{$charge->id}/payments/{$payment->id}", [
                'reason' => 'Recorded against the wrong learner',
            ])
            ->assertStatus(422);
    }

    public function test_a_waiver_settles_the_charge_and_names_who_authorised_it(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $charge = AccountingCharge::first();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/waive", [
                'reason' => 'Family produced the copy after the assessment was posted',
                'authority' => 'School Head',
            ])
            ->assertOk();

        $this->assertSame(AccountingCharge::WAIVED, $charge->fresh()->load('payments')->status());
        $this->assertSame('School Head', $charge->fresh()->waiver_authority);
        $this->assertFalse(LibraryAccountability::first()->isOutstanding());

        // The accountability itself stands. The book was still lost; that is
        // not the thing that was waived.
        $this->assertSame(LibraryAccountability::OUTSTANDING, LibraryAccountability::first()->status);
    }

    public function test_a_waiver_requires_a_named_authority(): void
    {
        $charge = AccountingCharge::create([
            'reference' => AccountingCharge::generateReference(),
            'student_id' => $this->learner()->id,
            'academic_year' => '2026-2027',
            'origin' => AccountingCharge::ORIGIN_LIBRARY,
            'description' => 'Lost material',
            'amount' => 500,
        ]);

        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/waive", [
                'reason' => 'The School Head said it was fine to write off',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('authority');
    }

    public function test_a_charge_with_payments_against_it_cannot_be_voided(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $charge = AccountingCharge::first();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/payments", ['amount' => 200, 'method' => 'cash'])
            ->assertOk();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/void", [
                'reason' => 'Assessed against the wrong learner entirely',
            ])
            ->assertStatus(422);
    }

    /* ------------------------------------------------------------------
     | The four displayed states
     |------------------------------------------------------------------ */

    public function test_a_learner_nobody_has_looked_at_reads_pending_review_not_cleared(): void
    {
        $state = $this->state($this->learner());

        $this->assertSame(LibraryClearance::STATE_PENDING_REVIEW, $state['state']);
        $this->assertSame('Pending Review', $state['label']);
    }

    public function test_an_unreturned_book_reads_requirement_due(): void
    {
        $student = $this->learner();
        $this->lend($student, $this->material(), now()->addDays(3)->toDateString());

        LibraryClearance::sync($student);

        $state = $this->state($student);

        $this->assertSame(LibraryClearance::STATE_REQUIREMENT_DUE, $state['state']);

        // Stored as `uncleared`, not `pending` — DocumentClearance reads the
        // first as "something is owed" and the second as "nobody has answered".
        $this->assertSame(
            StudentClearance::UNCLEARED,
            $student->fresh(['clearances'])->clearanceFor('library')->status,
        );
    }

    public function test_a_manual_hold_with_nothing_outstanding_reads_library_hold_and_does_not_lift_itself(): void
    {
        $student = $this->learner();

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/hold", [
                'reason' => 'Reading-room privileges suspended pending a conduct review',
            ])
            ->assertOk();

        $this->assertSame(LibraryClearance::STATE_LIBRARY_HOLD, $this->state($student)['state']);

        // Nothing is outstanding, so a requirement-driven sync would lift it.
        // A librarian's own hold is theirs to withdraw.
        LibraryClearance::sync($student->fresh());

        $this->assertSame(LibraryClearance::STATE_LIBRARY_HOLD, $this->state($student)['state']);
    }

    public function test_a_hold_requires_a_reason(): void
    {
        $student = $this->learner();

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/hold", ['reason' => 'no'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');
    }

    /* ------------------------------------------------------------------
     | Sign-off
     |------------------------------------------------------------------ */

    public function test_clearing_is_refused_while_a_book_is_still_out(): void
    {
        $student = $this->learner();
        $this->lend($student, $this->material(), now()->addDays(3)->toDateString());

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/clear")
            ->assertStatus(422)
            ->assertJsonValidationErrors('clearance');

        $this->assertNotSame(
            StudentClearance::CLEARED,
            $student->fresh(['clearances'])->clearanceFor('library')?->status,
        );
    }

    public function test_the_gate_is_re_derived_server_side_whatever_the_client_posts(): void
    {
        $student = $this->learner();
        $this->lend($student, $this->material(), now()->addDays(3)->toDateString());

        // A replayed request that skipped the disabled button.
        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/clear", [
                'can_clear' => true,
                'checklist' => ['materials_returned' => true],
            ])
            ->assertStatus(422);
    }

    public function test_a_settled_learner_can_be_signed_off_and_it_is_recorded_as_an_act(): void
    {
        $student = $this->learner();

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/clear")
            ->assertOk();

        $row = $student->fresh(['clearances'])->clearanceFor('library');

        $this->assertSame(StudentClearance::CLEARED, $row->status);
        $this->assertNotNull($row->updated_by);
    }

    public function test_issuing_a_book_to_a_cleared_learner_moves_them_back_to_requirement_due(): void
    {
        $student = $this->learner();

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/clear")
            ->assertOk();

        $this->actingAs($this->librarian())
            ->postJson('/library/loans', [
                'student_id' => $student->id,
                'library_material_id' => $this->material()->id,
            ])
            ->assertOk();

        // "No unreturned materials" is the first line of the clearance rule,
        // so this is the policy working rather than the sync misfiring.
        $this->assertSame(LibraryClearance::STATE_REQUIREMENT_DUE, $this->state($student)['state']);
    }

    public function test_the_strictness_switch_turns_the_gate_into_advice(): void
    {
        config()->set('mmsc.library.require_no_outstanding_items', false);

        $student = $this->learner();
        $this->lend($student, $this->material(), now()->addDays(3)->toDateString());

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/clear")
            ->assertOk();

        $this->assertSame(
            StudentClearance::CLEARED,
            $student->fresh(['clearances'])->clearanceFor('library')->status,
        );
    }

    public function test_reverting_a_sign_off_requires_a_reason_and_re_asserts_what_is_still_owed(): void
    {
        $student = $this->learner();

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/clear")
            ->assertOk();

        $this->lend($student, $this->material(), now()->addDays(3)->toDateString());

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/revert", ['reason' => 'x'])
            ->assertStatus(422);

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/revert", [
                'reason' => 'Signed off in error — the learner still holds a textbook',
            ])
            ->assertOk();

        // Not left sitting in Pending Review holding a library book.
        $this->assertSame(LibraryClearance::STATE_REQUIREMENT_DUE, $this->state($student)['state']);
    }

    /* ------------------------------------------------------------------
     | Force Clear
     |------------------------------------------------------------------ */

    public function test_force_clear_demands_an_approved_reason_and_a_written_justification(): void
    {
        $student = $this->learner();
        $this->lend($student, $this->material(), now()->addDays(3)->toDateString());

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/force", [
                'reason' => 'because',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason', 'override_reason']);
    }

    public function test_force_clear_records_the_obligations_it_bypassed_without_deleting_them(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/force", [
                'override_reason' => 'Assessment waived on School Head approval',
                'reason' => 'School Head approved the write-off pending the annual inventory',
                'authority_reference' => 'SH-2026-014',
            ])
            ->assertOk();

        $row = $student->fresh(['clearances'])->clearanceFor('library');

        $this->assertSame(StudentClearance::CLEARED, $row->status);
        $this->assertTrue($row->checklist['force_cleared']);
        $this->assertStringContainsString('bypassed:', $row->checklist['force_reason']);

        // The accountability and its charge are untouched.
        $this->assertTrue(LibraryAccountability::first()->isOutstanding());
        $this->assertSame(AccountingCharge::UNPAID, AccountingCharge::first()->load('payments')->status());

        $this->assertTrue(
            AuditLog::where('severity', 'warning')
                ->where('action', 'like', '%FORCE CLEARED%')
                ->exists(),
        );
    }

    public function test_force_clear_is_refused_when_there_is_nothing_to_force_past(): void
    {
        $student = $this->learner();

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/force", [
                'override_reason' => 'Special Registrar exemption',
                'reason' => 'Nothing is actually outstanding for this learner',
            ])
            ->assertStatus(422);
    }

    /* ------------------------------------------------------------------
     | What the rest of the school sees
     |------------------------------------------------------------------ */

    public function test_a_library_hold_blocks_a_good_standing_certificate_but_not_a_certificate_of_enrollment(): void
    {
        $student = $this->learner();
        $this->lend($student, $this->material(), now()->addDays(3)->toDateString());
        LibraryClearance::sync($student);

        $student = $student->fresh(['clearances']);

        // Good Standing is the one document whose entire meaning is the sweep.
        $this->assertSame(
            DocumentClearance::BLOCKED,
            DocumentClearance::evaluate($student, 'good_standing')['outcome'],
        );

        // A Certificate of Enrollment answers "is this child enrolled?" and an
        // unreturned book is no reason to refuse to answer it.
        $this->assertSame(
            DocumentClearance::CLEAR,
            DocumentClearance::evaluate($student, 'certificate_enrollment')['outcome'],
        );
    }

    public function test_good_moral_is_not_gated_by_the_library(): void
    {
        $student = $this->learner();
        $this->lend($student, $this->material(), now()->addDays(3)->toDateString());
        LibraryClearance::sync($student);

        $offices = collect(DocumentClearance::offices($student->fresh(['clearances']), 'good_moral'))
            ->firstWhere('key', 'library');

        $this->assertSame(DocumentClearance::NOT_REQUIRED, $offices['state']);
    }

    public function test_an_unreturned_book_puts_sf10_release_on_hold(): void
    {
        $student = $this->learner();

        $this->assertFalse($student->sf10ReleaseOnHold());

        $this->lend($student, $this->material(), now()->addDays(3)->toDateString());
        LibraryClearance::sync($student);

        // `mmsc.sf10.release_hold_departments` is Accounting + Library, and
        // until the Library had a writer this could never actually fire.
        $this->assertTrue($student->fresh(['clearances'])->sf10ReleaseOnHold());
    }

    public function test_the_family_sees_their_own_standing_and_where_to_settle_it(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $payload = FamilyPortalPresenter::payload($student->fresh(), 'student');

        $this->assertSame(LibraryClearance::STATE_REQUIREMENT_DUE, $payload['library']['state']);
        $this->assertSame('₱500', $payload['library']['amount_label']);
        $this->assertStringContainsString('Accounting window', $payload['library']['settlement_note']);
        $this->assertCount(1, $payload['library']['accountabilities']);
    }

    public function test_the_registrar_sees_the_result_and_its_reason_not_the_circulation_history(): void
    {
        $student = $this->learner();
        $this->lend($student, $this->material(['title' => 'Noli Me Tangere']), now()->subDays(2)->toDateString());
        LibraryClearance::sync($student);

        $row = $student->fresh(['clearances'])->clearanceFor('library');

        $this->assertSame(StudentClearance::UNCLEARED, $row->status);
        $this->assertStringContainsString('Noli Me Tangere', $row->reason);

        // A reason, not a ledger. Nothing about due dates, accession numbers or
        // who issued it reaches the shared row.
        $this->assertStringNotContainsString('MMSC-', $row->reason);
    }

    /* ------------------------------------------------------------------
     | Dashboard
     |------------------------------------------------------------------ */

    public function test_the_counters_are_read_off_the_roster_rather_than_stored(): void
    {
        $a = $this->learner();
        $b = $this->learner();

        $this->lend($a, $this->material(), now()->subDays(2)->toDateString()); // overdue
        $this->lend($b, $this->material(), now()->addDays(4)->toDateString()); // on time

        LibraryClearance::sync($a);
        LibraryClearance::sync($b);

        $stats = LibraryPortalPresenter::payload('2026-2027')['stats'];

        $this->assertSame(2, $stats['currently_borrowed']);
        $this->assertSame(1, $stats['overdue']);
        $this->assertSame(2, $stats['pending_clearance']);
        $this->assertSame(0, $stats['cleared']);
    }

    public function test_the_priority_panel_names_what_is_waiting_on_accounting(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $keys = collect(LibraryPortalPresenter::payload('2026-2027')['priority'])->pluck('key');

        $this->assertTrue($keys->contains('awaiting_accounting'));
        $this->assertTrue($keys->contains('lost_damaged'));
    }

    public function test_the_priority_panel_is_empty_when_there_is_genuinely_nothing_to_do(): void
    {
        $student = $this->learner();

        $this->actingAs($this->librarian())
            ->postJson("/library/learners/{$student->id}/clearance/clear")
            ->assertOk();

        $this->assertSame([], LibraryPortalPresenter::payload('2026-2027')['priority']);
    }

    public function test_the_screen_says_plainly_when_no_overdue_fine_has_been_adopted(): void
    {
        config()->set('mmsc.library.overdue_fine_per_day', null);

        $policy = LibraryPortalPresenter::payload('2026-2027')['policy'];

        $this->assertNull($policy['overdue_fine_per_day']);
        $this->assertSame('No overdue fine adopted', $policy['overdue_fine_label']);
    }

    /* ------------------------------------------------------------------
     | Withdrawal
     |------------------------------------------------------------------ */

    public function test_a_learner_on_the_way_out_appears_in_the_library_exit_queue(): void
    {
        $student = $this->learner();

        $student->withdrawals()->create([
            'effective_date' => now()->addWeek()->toDateString(),
            'reason' => 'Transfer to another school',
            'destination_school' => 'ABC Academy, Dasmariñas City',
            'status' => 'pending_clearance',
            'previous_student_status' => Student::ACTIVE,
        ]);

        $queue = LibraryPortalPresenter::payload('2026-2027')['exit_queue'];

        $this->assertCount(1, $queue);
        $this->assertSame($student->id, $queue[0]['student_id']);
        $this->assertFalse($queue[0]['signed']);
    }

    /* ------------------------------------------------------------------
     | Audit
     |------------------------------------------------------------------ */

    public function test_every_declaration_is_audited_against_the_learner(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $entry = AuditLog::where('kind', 'library')->latest('id')->first();

        $this->assertNotNull($entry);
        $this->assertStringContainsString($student->student_no, $entry->subject);
        $this->assertSame('warning', $entry->severity);
    }

    public function test_a_receipt_is_audited_under_accounting_not_the_library(): void
    {
        $student = $this->learner();
        $loan = $this->lend($student, $this->material());

        $this->actingAs($this->librarian())
            ->postJson("/library/loans/{$loan->id}/lost", ['assessed_amount' => 500])
            ->assertOk();

        $this->actingAs($this->cashier())
            ->postJson('/accounting/charges/'.AccountingCharge::first()->id.'/payments', [
                'amount' => 500, 'method' => 'cash',
            ])
            ->assertOk();

        $this->assertTrue(
            AuditLog::where('kind', 'accounting')
                ->where('action', 'like', '%receipted%')
                ->exists(),
        );
    }
}
