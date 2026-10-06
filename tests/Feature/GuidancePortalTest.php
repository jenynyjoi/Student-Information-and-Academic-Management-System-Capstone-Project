<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DocumentRequest;
use App\Models\GuidanceCase;
use App\Models\GuidanceRequirement;
use App\Models\GuidanceSession;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;
use App\Support\DocumentClearance;
use App\Support\DocumentRequestPresenter;
use App\Support\FamilyPortalPresenter;
use App\Support\GuidanceClearance;
use App\Support\GuidancePortalPresenter;
use App\Support\StudentRecordsPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Guidance Office.
 *
 * Two things these tests exist to protect, because both are places the obvious
 * implementation is wrong in a way nobody notices until it has hurt somebody:
 *
 *  - A learner having a guidance record is not a learner with a problem.
 *    Routine counseling must never become a reason they cannot get a
 *    certificate.
 *  - Confidential counseling notes must not leave this office. Several tests
 *    below assert their absence from every other payload in the system.
 */
class GuidancePortalTest extends TestCase
{
    use RefreshDatabase;

    private function counselor(): User
    {
        return User::create([
            'name' => 'Cherry Ilagan', 'email' => 'guidance@mmsc.edu.ph',
            'password' => 'password', 'role' => 'guidance', 'status' => 'Active',
        ]);
    }

    private function registrar(): User
    {
        return User::create([
            'name' => 'Ma. Rosario Cruz', 'email' => 'registrar@mmsc.edu.ph',
            'password' => 'password', 'role' => 'registrar', 'status' => 'Active',
        ]);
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

    private function state(Student $student): array
    {
        return GuidanceClearance::state($student->fresh([
            'guidanceCases', 'guidanceRequirements', 'clearances',
        ]));
    }

    /* ------------------------------------------------------------------
     | Access
     |----------------------------------------------------------------- */

    public function test_the_portal_is_closed_to_other_roles(): void
    {
        $this->actingAs($this->registrar())->get('/guidance')->assertForbidden();
    }

    public function test_the_counseling_log_is_closed_to_other_roles(): void
    {
        $learner = $this->learner();

        $this->actingAs($this->registrar())
            ->postJson("/guidance/learners/{$learner->id}/sessions", [
                'session_type' => 'Routine counseling',
                'confidential_notes' => 'nope',
            ])
            ->assertForbidden();
    }

    /**
     * A sensitive office should not have a button that clears everyone
     * eligible — it is the one that gets pressed without anything being read.
     * Asserted as absent from the route table, not merely hidden in the UI.
     */
    public function test_there_is_no_bulk_clear_endpoint(): void
    {
        $names = collect(app('router')->getRoutes())->map(fn ($r) => $r->getName())->filter();

        $this->assertTrue($names->contains('guidance.learners.clearance.clear'));
        $this->assertFalse($names->contains(fn ($n) => str_contains((string) $n, 'clear-all')));
        $this->assertFalse($names->contains(fn ($n) => str_contains((string) $n, 'bulk')));
    }

    /* ------------------------------------------------------------------
     | Routine counseling is not a hold
     |----------------------------------------------------------------- */

    /** The central rule of the whole module. */
    public function test_routine_counseling_never_blocks_clearance(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        // An open case, explicitly of no clearance consequence.
        $this->actingAs($counselor)
            ->postJson("/guidance/learners/{$learner->id}/cases", [
                'category' => 'Counseling',
                'incident' => 'Ongoing support sessions',
            ])
            ->assertOk();

        // ...and several sessions under it.
        foreach (range(1, 3) as $i) {
            $this->actingAs($counselor)
                ->postJson("/guidance/learners/{$learner->id}/sessions", [
                    'session_type' => 'Routine counseling',
                    'confidential_notes' => 'Session '.$i.' — private.',
                ])
                ->assertOk();
        }

        $state = $this->state($learner);

        $this->assertSame(GuidanceClearance::READY, $state['readiness']);
        $this->assertTrue($state['can_clear']);
        $this->assertSame([], $state['obligations']);

        // And the office can sign them off without touching anything else.
        $this->actingAs($counselor)
            ->postJson("/guidance/learners/{$learner->id}/clearance/clear")
            ->assertOk();

        $this->assertSame(GuidanceClearance::STATE_CLEARED, $this->state($learner)['state']);
    }

    public function test_a_case_defaults_to_no_clearance_impact(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/cases", [
            'category' => 'Attendance concern',
            'incident' => 'Repeated tardiness',
        ])->assertOk();

        $case = GuidanceCase::first();

        $this->assertSame(GuidanceCase::IMPACT_NONE, $case->clearance_impact);
        $this->assertFalse($case->blocksClearance());
    }

    public function test_a_case_marked_review_required_does_block(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/cases", [
            'category' => 'Conduct / Discipline',
            'incident' => 'Referral pending review',
            'clearance_impact' => GuidanceCase::IMPACT_REVIEW,
        ])->assertOk();

        $state = $this->state($learner);

        $this->assertSame(GuidanceClearance::STATE_REQUIREMENT_DUE, $state['state']);
        $this->assertFalse($state['can_clear']);
    }

    public function test_a_case_marked_hold_needs_an_administrative_reason(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/cases", [
            'category' => 'Conduct / Discipline',
            'incident' => 'Unresolved matter',
            'clearance_impact' => GuidanceCase::IMPACT_HOLD,
        ])->assertStatus(422)->assertJsonValidationErrors('hold_reason');
    }

    public function test_resolving_the_last_blocking_case_opens_clearance_by_itself(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/cases", [
            'category' => 'Conduct / Discipline',
            'incident' => 'Referral pending review',
            'clearance_impact' => GuidanceCase::IMPACT_REVIEW,
        ])->assertOk();

        $this->assertFalse($this->state($learner)['can_clear']);

        $case = GuidanceCase::first();

        $this->actingAs($counselor)
            ->patchJson("/guidance/cases/{$case->id}/status", ['status' => GuidanceCase::RESOLVED])
            ->assertOk();

        // No second action required — the hold lifts because the obligation is
        // gone, not because anybody remembered to lift it.
        $this->assertTrue($this->state($learner)['can_clear']);
        $this->assertSame(GuidanceClearance::STATE_PENDING_REVIEW, $this->state($learner)['state']);
    }

    /* ------------------------------------------------------------------
     | Requirements and service hours
     |----------------------------------------------------------------- */

    public function test_service_hours_stay_outstanding_until_rendered(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/requirements", [
            'kind' => GuidanceRequirement::COMMUNITY_SERVICE,
            'title' => 'Library assistance',
            'assigned_hours' => 8,
        ])->assertOk();

        $requirement = GuidanceRequirement::first();
        $this->assertFalse($this->state($learner)['can_clear']);

        // Part-way is still outstanding.
        $this->actingAs($counselor)
            ->postJson("/guidance/requirements/{$requirement->id}/hours", ['hours' => 4])
            ->assertOk();

        $this->assertFalse($this->state($learner)['can_clear']);
        $this->assertSame(4, $requirement->fresh()->hoursOwed());

        // The last hour settles it without a second click.
        $this->actingAs($counselor)
            ->postJson("/guidance/requirements/{$requirement->id}/hours", ['hours' => 8])
            ->assertOk();

        $this->assertSame(GuidanceRequirement::COMPLETED, $requirement->fresh()->status);
        $this->assertTrue($this->state($learner)['can_clear']);
    }

    public function test_a_service_requirement_cannot_be_completed_with_hours_owing(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/requirements", [
            'kind' => GuidanceRequirement::COMMUNITY_SERVICE,
            'title' => 'Library assistance',
            'assigned_hours' => 8,
        ])->assertOk();

        $this->actingAs($counselor)
            ->postJson('/guidance/requirements/'.GuidanceRequirement::first()->id.'/complete')
            ->assertStatus(422)->assertJsonValidationErrors('requirement');
    }

    public function test_waiving_a_requirement_needs_a_reason_and_settles_it(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/requirements", [
            'kind' => GuidanceRequirement::COMMUNITY_SERVICE,
            'title' => 'Library assistance',
            'assigned_hours' => 8,
        ])->assertOk();

        $id = GuidanceRequirement::first()->id;

        $this->actingAs($counselor)->postJson("/guidance/requirements/{$id}/waive", ['reason' => 'no'])
            ->assertStatus(422)->assertJsonValidationErrors('reason');

        $this->actingAs($counselor)->postJson("/guidance/requirements/{$id}/waive", [
            'reason' => 'Hours waived by the School Head',
        ])->assertOk();

        $this->assertTrue($this->state($learner)['can_clear']);
    }

    public function test_only_community_service_carries_hours(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/requirements", [
            'kind' => GuidanceRequirement::EXIT_INTERVIEW,
            'title' => 'Exit interview',
            'assigned_hours' => 4,
        ])->assertStatus(422)->assertJsonValidationErrors('assigned_hours');
    }

    /* ------------------------------------------------------------------
     | Exit interviews — a task, not a judgement
     |----------------------------------------------------------------- */

    public function test_filing_a_withdrawal_raises_a_task_not_a_disciplinary_case(): void
    {
        $learner = $this->learner();

        $this->actingAs($this->registrar())
            ->postJson("/registrar/records/students/{$learner->id}/withdrawal", [
                'effective_date' => now()->addWeek()->toDateString(),
                'reason' => config('mmsc.withdrawal.reasons')[0],
            ])
            ->assertOk();

        $requirement = $learner->guidanceRequirements()->first();

        $this->assertNotNull($requirement);
        $this->assertSame(GuidanceRequirement::EXIT_INTERVIEW, $requirement->kind);

        // No case was opened, and nothing anywhere calls this learner a problem.
        $this->assertSame(0, GuidanceCase::count());

        $state = $this->state($learner);
        $this->assertSame(GuidanceClearance::STATE_REQUIREMENT_DUE, $state['state']);
        $this->assertSame('Exit interview pending', $state['reason']);
        $this->assertNotSame(GuidanceClearance::STATE_GUIDANCE_HOLD, $state['state']);
    }

    public function test_no_exit_interview_task_when_the_school_does_not_require_one(): void
    {
        config(['mmsc.guidance.require_exit_interview' => false]);

        $learner = $this->learner();

        $this->actingAs($this->registrar())
            ->postJson("/registrar/records/students/{$learner->id}/withdrawal", [
                'effective_date' => now()->addWeek()->toDateString(),
                'reason' => config('mmsc.withdrawal.reasons')[0],
            ])
            ->assertOk();

        $this->assertSame(0, $learner->guidanceRequirements()->count());
        $this->assertTrue($this->state($learner)['can_clear']);
    }

    public function test_logging_an_exit_interview_session_closes_the_task(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($this->registrar())
            ->postJson("/registrar/records/students/{$learner->id}/withdrawal", [
                'effective_date' => now()->addWeek()->toDateString(),
                'reason' => config('mmsc.withdrawal.reasons')[0],
            ])->assertOk();

        $this->assertFalse($this->state($learner)['can_clear']);

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/sessions", [
            'session_type' => 'Exit interview',
            'confidential_notes' => 'Family relocating. Private.',
        ])->assertOk();

        $this->assertSame(
            GuidanceRequirement::COMPLETED,
            $learner->guidanceRequirements()->first()->status
        );
        $this->assertTrue($this->state($learner)['can_clear']);
    }

    public function test_a_learner_cannot_carry_two_open_exit_interviews(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $payload = ['kind' => GuidanceRequirement::EXIT_INTERVIEW, 'title' => 'Exit interview'];

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/requirements", $payload)->assertOk();
        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/requirements", $payload)
            ->assertStatus(422)->assertJsonValidationErrors('kind');
    }

    /* ------------------------------------------------------------------
     | The four states
     |----------------------------------------------------------------- */

    /** Silence is not a sign-off — the mockup treated it as one. */
    public function test_a_learner_nobody_has_looked_at_reads_pending_review_not_cleared(): void
    {
        $learner = $this->learner();

        $state = $this->state($learner);

        $this->assertSame(GuidanceClearance::STATE_PENDING_REVIEW, $state['state']);
        $this->assertNotSame(GuidanceClearance::STATE_CLEARED, $state['state']);
        $this->assertTrue($state['can_clear']);
    }

    public function test_a_manual_hold_reads_as_guidance_hold_and_needs_a_reason(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/hold", ['reason' => 'no'])
            ->assertStatus(422)->assertJsonValidationErrors('reason');

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/hold", [
            'reason' => 'Pending parent conference',
        ])->assertOk();

        $state = $this->state($learner);

        $this->assertSame(GuidanceClearance::STATE_GUIDANCE_HOLD, $state['state']);
        $this->assertSame('Pending parent conference', $state['reason']);
    }

    /**
     * A hold a person placed is theirs to withdraw. Only requirement-driven
     * holds lift themselves.
     */
    public function test_a_manual_hold_does_not_lift_itself(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/hold", [
            'reason' => 'Pending parent conference',
        ])->assertOk();

        // A guidance action that triggers a sync must not quietly clear it.
        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/sessions", [
            'session_type' => 'Routine counseling',
        ])->assertOk();

        $this->assertSame(GuidanceClearance::STATE_GUIDANCE_HOLD, $this->state($learner)['state']);
    }

    public function test_withdrawing_a_decision_needs_a_reason(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/revert", [
            'reason' => 'Because',
        ])->assertStatus(422)->assertJsonValidationErrors('clearance');

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/clear")->assertOk();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/revert", ['reason' => 'no'])
            ->assertStatus(422)->assertJsonValidationErrors('reason');

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/revert", [
            'reason' => 'Signed off against the wrong learner',
        ])->assertOk();

        $this->assertSame(GuidanceClearance::STATE_PENDING_REVIEW, $this->state($learner)['state']);
    }

    public function test_clearing_over_an_obligation_demands_an_override_reason(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/requirements", [
            'kind' => GuidanceRequirement::INTERVENTION,
            'title' => 'Anger management programme',
        ])->assertOk();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/clear")
            ->assertStatus(422)->assertJsonValidationErrors('override_reason');

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/clear", [
            'override_reason' => config('mmsc.guidance.override_reasons')[0],
        ])->assertOk();

        $this->assertSame(GuidanceClearance::STATE_CLEARED, $this->state($learner)['state']);
    }

    public function test_the_strictness_switch_turns_the_gate_into_advice(): void
    {
        config(['mmsc.guidance.require_no_open_case' => false]);

        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/requirements", [
            'kind' => GuidanceRequirement::INTERVENTION,
            'title' => 'Anger management programme',
        ])->assertOk();

        // The obligation is still reported...
        $this->assertNotEmpty($this->state($learner)['obligations']);

        // ...but no longer refuses the sign-off.
        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/clear")->assertOk();
        $this->assertSame(GuidanceClearance::STATE_CLEARED, $this->state($learner)['state']);
    }

    /* ------------------------------------------------------------------
     | What the sign-off actually unlocks
     |----------------------------------------------------------------- */

    public function test_a_guidance_sign_off_moves_a_good_moral_request_off_its_guidance_gate(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $before = DocumentClearance::evaluate($learner->load('clearances'), 'good_moral');
        $this->assertSame(DocumentClearance::WAITING, $before['outcome']);
        $this->assertContains('guidance', collect($before['waiting'])->pluck('key')->all());

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/clear")->assertOk();

        $after = DocumentClearance::evaluate($learner->fresh()->load('clearances'), 'good_moral');

        $this->assertNotContains('guidance', collect($after['waiting'])->pluck('key')->all());
        // Still waiting on the other three — one office is not the clearance.
        $this->assertSame(DocumentClearance::WAITING, $after['outcome']);
    }

    public function test_an_outstanding_requirement_puts_a_good_moral_request_on_hold(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/requirements", [
            'kind' => GuidanceRequirement::COMMUNITY_SERVICE,
            'title' => 'Library assistance',
            'assigned_hours' => 8,
        ])->assertOk();

        $evaluation = DocumentClearance::evaluate($learner->fresh()->load('clearances'), 'good_moral');

        // Blocked, not merely waiting: something really is owed.
        $this->assertSame(DocumentClearance::BLOCKED, $evaluation['outcome']);
        $this->assertSame('guidance', $evaluation['holds'][0]['key']);
    }

    /* ------------------------------------------------------------------
     | Confidentiality — the boundary the module exists to hold
     |----------------------------------------------------------------- */

    private function learnerWithNotes(string $secret): Student
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/sessions", [
            'session_type' => 'Individual counseling',
            'confidential_notes' => $secret,
        ])->assertOk();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/hold", [
            'reason' => 'Pending parent conference',
        ])->assertOk();

        return $learner->fresh();
    }

    public function test_counseling_notes_never_reach_the_registrars_record_payload(): void
    {
        $secret = 'Disclosed a family matter in confidence.';
        $learner = $this->learnerWithNotes($secret);

        $payload = json_encode(StudentRecordsPresenter::record(
            $learner->load(['clearances', 'academicRecords', 'withdrawals', 'section'])
        ));

        $this->assertStringNotContainsString($secret, $payload);
        // The administrative reason, however, is exactly what the Registrar needs.
        $this->assertStringContainsString('Pending parent conference', $payload);
    }

    public function test_counseling_notes_never_reach_the_family_payload(): void
    {
        $secret = 'Disclosed a family matter in confidence.';
        $learner = $this->learnerWithNotes($secret);

        $payload = json_encode(FamilyPortalPresenter::payload($learner, 'student'));

        $this->assertStringNotContainsString($secret, $payload);
    }

    public function test_counseling_notes_never_reach_the_document_request_queue(): void
    {
        $secret = 'Disclosed a family matter in confidence.';
        $learner = $this->learnerWithNotes($secret);

        DocumentRequest::create([
            'reference' => 'DR-26-00001',
            'student_id' => $learner->id,
            'requester_role' => 'parent',
            'requester_name' => 'A Guardian',
            'document_key' => 'good_moral',
            'document_label' => 'Certificate of Good Moral Character',
            'purpose' => 'Scholarship application',
            'copies' => 1,
            'status' => DocumentRequest::ON_HOLD,
        ]);

        $payload = json_encode(DocumentRequestPresenter::registrarQueue());

        $this->assertStringNotContainsString($secret, $payload);
    }

    public function test_the_audit_log_records_the_decision_not_the_disclosure(): void
    {
        $secret = 'Disclosed a family matter in confidence.';
        $this->learnerWithNotes($secret);

        $entries = AuditLog::where('kind', 'guidance')->pluck('action')->implode(' | ');

        $this->assertStringNotContainsString($secret, $entries);
        $this->assertStringContainsString('Individual counseling', $entries);
    }

    /** The notes are readable where they belong, so the above is a boundary and not a bug. */
    public function test_the_guidance_portal_itself_can_read_its_own_notes(): void
    {
        $secret = 'Disclosed a family matter in confidence.';
        $this->learnerWithNotes($secret);

        $payload = json_encode(
            GuidancePortalPresenter::payload('2026-2027')
        );

        $this->assertStringContainsString($secret, $payload);
    }

    /* ------------------------------------------------------------------
     | Bookkeeping
     |----------------------------------------------------------------- */

    public function test_case_numbers_are_sequential_and_unique(): void
    {
        $counselor = $this->counselor();
        $a = $this->learner();
        $b = $this->learner();

        foreach ([$a, $b] as $learner) {
            $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/cases", [
                'category' => 'Counseling', 'incident' => 'Support',
            ])->assertOk();
        }

        $numbers = GuidanceCase::orderBy('id')->pluck('case_no')->all();

        $this->assertSame('GC-'.now()->format('y').'-0001', $numbers[0]);
        $this->assertSame('GC-'.now()->format('y').'-0002', $numbers[1]);
    }

    public function test_the_dashboard_counts_only_clearance_impacting_cases_as_blocking(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/cases", [
            'category' => 'Counseling', 'incident' => 'Support sessions',
        ])->assertOk();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/cases", [
            'category' => 'Conduct / Discipline',
            'incident' => 'Referral pending review',
            'clearance_impact' => GuidanceCase::IMPACT_REVIEW,
        ])->assertOk();

        $portal = $this->actingAs($counselor)->get('/guidance')->viewData('portal');
        $row = collect($portal['learners'])->firstWhere('id', $learner->id);

        $this->assertSame(2, $row['open_cases']);
        $this->assertSame(1, $row['blocking_cases']);
    }

    public function test_the_portal_renders_with_no_guidance_data_at_all(): void
    {
        $this->learner();

        $response = $this->actingAs($this->counselor())->get('/guidance')
            ->assertOk()
            ->assertSee('notificationMenuOpen', false)
            ->assertSee('Open guidance cases', false);
        $portal = $response->viewData('portal');

        $this->assertSame([], $portal['cases']);
        $this->assertSame([], $portal['sessions']);
        $this->assertSame(1, $portal['stats']['total']);
    }

    public function test_a_session_can_be_logged_without_notes(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/sessions", [
            'session_type' => 'Career guidance',
        ])->assertOk();

        $this->assertNull(GuidanceSession::first()->confidential_notes);
    }

    public function test_a_completed_withdrawal_still_needs_every_office(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->actingAs($this->registrar())
            ->postJson("/registrar/records/students/{$learner->id}/withdrawal", [
                'effective_date' => now()->addWeek()->toDateString(),
                'reason' => config('mmsc.withdrawal.reasons')[0],
            ])->assertOk();

        // Guidance does its part in full.
        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/sessions", [
            'session_type' => 'Exit interview',
        ])->assertOk();
        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/clear")->assertOk();

        $withdrawal = $learner->withdrawals()->first();
        $learner->refresh()->load('clearances');
        $withdrawal->setRelation('student', $learner);

        // ...and the withdrawal is still not completable, because Guidance is
        // one office of several.
        $this->assertNotEmpty($withdrawal->outstandingOffices());
        $this->assertNotContains('guidance', $withdrawal->outstandingOffices());
    }

    public function test_a_guidance_clearance_row_is_only_created_once_the_office_acts(): void
    {
        $counselor = $this->counselor();
        $learner = $this->learner();

        $this->assertSame(0, StudentClearance::where('department', 'guidance')->count());

        $this->actingAs($counselor)->postJson("/guidance/learners/{$learner->id}/clearance/clear")->assertOk();

        $this->assertSame(1, StudentClearance::where('department', 'guidance')->count());
    }
}
