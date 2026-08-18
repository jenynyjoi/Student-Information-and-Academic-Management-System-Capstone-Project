<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\StudentWithdrawal;
use App\Models\User;
use App\Support\StudentRecordsPresenter;
use App\Support\WithdrawalCharge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Correcting a learner's record, and a learner leaving.
 *
 * The rule under test for withdrawal: filing one sets the learner's Student
 * Status immediately — Withdrawn or Transferred Out — because "Withdrawal
 * Pending Clearance" is not one of MMSC's defined statuses. What is still
 * outstanding after filing is the seven-office clearance round, and
 * specifically whether SF10 / transfer credentials may be *released* — shown
 * as a hold on the record, never as a second status next to the real one.
 */
class StudentWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mmsc.withdrawal.classes_open_at' => '2026-08-03',
            'mmsc.sectioning.min_students' => 1,
        ]);
    }

    private function registrar(): User
    {
        return User::firstOrCreate(
            ['email' => 'registrar@mmsc.edu.ph'],
            ['name' => 'Ma. Rosario Cruz', 'password' => 'password', 'role' => 'registrar', 'status' => 'Active'],
        );
    }

    private function student(array $attributes = []): Student
    {
        static $n = 0;
        $n++;

        return Student::create(array_merge([
            'student_no' => '2026-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'first_name' => 'Precious Anne',
            'middle_name' => 'Reyes',
            'last_name' => 'Lim',
            'gender' => 'Female',
            'lrn' => '107338291044',
            'date_of_birth' => '2009-11-28',
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 11',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
            'guardian_name' => 'Roberto R. Lim',
            'guardian_relation' => 'Father',
            'guardian_mobile' => '09172205561',
        ], $attributes));
    }

    private function clearAllOffices(Student $student): void
    {
        foreach (StudentWithdrawal::clearanceOffices() as $department) {
            StudentClearance::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_year' => $student->academic_year,
                    'department' => $department,
                ],
                ['status' => StudentClearance::CLEARED],
            );
        }
    }

    /* ---------------- Edit learner information ---------------- */

    public function test_a_correction_requires_a_reason_and_records_each_field(): void
    {
        $student = $this->student();
        $registrar = $this->registrar();

        $payload = [
            'first_name' => 'Precious Ann',
            'middle_name' => 'Reyes',
            'last_name' => 'Lim',
            'lrn' => '107338291044',
            'gender' => 'Female',
            'date_of_birth' => '2009-11-28',
        ];

        $this->actingAs($registrar)
            ->patchJson("/registrar/records/students/{$student->id}/info", $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->assertSame('Precious Anne', $student->fresh()->first_name, 'nothing changed without a reason');

        $this->actingAs($registrar)
            ->patchJson("/registrar/records/students/{$student->id}/info", $payload + [
                'reason' => 'PSA name correction — PSA shows "Precious Ann"',
            ])
            ->assertOk();

        $this->assertSame('Precious Ann', $student->fresh()->first_name);

        $entry = AuditLog::where('kind', 'student-record')->latest('id')->first();

        $this->assertStringContainsString('First name: Precious Anne → Precious Ann', $entry->action);
        $this->assertStringContainsString('PSA name correction', $entry->action);
        $this->assertSame('warning', $entry->severity);
    }

    public function test_a_correction_that_changes_nothing_is_refused(): void
    {
        $student = $this->student();

        $this->actingAs($this->registrar())
            ->patchJson("/registrar/records/students/{$student->id}/info", [
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'reason' => 'Contact update',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('record');
    }

    public function test_an_lrn_must_be_twelve_digits(): void
    {
        $student = $this->student();

        $this->actingAs($this->registrar())
            ->patchJson("/registrar/records/students/{$student->id}/info", [
                'first_name' => 'Precious Anne',
                'last_name' => 'Lim',
                'lrn' => '12345',
                'reason' => 'LRN correction',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('lrn');
    }

    public function test_a_middle_name_can_be_cleared(): void
    {
        $student = $this->student();

        $this->actingAs($this->registrar())
            ->patchJson("/registrar/records/students/{$student->id}/info", [
                'first_name' => 'Precious Anne',
                'middle_name' => '',
                'last_name' => 'Lim',
                'reason' => 'PSA name correction — no middle name on the PSA',
            ])
            ->assertOk();

        // Blank has to clear the field, not be skipped as "nothing typed" —
        // a learner may genuinely have no middle name.
        $this->assertNull($student->fresh()->middle_name);
    }

    public function test_the_student_number_is_not_editable(): void
    {
        $student = $this->student();
        $original = $student->student_no;

        $this->actingAs($this->registrar())
            ->patchJson("/registrar/records/students/{$student->id}/info", [
                'first_name' => 'Precious Anne',
                'last_name' => 'Lim',
                'student_no' => '2026-99999',
                'reason' => 'Trying to change the key',
            ])
            ->assertStatus(422); // nothing else changed, so nothing to save

        $this->assertSame($original, $student->fresh()->student_no);
    }

    /* ---------------- The withdrawal charge ---------------- */

    public function test_the_charge_follows_the_manual_of_regulations_bands(): void
    {
        $student = $this->student(['grade_level' => 'Grade 11']);
        $fees = (int) config('mmsc.fees.tuition.Grade 11'); // 17,500

        // Before classes open, nothing is due.
        $this->assertSame(0, WithdrawalCharge::for($student, '2026-07-30')['amount']);

        // First week — 10%.
        $week1 = WithdrawalCharge::for($student, '2026-08-05');
        $this->assertSame('Within 1st week of classes', $week1['band']);
        $this->assertSame((int) round($fees * 0.10), $week1['amount']);

        // Second week — 20%.
        $week2 = WithdrawalCharge::for($student, '2026-08-12');
        $this->assertSame('Within 2nd week of classes', $week2['band']);
        $this->assertSame((int) round($fees * 0.20), $week2['amount']);

        // After the second week the school may charge in full.
        $later = WithdrawalCharge::for($student, '2026-09-15');
        $this->assertSame('After the 2nd week of classes', $later['band']);
        $this->assertSame($fees, $later['amount']);
    }

    public function test_the_charge_measures_from_the_first_day_of_classes(): void
    {
        $student = $this->student();

        // Day 0 is the first day of classes, so it still falls in week one.
        $this->assertSame('Within 1st week of classes', WithdrawalCharge::for($student, '2026-08-03')['band']);
        // Day 6 is the last day of week one; day 7 starts week two.
        $this->assertSame('Within 1st week of classes', WithdrawalCharge::for($student, '2026-08-09')['band']);
        $this->assertSame('Within 2nd week of classes', WithdrawalCharge::for($student, '2026-08-10')['band']);
    }

    public function test_no_start_of_classes_means_nothing_is_quoted(): void
    {
        config(['mmsc.withdrawal.classes_open_at' => null]);

        $charge = WithdrawalCharge::for($this->student(), '2026-09-15');

        // Better than quoting a family a figure derived from a date the school
        // never set.
        $this->assertSame(0, $charge['amount']);
        $this->assertSame('Start of classes not set', $charge['band']);
    }

    /* ---------------- Filing a withdrawal ---------------- */

    public function test_filing_a_withdrawal_sets_the_status_immediately(): void
    {
        Storage::fake('local');

        $student = $this->student();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->post("/registrar/records/students/{$student->id}/withdrawal", [
                'effective_date' => '2026-08-12',
                'reason' => 'Transfer to another school',
                'destination_school' => 'ABC Academy, Dasmariñas City',
                'letter' => UploadedFile::fake()->create('letter.pdf', 40, 'application/pdf'),
            ])
            ->assertOk();

        $student->refresh()->load('withdrawals');

        // The actual status changes at filing — not once clearance finishes.
        $this->assertSame(Student::TRANSFERRED_OUT, $student->student_status, 'a transfer is not a plain withdrawal');
        $this->assertSame(Student::OFFICIALLY_ENROLLED, $student->enrollment_status, 'a different question, left alone');

        $withdrawal = $student->pendingWithdrawal();

        $this->assertNotNull($withdrawal);
        $this->assertSame(StudentWithdrawal::PENDING, $withdrawal->status, 'the case itself is still open — clearance is owed');
        $this->assertSame(Student::TRANSFERRED_OUT, $withdrawal->outcome_status);
        $this->assertSame(Student::ACTIVE, $withdrawal->previous_student_status, 'snapshotted so cancelling can restore it');
        $this->assertSame('ABC Academy, Dasmariñas City', $withdrawal->destination_school);
        $this->assertSame('letter.pdf', $withdrawal->letter_original_name);
        Storage::disk('local')->assertExists($withdrawal->letter_path);

        // The figure quoted is snapshotted as computed for the effective date.
        $this->assertSame(3500, $withdrawal->charge_amount, '20% of the Grade 11 fees');
        $this->assertSame('Within 2nd week of classes', $withdrawal->charge_band);
    }

    public function test_filing_preserves_whatever_status_the_learner_held_before(): void
    {
        $student = $this->student(['student_status' => Student::SUSPENDED]);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/records/students/{$student->id}/withdrawal", [
                'effective_date' => '2026-08-12', 'reason' => 'Family relocation',
            ])
            ->assertOk();

        $this->assertSame(
            Student::SUSPENDED,
            $student->withdrawals()->sole()->previous_student_status,
            'cancelling must be able to restore Suspended, not assume Active'
        );
    }

    public function test_filing_opens_clearance_for_every_withdrawal_office(): void
    {
        $student = $this->student();

        $this->actingAs($this->registrar())
            ->postJson("/registrar/records/students/{$student->id}/withdrawal", [
                'effective_date' => '2026-08-12',
                'reason' => 'Family relocation',
            ])
            ->assertOk();

        $opened = StudentClearance::where('student_id', $student->id)->pluck('status', 'department');

        // Every office gets a row, and none of them starts cleared — filing a
        // withdrawal must never hand out a sign-off nobody gave.
        foreach (StudentWithdrawal::clearanceOffices() as $office) {
            $this->assertArrayHasKey($office, $opened->all(), "{$office} was not routed");
            $this->assertNotSame(StudentClearance::CLEARED, $opened[$office], "{$office} was pre-cleared");
        }

        // Most offices have nothing identified against the learner yet, so
        // Pending — "we have not looked" — is the honest answer.
        foreach (['accounting', 'library', 'adviser', 'registrar'] as $office) {
            $this->assertSame(StudentClearance::PENDING, $opened[$office]);
        }

        // Guidance is the exception, and deliberately so: filing raises its
        // exit-interview task in the same breath, which is a real outstanding
        // obligation rather than an unanswered question. Recording that as
        // Pending would tell a family nothing is owed when something is.
        // See App\Support\GuidanceClearance.
        $this->assertSame(StudentClearance::UNCLEARED, $opened['guidance']);
        $this->assertSame(
            'Exit interview pending',
            StudentClearance::where('student_id', $student->id)->where('department', 'guidance')->value('reason')
        );
    }

    public function test_filing_never_wipes_a_sign_off_an_office_already_gave(): void
    {
        $student = $this->student();

        StudentClearance::create([
            'student_id' => $student->id,
            'academic_year' => $student->academic_year,
            'department' => 'library',
            'status' => StudentClearance::CLEARED,
        ]);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/records/students/{$student->id}/withdrawal", [
                'effective_date' => '2026-08-12',
                'reason' => 'Family relocation',
            ])
            ->assertOk();

        $this->assertSame(
            StudentClearance::CLEARED,
            StudentClearance::where('student_id', $student->id)->where('department', 'library')->value('status'),
        );
    }

    public function test_two_withdrawals_cannot_be_in_progress_at_once(): void
    {
        $student = $this->student();
        $registrar = $this->registrar();

        $payload = ['effective_date' => '2026-08-12', 'reason' => 'Medical reason'];

        $this->actingAs($registrar)->postJson("/registrar/records/students/{$student->id}/withdrawal", $payload)->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/records/students/{$student->id}/withdrawal", $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('withdrawal');
    }

    /* ---------------- Completing (closing out) the clearance case ---------------- */

    public function test_completion_is_blocked_until_every_office_has_signed(): void
    {
        $student = $this->student();
        $registrar = $this->registrar();

        $this->actingAs($registrar)->postJson("/registrar/records/students/{$student->id}/withdrawal", [
            'effective_date' => '2026-08-12', 'reason' => 'Financial difficulty',
        ])->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/records/students/{$student->id}/withdrawal/complete")
            ->assertStatus(422)
            ->assertJsonValidationErrors('withdrawal');

        // The status already changed at filing and is untouched by the block.
        $this->assertSame(Student::WITHDRAWN, $student->fresh()->student_status);
    }

    public function test_completion_closes_the_case_and_frees_a_draft_section(): void
    {
        $section = Section::create([
            'academic_year' => '2026-2027', 'grade_level' => 'Grade 11', 'strand' => null,
            'name' => 'Aquinas', 'capacity' => 40, 'min_students' => 1,
        ]);

        $student = $this->student(['section_id' => $section->id]);
        $registrar = $this->registrar();

        $this->actingAs($registrar)->postJson("/registrar/records/students/{$student->id}/withdrawal", [
            'effective_date' => '2026-08-12', 'reason' => 'Transfer to another school',
        ])->assertOk();

        // Already Transferred Out from filing — completion does not repeat this.
        $this->assertSame(Student::TRANSFERRED_OUT, $student->fresh()->student_status);

        $this->clearAllOffices($student);

        $this->actingAs($registrar)
            ->postJson("/registrar/records/students/{$student->id}/withdrawal/complete")
            ->assertOk();

        $student->refresh();

        $this->assertSame(Student::TRANSFERRED_OUT, $student->student_status, 'unchanged by completion');
        $this->assertNull($student->section_id, 'the learner leaves a draft roster once clearance closes');
        $this->assertSame(StudentWithdrawal::COMPLETED, $student->withdrawals()->sole()->status);

        // The record itself survives.
        $this->assertNotNull(Student::find($student->id));
    }

    public function test_completion_leaves_a_finalized_roster_alone(): void
    {
        $section = Section::create([
            'academic_year' => '2026-2027', 'grade_level' => 'Grade 11', 'strand' => null,
            'name' => 'Aquinas', 'capacity' => 40, 'min_students' => 1,
            'is_finalized' => true, 'finalized_at' => now(),
        ]);

        $student = $this->student(['section_id' => $section->id]);
        $registrar = $this->registrar();

        $this->actingAs($registrar)->postJson("/registrar/records/students/{$student->id}/withdrawal", [
            'effective_date' => '2026-08-12', 'reason' => 'Family relocation',
        ])->assertOk();

        $this->clearAllOffices($student);

        $this->actingAs($registrar)
            ->postJson("/registrar/records/students/{$student->id}/withdrawal/complete")
            ->assertOk();

        $student->refresh();

        $this->assertSame(Student::WITHDRAWN, $student->student_status);
        // A finalized roster is an official document — a name is not removed
        // from one silently.
        $this->assertSame($section->id, $student->section_id);
    }

    public function test_a_withdrawal_can_be_cancelled_restoring_the_previous_status(): void
    {
        $student = $this->student(['student_status' => Student::SUSPENDED]);
        $registrar = $this->registrar();

        $this->actingAs($registrar)->postJson("/registrar/records/students/{$student->id}/withdrawal", [
            'effective_date' => '2026-08-12', 'reason' => 'Financial difficulty',
        ])->assertOk();

        $this->assertSame(Student::WITHDRAWN, $student->fresh()->student_status, 'set immediately on filing');

        $this->actingAs($registrar)
            ->postJson("/registrar/records/students/{$student->id}/withdrawal/cancel")
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->actingAs($registrar)
            ->postJson("/registrar/records/students/{$student->id}/withdrawal/cancel", [
                'reason' => 'Family decided to stay after speaking with Guidance',
            ])
            ->assertOk();

        $student->refresh()->load('withdrawals');

        $this->assertNull($student->pendingWithdrawal());
        // Restored to what they actually were, not reset to Active.
        $this->assertSame(Student::SUSPENDED, $student->student_status);
        $this->assertSame(StudentWithdrawal::CANCELLED, $student->withdrawals()->sole()->status);
    }

    public function test_a_learner_who_already_left_cannot_file_again(): void
    {
        $student = $this->student(['student_status' => Student::WITHDRAWN]);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/records/students/{$student->id}/withdrawal", [
                'effective_date' => '2026-08-12', 'reason' => 'Family relocation',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('withdrawal');
    }

    /* ---------------- What the screen is told ---------------- */

    public function test_the_record_carries_the_quote_and_the_pending_withdrawal(): void
    {
        $student = $this->student();
        $registrar = $this->registrar();

        $before = StudentRecordsPresenter::record($student)['withdrawal'];

        $this->assertTrue($before['can_file']);
        $this->assertNull($before['pending']);
        $this->assertNotEmpty($before['reasons']);
        $this->assertStringContainsString('Manual of Regulations', $before['quote']['basis']);

        $this->actingAs($registrar)->postJson("/registrar/records/students/{$student->id}/withdrawal", [
            'effective_date' => '2026-08-12', 'reason' => 'Medical reason',
        ])->assertOk();

        $after = StudentRecordsPresenter::record($student->fresh())['withdrawal'];

        $this->assertFalse($after['can_file']);
        $this->assertSame('Clearance Pending', $after['pending']['status_label']);
        $this->assertSame('Withdrawn', $after['pending']['outcome_label'], 'already the learner\'s current status');
        $this->assertCount(count(StudentWithdrawal::clearanceOffices()), $after['pending']['outstanding']);
        $this->assertSame(0, $after['offices_cleared']);
    }

    public function test_the_master_list_shows_the_real_status_and_flags_clearance_separately(): void
    {
        $student = $this->student();

        $this->actingAs($this->registrar())->postJson("/registrar/records/students/{$student->id}/withdrawal", [
            'effective_date' => '2026-08-12', 'reason' => 'Family relocation',
        ])->assertOk();

        $row = collect(StudentRecordsPresenter::payload('2026-2027')['rows'])
            ->firstWhere('id', $student->id);

        // The status itself is real and immediate — the badge is what is left
        // to close out, not a stand-in for the status.
        $this->assertSame('Withdrawn', $row['student_status']);
        $this->assertTrue($row['withdrawal_pending']);
    }

    public function test_only_a_registrar_can_file_or_complete_a_withdrawal(): void
    {
        $student = $this->student();

        $this->postJson("/registrar/records/students/{$student->id}/withdrawal")->assertStatus(401);

        $outsider = User::create([
            'name' => 'S', 'email' => 's@mmsc.edu.ph', 'password' => 'password',
            'role' => 'student', 'status' => 'Active',
        ]);

        $this->actingAs($outsider)
            ->postJson("/registrar/records/students/{$student->id}/withdrawal/complete")
            ->assertStatus(403);
    }

    /* ---------------- SF10 release, kept apart from the SF10 record itself ---------------- */

    public function test_sf10_release_is_open_with_no_clearance_issue(): void
    {
        $student = $this->student(['sf10_status' => Student::SF10_ON_FILE]);

        $this->assertFalse($student->sf10ReleaseOnHold());
        $this->assertTrue($student->sf10ReleaseHoldDepartments()->isEmpty());
        // The record itself is unaffected either way.
        $this->assertTrue($student->sf10Available());
    }

    public function test_sf10_release_is_held_by_an_outstanding_financial_or_property_obligation(): void
    {
        $student = $this->student(['sf10_status' => Student::SF10_ON_FILE]);

        StudentClearance::create([
            'student_id' => $student->id, 'academic_year' => $student->academic_year,
            'department' => 'accounting', 'status' => StudentClearance::UNCLEARED,
            'reason' => 'PHP 2,400 balance — 2nd quarter tuition',
        ]);

        $student->load('clearances');

        $this->assertTrue($student->sf10ReleaseOnHold());
        $this->assertSame(['Accounting'], $student->sf10ReleaseHoldDepartments()->pluck('department')->map(
            fn ($d) => StudentClearance::departments()[$d]
        )->all());

        // The internal record is untouched by the hold — this is the whole
        // point of separating the two.
        $this->assertTrue($student->sf10Available());
        $this->assertSame('SF10 Available', $student->sf10Label());
    }

    public function test_sf10_release_only_looks_at_the_configured_departments(): void
    {
        $student = $this->student();

        // Guidance is not a release-hold department by default — an
        // unresolved conduct matter does not block a transfer credential.
        StudentClearance::create([
            'student_id' => $student->id, 'academic_year' => $student->academic_year,
            'department' => 'guidance', 'status' => StudentClearance::UNCLEARED,
        ]);

        $student->load('clearances');

        $this->assertFalse($student->sf10ReleaseOnHold());
    }

    public function test_release_lifts_the_moment_the_department_clears(): void
    {
        $student = $this->student();

        $clearance = StudentClearance::create([
            'student_id' => $student->id, 'academic_year' => $student->academic_year,
            'department' => 'library', 'status' => StudentClearance::UNCLEARED,
        ]);

        $student->load('clearances');
        $this->assertTrue($student->sf10ReleaseOnHold());

        // Nothing on the withdrawal or the student needs updating — the hold
        // is computed live off the clearance row, not stored anywhere.
        $clearance->update(['status' => StudentClearance::CLEARED]);
        $student->load('clearances');

        $this->assertFalse($student->sf10ReleaseOnHold());
    }

    public function test_financial_clearance_reads_specifically_off_accounting(): void
    {
        $student = $this->student();

        $this->assertSame(StudentClearance::PENDING, $student->financialClearanceStatus(), 'silence is not consent');

        StudentClearance::create([
            'student_id' => $student->id, 'academic_year' => $student->academic_year,
            'department' => 'accounting', 'status' => StudentClearance::UNCLEARED,
        ]);
        $student->load('clearances');

        $this->assertSame(StudentClearance::UNCLEARED, $student->financialClearanceStatus());
    }

    public function test_clearance_complete_requires_every_office_not_just_the_absence_of_a_problem(): void
    {
        $student = $this->student();

        $this->assertFalse($student->clearanceComplete(), 'no office has said anything yet');

        // Clear six of the seven end-of-year offices.
        foreach (array_slice(array_keys(StudentClearance::departments()), 0, 6) as $dept) {
            StudentClearance::create([
                'student_id' => $student->id, 'academic_year' => $student->academic_year,
                'department' => $dept, 'status' => StudentClearance::CLEARED,
            ]);
        }
        $student->load('clearances');
        $this->assertFalse($student->clearanceComplete(), 'the seventh has still said nothing');

        StudentClearance::create([
            'student_id' => $student->id, 'academic_year' => $student->academic_year,
            'department' => array_key_last(StudentClearance::departments()), 'status' => StudentClearance::CLEARED,
        ]);
        $student->load('clearances');
        $this->assertTrue($student->clearanceComplete());
    }

    public function test_the_record_carries_all_three_hold_indicators(): void
    {
        $student = $this->student();

        StudentClearance::create([
            'student_id' => $student->id, 'academic_year' => $student->academic_year,
            'department' => 'accounting', 'status' => StudentClearance::UNCLEARED,
            'reason' => 'PHP 2,400 balance',
        ]);

        $hold = StudentRecordsPresenter::record($student->fresh())['header']['hold'];

        $this->assertSame('Pending', $hold['clearance']['label']);
        $this->assertFalse($hold['clearance']['complete']);
        $this->assertSame('Outstanding', $hold['financial_clearance']['label']);
        $this->assertTrue($hold['sf10_release']['on_hold']);
        $this->assertSame(['Accounting'], $hold['sf10_release']['reasons']);
    }
}
