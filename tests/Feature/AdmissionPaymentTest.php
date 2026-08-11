<?php

namespace Tests\Feature;

use App\Mail\AdmissionNotice;
use App\Models\AdmissionApplication;
use App\Models\AdmissionAssessment;
use App\Models\User;
use App\Support\AdmissionAssessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The Cashier's admission window: assessment, receipting, and the payment
 * clearance that hands an applicant back to the Registrar.
 */
class AdmissionPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function cashier(): User
    {
        return User::create([
            'name' => 'Carlos Mendoza', 'email' => 'cashier@mmsc.edu.ph',
            'password' => 'password', 'role' => 'accounting', 'status' => 'Active',
        ]);
    }

    private function application(array $attributes = []): AdmissionApplication
    {
        return AdmissionApplication::create(array_merge([
            'google_id' => 'google-1',
            'google_email' => 'parent@gmail.com',
            'guardian_email' => 'parent@gmail.com',
            'guardian_name' => 'Marites Cruz',
            'first_name' => 'Juan',
            'last_name' => 'Cruz',
            'grade_level' => 'elem',
            'applicant_type' => 'new',
            'voucher_status' => 'no',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_AWAITING_PAYMENT,
            'reference_code' => 'MMSC-2026-00101',
            'submitted_at' => now()->subWeek(),
            'onsite_verified_at' => now()->subDay(),
        ], $attributes));
    }

    /* ---------------- the assessment engine ---------------- */

    public function test_elementary_is_assessed_at_its_grade_rate_with_no_subsidy(): void
    {
        $result = AdmissionAssessor::compute($this->application());

        $this->assertSame('Grade 1', $result['grade_label']);
        $this->assertSame(22000, $result['tuition']);
        $this->assertSame(2500, $result['other_fees']);
        $this->assertSame(0, $result['subsidy_amount']);
        $this->assertSame(24500, $result['net_total']);
    }

    public function test_an_esc_grantee_pays_only_the_other_fees_at_enrollment(): void
    {
        $result = AdmissionAssessor::compute($this->application([
            'grade_level' => 'jhs',
            'voucher_status' => 'yes',
            'voucher_type' => 'PEAC ESC Grantee',
        ]));

        $this->assertSame(9000, $result['subsidy_amount']);
        $this->assertSame(23500, $result['net_total']);
        // The whole net tuition goes to instalments; the counter takes the
        // ₱1,500 other fees and nothing else.
        $this->assertSame(1500, $result['downpayment_required']);
    }

    public function test_the_shs_voucher_zeroes_tuition_and_settles_the_account_outright(): void
    {
        $result = AdmissionAssessor::compute($this->application([
            'grade_level' => 'shs',
            'voucher_status' => 'yes',
            'voucher_type' => 'Public JHS Graduate',
        ]));

        $this->assertSame(17500, $result['subsidy_amount']);
        $this->assertSame(0, $result['net_tuition'], 'the voucher covers the tuition exactly');
        $this->assertSame(2000, $result['net_total']);
        $this->assertSame(2000, $result['downpayment_required']);
        $this->assertSame(0, $result['installment_count'], 'nothing is left to instal');
    }

    public function test_a_lower_voucher_category_leaves_a_tuition_balance(): void
    {
        $result = AdmissionAssessor::compute($this->application([
            'grade_level' => 'shs',
            'voucher_status' => 'yes',
            'voucher_type' => 'Public JHS Graduate',
        ]), ['shs_voucher_category' => 'DE']);

        $this->assertSame(14000, $result['subsidy_amount']);
        $this->assertSame(3500, $result['net_tuition']);
        $this->assertGreaterThan(0, $result['installment_count']);
    }

    public function test_a_transferee_is_assessed_at_the_grade_they_are_entering(): void
    {
        $result = AdmissionAssessor::compute($this->application([
            'applicant_type' => 'transferee',
            'last_grade_completed' => 'Grade 3',
        ]));

        $this->assertSame('Grade 4', $result['grade_label']);
        $this->assertSame(26500, $result['tuition']);
    }

    public function test_the_annual_plan_collects_everything_at_enrollment(): void
    {
        $result = AdmissionAssessor::compute($this->application(), ['payment_plan' => 'annual']);

        $this->assertSame($result['net_total'], $result['downpayment_required']);
        $this->assertSame(0, $result['installment_count']);
    }

    public function test_instalments_always_sum_back_to_the_balance(): void
    {
        // ₱17,600 over three terms doesn't divide evenly; the final one carries
        // the remainder so nothing goes unbilled.
        $assessment = new AdmissionAssessment(AdmissionAssessor::compute($this->application()));

        $total = $assessment->downpayment_required
            + $assessment->installment_amount * ($assessment->installment_count - 1)
            + $assessment->finalInstallment();

        $this->assertSame($assessment->net_total, $total);
    }

    /* ---------------- the cashier window ---------------- */

    public function test_only_accounting_can_reach_the_cashier_endpoints(): void
    {
        $application = $this->application();

        $this->postJson("/accounting/admissions/{$application->id}/assess")->assertStatus(401);

        $registrar = User::create([
            'name' => 'R', 'email' => 'r@mmsc.edu.ph', 'password' => 'password',
            'role' => 'registrar', 'status' => 'Active',
        ]);

        $this->actingAs($registrar)
            ->postJson("/accounting/admissions/{$application->id}/assess")
            ->assertStatus(403);
    }

    public function test_the_queue_only_holds_applicants_the_registrar_has_released(): void
    {
        $this->application(['reference_code' => 'MMSC-2026-00101']);
        $this->application([
            'google_id' => 'google-2',
            'reference_code' => 'MMSC-2026-00102',
            'review_status' => AdmissionApplication::REVIEW_PENDING,
        ]);

        $this->actingAs($this->cashier())
            ->get('/accounting')
            ->assertOk()
            ->assertSee('MMSC-2026-00101')
            ->assertDontSee('MMSC-2026-00102');
    }

    public function test_a_payment_cannot_be_receipted_before_the_assessment_exists(): void
    {
        $application = $this->application();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/admissions/{$application->id}/payments", ['amount' => 1000, 'method' => 'Cash'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('assessment');
    }

    public function test_receipting_generates_a_sequential_official_receipt_number(): void
    {
        Mail::fake();
        $cashier = $this->cashier();
        $application = $this->application();

        $this->actingAs($cashier)->postJson("/accounting/admissions/{$application->id}/assess")->assertOk();

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/payments", ['amount' => 3000, 'method' => 'Cash'])
            ->assertOk();
        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/payments", ['amount' => 2000, 'method' => 'GCash'])
            ->assertOk();

        $numbers = $application->fresh('payments')->payments->pluck('or_number')->all();

        $this->assertSame(['OR-'.now()->format('y').'-00001', 'OR-'.now()->format('y').'-00002'], $numbers);
        Mail::assertSent(AdmissionNotice::class, 2);
    }

    public function test_a_payment_larger_than_the_account_owes_is_refused(): void
    {
        $cashier = $this->cashier();
        $application = $this->application();

        $this->actingAs($cashier)->postJson("/accounting/admissions/{$application->id}/assess")->assertOk();

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/payments", ['amount' => 999999, 'method' => 'Cash'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');
    }

    public function test_clearing_is_refused_until_the_enrollment_payment_is_complete(): void
    {
        Mail::fake();
        $cashier = $this->cashier();
        $application = $this->application();

        $this->actingAs($cashier)->postJson("/accounting/admissions/{$application->id}/assess")->assertOk();

        $due = $application->fresh('assessment')->assessment->downpayment_required;

        // A part payment is receipted, but does not release the applicant.
        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/payments", ['amount' => $due - 500, 'method' => 'Cash'])
            ->assertOk();

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/clear")
            ->assertStatus(422)
            ->assertJsonValidationErrors('assessment');

        $this->assertSame(AdmissionApplication::REVIEW_AWAITING_PAYMENT, $application->fresh()->review_status);

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/payments", ['amount' => 500, 'method' => 'Cash'])
            ->assertOk();

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/clear")
            ->assertOk()
            ->assertJsonPath('application.review_status', AdmissionApplication::REVIEW_PAYMENT_CLEARED);

        $this->assertNotNull($application->fresh('assessment')->assessment->cleared_at);
    }

    public function test_a_cleared_account_can_no_longer_be_reassessed(): void
    {
        Mail::fake();
        $cashier = $this->cashier();
        $application = $this->application();

        $this->actingAs($cashier)->postJson("/accounting/admissions/{$application->id}/assess")->assertOk();
        $due = $application->fresh('assessment')->assessment->downpayment_required;
        $this->actingAs($cashier)->postJson("/accounting/admissions/{$application->id}/payments", [
            'amount' => $due, 'method' => 'Cash',
        ])->assertOk();
        $this->actingAs($cashier)->postJson("/accounting/admissions/{$application->id}/clear")->assertOk();

        // Restating a settled account would contradict its own receipts.
        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/assess", ['payment_plan' => 'annual'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('application');
    }

    public function test_the_cashier_can_switch_the_payment_plan_on_request(): void
    {
        $cashier = $this->cashier();
        $application = $this->application();

        $this->actingAs($cashier)
            ->postJson("/accounting/admissions/{$application->id}/assess", ['payment_plan' => 'monthly'])
            ->assertOk()
            ->assertJsonPath('application.assessment.payment_plan', 'monthly')
            ->assertJsonPath('application.assessment.installment_count', 9);
    }

    public function test_a_down_payment_below_the_other_fees_is_refused(): void
    {
        $application = $this->application();

        $this->actingAs($this->cashier())
            ->postJson("/accounting/admissions/{$application->id}/assess", ['downpayment_required' => 100])
            ->assertStatus(422)
            ->assertJsonValidationErrors('downpayment_required');
    }

    public function test_todays_receipt_can_be_voided_but_an_older_one_cannot(): void
    {
        Mail::fake();
        $cashier = $this->cashier();
        $application = $this->application();

        $this->actingAs($cashier)->postJson("/accounting/admissions/{$application->id}/assess")->assertOk();
        $this->actingAs($cashier)->postJson("/accounting/admissions/{$application->id}/payments", [
            'amount' => 1000, 'method' => 'Cash',
        ])->assertOk();

        $payment = $application->fresh('payments')->payments->first();

        $payment->forceFill(['paid_at' => now()->subWeek()])->save();

        $this->actingAs($cashier)
            ->deleteJson("/accounting/admissions/{$application->id}/payments/{$payment->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('payment');

        $payment->forceFill(['paid_at' => now()])->save();

        $this->actingAs($cashier)
            ->deleteJson("/accounting/admissions/{$application->id}/payments/{$payment->id}")
            ->assertOk();

        $this->assertCount(0, $application->fresh('payments')->payments);
    }

    public function test_the_applicant_sees_the_assessment_on_their_tracking_portal(): void
    {
        $cashier = $this->cashier();
        $application = $this->application();

        $this->actingAs($cashier)->postJson("/accounting/admissions/{$application->id}/assess")->assertOk();

        $this->withSession(['admission_applicant' => [
            'google_id' => 'google-1', 'email' => 'parent@gmail.com', 'name' => 'Marites', 'avatar' => null,
        ]])
            ->get('/apply-now/track')
            ->assertOk()
            ->assertSee('Cashier')
            // The figure the family owes at the window travels to them.
            ->assertSee('6,900');
    }
}
