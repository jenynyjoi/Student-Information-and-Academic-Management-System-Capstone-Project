<?php

namespace Tests\Feature;

use App\Mail\AdmissionNotice;
use App\Models\DocumentRequest;
use App\Models\DocumentRequestClearance;
use App\Models\SchoolRecordRequest;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;
use App\Support\DocumentClearance;
use App\Support\DocumentOfficeInbox;
use App\Support\DocumentTimeline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The document request module: what a family may ask for, which offices gate
 * each document, and the two school-to-school directions.
 *
 * The rule most of these tests exist to protect is that **a document is
 * checked against its own offices, never all seven** — the shortcut that would
 * let an unreturned library book block a Certificate of Enrollment.
 */
class DocumentRequestTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(): User
    {
        return User::create([
            'name' => 'Ma. Rosario Cruz', 'email' => 'registrar@mmsc.edu.ph',
            'password' => 'password', 'role' => 'registrar', 'status' => 'active',
        ]);
    }

    private function learner(array $overrides = []): Student
    {
        $user = User::create([
            'name' => 'Juan Dela Cruz', 'email' => 'juan@mmsc.edu.ph',
            'password' => 'password', 'role' => 'student', 'status' => 'active',
        ]);

        $parent = User::create([
            'name' => 'Marites Cruz', 'email' => 'marites@gmail.com',
            'password' => 'password', 'role' => 'parent', 'status' => 'active',
        ]);

        return Student::create(array_merge([
            'student_no' => '2026-00001',
            'lrn' => '123456789012',
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz',
            'date_of_birth' => '2013-05-04', 'gender' => 'Male',
            'grade_level' => 'Grade 8',
            'academic_year' => config('mmsc.academic_year', '2026-2027'),
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
            'user_id' => $user->id,
            'parent_user_id' => $parent->id,
            'guardian_email' => 'marites@gmail.com',
        ], $overrides));
    }

    private function setClearance(Student $student, string $department, string $status, ?string $reason = null): void
    {
        StudentClearance::updateOrCreate(
            ['student_id' => $student->id, 'department' => $department, 'academic_year' => $student->academic_year],
            ['status' => $status, 'reason' => $reason]
        );
    }

    private function setRequestClearance(DocumentRequest $request, string $department, string $status, ?string $reason = null): void
    {
        $request->clearances()->where('department', $department)->firstOrFail()->forceFill([
            'status' => $status,
            'reason' => $reason,
        ])->save();
        $request->unsetRelation('clearances');
        $request->refreshClearance();
    }

    private function clearRequest(DocumentRequest $request): void
    {
        $request->clearances()->update([
            'status' => DocumentRequestClearance::CLEARED,
            'reason' => null,
            'acted_at' => now(),
        ]);
        $request->unsetRelation('clearances');
        $request->refreshClearance();
    }

    /* ------------------------------------------------------------------
     | Per-document clearance configuration
     ------------------------------------------------------------------ */

    public function test_a_certificate_of_enrollment_is_not_clearance_gated(): void
    {
        $student = $this->learner();

        $this->assertFalse(DocumentClearance::isGated('enrollment_cert'));
        $this->assertSame([], DocumentClearance::requiredOffices('enrollment_cert'));
        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'enrollment_cert', 'purpose' => 'Scholarship application',
        ])->assertOk();

        $request = DocumentRequest::firstOrFail();
        $this->assertSame(DocumentRequest::PROCESSING, $request->status);
        $this->assertSame(0, $request->clearances()->count());
        $this->assertNotNull($request->clearance_complete_at);
    }

    public function test_good_moral_is_not_gated_by_the_money_offices(): void
    {
        $required = DocumentClearance::requiredOffices('good_moral');

        $this->assertEqualsCanonicalizing(['guidance', 'adviser', 'registrar', 'school_head'], $required);
        $this->assertNotContains('accounting', $required);
        $this->assertNotContains('canteen', $required);
        $this->assertNotContains('library', $required);
    }

    public function test_good_standing_is_the_one_document_that_sweeps_every_office(): void
    {
        $required = DocumentClearance::requiredOffices('good_standing');

        foreach (array_keys(StudentClearance::departments()) as $office) {
            $this->assertContains($office, $required, "Good Standing should require {$office}");
        }
    }

    public function test_an_office_that_is_not_required_is_not_reported_as_cleared(): void
    {
        $student = $this->learner();
        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'good_moral', 'purpose' => 'Scholarship application',
        ])->assertOk();
        $offices = DocumentClearance::offices(DocumentRequest::firstOrFail());

        $accounting = collect($offices)->firstWhere('key', 'accounting');
        $this->assertSame(DocumentClearance::NOT_REQUIRED, $accounting['state']);
        $this->assertSame('Not required', $accounting['state_label']);
        $this->assertFalse($accounting['required']);

        $guidance = collect($offices)->firstWhere('key', 'guidance');
        $this->assertSame(DocumentClearance::PENDING, $guidance['state']);
        $this->assertTrue($guidance['required']);
    }

    public function test_an_unanswered_office_is_waiting_not_blocked(): void
    {
        $student = $this->learner();

        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'good_moral', 'purpose' => 'Scholarship application',
        ])->assertOk();
        $evaluation = DocumentClearance::evaluate(DocumentRequest::firstOrFail());

        $this->assertSame(DocumentClearance::WAITING, $evaluation['outcome']);
        $this->assertSame([], $evaluation['holds']);
        $this->assertCount(4, $evaluation['waiting']);
    }

    public function test_a_hold_on_a_required_office_blocks_but_an_unrelated_one_does_not(): void
    {
        $student = $this->learner();
        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'good_moral', 'purpose' => 'Scholarship application',
        ])->assertOk();
        $request = DocumentRequest::firstOrFail();
        $this->setRequestClearance($request, 'guidance', DocumentRequestClearance::UNCLEARED, 'Administrative follow-up');
        $evaluation = DocumentClearance::evaluate($request->fresh('clearances'));

        $this->assertSame(DocumentClearance::BLOCKED, $evaluation['outcome']);
        $this->assertCount(1, $evaluation['holds']);
        $this->assertSame('Guidance', $evaluation['holds'][0]['label']);
    }

    /* ------------------------------------------------------------------
     | Filing from the family portals
     ------------------------------------------------------------------ */

    public function test_a_student_files_a_request_and_it_is_logged_before_it_is_gated(): void
    {
        $student = $this->learner();

        $response = $this->actingAs($student->user)
            ->postJson('/my/document-requests', [
                'document_key' => 'good_moral',
                'purpose' => 'Transferring to another school',
                'copies' => 2,
            ])
            ->assertOk();

        $request = DocumentRequest::first();

        // Logged, not refused — office review follows filing, never a learner's
        // year/term clearance row.
        $this->assertNotNull($request);
        $this->assertSame(DocumentRequest::SUBMITTED, $request->status);
        $this->assertEqualsCanonicalizing(
            DocumentClearance::requiredOffices('good_moral'),
            $request->clearances()->pluck('department')->all()
        );
        $this->assertSame(2, $request->copies);
        $this->assertStringStartsWith('REQ-', $request->reference);
        $response->assertJsonPath('reference', $request->reference);

        // And the family can see the live stage.
        $this->assertGreaterThanOrEqual(2, $request->events()->count());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->user->id,
            'type' => \App\Notifications\DocumentRequestNotification::class,
        ]);
    }

    public function test_office_hold_reason_minimum_is_exposed_and_enforced(): void
    {
        $student = $this->learner();
        $guidance = User::create([
            'name' => 'Guidance Officer', 'email' => 'guidance@mmsc.edu.ph',
            'password' => 'password', 'role' => 'guidance', 'status' => 'active',
        ]);
        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'good_moral', 'purpose' => 'Scholarship application',
        ])->assertOk();
        $row = DocumentRequest::firstOrFail()->clearances()->where('department', 'guidance')->firstOrFail();

        $inbox = $this->actingAs($guidance)
            ->getJson('/guidance/document-requests')
            ->assertOk()
            ->assertJsonPath('reason_min_lengths.hold', DocumentOfficeInbox::reasonMinimums()['hold']);

        $this->actingAs($guidance)
            ->postJson("/guidance/document-requests/{$row->id}/hold", ['reason' => 'x'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);

        $this->assertSame(5, $inbox->json('reason_min_lengths.hold'));
    }

    public function test_school_head_inbox_names_preceding_offices_and_sign_refuses_a_client_override(): void
    {
        $student = $this->learner();
        $schoolHead = User::create([
            'name' => 'School Head', 'email' => 'head@mmsc.edu.ph',
            'password' => 'password', 'role' => 'school_head', 'status' => 'active',
        ]);
        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'good_moral', 'purpose' => 'Scholarship application',
        ])->assertOk();
        $request = DocumentRequest::firstOrFail();
        $headRow = $request->clearances()->where('department', 'school_head')->firstOrFail();

        $payload = $this->actingAs($schoolHead)
            ->getJson('/school-head/document-requests')
            ->assertOk()
            ->json();
        $presented = collect($payload['rows'])->firstWhere('id', $headRow->id);

        $this->assertFalse($presented['preceding_cleared']);
        $this->assertEqualsCanonicalizing(['Guidance', 'Class Adviser', 'Registrar'], $presented['waiting_on']);

        $this->actingAs($schoolHead)
            ->postJson("/school-head/document-requests/{$headRow->id}/sign", ['preceding_cleared' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['clearance']);
    }

    public function test_office_due_chip_shows_the_timeline_date_across_a_weekend(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-13 08:00:00', 'Asia/Manila'));
        $student = $this->learner();
        $guidance = User::create([
            'name' => 'Guidance Officer', 'email' => 'guidance@mmsc.edu.ph',
            'password' => 'password', 'role' => 'guidance', 'status' => 'active',
        ]);
        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'good_moral', 'purpose' => 'Scholarship application',
        ])->assertOk();
        $row = DocumentRequest::firstOrFail()->clearances()->where('department', 'guidance')->firstOrFail();
        $this->assertSame('2026-11-17', $row->due_at->timezone('Asia/Manila')->toDateString());

        Carbon::setTestNow(Carbon::parse('2026-11-16 08:00:00', 'Asia/Manila'));
        $dueSoon = $this->actingAs($guidance)->getJson('/guidance/document-requests')->assertOk()->json('rows.0');
        $this->assertSame('due_soon', $dueSoon['due_state']);
        $this->assertStringContainsString('due tomorrow', $dueSoon['due_chip_text']);
        $this->assertStringContainsString('Tue 17 Nov', $dueSoon['due_chip_text']);
        $this->assertSame(
            DocumentTimeline::forOffice($row)['due_at_label'],
            $dueSoon['due_at']
        );

        Carbon::setTestNow(Carbon::parse('2026-11-19 08:00:00', 'Asia/Manila'));
        $overdue = $this->actingAs($guidance)->getJson('/guidance/document-requests')->assertOk()->json('rows.0');
        $this->assertSame('overdue', $overdue['due_state']);
        $this->assertStringContainsString('2 working days late', $overdue['due_chip_text']);
        $this->assertStringContainsString('due Tue 17 Nov', $overdue['due_chip_text']);
    }

    public function test_document_request_views_and_scripts_do_not_use_native_prompts_or_confirms(): void
    {
        $sources = [
            resource_path('js/app.js'),
            resource_path('views/components/document-office-inbox.blade.php'),
            resource_path('views/components/document-hold-modal.blade.php'),
            resource_path('views/portal/registrar.blade.php'),
        ];

        foreach ($sources as $source) {
            $this->assertDoesNotMatchRegularExpression('/window\\.(prompt|confirm)|\\b(prompt|confirm)\\s*\\(/i', file_get_contents($source), $source);
        }
    }

    public function test_a_request_with_no_clearance_gate_goes_straight_to_processing(): void
    {
        $student = $this->learner();
        $this->setClearance($student, 'accounting', StudentClearance::UNCLEARED, '₱2,400 balance');

        $this->actingAs($student->user)
            ->postJson('/my/document-requests', [
                'document_key' => 'enrollment_cert',
                'purpose' => 'Scholarship application',
            ])
            ->assertOk();

        $this->assertSame(DocumentRequest::PROCESSING, DocumentRequest::first()->status);
    }

    public function test_a_parent_files_against_their_own_child_only(): void
    {
        $student = $this->learner();

        $this->actingAs($student->parentUser)
            ->postJson('/my/document-requests', [
                'student_id' => $student->id,
                'document_key' => 'enrollment_cert',
                'purpose' => 'Personal file / requirement',
            ])
            ->assertOk();

        $stranger = Student::create([
            'student_no' => '2026-00099', 'first_name' => 'Other', 'last_name' => 'Learner',
            'lrn' => '123456789013',
            'date_of_birth' => '2012-01-01', 'gender' => 'Female', 'grade_level' => 'Grade 9',
            'academic_year' => config('mmsc.academic_year', '2026-2027'),
            'enrollment_status' => Student::OFFICIALLY_ENROLLED, 'student_status' => Student::ACTIVE,
        ]);

        $this->actingAs($student->parentUser)
            ->postJson('/my/document-requests', [
                'student_id' => $stranger->id,
                'document_key' => 'enrollment_cert',
                'purpose' => 'Personal file / requirement',
            ])
            ->assertNotFound();

        $this->assertSame(1, DocumentRequest::count());
    }

    public function test_sf10_cannot_be_filed_as_an_ordinary_counter_request(): void
    {
        $student = $this->learner();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests', [
                'document_key' => 'sf10',
                'purpose' => 'Transferring to another school',
                'copies' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['document_key']);

        $this->assertSame(0, DocumentRequest::count());
    }

    public function test_sf10_takes_the_school_to_school_form_and_collects_the_receiving_school(): void
    {
        $student = $this->learner();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests/school-to-school', [
                'receiving_school' => 'Dasmariñas East Integrated HS',
                'receiving_contact' => 'Mrs. Elena Uy',
                'receiving_email' => 'registrar@deihs.edu.ph',
                'transfer_reason' => 'Family relocating',
                'preferred_method' => 'email',
            ])
            ->assertOk();

        $request = DocumentRequest::first();

        $this->assertTrue($request->school_to_school);
        $this->assertSame('Dasmariñas East Integrated HS', $request->receiving_school);
        // No copy count is meaningful for a permanent record transfer.
        $this->assertSame('sf10', $request->document_key);
    }

    public function test_the_school_to_school_form_requires_a_receiving_school(): void
    {
        $student = $this->learner();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests/school-to-school', [
                'transfer_reason' => 'Family relocating',
                'preferred_method' => 'email',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receiving_school']);
    }

    public function test_a_family_can_cancel_before_release_but_not_after(): void
    {
        $student = $this->learner();
        $registrar = $this->registrar();
        Mail::fake();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests', ['document_key' => 'enrollment_cert', 'purpose' => 'Scholarship application'])
            ->assertOk();

        $request = DocumentRequest::first();

        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/release", ['released_to' => 'Student'])
            ->assertOk();

        $this->actingAs($student->user)
            ->postJson("/my/document-requests/{$request->id}/cancel")
            ->assertStatus(422);

        $this->assertSame(DocumentRequest::READY, $request->fresh()->status);
    }

    /* ------------------------------------------------------------------
     | The Registrar's queue
     ------------------------------------------------------------------ */

    public function test_only_a_registrar_can_reach_the_review_endpoints(): void
    {
        $student = $this->learner();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests', ['document_key' => 'enrollment_cert', 'purpose' => 'Scholarship application']);

        $request = DocumentRequest::first();

        $this->actingAs($student->user)
            ->postJson("/registrar/document-requests/{$request->id}/release", ['released_to' => 'Student'])
            ->assertForbidden();
    }

    public function test_release_is_refused_while_a_required_office_holds_the_learner(): void
    {
        Mail::fake();
        $student = $this->learner();
        $registrar = $this->registrar();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests', ['document_key' => 'good_moral', 'purpose' => 'Scholarship application']);

        $request = DocumentRequest::first();
        $this->clearRequest($request);
        $this->setRequestClearance($request, 'guidance', DocumentRequestClearance::UNCLEARED, 'Administrative follow-up');

        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/release", ['released_to' => 'Student'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['clearance']);

        Mail::assertNothingSent();
    }

    public function test_release_is_refused_while_an_office_has_simply_not_answered(): void
    {
        Mail::fake();
        $student = $this->learner();
        $registrar = $this->registrar();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests', ['document_key' => 'good_moral', 'purpose' => 'Scholarship application']);

        $request = DocumentRequest::first();
        foreach (['guidance', 'adviser', 'registrar'] as $office) {
            $this->setRequestClearance($request, $office, DocumentRequestClearance::CLEARED);
        }
        $this->assertSame(DocumentRequest::SUBMITTED, $request->status);

        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/release", ['released_to' => 'Student'])
            ->assertStatus(422);
    }

    public function test_a_fully_cleared_document_releases_and_emails_the_family(): void
    {
        Mail::fake();
        $student = $this->learner();
        $registrar = $this->registrar();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests', ['document_key' => 'good_moral', 'purpose' => 'Scholarship application']);

        $request = DocumentRequest::first();
        $this->clearRequest($request);
        $this->assertSame(DocumentRequest::PROCESSING, $request->status);

        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/release", ['released_to' => 'Parent'])
            ->assertOk();

        $request->refresh();
        $this->assertSame(DocumentRequest::READY, $request->status);
        $this->assertSame('Parent', $request->released_to);
        $this->assertSame($registrar->id, $request->released_by);

        Mail::assertSent(AdmissionNotice::class);
    }

    public function test_override_requires_a_reason_and_records_the_holds_it_bypassed(): void
    {
        Mail::fake();
        $student = $this->learner();
        $registrar = $this->registrar();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests', ['document_key' => 'good_moral', 'purpose' => 'Scholarship application']);

        $request = DocumentRequest::first();
        $this->clearRequest($request);
        $this->setRequestClearance($request, 'guidance', DocumentRequestClearance::UNCLEARED, 'Administrative follow-up');

        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/override", ['reason' => 'x'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);

        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/override", [
                'reason' => 'School Head authorised release — scholarship deadline is tomorrow.',
            ])
            ->assertOk();

        $request->refresh();
        $this->assertNotNull($request->overridden_at);
        $this->assertSame($registrar->id, $request->overridden_by);
        $this->assertSame(DocumentRequest::PROCESSING, $request->status);
        $this->assertSame('Guidance', $request->override_holds[0]['label']);

        // And now it releases, because the exception was authorised.
        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/release", ['released_to' => 'Student'])
            ->assertOk();
    }

    public function test_the_override_reason_is_not_narrated_to_the_family(): void
    {
        Mail::fake();
        $student = $this->learner();
        $registrar = $this->registrar();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests', ['document_key' => 'good_moral', 'purpose' => 'Scholarship application']);

        $request = DocumentRequest::first();
        $this->clearRequest($request);
        $this->setRequestClearance($request, 'guidance', DocumentRequestClearance::UNCLEARED, 'Administrative follow-up');

        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/override", [
                'reason' => 'Principal waived the pending Guidance case verbally.',
            ])
            ->assertOk();

        $familyVisible = $request->events()->where('visible_to_family', true)->pluck('description')->implode(' ');

        $this->assertStringNotContainsString('waived', $familyVisible);
        $this->assertTrue($request->events()->where('visible_to_family', false)->exists());
    }

    public function test_a_released_document_can_be_claimed_and_then_closes(): void
    {
        Mail::fake();
        $student = $this->learner();
        $registrar = $this->registrar();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests', ['document_key' => 'enrollment_cert', 'purpose' => 'Scholarship application']);

        $request = DocumentRequest::first();

        // Cannot claim what was never released.
        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/claim")
            ->assertStatus(422);

        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/release", ['released_to' => 'Student'])
            ->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/claim")
            ->assertOk();

        $request->refresh();
        $this->assertSame(DocumentRequest::CLAIMED, $request->status);
        $this->assertFalse($request->isOpen());
    }

    public function test_a_hold_lifting_moves_the_request_on_by_itself(): void
    {
        $student = $this->learner();

        $this->actingAs($student->user)
            ->postJson('/my/document-requests', ['document_key' => 'good_moral', 'purpose' => 'Scholarship application']);

        $request = DocumentRequest::first();
        $this->clearRequest($request);
        $this->setRequestClearance($request, 'guidance', DocumentRequestClearance::UNCLEARED, 'Administrative follow-up');
        $this->assertSame(DocumentRequest::ON_HOLD, $request->status);

        // Guidance signs.
        $this->setRequestClearance($request, 'guidance', DocumentRequestClearance::CLEARED);

        $this->assertSame(DocumentRequest::PROCESSING, $request->fresh()->status);
    }

    /* ------------------------------------------------------------------
     | Outbound — MMSC requesting FROM another school
     ------------------------------------------------------------------ */

    public function test_an_outbound_request_starts_the_follow_up_clock_only_once_sent(): void
    {
        $registrar = $this->registrar();
        $student = $this->learner();

        $this->actingAs($registrar)
            ->postJson('/registrar/record-transfers/outbound', [
                'student_id' => $student->id,
                'reason' => 'Transfer in',
                'school_name' => 'St. Jerome Academy',
                'documents' => ['sf10'],
                'method' => 'email',
                'send_now' => false,
            ])
            ->assertOk();

        $transfer = SchoolRecordRequest::first();
        $this->assertSame(SchoolRecordRequest::DRAFT, $transfer->status);
        $this->assertNull($transfer->sent_at);
        $this->assertNull($transfer->next_followup_at);

        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$transfer->id}/send")
            ->assertOk();

        $transfer->refresh();
        $this->assertSame(SchoolRecordRequest::SENT, $transfer->status);
        $this->assertNotNull($transfer->sent_at);
        $this->assertNotNull($transfer->next_followup_at);
    }

    public function test_every_follow_up_is_logged_with_what_came_of_it(): void
    {
        $registrar = $this->registrar();
        $student = $this->learner();

        $this->actingAs($registrar)->postJson('/registrar/record-transfers/outbound', [
            'student_id' => $student->id, 'reason' => 'Transfer in',
            'school_name' => 'St. Jerome Academy', 'documents' => ['sf10'], 'method' => 'email',
        ]);

        $transfer = SchoolRecordRequest::first();

        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$transfer->id}/follow-up", [
                'channel' => 'Phone', 'outcome' => 'Promised by Friday',
                'note' => 'Spoke to their registrar, record is being retrieved from storage.',
            ])
            ->assertOk();

        $transfer->refresh();
        $this->assertSame(1, $transfer->followup_count);
        $this->assertSame(SchoolRecordRequest::AWAITING, $transfer->status);

        $event = $transfer->events()->where('event', 'followup')->first();
        $this->assertSame('Phone', $event->channel);
        $this->assertSame('Promised by Friday', $event->outcome);
    }

    public function test_a_follow_up_needs_a_note(): void
    {
        $registrar = $this->registrar();
        $student = $this->learner();

        $this->actingAs($registrar)->postJson('/registrar/record-transfers/outbound', [
            'student_id' => $student->id, 'reason' => 'Transfer in',
            'school_name' => 'St. Jerome Academy', 'documents' => ['sf10'], 'method' => 'email',
        ]);

        $this->actingAs($registrar)
            ->postJson('/registrar/record-transfers/'.SchoolRecordRequest::first()->id.'/follow-up', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['note']);
    }

    public function test_receiving_and_verifying_a_record_are_two_separate_acts(): void
    {
        Storage::fake('local');
        $registrar = $this->registrar();
        $student = $this->learner();

        $this->actingAs($registrar)->postJson('/registrar/record-transfers/outbound', [
            'student_id' => $student->id, 'reason' => 'Transfer in',
            'school_name' => 'St. Jerome Academy', 'documents' => ['sf10'], 'method' => 'email',
        ]);

        $transfer = SchoolRecordRequest::first();

        // Cannot verify a record that has not arrived.
        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$transfer->id}/verify")
            ->assertStatus(422);

        $this->actingAs($registrar)
            ->post("/registrar/record-transfers/{$transfer->id}/received", [
                'attachment' => UploadedFile::fake()->create('sf10.pdf', 200, 'application/pdf'),
            ])
            ->assertOk();

        $transfer->refresh();
        $this->assertSame(SchoolRecordRequest::RECEIVED, $transfer->status);
        $this->assertNotNull($transfer->attachment_path);
        // The clock stops the moment the record lands.
        $this->assertNull($transfer->next_followup_at);

        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$transfer->id}/verify")
            ->assertOk();

        $this->assertSame(SchoolRecordRequest::VERIFIED, $transfer->fresh()->status);
    }

    /* ------------------------------------------------------------------
     | Inbound — another school requesting FROM MMSC
     ------------------------------------------------------------------ */

    public function test_logging_an_inbound_request_requires_the_official_request_letter(): void
    {
        Storage::fake('local');
        $registrar = $this->registrar();
        $student = $this->learner();

        $this->actingAs($registrar)
            ->postJson('/registrar/record-transfers/inbound', [
                'student_id' => $student->id,
                'school_name' => 'Dasmariñas East Integrated HS',
                'documents' => ['sf10'],
                'received_at' => '2026-08-19',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attachment']);

        $this->actingAs($registrar)
            ->post('/registrar/record-transfers/inbound', [
                'student_id' => $student->id,
                'school_name' => 'Dasmariñas East Integrated HS',
                'documents' => ['sf10'],
                'received_at' => '2026-08-19',
                'attachment' => UploadedFile::fake()->create('request-letter.pdf', 120, 'application/pdf'),
            ])
            ->assertOk();

        $transfer = SchoolRecordRequest::first();
        $this->assertSame(SchoolRecordRequest::INBOUND, $transfer->direction);
        $this->assertSame(SchoolRecordRequest::LOGGED, $transfer->status);
        $this->assertNotNull($transfer->attachment_path);
    }

    public function test_release_is_held_while_mmsc_policy_says_so_and_lifts_when_it_clears(): void
    {
        Storage::fake('local');
        $registrar = $this->registrar();
        $student = $this->learner();

        // Accounting is one of the configured release-hold offices.
        $this->setClearance($student, 'accounting', StudentClearance::UNCLEARED, '₱2,400 balance');

        $this->actingAs($registrar)->post('/registrar/record-transfers/inbound', [
            'student_id' => $student->id, 'school_name' => 'Dasmariñas East Integrated HS',
            'documents' => ['sf10'], 'received_at' => '2026-08-19',
            'attachment' => UploadedFile::fake()->create('letter.pdf', 120, 'application/pdf'),
        ]);

        $transfer = SchoolRecordRequest::first();

        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$transfer->id}/prepare")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['clearance']);

        $this->assertSame(SchoolRecordRequest::BLOCKED, $transfer->fresh()->status);

        $this->setClearance($student, 'accounting', StudentClearance::CLEARED);

        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$transfer->id}/prepare")
            ->assertOk();

        $this->assertSame(SchoolRecordRequest::PREPARING, $transfer->fresh()->status);
    }

    public function test_a_hold_raised_between_prepare_and_release_still_stops_the_record(): void
    {
        Storage::fake('local');
        $registrar = $this->registrar();
        $student = $this->learner();

        $this->actingAs($registrar)->post('/registrar/record-transfers/inbound', [
            'student_id' => $student->id, 'school_name' => 'Dasmariñas East Integrated HS',
            'documents' => ['sf10'], 'received_at' => '2026-08-19',
            'attachment' => UploadedFile::fake()->create('letter.pdf', 120, 'application/pdf'),
        ]);

        $transfer = SchoolRecordRequest::first();

        $this->actingAs($registrar)->postJson("/registrar/record-transfers/{$transfer->id}/prepare")->assertOk();

        // Accounting raises a hold after Prepare was pressed.
        $this->setClearance($student, 'accounting', StudentClearance::UNCLEARED, '₱2,400 balance');

        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$transfer->id}/release", [
                'release_method' => 'sealed', 'released_to' => 'Mrs. Elena Uy (Mother)',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['clearance']);
    }

    public function test_a_release_records_how_and_to_whom_and_then_acknowledges(): void
    {
        Storage::fake('local');
        $registrar = $this->registrar();
        $student = $this->learner();

        $this->actingAs($registrar)->post('/registrar/record-transfers/inbound', [
            'student_id' => $student->id, 'school_name' => 'Dasmariñas East Integrated HS',
            'documents' => ['sf10'], 'received_at' => '2026-08-19',
            'attachment' => UploadedFile::fake()->create('letter.pdf', 120, 'application/pdf'),
        ]);

        $transfer = SchoolRecordRequest::first();

        // Cannot acknowledge what was never sent.
        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$transfer->id}/acknowledge")
            ->assertStatus(422);

        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$transfer->id}/release", [
                'release_method' => 'courier', 'released_to' => 'LBC Tracking #123456',
            ])
            ->assertOk();

        $transfer->refresh();
        $this->assertSame(SchoolRecordRequest::TRANSMITTED, $transfer->status);
        $this->assertSame('LBC Tracking #123456', $transfer->released_to);

        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$transfer->id}/acknowledge")
            ->assertOk();

        $this->assertSame(SchoolRecordRequest::ACKNOWLEDGED, $transfer->fresh()->status);
    }

    public function test_an_outbound_endpoint_refuses_an_inbound_request_and_the_reverse(): void
    {
        Storage::fake('local');
        $registrar = $this->registrar();
        $student = $this->learner();

        $this->actingAs($registrar)->post('/registrar/record-transfers/inbound', [
            'student_id' => $student->id, 'school_name' => 'Receiving School',
            'documents' => ['sf10'], 'received_at' => '2026-08-19',
            'attachment' => UploadedFile::fake()->create('letter.pdf', 120, 'application/pdf'),
        ]);

        $inbound = SchoolRecordRequest::first();

        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$inbound->id}/follow-up", ['note' => 'Chasing them'])
            ->assertNotFound();

        $this->actingAs($registrar)->postJson('/registrar/record-transfers/outbound', [
            'student_id' => $student->id, 'reason' => 'Transfer in',
            'school_name' => 'Previous School', 'documents' => ['sf10'], 'method' => 'email',
        ]);

        $outbound = SchoolRecordRequest::outbound()->first();

        $this->actingAs($registrar)
            ->postJson("/registrar/record-transfers/{$outbound->id}/prepare")
            ->assertNotFound();
    }

    /* ------------------------------------------------------------------
     | The bridge between them
     ------------------------------------------------------------------ */

    public function test_a_familys_sf10_request_becomes_a_tracked_inbound_transfer(): void
    {
        $student = $this->learner();
        $registrar = $this->registrar();

        $this->actingAs($student->user)->postJson('/my/document-requests/school-to-school', [
            'receiving_school' => 'Dasmariñas East Integrated HS',
            'receiving_contact' => 'Mrs. Elena Uy',
            'transfer_reason' => 'Family relocating',
            'preferred_method' => 'email',
        ]);

        $request = DocumentRequest::first();

        // It is not an over-the-counter release, so that action is refused.
        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/release", ['released_to' => 'Parent'])
            ->assertStatus(422);

        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/start-transfer")
            ->assertOk();

        $transfer = SchoolRecordRequest::first();

        $this->assertSame(SchoolRecordRequest::INBOUND, $transfer->direction);
        $this->assertSame('Dasmariñas East Integrated HS', $transfer->school_name);
        $this->assertSame($transfer->id, $request->fresh()->record_request_id);

        // And it cannot be started twice.
        $this->actingAs($registrar)
            ->postJson("/registrar/document-requests/{$request->id}/start-transfer")
            ->assertStatus(422);
    }

    public function test_the_registrar_queue_separates_ready_from_held_from_waiting(): void
    {
        $student = $this->learner();
        $registrar = $this->registrar();

        // 1: not gated -> ready to process.
        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'enrollment_cert', 'purpose' => 'Scholarship application',
        ]);

        // 2: gated, nobody has answered -> waiting.
        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'completion_cert', 'purpose' => 'Personal file / requirement',
        ]);

        // 3: gated with a real request-specific hold -> on hold.
        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'good_moral', 'purpose' => 'Transferring to another school',
        ]);
        $heldRequest = DocumentRequest::where('document_key', 'good_moral')->firstOrFail();
        $this->setRequestClearance($heldRequest, 'guidance', DocumentRequestClearance::UNCLEARED, 'Administrative follow-up');

        $queue = $this->actingAs($registrar)
            ->getJson('/registrar/sync/document-requests')
            ->assertOk()
            ->json();

        $byKey = collect($queue['filters'])->keyBy('key');

        $this->assertSame(3, $byKey['All']['count']);
        $this->assertSame(1, $byKey['Ready']['count']);
        $this->assertSame(1, $byKey['OnHold']['count']);
        $this->assertSame(1, $byKey['Waiting']['count']);
    }

    public function test_the_family_card_never_calls_an_unanswered_office_a_hold(): void
    {
        $student = $this->learner();

        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'good_moral', 'purpose' => 'Scholarship application',
        ]);

        $payload = $this->actingAs($student->user)
            ->getJson('/my/sync/record')
            ->assertOk()
            ->json('record.documents');

        $card = $payload['active'][0];

        $this->assertCount(4, $card['blockers']);

        // It must say that offices are still reviewing the request, without
        // implying that the family owes something.
        $this->assertStringContainsString('waiting for', $card['explanation']);

        // But it must not send them to go and pay something. No office has
        // said anything is owed; they simply have not signed. Telling a parent
        // to "settle" an unsigned form puts them in a queue at the cashier
        // over a bill that does not exist.
        $this->assertStringNotContainsString('Settle', $card['explanation']);
    }

    public function test_guidance_holds_are_named_but_their_reason_is_never_shared_with_the_family(): void
    {
        $student = $this->learner();

        $this->actingAs($student->user)->postJson('/my/document-requests', [
            'document_key' => 'good_moral', 'purpose' => 'Scholarship application',
        ]);
        $request = DocumentRequest::firstOrFail();
        $this->setRequestClearance($request, 'guidance', DocumentRequestClearance::UNCLEARED, 'Administrative follow-up');

        $card = $this->actingAs($student->user)
            ->getJson('/my/sync/record')
            ->assertOk()
            ->json('record.documents.active.0');

        // The family only sees the office name and never an internal
        // administrative reason, especially for Guidance.
        $this->assertStringContainsString('on hold with Guidance', $card['explanation']);
        $this->assertStringContainsString('Guidance', $card['explanation']);
        $this->assertNotSame([], $card['blockers']);
        $this->assertStringNotContainsString('Administrative follow-up', json_encode($card));
    }
}
