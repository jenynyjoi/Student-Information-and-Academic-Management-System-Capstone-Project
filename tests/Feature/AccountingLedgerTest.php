<?php

namespace Tests\Feature;

use App\Models\AccountingCharge;
use App\Models\AdmissionApplication;
use App\Models\AdmissionPayment;
use App\Models\AuditLog;
use App\Models\CashierDrawerSession;
use App\Models\Student;
use App\Models\StudentAssessment;
use App\Models\StudentAssessmentItem;
use App\Models\StudentClearance;
use App\Models\StudentPayment;
use App\Models\User;
use App\Support\AccountingClearance;
use App\Support\AccountingPortalPresenter;
use App\Support\AdmissionAssessor;
use App\Support\CashierDrawer;
use App\Support\StudentAssessor;
use App\Support\StudentLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The enrolled-learner ledger, and Accounting's own sign-off.
 *
 * Two boundaries these tests exist to protect, both easy to erode:
 *
 *   1. **Batch import must never create a bill.** A register of names carries
 *      no financial assessment, and the moment the system generates one from a
 *      class list the school is quoting families figures nobody approved.
 *   2. **Accounting clears only Accounting.** It publishes its own status and
 *      consolidates nothing; the Registrar does that and the School Head signs
 *      last. Several tests assert what this office *cannot* do, and one
 *      asserts a route does not exist at all.
 */
class AccountingLedgerTest extends TestCase
{
    public function test_semestral_is_not_an_available_payment_plan(): void
    {
        $this->assertArrayNotHasKey('semestral', config('mmsc.fees.plans'));
        $this->assertNotContains('semestral', array_column(AdmissionAssessor::planOptions(), 'value'));
    }

    use RefreshDatabase;

    private function staff(string $name, string $email, string $role): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'role' => $role, 'status' => 'Active'],
        );
    }

    private function cashier(): User
    {
        return $this->staff('Grace Bautista', 'accounting@mmsc.edu.ph', 'accounting');
    }

    private function librarian(): User
    {
        return $this->staff('Marilou Salas', 'library@mmsc.edu.ph', 'library');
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
            'grade_level' => 'Grade 8',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
        ], $attributes));
    }

    /** A finalized assessment carrying exactly the line items given. */
    private function assess(Student $student, ?array $items = null, string $plan = 'annual'): StudentAssessment
    {
        $assessment = $student->assessments()->create([
            'academic_year' => $student->academic_year,
            'grade_level' => $student->grade_level,
            'payment_plan' => $plan,
            'status' => StudentAssessment::FINALIZED,
            'finalized_at' => now(),
        ]);

        foreach ($items ?? [
            ['category' => StudentAssessmentItem::TUITION, 'label' => 'Tuition Fee', 'amount' => 32500],
            ['category' => StudentAssessmentItem::MISCELLANEOUS, 'label' => 'Miscellaneous Fee', 'amount' => 1500],
        ] as $i => $item) {
            $assessment->items()->create($item + ['sort_order' => ($i + 1) * 10]);
        }

        return $assessment->fresh('items');
    }

    private function charge(Student $student, int $amount, string $origin = 'library'): AccountingCharge
    {
        return AccountingCharge::create([
            'student_id' => $student->id,
            'academic_year' => $student->academic_year,
            'reference' => AccountingCharge::generateReference(),
            'origin' => $origin,
            'description' => 'Lost copy — Noli Me Tangere',
            'amount' => $amount,
            'posted_by' => $this->cashier()->id,
        ]);
    }

    /* ==================================================================
     | Role gating
     |================================================================== */

    public function test_only_accounting_may_reach_the_ledger_endpoints(): void
    {
        $student = $this->learner();

        $this->actingAs($this->librarian())
            ->postJson("/accounting/assessments/students/{$student->id}")
            ->assertForbidden();

        $this->actingAs($this->registrar())
            ->postJson("/accounting/clearance/students/{$student->id}/clear")
            ->assertForbidden();

        $this->actingAs($this->librarian())
            ->postJson('/accounting/drawer/open')
            ->assertForbidden();
    }

    /* ==================================================================
     | Batch import → Accounting: the connection, and its limits
     |================================================================== */

    public function test_a_learner_with_no_assessment_reads_not_yet_assessed_rather_than_zero_owed(): void
    {
        $student = $this->learner();

        $row = AccountingPortalPresenter::learner($student);

        $this->assertSame('not_assessed', $row['financial_state']);
        $this->assertSame('Not Yet Assessed', $row['financial_state_label']);
        $this->assertNull($row['assessment']);

        // Not the same as ₱0 owed: the school has not billed them yet.
        $this->assertSame(0, $row['totals']['balance']);
    }

    public function test_an_unassessed_learner_appears_in_the_cashiers_assessment_queue(): void
    {
        $student = $this->learner();

        $stats = AccountingPortalPresenter::payload('2026-2027')['stats'];

        $this->assertSame(1, $stats['awaiting_assessment']);
        $this->assertSame(
            $student->fullName(),
            collect($stats['awaiting_assessment_names'])->firstWhere('id', $student->id)['name'],
        );
    }

    /**
     * The rule the whole batch-import connection turns on. An SF1 register
     * carries no financial assessment; generating one from a class list would
     * be billing a family a figure nobody at the school agreed.
     */
    public function test_batch_import_creates_no_assessment_payment_or_balance(): void
    {
        $student = $this->learner(['source' => Student::SOURCE_IMPORT]);

        $this->assertNull($student->currentAssessment());
        $this->assertSame(0, StudentAssessment::count());
        $this->assertSame(0, StudentPayment::count());
        $this->assertSame(0, StudentLedger::balanceFor($student));

        // And no clearance row either — silence, not a sign-off.
        $this->assertNull($student->clearanceFor(AccountingClearance::DEPARTMENT));
    }

    public function test_an_unassessed_learner_is_not_reported_as_financially_cleared(): void
    {
        $this->learner();

        $stats = AccountingPortalPresenter::payload('2026-2027')['stats'];

        // Nobody has looked at them. "No balance" is not "cleared" — the
        // mockup's computed default is exactly what this replaces.
        $this->assertSame(0, $stats['cleared']);
        $this->assertSame(1, $stats['pending_review']);
    }

    /* ==================================================================
     | Assessment
     |================================================================== */

    public function test_opening_an_assessment_proposes_the_fee_table_but_issues_nothing(): void
    {
        $student = $this->learner();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/assessments/students/{$student->id}")
            ->assertOk();

        $assessment = $student->fresh()->currentAssessment();

        $this->assertTrue($assessment->isDraft());
        $this->assertFalse($assessment->isLive());

        // Grade 8: ₱32,500 tuition + ₱1,500 JHS other fees, straight from config.
        $this->assertSame(32500, $assessment->items->firstWhere('category', 'tuition')->amount);
        $this->assertSame(1500, $assessment->items->firstWhere('category', 'miscellaneous')->amount);
    }

    public function test_a_draft_assessment_owes_nothing_and_blocks_no_clearance(): void
    {
        $student = $this->learner();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/assessments/students/{$student->id}")
            ->assertOk();

        $student->refresh();

        $this->assertSame(0, StudentLedger::balanceFor($student));
        $this->assertSame([], AccountingClearance::obligations($student));
        $this->assertSame(AccountingClearance::READY, AccountingClearance::readiness($student));
    }

    public function test_finalizing_is_what_turns_a_draft_into_money_owed(): void
    {
        $student = $this->learner();
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson("/accounting/assessments/students/{$student->id}");
        $assessment = $student->fresh()->currentAssessment();

        $this->actingAs($cashier)
            ->postJson("/accounting/assessments/{$assessment->id}/finalize")
            ->assertOk();

        $student->refresh();

        $this->assertTrue($student->currentAssessment()->isLive());
        $this->assertSame(34000, StudentLedger::balanceFor($student));

        // And the hold placed itself — nobody ticked anything.
        $this->assertSame(
            AccountingClearance::STATE_BALANCE_DUE,
            AccountingClearance::state($student->fresh())['state'],
        );
    }

    public function test_an_empty_assessment_cannot_be_issued(): void
    {
        $student = $this->learner(['grade_level' => 'Grade 99']); // no configured rate
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson("/accounting/assessments/students/{$student->id}");
        $assessment = $student->fresh()->currentAssessment();

        $this->assertCount(0, $assessment->items);

        $this->actingAs($cashier)
            ->postJson("/accounting/assessments/{$assessment->id}/finalize")
            ->assertStatus(422);
    }

    public function test_a_grade_with_no_configured_rate_is_reported_as_unconfigured(): void
    {
        // Distinct from "the school charges nothing", which is what a ₱0
        // proposal would silently look like.
        $this->assertFalse(StudentAssessor::isConfigured('Grade 99'));
        $this->assertTrue(StudentAssessor::isConfigured('Grade 8'));
    }

    public function test_a_second_assessment_cannot_be_opened_while_one_stands(): void
    {
        $student = $this->learner();
        $this->assess($student);

        $this->actingAs($this->cashier())
            ->postJson("/accounting/assessments/students/{$student->id}")
            ->assertStatus(422);
    }

    public function test_an_issued_assessment_cannot_be_edited_in_place(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);

        $this->actingAs($this->cashier())
            ->postJson("/accounting/assessments/{$assessment->id}/items", [
                'category' => 'other', 'label' => 'Sneaked in', 'amount' => 500,
            ])
            ->assertStatus(422);
    }

    public function test_voiding_an_assessment_needs_a_reason_and_is_audited(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);

        $this->actingAs($this->cashier())
            ->postJson("/accounting/assessments/{$assessment->id}/void", ['reason' => 'short'])
            ->assertStatus(422);

        $this->actingAs($this->cashier())
            ->postJson("/accounting/assessments/{$assessment->id}/void", [
                'reason' => 'Wrong grade level applied — replacement to follow',
            ])
            ->assertOk();

        $this->assertTrue($assessment->fresh()->isVoided());
        $this->assertNull($student->fresh()->currentAssessment());

        $this->assertTrue(
            AuditLog::query()->where('action', 'like', 'Assessment voided%')->where('severity', 'warning')->exists()
        );
    }

    public function test_an_assessment_with_money_against_it_cannot_be_voided(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson("/accounting/ledger/students/{$student->id}/payments", [
            'method' => 'cash',
            'allocations' => [['item_id' => $assessment->items->first()->id, 'amount' => 5000]],
        ])->assertOk();

        $this->actingAs($cashier)
            ->postJson("/accounting/assessments/{$assessment->id}/void", [
                'reason' => 'Changed our minds about this bill entirely',
            ])
            ->assertStatus(422);
    }

    /* ==================================================================
     | Payment — always allocated
     |================================================================== */

    public function test_a_payment_must_name_the_liability_it_settles(): void
    {
        $student = $this->learner();
        $this->assess($student);

        $this->actingAs($this->cashier())
            ->postJson("/accounting/ledger/students/{$student->id}/payments", [
                'method' => 'cash',
                // No allocations: a receipt that cannot be reconciled back to
                // what was owed.
            ])
            ->assertStatus(422);
    }

    public function test_a_payment_settles_the_line_it_was_allocated_to(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $misc = $assessment->items->firstWhere('category', 'miscellaneous');

        $this->actingAs($this->cashier())
            ->postJson("/accounting/ledger/students/{$student->id}/payments", [
                'method' => 'cash',
                'allocations' => [['item_id' => $misc->id, 'amount' => 1500]],
            ])
            ->assertOk();

        $this->assertTrue($misc->fresh()->isSettled());
        // Tuition is untouched — the ₱1,500 went where it was told to.
        $this->assertSame(32500, $assessment->fresh()->balance());
    }

    public function test_a_payment_larger_than_the_liability_is_refused(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $misc = $assessment->items->firstWhere('category', 'miscellaneous');

        $this->actingAs($this->cashier())
            ->postJson("/accounting/ledger/students/{$student->id}/payments", [
                'method' => 'cash',
                'allocations' => [['item_id' => $misc->id, 'amount' => 5000]],
            ])
            ->assertStatus(422);

        $this->assertSame(0, StudentPayment::count());
    }

    public function test_a_payment_cannot_be_allocated_to_a_discount_line(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student, [
            ['category' => StudentAssessmentItem::TUITION, 'label' => 'Tuition Fee', 'amount' => 32500],
            ['category' => StudentAssessmentItem::DISCOUNT, 'label' => 'ESC grant', 'amount' => 9000],
        ]);

        $discount = $assessment->items->firstWhere('category', 'discount');

        $this->actingAs($this->cashier())
            ->postJson("/accounting/ledger/students/{$student->id}/payments", [
                'method' => 'cash',
                'allocations' => [['item_id' => $discount->id, 'amount' => 100]],
            ])
            ->assertStatus(422);
    }

    public function test_a_discount_reduces_the_total_without_being_payable(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student, [
            ['category' => StudentAssessmentItem::TUITION, 'label' => 'Tuition Fee', 'amount' => 32500],
            ['category' => StudentAssessmentItem::DISCOUNT, 'label' => 'ESC grant', 'amount' => 9000],
        ]);

        $this->assertSame(32500, $assessment->grossTotal());
        $this->assertSame(9000, $assessment->discountTotal());
        $this->assertSame(23500, $assessment->total());

        // But the payable balance is the tuition line, which the discount does
        // not pay down — the school still collects ₱32,500 against it unless a
        // separate arrangement says otherwise.
        $this->assertSame(32500, $assessment->balance());
    }

    public function test_payment_cannot_be_taken_against_a_draft_or_missing_assessment(): void
    {
        $student = $this->learner();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/ledger/students/{$student->id}/payments", [
                'method' => 'cash', 'allocations' => [['item_id' => 1, 'amount' => 100]],
            ])
            ->assertStatus(422);
    }

    public function test_receipt_numbers_are_sequential_and_shared_with_the_admission_book(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $tuition = $assessment->items->firstWhere('category', 'tuition');
        $cashier = $this->cashier();

        // An admission receipt already took OR-…-00001.
        $application = AdmissionApplication::create([
            'google_id' => 'g-or-test', 'google_email' => 'or@gmail.com',
            'guardian_email' => 'or@gmail.com', 'guardian_name' => 'Marites Cruz',
            'first_name' => 'Ana', 'last_name' => 'Santos',
            'grade_level' => 'jhs', 'applicant_type' => 'new', 'gender' => 'Female',
            'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_AWAITING_PAYMENT,
            'reference_code' => 'MMSC-2026-09999',
            'submitted_at' => now(),
        ]);

        AdmissionPayment::create([
            'admission_application_id' => $application->id,
            'or_number' => AdmissionPayment::generateOrNumber(),
            'amount' => 1000,
            'method' => 'cash',
            'paid_at' => now(),
        ]);

        $this->actingAs($cashier)->postJson("/accounting/ledger/students/{$student->id}/payments", [
            'method' => 'cash',
            'allocations' => [['item_id' => $tuition->id, 'amount' => 100]],
        ])->assertOk();

        // The ledger's own receipt must not reuse it. One school, one book.
        $this->assertNotSame(
            AdmissionPayment::first()->or_number,
            StudentPayment::first()->or_number,
        );
        $this->assertStringEndsWith('00002', StudentPayment::first()->or_number);
    }

    public function test_voiding_a_receipt_reopens_the_balance_and_keeps_the_row(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $misc = $assessment->items->firstWhere('category', 'miscellaneous');
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson("/accounting/ledger/students/{$student->id}/payments", [
            'method' => 'cash',
            'allocations' => [['item_id' => $misc->id, 'amount' => 1500]],
        ]);

        $payment = StudentPayment::first();
        $this->assertSame(0, $misc->fresh()->balance());

        $this->actingAs($cashier)
            ->deleteJson("/accounting/ledger/students/{$student->id}/payments/{$payment->id}", [
                'reason' => 'Wrong learner selected at the counter',
            ])
            ->assertOk();

        $this->assertSame(1500, $misc->fresh()->balance());
        // The row survives — a cancelled receipt is evidence one was issued.
        $this->assertSame(1, StudentPayment::count());
        $this->assertNotNull($payment->fresh()->voided_at);
    }

    public function test_a_receipt_cannot_be_voided_after_its_own_day(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $cashier = $this->cashier();

        $payment = $student->studentPayments()->create([
            'academic_year' => $student->academic_year,
            'or_number' => 'OR-26-09999',
            'amount' => 500,
            'method' => 'cash',
            'paid_at' => now()->subDay(),
            'received_by' => $cashier->id,
        ]);

        $this->actingAs($cashier)
            ->deleteJson("/accounting/ledger/students/{$student->id}/payments/{$payment->id}", [
                'reason' => 'Realised this was wrong the next morning',
            ])
            ->assertStatus(422);
    }

    /* ==================================================================
     | The ledger unions two sources without merging them
     |================================================================== */

    public function test_the_ledger_shows_assessment_lines_and_other_office_charges_together(): void
    {
        $student = $this->learner();
        $this->assess($student);
        $this->charge($student, 1500);

        $ledger = StudentLedger::for($student->fresh());

        $kinds = collect($ledger['lines'])->pluck('kind')->unique()->sort()->values()->all();
        $this->assertSame(['assessment', 'charge'], $kinds);

        $this->assertSame(34000, $ledger['totals']['assessed']);
        $this->assertSame(1500, $ledger['totals']['charges']);
        $this->assertSame(35500, $ledger['totals']['balance']);
    }

    /**
     * A library charge keeps its own settlement path, and the two never meet.
     *
     * Asserted structurally rather than by pointing a charge id at the payment
     * endpoint — ids from two tables collide by coincidence, and a test that
     * passes only because `charges.id = 3` happens not to be an item id proves
     * nothing. What matters is that no ledger route reaches the charge payment
     * table at all, and that paying a full assessment leaves the charge
     * standing.
     */
    public function test_no_ledger_route_settles_another_offices_charge(): void
    {
        $ledgerRoutes = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($r) => (string) $r->getName())
            ->filter(fn (string $n) => str_starts_with($n, 'accounting.ledger.'))
            ->values();

        $this->assertNotEmpty($ledgerRoutes);
        $this->assertSame(
            [],
            $ledgerRoutes->filter(fn (string $n) => str_contains($n, 'charge'))->values()->all(),
        );
    }

    public function test_settling_the_whole_assessment_leaves_a_library_charge_standing(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $charge = $this->charge($student, 1500);
        $cashier = $this->cashier();

        foreach ($assessment->items as $item) {
            $this->actingAs($cashier)->postJson("/accounting/ledger/students/{$student->id}/payments", [
                'method' => 'cash',
                'allocations' => [['item_id' => $item->id, 'amount' => $item->amount]],
            ])->assertOk();
        }

        $this->assertSame(0, $assessment->fresh()->balance());

        // The charge is untouched — it belongs to the Library's obligation and
        // Accounting's own charge ledger, not to the assessment.
        $this->assertSame(1500, $charge->fresh()->balance());
        $this->assertSame(1500, StudentLedger::balanceFor($student->fresh()));

        // And so the learner still cannot be cleared.
        $this->assertSame('balance_due', AccountingClearance::state($student->fresh())['state']);
    }

    /** An item belonging to another learner's assessment is not payable here. */
    public function test_a_payment_cannot_be_allocated_to_another_learners_liability(): void
    {
        $mine = $this->learner();
        $this->assess($mine);

        $theirs = $this->learner();
        $theirAssessment = $this->assess($theirs);

        $this->actingAs($this->cashier())
            ->postJson("/accounting/ledger/students/{$mine->id}/payments", [
                'method' => 'cash',
                'allocations' => [['item_id' => $theirAssessment->items->first()->id, 'amount' => 100]],
            ])
            ->assertStatus(422);

        $this->assertSame(0, StudentPayment::count());
    }

    public function test_a_charge_line_names_the_office_that_owns_it(): void
    {
        $student = $this->learner();
        $this->charge($student, 1500);

        $line = collect(StudentLedger::for($student->fresh())['lines'])->firstWhere('kind', 'charge');

        $this->assertSame('library', $line['owner']);
        $this->assertSame('charge', $line['settle_via']);
    }

    /* ==================================================================
     | Financial clearance — four states, and only its own office
     |================================================================== */

    public function test_an_unexamined_learner_reads_pending_review_not_cleared(): void
    {
        $student = $this->learner();

        $this->assertSame(
            AccountingClearance::STATE_PENDING_REVIEW,
            AccountingClearance::state($student)['state'],
        );
    }

    public function test_a_settled_learner_reads_ready_rather_than_cleared(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $cashier = $this->cashier();

        foreach ($assessment->items as $item) {
            $this->actingAs($cashier)->postJson("/accounting/ledger/students/{$student->id}/payments", [
                'method' => 'cash',
                'allocations' => [['item_id' => $item->id, 'amount' => $item->amount]],
            ])->assertOk();
        }

        $state = AccountingClearance::state($student->fresh());

        // Paid in full, but nobody has signed. Silence is not consent.
        $this->assertSame(AccountingClearance::STATE_PENDING_REVIEW, $state['state']);
        $this->assertTrue($state['can_clear']);
    }

    public function test_the_four_displayed_states_resolve_correctly(): void
    {
        $cashier = $this->cashier();

        $pending = $this->learner();
        $this->assertSame('pending_review', AccountingClearance::state($pending)['state']);

        $due = $this->learner();
        $this->assess($due);
        $this->assertSame('balance_due', AccountingClearance::state($due->fresh())['state']);

        $hold = $this->learner();
        $this->actingAs($cashier)->postJson("/accounting/clearance/students/{$hold->id}/hold", [
            'reason' => 'Cheque returned unpaid by the bank — awaiting replacement',
        ])->assertOk();
        $this->assertSame('accounting_hold', AccountingClearance::state($hold->fresh())['state']);

        $cleared = $this->learner();
        $this->actingAs($cashier)->postJson("/accounting/clearance/students/{$cleared->id}/clear")->assertOk();
        $this->assertSame('cleared', AccountingClearance::state($cleared->fresh())['state']);
    }

    public function test_the_hold_reason_names_the_figure_and_never_reads_problem(): void
    {
        $student = $this->learner();
        $this->assess($student);

        $reason = AccountingClearance::state($student->fresh())['reason'];

        $this->assertStringContainsString('34,000', $reason);
        $this->assertStringNotContainsStringIgnoringCase('problem', $reason);
    }

    public function test_clearing_over_a_balance_demands_an_approved_reason_and_records_the_amount(): void
    {
        $student = $this->learner();
        $this->assess($student);
        $cashier = $this->cashier();

        $this->actingAs($cashier)
            ->postJson("/accounting/clearance/students/{$student->id}/clear")
            ->assertStatus(422);

        $this->actingAs($cashier)
            ->postJson("/accounting/clearance/students/{$student->id}/clear", [
                'override_reason' => 'Not a reason the school recognises',
            ])
            ->assertStatus(422);

        $this->actingAs($cashier)
            ->postJson("/accounting/clearance/students/{$student->id}/clear", [
                'override_reason' => 'Approved payment arrangement on file',
            ])
            ->assertOk();

        $row = $student->fresh()->clearanceFor('accounting');

        $this->assertSame(StudentClearance::CLEARED, $row->status);
        $this->assertSame('Approved payment arrangement on file', $row->checklist['override_reason']);
        // Snapshotted as it stood — a balance read back months later has moved.
        $this->assertSame(34000, $row->checklist['override_amount']);

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'like', '%OVER an outstanding balance%')
                ->where('severity', 'warning')
                ->exists()
        );
    }

    public function test_an_authorised_sign_off_is_not_silently_reversed_by_the_balance_it_covered(): void
    {
        $student = $this->learner();
        $this->assess($student);
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson("/accounting/clearance/students/{$student->id}/clear", [
            'override_reason' => 'Approved payment arrangement on file',
        ])->assertOk();

        // The balance is still there, and sync runs on every mutation.
        AccountingClearance::sync($student->fresh(), $cashier);

        $this->assertSame(
            StudentClearance::CLEARED,
            $student->fresh()->clearanceFor('accounting')->status,
        );
    }

    public function test_a_new_charge_after_a_sign_off_moves_the_learner_back(): void
    {
        $student = $this->learner();
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson("/accounting/clearance/students/{$student->id}/clear")->assertOk();
        $this->assertSame('cleared', AccountingClearance::state($student->fresh())['state']);

        $this->charge($student, 750);
        AccountingClearance::sync($student->fresh(), $cashier);

        $this->assertSame('balance_due', AccountingClearance::state($student->fresh())['state']);
    }

    public function test_a_manual_hold_does_not_lift_itself_when_the_money_settles(): void
    {
        $student = $this->learner();
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson("/accounting/clearance/students/{$student->id}/hold", [
            'reason' => 'Disputed figure raised by the family — under review',
        ])->assertOk();

        AccountingClearance::sync($student->fresh(), $cashier);

        // Nothing is owed, and the hold still stands: somebody placed it, and
        // somebody withdraws it on the record.
        $this->assertSame('accounting_hold', AccountingClearance::state($student->fresh())['state']);
    }

    public function test_a_hold_needs_a_reason_of_real_length(): void
    {
        $student = $this->learner();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/clearance/students/{$student->id}/hold", ['reason' => 'problem'])
            ->assertStatus(422);
    }

    public function test_withdrawing_a_decision_needs_a_reason_and_re_asserts_what_is_owed(): void
    {
        $student = $this->learner();
        $this->assess($student);
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson("/accounting/clearance/students/{$student->id}/clear", [
            'override_reason' => 'Approved payment arrangement on file',
        ])->assertOk();

        $this->actingAs($cashier)
            ->postJson("/accounting/clearance/students/{$student->id}/revert")
            ->assertStatus(422);

        $this->actingAs($cashier)
            ->postJson("/accounting/clearance/students/{$student->id}/revert", [
                'reason' => 'The arrangement lapsed and was never honoured',
            ])
            ->assertOk();

        // Straight back to Balance Due, not resting at Pending with money owed.
        $this->assertSame('balance_due', AccountingClearance::state($student->fresh())['state']);
    }

    public function test_the_strictness_switch_turns_the_gate_into_advice(): void
    {
        config(['mmsc.accounting.clearance.require_zero_balance' => false]);

        $student = $this->learner();
        $this->assess($student);

        $this->assertTrue(AccountingClearance::canClear($student->fresh()));
    }

    /**
     * Accounting publishes its own status and consolidates nothing. Two
     * assertions: the sign-off writes exactly one department row, and the
     * bulk-clear route does not exist at all.
     */
    public function test_the_sign_off_writes_only_the_accounting_department(): void
    {
        $student = $this->learner();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/clearance/students/{$student->id}/clear")
            ->assertOk();

        $rows = StudentClearance::where('student_id', $student->id)->get();

        $this->assertCount(1, $rows);
        $this->assertSame('accounting', $rows->first()->department);
    }

    public function test_no_bulk_clear_route_exists(): void
    {
        $offenders = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($r) => (string) $r->getName())
            ->filter(fn (string $n) => str_starts_with($n, 'accounting.'))
            ->filter(fn (string $n) => str_contains($n, 'bulk')
                || str_contains($n, 'clear-all')
                || str_contains($n, 'clearAll'))
            ->values();

        $this->assertSame([], $offenders->all());
    }

    /* ==================================================================
     | The Library / Canteen loop closes through this office
     |================================================================== */

    public function test_receipting_a_library_charge_lifts_the_accounting_hold_too(): void
    {
        $student = $this->learner();
        $charge = $this->charge($student, 1500);

        AccountingClearance::sync($student->fresh(), $this->cashier());
        $this->assertSame('balance_due', AccountingClearance::state($student->fresh())['state']);

        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/payments", [
                'amount' => 1500, 'method' => 'cash',
            ])
            ->assertOk();

        // Settled, so the balance-driven hold lifted itself — and it is Pending
        // Review rather than Cleared, because nobody has signed.
        $this->assertSame('pending_review', AccountingClearance::state($student->fresh())['state']);
    }

    public function test_an_unpaid_library_charge_alone_holds_accounting(): void
    {
        $student = $this->learner();
        $this->charge($student, 500);

        $obligations = AccountingClearance::obligations($student->fresh());

        $this->assertCount(1, $obligations);
        $this->assertSame('charge', $obligations[0]['type']);
        $this->assertStringContainsString('500', $obligations[0]['reason']);
    }

    /* ==================================================================
     | The cashier's drawer
     |================================================================== */

    public function test_a_payment_is_never_refused_for_want_of_an_open_drawer(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);

        $this->assertNull(CashierDrawer::openSessionFor($this->cashier()));

        $this->actingAs($this->cashier())
            ->postJson("/accounting/ledger/students/{$student->id}/payments", [
                'method' => 'cash',
                'allocations' => [['item_id' => $assessment->items->first()->id, 'amount' => 1000]],
            ])
            ->assertOk();

        $this->assertNull(StudentPayment::first()->cashier_drawer_session_id);
    }

    public function test_a_receipt_taken_with_a_drawer_open_is_bound_to_it(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson('/accounting/drawer/open', ['opening_float' => 2000])->assertOk();

        $this->actingAs($cashier)->postJson("/accounting/ledger/students/{$student->id}/payments", [
            'method' => 'cash',
            'allocations' => [['item_id' => $assessment->items->first()->id, 'amount' => 1000]],
        ])->assertOk();

        $session = CashierDrawerSession::first();

        $this->assertSame($session->id, StudentPayment::first()->cashier_drawer_session_id);
        $this->assertSame(1000, $session->fresh()->collected());
        $this->assertSame(3000, $session->fresh()->expectedCash());
    }

    /**
     * A transfer is money the school received and no money in the till.
     * Counting it as expected cash would report a shortage every day.
     */
    public function test_expected_cash_counts_cash_receipts_only(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $cashier = $this->cashier();
        $tuition = $assessment->items->firstWhere('category', 'tuition');

        $this->actingAs($cashier)->postJson('/accounting/drawer/open', ['opening_float' => 1000]);

        $this->actingAs($cashier)->postJson("/accounting/ledger/students/{$student->id}/payments", [
            'method' => 'cash', 'allocations' => [['item_id' => $tuition->id, 'amount' => 2000]],
        ])->assertOk();

        $this->actingAs($cashier)->postJson("/accounting/ledger/students/{$student->id}/payments", [
            'method' => 'gcash', 'allocations' => [['item_id' => $tuition->id, 'amount' => 5000]],
        ])->assertOk();

        $session = CashierDrawerSession::first()->fresh('payments');

        $this->assertSame(7000, $session->collected());
        $this->assertSame(3000, $session->expectedCash()); // 1000 float + 2000 cash
    }

    public function test_closing_over_an_unexplained_variance_is_refused(): void
    {
        $cashier = $this->cashier();
        $this->actingAs($cashier)->postJson('/accounting/drawer/open', ['opening_float' => 1000]);
        $session = CashierDrawerSession::first();

        $this->actingAs($cashier)
            ->postJson("/accounting/drawer/{$session->id}/close", ['counted_cash' => 1200])
            ->assertStatus(422);

        $this->actingAs($cashier)
            ->postJson("/accounting/drawer/{$session->id}/close", [
                'counted_cash' => 1200,
                'closing_notes' => 'Two hundred pesos found in the float tray from yesterday.',
            ])
            ->assertOk();

        $session->refresh();
        $this->assertSame(CashierDrawerSession::CLOSED, $session->status);
        $this->assertSame(200, $session->variance());
    }

    public function test_a_balanced_drawer_closes_with_no_explanation(): void
    {
        $cashier = $this->cashier();
        $this->actingAs($cashier)->postJson('/accounting/drawer/open', ['opening_float' => 1000]);
        $session = CashierDrawerSession::first();

        $this->actingAs($cashier)
            ->postJson("/accounting/drawer/{$session->id}/close", ['counted_cash' => 1000])
            ->assertOk();

        $this->assertSame(0, $session->fresh()->variance());
    }

    public function test_a_second_drawer_cannot_be_opened_while_one_is_open(): void
    {
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson('/accounting/drawer/open')->assertOk();
        $this->actingAs($cashier)->postJson('/accounting/drawer/open')->assertStatus(422);
    }

    public function test_a_drawer_must_be_closed_before_the_report_is_submitted(): void
    {
        $cashier = $this->cashier();
        $this->actingAs($cashier)->postJson('/accounting/drawer/open');
        $session = CashierDrawerSession::first();

        $this->actingAs($cashier)
            ->postJson("/accounting/drawer/{$session->id}/submit")
            ->assertStatus(422);

        $this->actingAs($cashier)->postJson("/accounting/drawer/{$session->id}/close", ['counted_cash' => 0]);

        $this->actingAs($cashier)
            ->postJson("/accounting/drawer/{$session->id}/submit")
            ->assertOk();

        $this->assertSame(CashierDrawerSession::SUBMITTED, $session->fresh()->status);
    }

    public function test_a_cashier_cannot_reconcile_another_cashiers_drawer(): void
    {
        $other = $this->staff('Liza Ramos', 'accounting2@mmsc.edu.ph', 'accounting');

        $this->actingAs($other)->postJson('/accounting/drawer/open');
        $session = CashierDrawerSession::first();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/drawer/{$session->id}/close", ['counted_cash' => 0])
            ->assertNotFound();
    }

    public function test_the_days_collection_reports_all_three_receipt_books(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $charge = $this->charge($student, 500);
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson("/accounting/ledger/students/{$student->id}/payments", [
            'method' => 'cash',
            'allocations' => [['item_id' => $assessment->items->first()->id, 'amount' => 2000]],
        ]);

        $this->actingAs($cashier)->postJson("/accounting/charges/{$charge->id}/payments", [
            'amount' => 500, 'method' => 'cash',
        ]);

        $totals = CashierDrawer::totalsFor(now());

        $this->assertSame(2, $totals['count']);
        $this->assertSame(2500, $totals['total']);

        $books = collect(CashierDrawer::transactionsFor(now()))->pluck('book')->unique()->sort()->values();
        $this->assertSame(['assessment', 'charge'], $books->all());
    }

    public function test_a_voided_receipt_leaves_the_days_total(): void
    {
        $student = $this->learner();
        $assessment = $this->assess($student);
        $cashier = $this->cashier();

        $this->actingAs($cashier)->postJson("/accounting/ledger/students/{$student->id}/payments", [
            'method' => 'cash',
            'allocations' => [['item_id' => $assessment->items->first()->id, 'amount' => 2000]],
        ]);

        $this->assertSame(2000, CashierDrawer::totalsFor(now())['total']);

        $payment = StudentPayment::first();
        $this->actingAs($cashier)->deleteJson(
            "/accounting/ledger/students/{$student->id}/payments/{$payment->id}",
            ['reason' => 'Duplicate entry at the counter'],
        )->assertOk();

        $this->assertSame(0, CashierDrawer::totalsFor(now())['total']);
    }

    /* ==================================================================
     | Dashboard
     |================================================================== */

    public function test_financially_cleared_counts_sign_offs_not_learners_without_a_balance(): void
    {
        $noBalance = $this->learner();          // nothing owed, nobody signed
        $signed = $this->learner();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/clearance/students/{$signed->id}/clear")
            ->assertOk();

        $stats = AccountingPortalPresenter::payload('2026-2027')['stats'];

        $this->assertSame(1, $stats['cleared']);
        $this->assertSame(1, $stats['pending_review']);
        $this->assertNotNull($noBalance->fresh());
    }

    public function test_the_dashboard_and_the_clearance_screen_cannot_disagree(): void
    {
        $a = $this->learner();
        $this->assess($a);
        $b = $this->learner();

        $payload = AccountingPortalPresenter::payload('2026-2027');

        $fromRows = collect($payload['learners'])
            ->filter(fn (array $l) => $l['clearance']['state'] === 'balance_due')
            ->count();

        $this->assertSame($payload['stats']['balance_due'], $fromRows);
        $this->assertNotNull($b->fresh());
    }

    public function test_receivables_are_ordered_by_size_and_split_by_source(): void
    {
        $small = $this->learner();
        $this->charge($small, 500);

        $large = $this->learner();
        $this->assess($large);

        $receivables = AccountingPortalPresenter::payload('2026-2027')['receivables'];

        $this->assertSame($large->id, $receivables[0]['id']);
        $this->assertSame(34000, $receivables[0]['assessment_balance']);
        $this->assertSame(0, $receivables[0]['charge_balance']);

        $this->assertSame($small->id, $receivables[1]['id']);
        $this->assertSame(500, $receivables[1]['charge_balance']);
    }

    public function test_the_completion_figure_is_named_for_financial_clearance_only(): void
    {
        $cleared = $this->learner();
        $this->learner();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/clearance/students/{$cleared->id}/clear")
            ->assertOk();

        $this->assertSame(50, AccountingPortalPresenter::payload('2026-2027')['stats']['completion_percent']);
    }

    /* ==================================================================
     | Downstream
     |================================================================== */

    public function test_the_registrar_sees_the_accounting_row_this_office_wrote(): void
    {
        $student = $this->learner();
        $this->assess($student);

        AccountingClearance::sync($student->fresh(), $this->cashier());

        $this->assertSame(
            StudentClearance::UNCLEARED,
            $student->fresh()->financialClearanceStatus(),
        );
    }

    public function test_an_unpaid_balance_puts_sf10_release_on_hold(): void
    {
        $student = $this->learner();
        $this->assess($student);

        AccountingClearance::sync($student->fresh(), $this->cashier());

        // Art. XIII: a private school may withhold transfer credentials over an
        // unsettled financial obligation. Until this module existed, nothing
        // wrote the Accounting row this reads.
        $this->assertTrue($student->fresh()->sf10ReleaseOnHold());
    }

    public function test_the_sync_endpoint_matches_the_page_and_is_closed_to_other_roles(): void
    {
        $student = $this->learner();
        $this->assess($student);

        $response = $this->actingAs($this->cashier())->getJson('/accounting/sync/portal')->assertOk();

        $this->assertSame(
            AccountingPortalPresenter::payload('2026-2027')['stats']['outstanding'],
            $response->json('accounting.stats.outstanding'),
        );

        $this->actingAs($this->librarian())->getJson('/accounting/sync/portal')->assertForbidden();
    }

    public function test_financial_clearance_screen_renders_pagination_controls(): void
    {
        $this->actingAs($this->cashier())
            ->get('/accounting')
            ->assertOk()
            ->assertSee('clearancePaged', false)
            ->assertSee('clearancePageWindow', false)
            ->assertSee('per page', false)
            ->assertSee('clearanceGoPage', false)
            ->assertSee('Two-factor')
            ->assertSee('Required for your role')
            ->assertSee('notificationOpen', false)
            ->assertSee('Canteen adjustments to review')
            ->assertDontSee('solar:settings-linear', false);
    }
}
