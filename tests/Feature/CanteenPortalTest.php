<?php

namespace Tests\Feature;

use App\Models\AccountingCharge;
use App\Models\AccountingChargePayment;
use App\Models\AuditLog;
use App\Models\CanteenAccount;
use App\Models\CanteenAdjustmentRequest;
use App\Models\CanteenTransaction;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;
use App\Support\CanteenClearance;
use App\Support\CanteenPortalPresenter;
use App\Support\DocumentClearance;
use App\Support\FamilyPortalPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Canteen, and its connection to Accounting.
 *
 * Two things these tests exist to protect:
 *
 *  - **A prepaid credit is not a debt.** A family holding unused credit is owed
 *    money by the school, and a clearance screen that read that as a balance
 *    would send them to settle something that does not exist.
 *  - **A cashier cannot write off the money they collect.** The Canteen runs a
 *    real till — unlike the Library it *does* record payments — so the boundary
 *    with Accounting sits elsewhere, and several tests below assert exactly
 *    where.
 */
class CanteenPortalTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $name, string $email, string $role): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'role' => $role, 'status' => 'Active'],
        );
    }

    private function canteen(): User
    {
        return $this->staff('Lita Fernandez', 'canteen@mmsc.edu.ph', 'canteen');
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

    /** Post a transaction through the real endpoint. */
    private function ring(Student $s, string $kind, int $amount, array $extra = [])
    {
        return $this->actingAs($this->canteen())->postJson('/canteen/transactions', array_merge([
            'student_id' => $s->id,
            'kind' => $kind,
            'particular' => ucfirst($kind).' at the counter',
            'amount' => $amount,
            'payment_mode' => in_array($kind, ['payment', 'topup'], true) ? 'cash' : null,
        ], $extra));
    }

    private function state(Student $student): array
    {
        return CanteenClearance::state($student->fresh([
            'canteenAccount.transactions', 'canteenAccount.adjustmentRequests', 'clearances',
        ]));
    }

    private function account(Student $student): CanteenAccount
    {
        return $student->fresh(['canteenAccount.transactions'])->canteenAccount;
    }

    /* ------------------------------------------------------------------
     | Access
     |------------------------------------------------------------------ */

    public function test_the_portal_is_closed_to_every_other_role(): void
    {
        foreach ([$this->registrar(), $this->cashier()] as $user) {
            $this->actingAs($user)->get('/canteen')->assertForbidden();
        }
    }

    public function test_canteen_staff_reach_their_own_portal(): void
    {
        $this->actingAs($this->canteen())->get('/canteen')
            ->assertOk()
            ->assertSee('notificationMenuOpen', false)
            ->assertSee('Outstanding account balances', false);
    }

    /* ------------------------------------------------------------------
     | The till
     |------------------------------------------------------------------ */

    public function test_an_account_is_opened_on_first_use_rather_than_seeded(): void
    {
        $student = $this->learner();

        $this->assertNull($student->canteenAccount);

        $this->ring($student, 'charge', 60)->assertOk();

        $this->assertNotNull($this->account($student));
        $this->assertSame(CanteenAccount::CHARGE, $this->account($student)->type);
    }

    public function test_a_charge_raises_the_balance_and_a_payment_lowers_it(): void
    {
        $student = $this->learner();

        $this->ring($student, 'charge', 250)->assertOk();
        $this->assertSame(250, $this->account($student)->balance());

        $this->ring($student, 'payment', 100)->assertOk();
        $this->assertSame(150, $this->account($student)->balance());
    }

    public function test_amounts_are_stored_positive_and_direction_comes_from_the_kind(): void
    {
        $student = $this->learner();

        $this->ring($student, 'charge', 250)->assertOk();
        $this->ring($student, 'payment', 100)->assertOk();

        // Nothing negative is ever written; a sign slipped into an amount
        // cannot invert a transaction.
        $this->assertSame(0, CanteenTransaction::where('amount', '<', 0)->count());
        $this->assertSame(250, CanteenTransaction::where('kind', 'charge')->first()->signedAmount());
        $this->assertSame(-100, CanteenTransaction::where('kind', 'payment')->first()->signedAmount());
    }

    public function test_ticket_numbers_are_sequential(): void
    {
        $student = $this->learner();

        $this->ring($student, 'charge', 50)->assertOk();
        $this->ring($student, 'charge', 60)->assertOk();

        $this->assertSame(
            ['CT-'.now()->format('y').'-00001', 'CT-'.now()->format('y').'-00002'],
            CanteenTransaction::orderBy('id')->pluck('ticket_no')->all(),
        );
    }

    public function test_money_taken_must_say_how_it_arrived(): void
    {
        $student = $this->learner();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/transactions', [
                'student_id' => $student->id,
                'kind' => 'payment',
                'particular' => 'Parent payment',
                'amount' => 300,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('payment_mode');
    }

    public function test_the_credit_limit_is_enforced_at_the_counter(): void
    {
        config()->set('mmsc.canteen.credit_limit', 200);

        $student = $this->learner();
        $this->ring($student, 'charge', 150)->assertOk();

        $this->ring($student, 'charge', 100)
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');
    }

    public function test_the_counter_refuses_to_refund_more_credit_than_it_holds(): void
    {
        $student = $this->learner();
        $this->ring($student, 'topup', 300)->assertOk();

        $this->ring($student, 'refund', 500)
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');

        $this->ring($student, 'refund', 300)->assertOk();
        $this->assertSame(0, $this->account($student)->balance());
    }

    public function test_a_ticket_can_be_voided_on_its_own_day_and_the_row_survives(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 250)->assertOk();

        $t = CanteenTransaction::first();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/transactions/{$t->id}/void", ['reason' => 'Rung up against the wrong learner'])
            ->assertOk();

        $this->assertNotNull($t->fresh()->voided_at);
        $this->assertSame(1, CanteenTransaction::count());
        $this->assertSame(0, $this->account($student)->balance());
    }

    public function test_a_ticket_from_a_previous_day_cannot_be_voided_at_the_counter(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 250)->assertOk();

        $t = CanteenTransaction::first();
        $t->forceFill(['transacted_at' => now()->subDays(3)])->save();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/transactions/{$t->id}/void", ['reason' => 'Wrong amount encoded'])
            ->assertStatus(422);
    }

    /* ------------------------------------------------------------------
     | Prepaid credit is not a debt
     |------------------------------------------------------------------ */

    public function test_unused_prepaid_credit_is_never_a_clearance_hold(): void
    {
        $student = $this->learner();

        $this->ring($student, 'topup', 500)->assertOk();
        $this->ring($student, 'charge', 200)->assertOk();

        $account = $this->account($student);

        $this->assertSame(-300, $account->balance());
        $this->assertSame(0, $account->outstanding());
        $this->assertSame(300, $account->credit());

        $state = $this->state($student);
        $this->assertSame(CanteenClearance::READY, $state['readiness']);
        $this->assertSame([], $state['obligations']);

        // And it clears normally.
        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$student->id}/clearance/clear")
            ->assertOk();
    }

    public function test_credit_is_reported_separately_from_the_balance(): void
    {
        $student = $this->learner();
        $this->ring($student, 'topup', 400)->assertOk();

        $state = $this->state($student);

        $this->assertSame('₱0', $state['outstanding_label']);
        $this->assertSame('₱400', $state['credit_label']);
    }

    /* ------------------------------------------------------------------
     | The boundary: what the Canteen cannot do
     |------------------------------------------------------------------ */

    public function test_the_counter_cannot_post_an_adjustment(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/transactions', [
                'student_id' => $student->id,
                'kind' => 'adjustment',
                'particular' => 'Writing this off',
                'amount' => 500,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('kind');

        $this->assertSame(500, $this->account($student)->balance());
    }

    public function test_there_is_no_canteen_route_that_approves_or_settles_anything(): void
    {
        $names = collect(app('router')->getRoutes())
            ->map(fn ($r) => $r->getName())
            ->filter()
            ->filter(fn (string $n) => str_starts_with($n, 'canteen.'))
            ->values();

        foreach ($names as $name) {
            $this->assertStringNotContainsString('approve', $name);
            $this->assertStringNotContainsString('waive', $name);
            $this->assertStringNotContainsString('force', $name);
        }

        // And Accounting's decision endpoints are closed to canteen staff.
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id,
                'kind' => 'waiver',
                'amount' => 500,
                'reason' => 'Please write this balance off for the family',
            ])
            ->assertOk();

        $req = CanteenAdjustmentRequest::first();

        $this->actingAs($this->canteen())
            ->postJson("/accounting/canteen-adjustments/{$req->id}/approve", ['authority' => 'School Head'])
            ->assertForbidden();
    }

    public function test_there_is_no_force_clear_on_the_canteen_sign_off(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$student->id}/clearance/force", ['reason' => 'Just clear it anyway'])
            ->assertNotFound();
    }

    public function test_the_sign_off_gate_is_re_derived_server_side(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$student->id}/clearance/clear", [
                'can_clear' => true,
                'balance' => 0,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('clearance');
    }

    public function test_posting_is_blocked_while_a_request_is_awaiting_accounting(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id,
                'kind' => 'waiver',
                'amount' => 500,
                'reason' => 'Family is a feeding-programme beneficiary this term',
            ])
            ->assertOk();

        // The balance under dispute must not move while Accounting looks at it.
        $this->ring($student, 'charge', 50)
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_id');
    }

    public function test_only_one_request_may_be_open_at_a_time(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $body = [
            'student_id' => $student->id,
            'kind' => 'waiver',
            'amount' => 500,
            'reason' => 'Family is a feeding-programme beneficiary this term',
        ];

        $this->actingAs($this->canteen())->postJson('/canteen/adjustments', $body)->assertOk();
        $this->actingAs($this->canteen())->postJson('/canteen/adjustments', $body)
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');
    }

    public function test_a_waiver_cannot_exceed_the_outstanding_balance(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 200)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id,
                'kind' => 'waiver',
                'amount' => 900,
                'reason' => 'Trying to waive more than is actually owed',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');
    }

    /* ------------------------------------------------------------------
     | Accounting decides
     |------------------------------------------------------------------ */

    public function test_accounting_approving_a_waiver_writes_one_adjustment_onto_the_canteen_tape(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id,
                'kind' => 'waiver',
                'amount' => 500,
                'reason' => 'Approved administrative waiver for the family',
            ])
            ->assertOk();

        $req = CanteenAdjustmentRequest::first();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/canteen-adjustments/{$req->id}/approve", [
                'authority' => 'School Head',
                'authority_reference' => 'SH-2026-021',
            ])
            ->assertOk();

        $this->assertSame(CanteenAdjustmentRequest::APPROVED, $req->fresh()->status);
        $this->assertSame('School Head', $req->fresh()->authority);

        // The correction appears where the mistake did — on the canteen tape.
        $adj = CanteenTransaction::where('kind', CanteenTransaction::ADJUSTMENT)->get();
        $this->assertCount(1, $adj);
        $this->assertSame(0, $this->account($student)->balance());
        $this->assertSame(CanteenClearance::READY, $this->state($student)['readiness']);
    }

    public function test_a_request_reaches_the_cashier_screen(): void
    {
        $student = $this->learner(['first_name' => 'Marisol']);
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id, 'kind' => 'waiver', 'amount' => 500,
                'reason' => 'Approved administrative waiver for the family',
            ])->assertOk();

        // The Cashier's own screen renders it — nobody carries a slip over.
        $this->actingAs($this->cashier())
            ->get('/accounting')
            ->assertOk()
            ->assertSee(CanteenAdjustmentRequest::first()->reference, false)
            ->assertSee('CRUZ, MARISOL', false);
    }

    public function test_a_waiver_approval_requires_a_named_authority(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id, 'kind' => 'waiver', 'amount' => 500,
                'reason' => 'Approved administrative waiver for the family',
            ])->assertOk();

        $this->actingAs($this->cashier())
            ->postJson('/accounting/canteen-adjustments/'.CanteenAdjustmentRequest::first()->id.'/approve', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('authority');
    }

    public function test_a_correction_needs_no_authority_because_it_forgoes_nothing(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id, 'kind' => 'correction', 'amount' => 200,
                'reason' => 'Incorrect amount encoded on the original ticket',
            ])->assertOk();

        $this->actingAs($this->cashier())
            ->postJson('/accounting/canteen-adjustments/'.CanteenAdjustmentRequest::first()->id.'/approve', [])
            ->assertOk();

        $this->assertSame(300, $this->account($student)->balance());
    }

    public function test_declining_a_request_needs_a_reason_and_leaves_the_balance_standing(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id, 'kind' => 'waiver', 'amount' => 500,
                'reason' => 'Approved administrative waiver for the family',
            ])->assertOk();

        $id = CanteenAdjustmentRequest::first()->id;

        $this->actingAs($this->cashier())
            ->postJson("/accounting/canteen-adjustments/{$id}/decline", ['note' => 'no'])
            ->assertStatus(422);

        $this->actingAs($this->cashier())
            ->postJson("/accounting/canteen-adjustments/{$id}/decline", [
                'note' => 'No waiver was approved for this family this term.',
            ])
            ->assertOk();

        $this->assertSame(500, $this->account($student)->balance());

        // The request-hold lifts; the balance itself still holds the learner.
        $state = $this->state($student);
        $this->assertSame(CanteenClearance::STATE_BALANCE_DUE, $state['state']);
        $this->assertStringContainsString('Outstanding canteen balance', $state['reason']);
    }

    public function test_a_request_cannot_be_decided_twice(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id, 'kind' => 'waiver', 'amount' => 500,
                'reason' => 'Approved administrative waiver for the family',
            ])->assertOk();

        $id = CanteenAdjustmentRequest::first()->id;

        $this->actingAs($this->cashier())
            ->postJson("/accounting/canteen-adjustments/{$id}/approve", ['authority' => 'School Head'])
            ->assertOk();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/canteen-adjustments/{$id}/approve", ['authority' => 'School Head'])
            ->assertStatus(422);
    }

    public function test_a_waiver_is_re_checked_against_the_balance_at_the_moment_of_approval(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id, 'kind' => 'waiver', 'amount' => 500,
                'reason' => 'Approved administrative waiver for the family',
            ])->assertOk();

        // The family pays most of it while the request sits in the queue.
        CanteenTransaction::create([
            'ticket_no' => CanteenTransaction::generateTicketNo(),
            'canteen_account_id' => $this->account($student)->id,
            'student_id' => $student->id,
            'academic_year' => $student->academic_year,
            'kind' => CanteenTransaction::PAYMENT,
            'particular' => 'Parent paid at the counter',
            'amount' => 400,
            'payment_mode' => 'cash',
            'transacted_at' => now(),
        ]);

        $this->actingAs($this->cashier())
            ->postJson('/accounting/canteen-adjustments/'.CanteenAdjustmentRequest::first()->id.'/approve', [
                'authority' => 'School Head',
            ])
            ->assertStatus(422);
    }

    /* ------------------------------------------------------------------
     | Escalation and the payment-sync loop
     |------------------------------------------------------------------ */

    public function test_escalating_posts_the_balance_into_the_shared_accounting_ledger(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 750)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/accounts/escalate', ['student_id' => $student->id])
            ->assertOk();

        $charge = AccountingCharge::first();

        $this->assertSame('canteen', $charge->origin);
        $this->assertSame(750, $charge->amount);
        $this->assertSame($this->account($student)->id, $charge->origin_id);
    }

    public function test_escalation_is_refused_twice_over_and_with_nothing_owed(): void
    {
        $student = $this->learner();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/accounts/escalate', ['student_id' => $student->id])
            ->assertStatus(422);

        $this->ring($student, 'charge', 300)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/accounts/escalate', ['student_id' => $student->id])
            ->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/accounts/escalate', ['student_id' => $student->id])
            ->assertStatus(422);

        $this->assertSame(1, AccountingCharge::count());
    }

    public function test_accounting_receipting_the_escalated_balance_closes_the_canteen_account(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 750)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/accounts/escalate', ['student_id' => $student->id])
            ->assertOk();

        $charge = AccountingCharge::first();

        $this->assertSame(750, $this->account($student)->balance());
        $this->assertTrue($this->state($student)['awaiting_accounting']);

        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/payments", ['amount' => 750, 'method' => 'cash'])
            ->assertOk();

        // Written back onto the canteen tape, carrying the Accounting
        // reference — no cashier at the canteen touched anything.
        $writeBack = CanteenTransaction::whereNotNull('accounting_charge_id')->first();

        $this->assertNotNull($writeBack);
        $this->assertSame($charge->reference, $writeBack->accounting_reference);
        $this->assertSame(0, $this->account($student)->balance());
        $this->assertSame(CanteenClearance::READY, $this->state($student)['readiness']);
    }

    public function test_voiding_the_accounting_receipt_reopens_the_canteen_balance(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 750)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/accounts/escalate', ['student_id' => $student->id])->assertOk();

        $charge = AccountingCharge::first();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/payments", ['amount' => 750, 'method' => 'cash'])
            ->assertOk();

        $this->assertSame(0, $this->account($student)->balance());

        $payment = AccountingChargePayment::first();

        $this->actingAs($this->cashier())
            ->deleteJson("/accounting/charges/{$charge->id}/payments/{$payment->id}", [
                'reason' => 'Cheque returned unpaid by the bank',
            ])
            ->assertOk();

        // The balance comes back rather than staying quietly closed against
        // money the school no longer has.
        $this->assertSame(750, $this->account($student)->balance());
        $this->assertSame(CanteenClearance::STATE_BALANCE_DUE, $this->state($student)['state']);
    }

    public function test_the_write_back_is_not_duplicated_by_a_second_accounting_action(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 600)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/accounts/escalate', ['student_id' => $student->id])->assertOk();

        $charge = AccountingCharge::first();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/payments", ['amount' => 300, 'method' => 'cash'])
            ->assertOk();
        $this->actingAs($this->cashier())
            ->postJson("/accounting/charges/{$charge->id}/payments", ['amount' => 300, 'method' => 'cash'])
            ->assertOk();

        $this->assertSame(1, CanteenTransaction::whereNotNull('accounting_charge_id')->count());
        $this->assertSame(0, $this->account($student)->balance());
    }

    /* ------------------------------------------------------------------
     | The four displayed states
     |------------------------------------------------------------------ */

    public function test_a_learner_nobody_has_looked_at_reads_pending_review(): void
    {
        $this->assertSame(
            CanteenClearance::STATE_PENDING_REVIEW,
            $this->state($this->learner())['state'],
        );
    }

    public function test_an_unpaid_balance_reads_balance_due_and_stores_uncleared(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->assertSame(CanteenClearance::STATE_BALANCE_DUE, $this->state($student)['state']);

        // `uncleared`, not `pending` — DocumentClearance reads the first as
        // "something is owed" and the second as "nobody has answered".
        $this->assertSame(
            StudentClearance::UNCLEARED,
            $student->fresh(['clearances'])->clearanceFor('canteen')->status,
        );
    }

    public function test_the_hold_reason_names_the_figure_and_is_never_vague(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $reason = $student->fresh(['clearances'])->clearanceFor('canteen')->reason;

        $this->assertStringContainsString('₱500', $reason);
        $this->assertStringNotContainsString('problem', strtolower($reason));
    }

    public function test_a_pending_request_reads_as_an_unresolved_transaction(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id, 'kind' => 'correction', 'amount' => 500,
                'reason' => 'Duplicate ticket rung up at the counter this morning',
            ])->assertOk();

        $reason = $this->state($student)['reason'];

        $this->assertStringContainsString('Unresolved canteen transaction', $reason);
    }

    public function test_a_manual_hold_with_a_settled_account_does_not_lift_itself(): void
    {
        $student = $this->learner();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$student->id}/clearance/hold", [
                'reason' => 'Unreturned canteen tray set from the Grade 10 event',
            ])
            ->assertOk();

        $this->assertSame(CanteenClearance::STATE_CANTEEN_HOLD, $this->state($student)['state']);

        CanteenClearance::sync($student->fresh());

        $this->assertSame(CanteenClearance::STATE_CANTEEN_HOLD, $this->state($student)['state']);
    }

    /* ------------------------------------------------------------------
     | Sign-off
     |------------------------------------------------------------------ */

    public function test_a_settled_account_reads_ready_for_sign_off_not_cleared(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();
        $this->ring($student, 'payment', 500)->assertOk();

        $state = $this->state($student);

        $this->assertSame(CanteenClearance::READY, $state['readiness']);
        $this->assertNotSame(CanteenClearance::STATE_CLEARED, $state['state']);
        $this->assertTrue($state['can_clear']);
    }

    public function test_signing_off_records_who_and_what_the_balance_was(): void
    {
        $student = $this->learner();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$student->id}/clearance/clear")
            ->assertOk();

        $row = $student->fresh(['clearances'])->clearanceFor('canteen');

        $this->assertSame(StudentClearance::CLEARED, $row->status);
        $this->assertNotNull($row->updated_by);
        $this->assertSame(0, $row->checklist['balance_at_signoff']);
        $this->assertNotNull($this->state($student)['reference']);
    }

    public function test_the_strictness_switch_turns_the_gate_into_advice(): void
    {
        config()->set('mmsc.canteen.require_zero_balance', false);

        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$student->id}/clearance/clear")
            ->assertOk();
    }

    public function test_reverting_requires_a_reason_and_re_asserts_what_is_owed(): void
    {
        $student = $this->learner();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$student->id}/clearance/clear")->assertOk();

        $this->ring($student, 'charge', 400)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$student->id}/clearance/revert", ['reason' => 'x'])
            ->assertStatus(422);

        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$student->id}/clearance/revert", [
                'reason' => 'Signed off in error — the learner has an unpaid tab',
            ])
            ->assertOk();

        $this->assertSame(CanteenClearance::STATE_BALANCE_DUE, $this->state($student)['state']);
    }

    public function test_a_charge_after_a_sign_off_moves_the_learner_back_to_balance_due(): void
    {
        $student = $this->learner();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$student->id}/clearance/clear")->assertOk();

        $this->ring($student, 'charge', 120)->assertOk();

        $this->assertSame(CanteenClearance::STATE_BALANCE_DUE, $this->state($student)['state']);
    }

    /* ------------------------------------------------------------------
     | What the rest of the school sees
     |------------------------------------------------------------------ */

    public function test_the_canteen_clears_only_its_own_office(): void
    {
        $student = $this->learner();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$student->id}/clearance/clear")->assertOk();

        $rows = $student->fresh(['clearances'])->clearances;

        $this->assertCount(1, $rows);
        $this->assertSame('canteen', $rows->first()->department);
        $this->assertFalse($student->fresh(['clearances'])->clearanceComplete());
    }

    public function test_an_unpaid_tab_blocks_good_standing_but_not_good_moral(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $student = $student->fresh(['clearances']);

        $this->assertSame(
            DocumentClearance::BLOCKED,
            DocumentClearance::evaluate($student, 'good_standing')['outcome'],
        );

        // Good Moral is a conduct certificate; an unpaid canteen tab says
        // nothing about it, and the catalog deliberately leaves Canteen out.
        $offices = collect(DocumentClearance::offices($student, 'good_moral'))->firstWhere('key', 'canteen');
        $this->assertSame(DocumentClearance::NOT_REQUIRED, $offices['state']);
    }

    public function test_an_unpaid_tab_does_not_put_sf10_release_on_hold(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        // `mmsc.sf10.release_hold_departments` is Accounting + Library. A
        // canteen tab is not a property or tuition obligation, so Art. XIII
        // does not reach it.
        $this->assertFalse($student->fresh(['clearances'])->sf10ReleaseOnHold());
    }

    public function test_the_family_sees_their_own_standing_and_credit_is_not_shown_as_a_balance(): void
    {
        $student = $this->learner();
        $this->ring($student, 'topup', 500)->assertOk();
        $this->ring($student, 'charge', 200)->assertOk();

        $payload = FamilyPortalPresenter::payload($student->fresh(), 'parent');

        $this->assertTrue($payload['canteen']['has_account']);
        $this->assertNull($payload['canteen']['outstanding_label']);
        $this->assertSame('₱300', $payload['canteen']['credit_label']);
        $this->assertCount(2, $payload['canteen']['recent']);
    }

    public function test_a_family_with_no_canteen_account_gets_an_honest_empty_answer(): void
    {
        $payload = FamilyPortalPresenter::payload($this->learner(), 'student');

        $this->assertFalse($payload['canteen']['has_account']);
    }

    /* ------------------------------------------------------------------
     | Dashboard
     |------------------------------------------------------------------ */

    public function test_the_dashboard_and_the_clearance_screen_cannot_disagree(): void
    {
        $a = $this->learner();
        $b = $this->learner();

        $this->ring($a, 'charge', 300)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/learners/{$b->id}/clearance/clear")->assertOk();

        $payload = CanteenPortalPresenter::payload('2026-2027');

        // The dashboard count is derived from the very array the clearance
        // table renders, so the two are one fact rather than two.
        $notCleared = collect($payload['learners'])
            ->reject(fn (array $l) => $l['clearance']['state'] === CanteenClearance::STATE_CLEARED)
            ->count();

        $this->assertSame($notCleared, $payload['stats']['pending_clearance']);
        $this->assertSame(1, $payload['stats']['cleared']);
    }

    public function test_todays_collections_count_money_taken_not_meals_served(): void
    {
        $student = $this->learner();

        $this->ring($student, 'charge', 500)->assertOk();
        $this->ring($student, 'payment', 200)->assertOk();
        $this->ring($student, 'topup', 100)->assertOk();

        $stats = CanteenPortalPresenter::payload('2026-2027')['stats'];

        // A charge is a meal served, not cash in the drawer.
        $this->assertSame(300, $stats['collections_today']);
        $this->assertSame(200, $stats['outstanding']);
        $this->assertSame(1, $stats['accounts_with_balance']);
    }

    public function test_a_voided_ticket_leaves_the_collections_figure(): void
    {
        $student = $this->learner();
        $this->ring($student, 'payment', 250)->assertOk();

        $t = CanteenTransaction::first();

        $this->actingAs($this->canteen())
            ->postJson("/canteen/transactions/{$t->id}/void", ['reason' => 'Posted against the wrong learner'])
            ->assertOk();

        $this->assertSame(0, CanteenPortalPresenter::payload('2026-2027')['stats']['collections_today']);
    }

    public function test_a_leaver_appears_in_the_canteen_exit_queue_with_their_balance(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 450)->assertOk();

        $student->withdrawals()->create([
            'effective_date' => now()->addWeek()->toDateString(),
            'reason' => 'Transfer to another school',
            'destination_school' => 'ABC Academy',
            'status' => 'pending_clearance',
            'previous_student_status' => Student::ACTIVE,
        ]);

        $queue = CanteenPortalPresenter::payload('2026-2027')['exit_queue'];

        $this->assertCount(1, $queue);
        $this->assertSame('₱450', $queue[0]['balance_label']);
        $this->assertFalse($queue[0]['signed']);
    }

    /* ------------------------------------------------------------------
     | Audit
     |------------------------------------------------------------------ */

    public function test_a_waiver_approval_is_audited_under_accounting_naming_the_authority(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 500)->assertOk();

        $this->actingAs($this->canteen())
            ->postJson('/canteen/adjustments', [
                'student_id' => $student->id, 'kind' => 'waiver', 'amount' => 500,
                'reason' => 'Approved administrative waiver for the family',
            ])->assertOk();

        $this->actingAs($this->cashier())
            ->postJson('/accounting/canteen-adjustments/'.CanteenAdjustmentRequest::first()->id.'/approve', [
                'authority' => 'School Head',
            ])->assertOk();

        $entry = AuditLog::where('kind', 'accounting')->latest('id')->first();

        $this->assertNotNull($entry);
        $this->assertStringContainsString('School Head', $entry->action);
        $this->assertSame('warning', $entry->severity);
    }

    public function test_every_counter_transaction_is_audited_against_the_learner(): void
    {
        $student = $this->learner();
        $this->ring($student, 'charge', 90)->assertOk();

        $entry = AuditLog::where('kind', 'canteen')->latest('id')->first();

        $this->assertNotNull($entry);
        $this->assertStringContainsString($student->student_no, $entry->subject);
    }
}
