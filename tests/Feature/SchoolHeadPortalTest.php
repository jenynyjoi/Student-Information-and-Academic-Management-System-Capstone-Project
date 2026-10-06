<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ClearanceEscalation;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\StudentReportCard;
use App\Models\StudentWithdrawal;
use App\Models\User;
use App\Support\AcademicTerm;
use App\Support\SchoolHeadClearance;
use App\Support\SchoolHeadPortalPresenter;
use App\Support\SchoolHeadReporter;
use App\Support\SchoolHeadScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The School Head — the seventh and final signatory.
 *
 * Four things these tests exist to protect:
 *
 *  - **Six preceding offices, always.** Every count comes from the real
 *    department list, so a screen can never say "4 of 4" when there are six.
 *  - **The School Head clears nobody else's office**, and cannot sign over a
 *    pending clearance. There is no bulk action and no force clear.
 *  - **Approval authorises; it does not execute.** A waiver approved here does
 *    not touch a charge — the department completes its own clearance.
 *  - **No quarters.** Final grades are encoded once per cycle, and Senior High
 *    genuinely has two cycles in one school year.
 */
class SchoolHeadPortalTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $name, string $email, string $role): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'role' => $role, 'status' => 'Active'],
        );
    }

    private function principal(): User
    {
        return $this->staff('Dr. Ramon Aquino', 'principal@mmsc.edu.ph', 'school_head');
    }

    private function registrar(): User
    {
        return $this->staff('Ma. Rosario Cruz', 'registrar@mmsc.edu.ph', 'registrar');
    }

    private function librarian(): User
    {
        return $this->staff('Marilou Salas', 'library@mmsc.edu.ph', 'library');
    }

    private function cashier(): User
    {
        return $this->staff('Grace Bautista', 'accounting@mmsc.edu.ph', 'accounting');
    }

    private function adviser(): User
    {
        return $this->staff('Elena Reyes', 'adviser@mmsc.edu.ph', 'adviser');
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

    /** Sign off the given offices for a learner. */
    private function clearOffices(Student $student, array $offices): void
    {
        foreach ($offices as $office) {
            StudentClearance::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_year' => $student->academic_year,
                    'department' => $office,
                ],
                ['status' => StudentClearance::CLEARED],
            );
        }

        $student->load('clearances');
    }

    /** Every office except the School Head. */
    private function clearAllPreceding(Student $student): void
    {
        $this->clearOffices($student, array_keys(SchoolHeadClearance::precedingOffices()));
    }

    private function state(Student $student): array
    {
        return SchoolHeadClearance::state($student->fresh(['clearances', 'reportCards', 'escalations']));
    }

    private function payload(): array
    {
        return SchoolHeadPortalPresenter::payload($this->principal(), '2026-2027');
    }

    private function raise(Student $student, array $overrides = []): ClearanceEscalation
    {
        return ClearanceEscalation::create(array_merge([
            'reference' => ClearanceEscalation::generateReference(),
            'student_id' => $student->id,
            'academic_year' => $student->academic_year,
            'department' => 'library',
            'kind' => 'library_fine_waiver',
            'title' => 'Library fine waiver',
            'amount' => 30,
            'reason' => 'Guardian is a solo parent with a documented hardship request already on file.',
            'status' => ClearanceEscalation::PENDING,
            'requested_by' => $this->librarian()->id,
            'requested_at' => now(),
        ], $overrides));
    }

    /* ------------------------------------------------------------------
     | Access and scope
     |------------------------------------------------------------------ */

    public function test_the_portal_is_closed_to_every_other_role(): void
    {
        foreach ([$this->registrar(), $this->librarian(), $this->cashier(), $this->adviser()] as $user) {
            $this->actingAs($user)->get('/school-head')->assertForbidden();
        }
        $this->actingAs($this->principal())->get('/school-head')->assertOk();
    }

    public function test_the_school_head_portal_renders_live_notifications(): void
    {
        $this->actingAs($this->principal())->get('/school-head')
            ->assertOk()
            ->assertSee('notificationMenuOpen', false)
            ->assertSee('Clearances ready for sign-off', false);
    }

    public function test_a_school_head_with_no_assignment_covers_every_grade(): void
    {
        $head = $this->principal();

        $this->assertTrue(SchoolHeadScope::isWholeSchool($head));
        $this->assertContains('Grade 1', SchoolHeadScope::levelsFor($head));
        $this->assertContains('Grade 12', SchoolHeadScope::levelsFor($head));
        $this->assertSame('Whole school', SchoolHeadScope::describe($head));
    }

    public function test_an_assigned_school_head_sees_only_their_own_band(): void
    {
        $head = $this->principal();
        SchoolHeadScope::assign($head, 'shs');

        $elementary = $this->learner(['grade_level' => 'Grade 3']);
        $senior = $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);

        $this->assertFalse(SchoolHeadScope::covers($head, $elementary));
        $this->assertTrue(SchoolHeadScope::covers($head, $senior));

        $ids = collect($this->payload()['learners'])->pluck('id')->all();

        $this->assertNotContains($elementary->id, $ids);
        $this->assertContains($senior->id, $ids);
    }

    public function test_a_learner_outside_the_assigned_band_is_unreachable_by_every_endpoint(): void
    {
        SchoolHeadScope::assign($this->principal(), 'shs');
        $elementary = $this->learner(['grade_level' => 'Grade 3']);
        $this->clearAllPreceding($elementary);

        // 404 rather than 403 — an out-of-scope learner must be
        // indistinguishable from one who does not exist.
        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$elementary->id}/clearance/sign")
            ->assertNotFound();

        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$elementary->id}/clearance/remind")
            ->assertNotFound();
    }

    /* ------------------------------------------------------------------
     | Six preceding offices
     |------------------------------------------------------------------ */

    public function test_there_are_exactly_six_preceding_offices_and_the_school_head_is_not_one(): void
    {
        $offices = SchoolHeadClearance::precedingOffices();

        $this->assertCount(6, $offices);
        $this->assertSame(6, SchoolHeadClearance::precedingCount());
        $this->assertArrayNotHasKey('school_head', $offices);

        foreach (['accounting', 'registrar', 'canteen', 'guidance', 'library', 'adviser'] as $key) {
            $this->assertArrayHasKey($key, $offices);
        }
    }

    public function test_the_progress_label_always_counts_out_of_six(): void
    {
        $student = $this->learner();

        $this->assertSame('0 / 6 Cleared', $this->state($student)['progress_label']);

        $this->clearOffices($student, ['accounting', 'library']);
        $this->assertSame('2 / 6 Cleared', $this->state($student)['progress_label']);

        $this->clearAllPreceding($student);
        $this->assertSame('6 / 6 Cleared', $this->state($student)['progress_label']);
    }

    public function test_an_office_that_has_not_answered_counts_as_outstanding(): void
    {
        $student = $this->learner();
        $this->clearOffices($student, ['accounting', 'registrar', 'canteen', 'guidance', 'library']);

        $state = $this->state($student);

        // Silence is not a sign-off — the Class Adviser row does not exist and
        // that is exactly as blocking as an explicit hold.
        $this->assertFalse($state['can_sign']);
        $this->assertSame('Class Adviser', $state['held_up_at']);
    }

    public function test_no_holds_is_said_rather_than_left_blank(): void
    {
        $student = $this->learner();
        $this->clearAllPreceding($student);

        $this->assertSame('No holds', $this->state($student)['held_up_at']);
    }

    public function test_the_reason_another_office_gave_is_carried_through_verbatim(): void
    {
        $student = $this->learner();
        $this->clearOffices($student, ['accounting', 'registrar', 'guidance', 'library', 'adviser']);

        StudentClearance::updateOrCreate(
            ['student_id' => $student->id, 'academic_year' => $student->academic_year, 'department' => 'canteen'],
            ['status' => StudentClearance::UNCLEARED, 'reason' => 'Outstanding canteen balance: ₱250'],
        );

        $canteen = collect($this->state($student)['offices'])->firstWhere('key', 'canteen');

        // The School Head reading the figure can act on it; "Canteen pending"
        // would only tell them to go and ask.
        $this->assertSame('Outstanding canteen balance: ₱250', $canteen['reason']);
    }

    /* ------------------------------------------------------------------
     | The four displayed states
     |------------------------------------------------------------------ */

    public function test_an_unexamined_learner_reads_offices_pending_not_ready(): void
    {
        $this->assertSame(
            SchoolHeadClearance::STATE_OFFICES_PENDING,
            $this->state($this->learner())['state'],
        );
    }

    public function test_all_six_clear_reads_ready_for_sign_off_never_cleared(): void
    {
        $student = $this->learner();
        $this->clearAllPreceding($student);

        $state = $this->state($student);

        // A sign-off is an act. The mockup treated "no blockers" as cleared, so
        // most of its roster read cleared with nobody having looked.
        $this->assertSame(SchoolHeadClearance::STATE_READY, $state['state']);
        $this->assertSame('Ready for Sign-Off', $state['label']);
        $this->assertTrue($state['can_sign']);
    }

    public function test_signing_off_moves_the_learner_to_cleared(): void
    {
        $student = $this->learner();
        $this->clearAllPreceding($student);

        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$student->id}/clearance/sign")
            ->assertOk();

        $state = $this->state($student);

        $this->assertSame(SchoolHeadClearance::STATE_CLEARED, $state['state']);
        $this->assertSame('Dr. Ramon Aquino', $state['signed_by']);
        $this->assertTrue($student->fresh(['clearances'])->clearanceComplete());
    }

    /* ------------------------------------------------------------------
     | The sign-off gate
     |------------------------------------------------------------------ */

    public function test_signing_off_is_refused_while_any_office_is_pending(): void
    {
        $student = $this->learner();
        $this->clearOffices($student, ['accounting', 'registrar', 'canteen', 'guidance', 'library']);

        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$student->id}/clearance/sign")
            ->assertStatus(422)
            ->assertJsonValidationErrors('clearance');

        $this->assertNull($student->fresh(['clearances'])->clearanceFor('school_head'));
    }

    public function test_the_gate_is_re_derived_server_side_whatever_the_client_sends(): void
    {
        $student = $this->learner();

        // A client that skipped the disabled button and posted anyway. Nothing
        // in the body can talk its way past the six offices.
        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$student->id}/clearance/sign", [
                'note' => 'Approved',
                'override' => true,
                'force' => true,
                'confirmed' => true,
            ])
            ->assertStatus(422);
    }

    public function test_there_is_no_force_clear_or_bulk_sign_off_route(): void
    {
        $names = collect(app('router')->getRoutes())
            ->map(fn ($r) => (string) $r->getName())
            ->filter(fn (string $n) => str_starts_with($n, 'schoolhead.'));

        foreach (['force', 'bulk', 'clear-all', 'override'] as $forbidden) {
            $this->assertTrue(
                $names->every(fn (string $n) => ! str_contains($n, $forbidden)),
                "A schoolhead route contains '{$forbidden}' — the module must not offer one."
            );
        }
    }

    public function test_the_school_head_cannot_clear_another_office(): void
    {
        $student = $this->learner();
        $this->clearAllPreceding($student);

        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$student->id}/clearance/sign")
            ->assertOk();

        // Signing writes exactly one department row and leaves the six alone.
        $rows = $student->fresh(['clearances'])->clearances;

        $this->assertSame(
            StudentClearance::CLEARED,
            $rows->firstWhere('department', 'school_head')->status,
        );
        $this->assertCount(7, $rows);
    }

    public function test_signing_twice_is_refused(): void
    {
        $student = $this->learner();
        $this->clearAllPreceding($student);

        $this->actingAs($this->principal())->postJson("/school-head/learners/{$student->id}/clearance/sign")->assertOk();
        $this->actingAs($this->principal())->postJson("/school-head/learners/{$student->id}/clearance/sign")->assertStatus(422);
    }

    public function test_withdrawing_a_sign_off_needs_a_reason_and_logs_at_warning(): void
    {
        $student = $this->learner();
        $this->clearAllPreceding($student);
        $this->actingAs($this->principal())->postJson("/school-head/learners/{$student->id}/clearance/sign");

        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$student->id}/clearance/revert", ['reason' => 'short'])
            ->assertStatus(422);

        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$student->id}/clearance/revert", [
                'reason' => 'Accounting reopened a balance that was settled in error.',
            ])
            ->assertOk();

        $this->assertSame(
            StudentClearance::PENDING,
            $student->fresh(['clearances'])->clearanceFor('school_head')->status,
        );

        $this->assertTrue(
            AuditLog::query()
                ->where('severity', 'warning')
                ->where('action', 'like', '%School Head sign-off withdrawn%')
                ->exists()
        );
    }

    public function test_withdrawing_a_sign_off_that_does_not_exist_is_refused(): void
    {
        $student = $this->learner();

        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$student->id}/clearance/revert", [
                'reason' => 'Nothing has been signed for this learner yet.',
            ])
            ->assertStatus(422);
    }

    /* ------------------------------------------------------------------
     | Reminders
     |------------------------------------------------------------------ */

    public function test_reminding_names_the_pending_offices_and_changes_no_clearance(): void
    {
        $student = $this->learner();
        $this->clearOffices($student, ['accounting', 'registrar', 'canteen', 'guidance']);

        $before = $student->fresh(['clearances'])->clearances->pluck('status', 'department')->all();

        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$student->id}/clearance/remind")
            ->assertOk();

        $this->assertSame($before, $student->fresh(['clearances'])->clearances->pluck('status', 'department')->all());

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'like', '%reminder sent to Librarian, Class Adviser%')
                ->exists()
        );
    }

    public function test_reminding_a_fully_cleared_learner_is_refused(): void
    {
        $student = $this->learner();
        $this->clearAllPreceding($student);

        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$student->id}/clearance/remind")
            ->assertStatus(422);
    }

    /* ------------------------------------------------------------------
     | Escalations
     |------------------------------------------------------------------ */

    public function test_a_department_may_only_raise_its_own_kinds(): void
    {
        $student = $this->learner();

        // The Library asking for a tuition arrangement would be the Library
        // making a decision about money it does not handle.
        $this->actingAs($this->librarian())
            ->postJson("/escalations/learners/{$student->id}", [
                'kind' => 'accounting_promissory',
                'amount' => 4250,
                'reason' => 'The guardian has asked for a two-week extension on the outstanding balance.',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('kind');
    }

    public function test_a_library_fine_waiver_reaches_the_school_head_queue(): void
    {
        $student = $this->learner();

        $this->actingAs($this->librarian())
            ->postJson("/escalations/learners/{$student->id}", [
                'kind' => 'library_fine_waiver',
                'amount' => 30,
                'reason' => 'Returned eight days late; a documented hardship request is already on file with Guidance.',
            ])
            ->assertOk();

        $rows = $this->payload()['escalations'];

        $this->assertCount(1, $rows);
        $this->assertSame('Library fine waiver', $rows[0]['kind_label']);
        $this->assertSame('Librarian', $rows[0]['department_label']);
        $this->assertSame('₱30', $rows[0]['amount_label']);
        $this->assertTrue($rows[0]['pending']);
        $this->assertStringStartsWith('ESC-', $rows[0]['reference']);
    }

    public function test_a_reason_of_real_length_is_required_to_raise_one(): void
    {
        $student = $this->learner();

        $this->actingAs($this->librarian())
            ->postJson("/escalations/learners/{$student->id}", [
                'kind' => 'library_fine_waiver',
                'amount' => 30,
                'reason' => 'please waive',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');
    }

    public function test_only_one_open_request_per_kind_per_learner(): void
    {
        $student = $this->learner();
        $this->raise($student);

        $this->actingAs($this->librarian())
            ->postJson("/escalations/learners/{$student->id}", [
                'kind' => 'library_fine_waiver',
                'amount' => 30,
                'reason' => 'Raising the same waiver again because nobody has answered the first one.',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('kind');
    }

    public function test_a_conduct_exception_carries_no_peso_figure(): void
    {
        $student = $this->learner();

        $this->actingAs($this->staff('Cecilia Rondina', 'guidance@mmsc.edu.ph', 'guidance'))
            ->postJson("/escalations/learners/{$student->id}", [
                'kind' => 'guidance_sanction',
                'amount' => 500,
                'reason' => 'Behavioural sanction served in full and both parent conferences completed.',
            ])
            ->assertOk();

        // `money => false` on the kind, so the amount is dropped rather than
        // stored — zero would read as "nothing owed" instead of "not about
        // money".
        $this->assertNull(ClearanceEscalation::first()->amount);
        $this->assertSame('No charge', ClearanceEscalation::first()->amountLabel());
    }

    public function test_approving_requires_a_reason_and_records_the_full_audit_trail(): void
    {
        $student = $this->learner();
        $escalation = $this->raise($student);

        $this->actingAs($this->principal())
            ->postJson("/school-head/escalations/{$escalation->id}/approve", ['reason' => 'ok'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->actingAs($this->principal())
            ->postJson("/school-head/escalations/{$escalation->id}/approve", [
                'reason' => 'Library fine waived under School Head authority due to documented hardship.',
            ])
            ->assertOk();

        $fresh = $escalation->fresh();

        $this->assertTrue($fresh->isApproved());
        $this->assertSame($this->principal()->id, $fresh->decided_by);
        $this->assertNotNull($fresh->decided_at);
        $this->assertSame(30, $fresh->decision_snapshot['amount']);

        $entry = AuditLog::query()->where('action', 'like', '%Exception approved under School Head authority%')->first();

        $this->assertNotNull($entry);
        $this->assertSame('warning', $entry->severity);
        $this->assertStringContainsString($escalation->reference, $entry->action);
        $this->assertStringContainsString('₱30', $entry->action);
        $this->assertStringContainsString('documented hardship', $entry->action);
    }

    public function test_approving_authorises_but_does_not_execute(): void
    {
        $student = $this->learner();
        $this->clearOffices($student, ['accounting', 'registrar', 'canteen', 'guidance', 'adviser']);

        StudentClearance::updateOrCreate(
            ['student_id' => $student->id, 'academic_year' => $student->academic_year, 'department' => 'library'],
            ['status' => StudentClearance::UNCLEARED, 'reason' => 'Unreturned material'],
        );

        $escalation = $this->raise($student);

        $this->actingAs($this->principal())
            ->postJson("/school-head/escalations/{$escalation->id}/approve", [
                'reason' => 'Replacement copy accepted in lieu of the assessed fine.',
            ])
            ->assertOk();

        // The Library's own row is untouched — approving records the
        // authorisation, and the office still clears its own requirement.
        $this->assertSame(
            StudentClearance::UNCLEARED,
            $student->fresh(['clearances'])->clearanceFor('library')->status,
        );
        $this->assertFalse($this->state($student)['can_sign']);
    }

    public function test_declining_requires_a_reason_and_leaves_the_obligation_standing(): void
    {
        $student = $this->learner();
        $escalation = $this->raise($student);

        $this->actingAs($this->principal())
            ->postJson("/school-head/escalations/{$escalation->id}/decline", [
                'reason' => 'The hardship documentation on file predates this school year and needs renewing.',
            ])
            ->assertOk();

        $this->assertSame(ClearanceEscalation::DECLINED, $escalation->fresh()->status);
    }

    public function test_a_request_cannot_be_decided_twice(): void
    {
        $student = $this->learner();
        $escalation = $this->raise($student);

        $reason = ['reason' => 'Approved under School Head authority following review of the attachment.'];

        $this->actingAs($this->principal())->postJson("/school-head/escalations/{$escalation->id}/approve", $reason)->assertOk();
        $this->actingAs($this->principal())->postJson("/school-head/escalations/{$escalation->id}/decline", $reason)->assertStatus(422);
    }

    public function test_an_approval_the_office_has_applied_can_no_longer_be_reopened(): void
    {
        $student = $this->learner();
        $escalation = $this->raise($student);

        $this->actingAs($this->principal())
            ->postJson("/school-head/escalations/{$escalation->id}/approve", [
                'reason' => 'Approved under School Head authority following review of the attachment.',
            ])->assertOk();

        $this->actingAs($this->librarian())
            ->postJson("/escalations/{$escalation->id}/applied")
            ->assertOk();

        $this->assertNotNull($escalation->fresh()->acted_at);

        // Reopening an authorisation already used would leave the paperwork
        // saying one thing and the ledger another.
        $this->actingAs($this->principal())
            ->postJson("/school-head/escalations/{$escalation->id}/reopen", [
                'reason' => 'On reflection the hardship documentation was insufficient.',
            ])
            ->assertStatus(422);
    }

    public function test_an_undecided_approval_can_be_reopened(): void
    {
        $student = $this->learner();
        $escalation = $this->raise($student);

        $this->actingAs($this->principal())
            ->postJson("/school-head/escalations/{$escalation->id}/approve", [
                'reason' => 'Approved under School Head authority following review of the attachment.',
            ])->assertOk();

        $this->actingAs($this->principal())
            ->postJson("/school-head/escalations/{$escalation->id}/reopen", [
                'reason' => 'Reopening — Accounting reports the balance was already settled.',
            ])
            ->assertOk();

        $this->assertTrue($escalation->fresh()->isPending());
    }

    public function test_only_the_raising_office_may_mark_an_approval_as_applied(): void
    {
        $student = $this->learner();
        $escalation = $this->raise($student);

        $this->actingAs($this->principal())
            ->postJson("/school-head/escalations/{$escalation->id}/approve", [
                'reason' => 'Approved under School Head authority following review of the attachment.',
            ])->assertOk();

        $this->actingAs($this->cashier())
            ->postJson("/escalations/{$escalation->id}/applied")
            ->assertForbidden();
    }

    public function test_a_supporting_document_lands_on_the_private_disk_and_is_readable_by_the_school_head(): void
    {
        Storage::fake('local');

        $student = $this->learner();

        $this->actingAs($this->librarian())
            ->post("/escalations/learners/{$student->id}", [
                'kind' => 'library_settlement',
                'amount' => 480,
                'reason' => 'The family submitted a new hardbound copy of the same edition in lieu of payment.',
                'attachment' => UploadedFile::fake()->create('hardship.pdf', 120, 'application/pdf'),
            ])
            ->assertOk();

        $escalation = ClearanceEscalation::first();

        $this->assertNotNull($escalation->attachment_path);
        $this->assertStringStartsWith('escalations/', $escalation->attachment_path);
        Storage::disk('local')->assertExists($escalation->attachment_path);

        $this->actingAs($this->principal())
            ->get("/school-head/escalations/{$escalation->id}/attachment")
            ->assertOk();
    }

    public function test_an_escalation_is_scoped_to_the_school_heads_own_band(): void
    {
        SchoolHeadScope::assign($this->principal(), 'shs');

        $elementary = $this->learner(['grade_level' => 'Grade 3']);
        $escalation = $this->raise($elementary);

        $this->assertCount(0, $this->payload()['escalations']);

        $this->actingAs($this->principal())
            ->postJson("/school-head/escalations/{$escalation->id}/approve", [
                'reason' => 'Approved under School Head authority following review of the attachment.',
            ])
            ->assertNotFound();
    }

    /* ------------------------------------------------------------------
     | Academic cycles — final grades, never quarters
     |------------------------------------------------------------------ */

    public function test_elementary_and_junior_high_finalize_once_a_year(): void
    {
        $this->assertSame([AcademicTerm::FULL_YEAR], AcademicTerm::termsFor('Grade 4'));
        $this->assertSame([AcademicTerm::FULL_YEAR], AcademicTerm::termsFor('Grade 9'));
        $this->assertFalse(AcademicTerm::isTermBased('Grade 10'));
    }

    public function test_senior_high_finalizes_per_term(): void
    {
        $this->assertTrue(AcademicTerm::isTermBased('Grade 11'));
        $this->assertSame(
            [AcademicTerm::TERM_1, AcademicTerm::TERM_2, AcademicTerm::TERM_3],
            AcademicTerm::termsFor('Grade 12'),
        );

        // Three clearance rounds a school year, not one and not two.
        $this->assertSame(3, AcademicTerm::cycleCount('Grade 11'));
        $this->assertSame(1, AcademicTerm::cycleCount('Grade 9'));
    }

    public function test_the_cycle_is_named_from_the_grade_level_and_never_as_a_quarter(): void
    {
        $senior = $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);
        $junior = $this->learner(['grade_level' => 'Grade 8']);

        $this->assertSame('Grade 11 — Term 1 Clearance', AcademicTerm::cycleFor($senior)['cycle_label']);
        $this->assertSame('School Year 2026-2027 Clearance', AcademicTerm::cycleFor($junior)['cycle_label']);

        foreach ([$senior, $junior] as $student) {
            $this->assertStringNotContainsStringIgnoringCase(
                'quarter',
                AcademicTerm::cycleFor($student)['cycle_label'],
            );
        }
    }

    public function test_an_unset_term_calendar_is_reported_rather_than_guessed_silently(): void
    {
        config(['mmsc.academic_terms.current_term' => null, 'mmsc.academic_terms.term_1_ends_at' => null]);

        $senior = $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);
        $cycle = AcademicTerm::cycleFor($senior);

        $this->assertNull(AcademicTerm::currentTerm());
        $this->assertSame(AcademicTerm::TERM_1, $cycle['term']);
        $this->assertFalse($cycle['confirmed']);
        $this->assertNotNull($cycle['note']);
        $this->assertNotNull($this->payload()['calendar_notice']);
    }

    public function test_the_current_term_is_read_from_the_school_calendar(): void
    {
        config([
            'mmsc.academic_terms.current_term' => null,
            'mmsc.academic_terms.term_1_ends_at' => now()->addMonth()->toDateString(),
            'mmsc.academic_terms.term_2_ends_at' => now()->addMonths(5)->toDateString(),
        ]);

        $this->assertSame(AcademicTerm::TERM_1, AcademicTerm::currentTerm());

        config(['mmsc.academic_terms.term_1_ends_at' => now()->subDay()->toDateString()]);
        $this->assertSame(AcademicTerm::TERM_2, AcademicTerm::currentTerm());

        config(['mmsc.academic_terms.term_2_ends_at' => now()->subDay()->toDateString()]);
        $this->assertSame(AcademicTerm::TERM_3, AcademicTerm::currentTerm());
    }

    public function test_a_senior_high_learner_carries_a_separate_record_per_term(): void
    {
        $senior = $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);

        foreach ([AcademicTerm::TERM_1, AcademicTerm::TERM_2, AcademicTerm::TERM_3] as $term) {
            StudentReportCard::create([
                'student_id' => $senior->id,
                'academic_year' => '2026-2027',
                'term' => $term,
                'general_average' => 91,
                'eosy_result' => Student::EOSY_PROMOTED,
                'status' => StudentReportCard::FOR_REVIEW,
            ]);
        }

        $this->assertCount(3, $senior->fresh(['reportCards'])->reportCardsForYear());

        $row = collect($this->payload()['academics']['rows'])->firstWhere('student_id', $senior->id);

        $this->assertTrue($row['term_based']);
        $this->assertSame(3, $row['expected']);
        $this->assertSame(3, $row['submitted']);
        $this->assertSame('Term 1', $row['terms'][0]['label']);
        $this->assertSame('Term 2', $row['terms'][1]['label']);
        $this->assertSame('Term 3', $row['terms'][2]['label']);
    }

    public function test_the_first_term_result_does_not_declare_the_school_year_over(): void
    {
        $senior = $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);

        $card = StudentReportCard::create([
            'student_id' => $senior->id,
            'academic_year' => '2026-2027',
            'term' => AcademicTerm::TERM_1,
            'general_average' => 91,
            'eosy_result' => Student::EOSY_PROMOTED,
            'status' => StudentReportCard::FOR_REVIEW,
        ]);

        $this->actingAs($this->principal())
            ->postJson("/school-head/report-cards/{$card->id}/approve")
            ->assertOk();

        $this->assertSame(StudentReportCard::FINALIZED, $card->fresh()->status);

        // The term's grades are settled; the *year* is not, so nothing has
        // been written to the learner's end-of-year outcome.
        $this->assertNull($senior->fresh()->eosy_status);
        $this->assertCount(0, $senior->fresh(['academicRecords'])->academicRecords);
    }

    public function test_the_last_cycle_writes_the_permanent_record(): void
    {
        $senior = $this->learner(['grade_level' => 'Grade 12', 'strand' => 'HUMSS']);

        $card = StudentReportCard::create([
            'student_id' => $senior->id,
            'academic_year' => '2026-2027',
            // Term 3 is the cycle that ends a Senior High school year.
            'term' => AcademicTerm::TERM_3,
            'general_average' => 93,
            'eosy_result' => Student::EOSY_COMPLETER,
            'status' => StudentReportCard::FOR_REVIEW,
        ]);

        $this->actingAs($this->principal())
            ->postJson("/school-head/report-cards/{$card->id}/approve")
            ->assertOk();

        $this->assertSame(Student::EOSY_COMPLETER, $senior->fresh()->eosy_status);
        $this->assertCount(1, $senior->fresh(['academicRecords'])->academicRecords);
    }

    public function test_the_school_head_may_accept_and_publish_but_the_adviser_may_not(): void
    {
        $student = $this->learner();

        $card = StudentReportCard::create([
            'student_id' => $student->id,
            'academic_year' => '2026-2027',
            'term' => AcademicTerm::FULL_YEAR,
            'general_average' => 90,
            'eosy_result' => Student::EOSY_PROMOTED,
            'status' => StudentReportCard::FOR_REVIEW,
            'adviser_id' => $this->adviser()->id,
        ]);

        // A teacher cannot approve their own marks — the whole reason the
        // review stage exists.
        $this->actingAs($this->adviser())
            ->postJson("/school-head/report-cards/{$card->id}/approve")
            ->assertForbidden();

        $this->actingAs($this->principal())->postJson("/school-head/report-cards/{$card->id}/approve")->assertOk();

        // Accepting and publishing are two acts.
        $this->assertFalse($card->fresh()->isPublished());

        $this->actingAs($this->principal())->postJson("/school-head/report-cards/{$card->id}/publish")->assertOk();
        $this->assertTrue($card->fresh()->isPublished());
    }

    public function test_the_school_head_never_encodes_a_grade(): void
    {
        $names = collect(app('router')->getRoutes())
            ->map(fn ($r) => (string) $r->getName())
            ->filter(fn (string $n) => str_starts_with($n, 'schoolhead.'));

        foreach (['academics.draft', 'academics.submit', 'encode'] as $forbidden) {
            $this->assertTrue(
                $names->every(fn (string $n) => ! str_contains($n, $forbidden)),
                "A schoolhead route contains '{$forbidden}' — this module does not encode grades."
            );
        }
    }

    /* ------------------------------------------------------------------
     | Senior High term clearance
     |------------------------------------------------------------------ */

    public function test_a_senior_high_sign_off_records_the_term_it_covers(): void
    {
        config(['mmsc.academic_terms.current_term' => AcademicTerm::TERM_1]);

        $senior = $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);
        $this->clearAllPreceding($senior);

        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$senior->id}/clearance/sign")
            ->assertOk();

        $row = $senior->fresh(['clearances'])->clearanceFor('school_head');

        $this->assertSame(AcademicTerm::TERM_1, $row->checklist['cycle']);
        $this->assertSame(SchoolHeadClearance::STATE_CLEARED, $this->state($senior)['state']);
    }

    public function test_a_first_term_sign_off_does_not_cover_the_second(): void
    {
        config(['mmsc.academic_terms.current_term' => AcademicTerm::TERM_1]);

        $senior = $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);
        $this->clearAllPreceding($senior);

        $this->actingAs($this->principal())->postJson("/school-head/learners/{$senior->id}/clearance/sign")->assertOk();

        // The school moves into Term 2. The learner needs their own Term 2
        // clearance; the Term 1 one does not carry over.
        config(['mmsc.academic_terms.current_term' => AcademicTerm::TERM_2]);

        $state = $this->state($senior);

        $this->assertSame(SchoolHeadClearance::STATE_PENDING_REVIEW, $state['state']);
        $this->assertStringContainsString('Term 2', $state['reason']);

        $this->actingAs($this->principal())
            ->postJson("/school-head/learners/{$senior->id}/clearance/sign")
            ->assertOk();

        $this->assertSame(AcademicTerm::TERM_2, $senior->fresh(['clearances'])->clearanceFor('school_head')->checklist['cycle']);
    }

    public function test_a_school_year_sign_off_never_expires_mid_year(): void
    {
        config(['mmsc.academic_terms.current_term' => AcademicTerm::TERM_1]);

        $junior = $this->learner(['grade_level' => 'Grade 8']);
        $this->clearAllPreceding($junior);
        $this->actingAs($this->principal())->postJson("/school-head/learners/{$junior->id}/clearance/sign")->assertOk();

        config(['mmsc.academic_terms.current_term' => AcademicTerm::TERM_2]);

        // Grade 8 has no terms, so the term moving does nothing to it.
        $this->assertSame(SchoolHeadClearance::STATE_CLEARED, $this->state($junior)['state']);
    }

    /* ------------------------------------------------------------------
     | Withdrawals
     |------------------------------------------------------------------ */

    public function test_the_school_head_is_the_last_office_on_a_withdrawal(): void
    {
        $offices = StudentWithdrawal::clearanceOffices();

        $this->assertContains('school_head', $offices);
        $this->assertSame('school_head', end($offices));
    }

    public function test_a_withdrawal_appears_in_the_queue_with_its_outstanding_offices(): void
    {
        $student = $this->learner();

        StudentWithdrawal::create([
            'student_id' => $student->id,
            'effective_date' => now()->toDateString(),
            'reason' => 'Transfer to another school',
            'destination_school' => 'ABC Academy, Dasmariñas City',
            'status' => StudentWithdrawal::PENDING,
        ]);

        $this->clearOffices($student, ['accounting', 'canteen', 'guidance', 'library']);

        $row = $this->payload()['withdrawals'][0];

        $this->assertSame('Transfer to another school', $row['reason']);
        $this->assertFalse($row['ready']);
        $this->assertSame('Class Adviser, Registrar', $row['held_up_at']);
        $this->assertFalse($row['signed']);
    }

    public function test_the_school_head_signature_completes_the_withdrawal_chain_but_does_not_close_the_case(): void
    {
        $student = $this->learner();

        $withdrawal = StudentWithdrawal::create([
            'student_id' => $student->id,
            'effective_date' => now()->toDateString(),
            'reason' => 'Family relocation',
            'status' => StudentWithdrawal::PENDING,
        ]);

        $this->clearAllPreceding($student);
        $this->actingAs($this->principal())->postJson("/school-head/learners/{$student->id}/clearance/sign")->assertOk();

        $this->assertSame([], $withdrawal->fresh(['student.clearances'])->outstandingOffices());

        // Signing clears the School Head office. The Registrar still closes the
        // case it opened.
        $this->assertSame(StudentWithdrawal::PENDING, $withdrawal->fresh()->status);
    }

    /* ------------------------------------------------------------------
     | Dashboard and monitoring agree
     |------------------------------------------------------------------ */

    public function test_the_dashboard_counters_and_the_clearance_rows_cannot_disagree(): void
    {
        $ready = $this->learner();
        $this->clearAllPreceding($ready);

        $held = $this->learner();
        $this->clearOffices($held, ['accounting']);

        $payload = $this->payload();

        $readyRows = collect($payload['learners'])->filter(
            fn (array $l) => in_array($l['clearance']['state'], ['ready', 'pending_review'], true)
        );
        $heldRows = collect($payload['learners'])->where('clearance.state', 'offices_pending');

        $this->assertSame($payload['stats']['ready'], $readyRows->count());
        $this->assertSame($payload['stats']['held'], $heldRows->count());
    }

    public function test_department_progress_counts_out_of_the_real_roster(): void
    {
        $a = $this->learner();
        $b = $this->learner();

        $this->clearOffices($a, ['library']);

        $library = collect($this->payload()['department_progress'])->firstWhere('key', 'library');

        $this->assertSame('1 / 2 cleared', $library['summary']);
        $this->assertSame(50, $library['percent']);
        $this->assertSame(1, $library['pending']);
        $this->assertNotNull($b->id);
    }

    public function test_a_departed_learner_is_not_counted_as_enrolled(): void
    {
        $this->learner();
        $this->learner(['student_status' => Student::TRANSFERRED_OUT]);

        $this->assertSame(1, $this->payload()['stats']['enrolled']);
    }

    public function test_a_senior_high_row_names_its_strand_section(): void
    {
        $section = Section::create([
            'name' => 'A',
            'grade_level' => 'Grade 11',
            'strand' => 'STEM',
            'academic_year' => '2026-2027',
            'capacity' => 40,
            'is_finalized' => true,
        ]);

        $senior = $this->learner([
            'grade_level' => 'Grade 11',
            'strand' => 'STEM',
            'section_id' => $section->id,
        ]);

        $row = collect($this->payload()['learners'])->firstWhere('id', $senior->id);

        $this->assertSame('Grade 11 — A STEM', $row['level_label']);
    }

    /* ------------------------------------------------------------------
     | Reports
     |------------------------------------------------------------------ */

    public function test_an_empty_report_says_so_rather_than_producing_a_hollow_pdf(): void
    {
        $report = SchoolHeadReporter::build($this->principal(), SchoolHeadReporter::CLEARANCE, '2026-2027');

        $this->assertTrue($report['empty']);
        $this->assertStringContainsString('no clearance standing to report', $report['empty_message']);

        $this->actingAs($this->principal())
            ->getJson('/school-head/reports/clearance/pdf')
            ->assertStatus(422)
            ->assertJson(['empty' => true]);
    }

    public function test_each_empty_report_names_what_is_missing_and_who_produces_it(): void
    {
        foreach (SchoolHeadReporter::keys() as $key) {
            $report = SchoolHeadReporter::build($this->principal(), $key, '2026-2027');

            $this->assertTrue($report['empty'], "The {$key} report should be empty on a fresh school.");
            $this->assertGreaterThan(60, strlen($report['empty_message']));
        }
    }

    public function test_the_clearance_report_names_the_office_holding_each_learner(): void
    {
        $student = $this->learner();
        $this->clearOffices($student, ['accounting', 'registrar', 'canteen', 'guidance']);

        $report = SchoolHeadReporter::build($this->principal(), SchoolHeadReporter::CLEARANCE, '2026-2027');

        $this->assertFalse($report['empty']);
        $this->assertCount(1, $report['rows']);
        $this->assertContains('4 / 6 Cleared', $report['rows'][0]);
        $this->assertContains('Librarian, Class Adviser', $report['rows'][0]);

        $holding = collect($report['breakdown']['rows'])->firstWhere(0, 'Librarian');
        $this->assertSame('1', $holding[1]);
    }

    public function test_the_exception_report_records_every_decision_made_under_school_head_authority(): void
    {
        $student = $this->learner();
        $escalation = $this->raise($student);

        $this->actingAs($this->principal())
            ->postJson("/school-head/escalations/{$escalation->id}/approve", [
                'reason' => 'Waived on documented hardship, verified against the attachment.',
            ])->assertOk();

        $report = SchoolHeadReporter::build($this->principal(), SchoolHeadReporter::EXCEPTION, '2026-2027');

        $this->assertFalse($report['empty']);
        $this->assertContains($escalation->reference, $report['rows'][0]);
        $this->assertContains('Dr. Ramon Aquino', $report['rows'][0]);
        $this->assertContains('₱30', $report['rows'][0]);

        $value = collect($report['summary'])->firstWhere('label', 'Value approved');
        $this->assertSame('₱30', $value['value']);
    }

    public function test_the_academic_report_carries_completion_status_and_no_grades(): void
    {
        $senior = $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);

        StudentReportCard::create([
            'student_id' => $senior->id,
            'academic_year' => '2026-2027',
            'term' => AcademicTerm::TERM_1,
            'general_average' => 97.25,
            'eosy_result' => Student::EOSY_PROMOTED,
            'status' => StudentReportCard::FINALIZED,
        ]);

        $report = SchoolHeadReporter::build($this->principal(), SchoolHeadReporter::ACADEMIC, '2026-2027');
        $row = $report['rows'][0];

        $this->assertContains('Term', $row);
        $this->assertContains('T1: Finalized · T2: Not submitted · T3: Not submitted', $row);

        // Completion, never a mark: the general average appears nowhere.
        $this->assertStringNotContainsString('97.25', implode(' ', $row));
        $this->assertStringNotContainsStringIgnoringCase('quarter', implode(' ', $report['columns']));
    }

    public function test_a_report_renders_as_a_printable_page_without_chromium(): void
    {
        $student = $this->learner();
        $this->clearOffices($student, ['accounting']);

        $this->actingAs($this->principal())
            ->get('/school-head/reports/clearance/print')
            ->assertOk()
            ->assertSee('Clearance Summary')
            ->assertSee('Print / Save as PDF')
            ->assertSee($student->fullName());
    }

    public function test_an_unknown_report_is_a_404(): void
    {
        $this->actingAs($this->principal())->get('/school-head/reports/enrolment-trends/print')->assertNotFound();
    }

    public function test_a_report_is_filtered_to_the_requested_grade_level(): void
    {
        $this->learner(['grade_level' => 'Grade 3']);
        $senior = $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);

        $report = SchoolHeadReporter::build(
            $this->principal(),
            SchoolHeadReporter::CLEARANCE,
            '2026-2027',
            ['grade_level' => 'Grade 11'],
        );

        $this->assertCount(1, $report['rows']);
        $this->assertContains($senior->student_no, $report['rows'][0]);
        $this->assertStringContainsString('Grade 11', $report['filters']);
    }
}
