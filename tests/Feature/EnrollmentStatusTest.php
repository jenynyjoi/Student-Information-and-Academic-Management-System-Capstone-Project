<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\DocumentReminder;
use App\Models\Student;
use App\Models\User;
use App\Support\AdmissionEnroller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Monitoring a Temporarily Enrolled learner through to Officially Enrolled.
 *
 * The rule under test throughout: a learner never becomes Officially Enrolled
 * because a document arrived. Receiving it, verifying it and converting the
 * learner are three separate acts, and the last one stays the Registrar's.
 */
class EnrollmentStatusTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(): User
    {
        return User::firstOrCreate(
            ['email' => 'registrar@mmsc.edu.ph'],
            ['name' => 'Ma. Rosario Cruz', 'password' => 'password', 'role' => 'registrar', 'status' => 'Active'],
        );
    }

    /**
     * A learner already on the roster, temporarily enrolled, owing one deferred
     * document with a submission deadline the Registrar set.
     *
     * @return array{0: Student, 1: AdmissionDocument, 2: AdmissionApplication}
     */
    private function temporaryLearner(array $documentAttributes = []): array
    {
        static $n = 0;
        $n++;

        $application = AdmissionApplication::create([
            'google_id' => "g-{$n}", 'google_email' => "p{$n}@gmail.com",
            'guardian_email' => "p{$n}@gmail.com", 'guardian_name' => 'Marites Cruz',
            'first_name' => 'Sofia', 'middle_name' => 'Isabel', 'last_name' => 'Reyes'.$n,
            'grade_level' => 'jhs', 'applicant_type' => 'transferee', 'gender' => 'Female',
            'last_grade_completed' => 'Grade 7', 'prev_school_name' => 'Imus Institute',
            'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            'reference_code' => 'MMSC-2026-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'submitted_at' => now(),
        ]);

        // Everything else on the checklist is verified; only the SF9 is deferred.
        foreach (['psa', 'photo', 'moral'] as $key) {
            $application->documents()->create([
                'doc_key' => $key, 'status' => AdmissionDocument::VERIFIED_ORIGINAL,
                'path' => "x/{$key}.pdf", 'original_name' => "{$key}.pdf",
            ]);
        }

        $document = $application->documents()->create(array_merge([
            'doc_key' => 'sf9',
            'status' => AdmissionDocument::TO_FOLLOW_APPROVED,
            'to_follow' => true,
            'to_follow_deadline' => now()->addDays(20),
            'to_follow_deadline_set_at' => now(),
        ], $documentAttributes));

        AdmissionEnroller::enroll($application->fresh('documents'), Student::TEMPORARILY_ENROLLED);

        $application->forceFill(['review_status' => AdmissionApplication::REVIEW_TEMPORARILY_ENROLLED])->save();

        $student = Student::where('admission_application_id', $application->id)->sole();

        return [$student, $document->fresh(), $application->fresh('documents')];
    }

    /* ---------------- counters ---------------- */

    public function test_the_counters_are_counted_from_the_roster(): void
    {
        [$temporary] = $this->temporaryLearner();

        Student::create([
            'student_no' => '2026-09001', 'first_name' => 'Ana', 'last_name' => 'Lim',
            'academic_year' => '2026-2027', 'grade_level' => 'Grade 8',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
        ]);

        // Fetched when the tab is first opened rather than seeded into the
        // page, so this reads the endpoint the screen itself calls.
        $payload = $this->actingAs($this->registrar())
            ->getJson('/registrar/sync/enrollment-status')
            ->assertOk()
            ->json();

        $this->assertSame(1, $payload['counts']['official']);
        $this->assertSame(1, $payload['counts']['temporary']);
        $this->assertCount(1, $payload['rows'], 'one row per outstanding requirement');
        $this->assertSame($temporary->fullName(), $payload['rows'][0]['name']);
    }

    public function test_only_a_registrar_can_reach_the_enrollment_endpoints(): void
    {
        [$student, $document] = $this->temporaryLearner();

        $this->postJson("/registrar/enrollment/students/{$student->id}/make-official")->assertStatus(401);

        $outsider = User::create([
            'name' => 'S', 'email' => 's@mmsc.edu.ph', 'password' => 'password',
            'role' => 'student', 'status' => 'Active',
        ]);

        $this->actingAs($outsider)
            ->postJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive")
            ->assertStatus(403);
    }

    /* ---------------- fulfillment state ---------------- */

    public function test_the_row_state_tracks_the_deadline_and_what_has_arrived(): void
    {
        [$student, $document] = $this->temporaryLearner();

        $this->assertSame(AdmissionDocument::FULFILLMENT_PENDING, $document->fulfillmentState());

        $document->forceFill(['to_follow_deadline' => now()->addDays(3)])->save();
        $this->assertSame(AdmissionDocument::FULFILLMENT_DUE_SOON, $document->fresh()->fulfillmentState());

        $document->forceFill(['to_follow_deadline' => now()->subDay()])->save();
        $this->assertSame(AdmissionDocument::FULFILLMENT_OVERDUE, $document->fresh()->fulfillmentState());

        // The family uploaded it from the tracking portal: it has arrived, but
        // nobody has looked at it yet.
        $document->forceFill(['status' => AdmissionDocument::PENDING, 'path' => 'x/sf9.pdf', 'to_follow' => false])->save();
        $this->assertSame(AdmissionDocument::FULFILLMENT_RECEIVED, $document->fresh()->fulfillmentState());
        $this->assertTrue($student->fresh()->outstandingDocuments()->isNotEmpty(), 'an upload alone is still owed');
    }

    public function test_a_document_the_learner_no_longer_owes_does_not_hold_them(): void
    {
        [$student, , $application] = $this->temporaryLearner();

        // A stale row for a requirement that is not on this applicant's
        // checklist — an ESC certificate for a family that declared no voucher.
        $application->documents()->create([
            'doc_key' => 'esc',
            'status' => AdmissionDocument::TO_FOLLOW_APPROVED,
            'to_follow_deadline' => now()->addDays(5),
        ]);

        $keys = $student->fresh()->fulfillmentDocuments()->pluck('doc_key')->all();

        $this->assertSame(['sf9'], $keys, 'orphaned rows are filtered out by the checklist');
    }

    /* ---------------- receiving ---------------- */

    public function test_receiving_requires_the_verification_tick_but_not_a_scan(): void
    {
        [$student, $document] = $this->temporaryLearner();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('verified');

        $this->assertSame(AdmissionDocument::TO_FOLLOW_APPROVED, $document->fresh()->status);

        // No file: the Registrar is holding the physical copy.
        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive", [
                'verified' => true,
            ])
            ->assertOk()
            ->assertJsonPath('enrollment.counts.temporary', 1);

        $document->refresh();

        $this->assertSame(AdmissionDocument::VERIFIED_ORIGINAL, $document->status);
        $this->assertTrue($document->received_without_copy, 'recorded as a physical receipt with no scan on file');
        $this->assertSame($registrar->id, $document->received_by);
        $this->assertNotNull($document->received_at);
    }

    public function test_a_scan_supplied_at_the_counter_is_filed_against_the_document(): void
    {
        Storage::fake('local');

        [$student, $document] = $this->temporaryLearner();

        $this->actingAs($this->registrar())
            ->post("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive", [
                'verified' => '1',
                'file' => UploadedFile::fake()->create('sf10.pdf', 120, 'application/pdf'),
                'remarks' => 'Original sighted at the counter',
            ])
            ->assertOk();

        $document->refresh();

        $this->assertNotNull($document->path);
        $this->assertFalse($document->received_without_copy);
        $this->assertSame('Original sighted at the counter', $document->remarks);
        Storage::disk('local')->assertExists($document->path);
    }

    public function test_receiving_writes_the_status_change_to_the_audit_log(): void
    {
        [$student, $document] = $this->temporaryLearner();

        $this->actingAs($this->registrar())
            ->postJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive", ['verified' => true])
            ->assertOk();

        $entry = AuditLog::where('kind', 'enrollment')->latest('id')->first();

        $this->assertNotNull($entry);
        $this->assertStringContainsString('Verified / Received', $entry->action);
        $this->assertStringContainsString($student->student_no, $entry->subject);
    }

    public function test_a_document_cannot_be_received_twice(): void
    {
        [$student, $document] = $this->temporaryLearner();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive", ['verified' => true])
            ->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive", ['verified' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors('document');
    }

    /* ---------------- the conversion ---------------- */

    public function test_make_official_is_refused_while_anything_is_outstanding(): void
    {
        [$student] = $this->temporaryLearner();

        $this->assertFalse($student->canBeMadeOfficial());

        $this->actingAs($this->registrar())
            ->postJson("/registrar/enrollment/students/{$student->id}/make-official")
            ->assertStatus(422)
            ->assertJsonValidationErrors('student');

        $this->assertSame(Student::TEMPORARILY_ENROLLED, $student->fresh()->enrollment_status);
    }

    public function test_an_upload_alone_never_makes_a_learner_official(): void
    {
        [$student, $document] = $this->temporaryLearner();

        // Exactly what the applicant's own upload does from the tracking portal.
        $document->forceFill([
            'status' => AdmissionDocument::PENDING,
            'to_follow' => false,
            'path' => 'x/sf9.pdf',
        ])->save();

        $this->assertFalse($student->fresh()->canBeMadeOfficial());

        $this->actingAs($this->registrar())
            ->postJson("/registrar/enrollment/students/{$student->id}/make-official")
            ->assertStatus(422);

        $this->assertSame(Student::TEMPORARILY_ENROLLED, $student->fresh()->enrollment_status);
    }

    public function test_the_affidavit_stops_mattering_once_the_document_itself_arrives(): void
    {
        [$student, $document] = $this->temporaryLearner([
            'requires_affidavit' => true,
            'affidavit_status' => AdmissionDocument::AFFIDAVIT_SUBMITTED,
        ]);

        // Outstanding while the document is only promised.
        $this->assertFalse($student->canBeMadeOfficial());

        $this->actingAs($this->registrar())
            ->postJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive", ['verified' => true])
            ->assertOk();

        // The affidavit was an undertaking to produce this document later. The
        // document is now in hand and verified, so the undertaking has been
        // honoured — holding the learner on the unread promise instead of the
        // delivered record would have it exactly backwards.
        $this->assertTrue($student->fresh()->canBeMadeOfficial());

        $this->actingAs($this->registrar())
            ->postJson("/registrar/enrollment/students/{$student->id}/make-official")
            ->assertOk();
    }

    public function test_another_flagged_document_still_blocks_the_conversion(): void
    {
        [$student, $document, $application] = $this->temporaryLearner();

        // The Registrar flagged the PSA scan after enrollment had already begun.
        $application->documents()->where('doc_key', 'psa')->update([
            'status' => AdmissionDocument::FOR_RESUBMISSION,
            'flag_reason' => 'Unreadable scan',
        ]);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive", ['verified' => true])
            ->assertOk();

        // The deferred document is settled, but a required one is not.
        $this->assertTrue($student->fresh()->outstandingDocuments()->isEmpty());
        $this->assertFalse($student->fresh()->canBeMadeOfficial());

        $this->actingAs($this->registrar())
            ->postJson("/registrar/enrollment/students/{$student->id}/make-official")
            ->assertStatus(422)
            ->assertJsonValidationErrors('student');
    }

    public function test_the_conversion_moves_the_learner_and_the_application_together(): void
    {
        Mail::fake();

        [$student, $document, $application] = $this->temporaryLearner();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive", ['verified' => true])
            ->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/make-official")
            ->assertOk()
            ->assertJsonPath('enrollment.counts.official', 1)
            ->assertJsonPath('enrollment.counts.temporary', 0)
            ->assertJsonPath('enrollment.rows', []);

        $student->refresh();

        $this->assertSame(Student::OFFICIALLY_ENROLLED, $student->enrollment_status);
        $this->assertNotNull($student->officially_enrolled_at);
        $this->assertSame($registrar->id, $student->officialized_by);
        $this->assertSame(
            AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED,
            $application->fresh()->review_status,
            'the admission record follows the learner record'
        );

        // The historical deferral is kept — it is the evidence the learner was
        // ever provisional.
        $this->assertNotNull($document->fresh()->to_follow_deadline);
    }

    public function test_a_learner_who_is_already_official_cannot_be_converted_again(): void
    {
        [$student, $document] = $this->temporaryLearner();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive", ['verified' => true])
            ->assertOk();
        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/make-official")
            ->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/make-official")
            ->assertStatus(422)
            ->assertJsonValidationErrors('student');
    }

    /* ---------------- the submission deadline ---------------- */

    public function test_moving_a_deadline_requires_a_reason_and_is_logged(): void
    {
        [$student, $document] = $this->temporaryLearner();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->patchJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/deadline", [
                'deadline' => now()->addDays(40)->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $original = $document->fresh()->to_follow_deadline;

        $this->actingAs($registrar)
            ->patchJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/deadline", [
                'deadline' => now()->addDays(40)->toDateString(),
                'reason' => 'Previous school releases SF10 only after the quarter closes',
            ])
            ->assertOk();

        $document->refresh();

        $this->assertTrue($document->to_follow_deadline->gt($original));
        $this->assertSame($registrar->id, $document->to_follow_deadline_set_by);
        $this->assertNotNull($document->to_follow_deadline_set_at);
        $this->assertNull($document->last_reminder_day, 'a new date restarts the reminder schedule');

        $entry = AuditLog::where('kind', 'enrollment')->latest('id')->first();
        $this->assertStringContainsString('Submission deadline', $entry->action);
        $this->assertStringContainsString('quarter closes', $entry->action);
    }

    public function test_a_received_document_deadline_can_no_longer_be_moved(): void
    {
        [$student, $document] = $this->temporaryLearner();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/receive", ['verified' => true])
            ->assertOk();

        $this->actingAs($registrar)
            ->patchJson("/registrar/enrollment/students/{$student->id}/documents/{$document->id}/deadline", [
                'deadline' => now()->addDays(40)->toDateString(),
                'reason' => 'Changed my mind',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('document');
    }

    /* ---------------- reminders ---------------- */

    public function test_reminders_go_only_to_families_who_still_owe_something(): void
    {
        Mail::fake();

        [$owing] = $this->temporaryLearner();
        [$settled, $settledDoc] = $this->temporaryLearner();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$settled->id}/documents/{$settledDoc->id}/receive", ['verified' => true])
            ->assertOk();

        $this->actingAs($registrar)
            ->postJson('/registrar/enrollment/reminders', [
                'general_note' => 'Please submit to the Registrar during office hours.',
            ])
            ->assertOk();

        $reminders = DocumentReminder::all();

        $this->assertCount(1, $reminders, 'the settled learner is not reminded');
        $this->assertSame($owing->id, $reminders->first()->student_id);
        $this->assertSame(DocumentReminder::SENT, $reminders->first()->delivery_status);
        $this->assertSame(DocumentReminder::MANUAL, $reminders->first()->reminder_type);
        $this->assertSame('Please submit to the Registrar during office hours.', $reminders->first()->general_note);
    }

    public function test_a_reminder_records_what_was_said_at_the_time(): void
    {
        Mail::fake();

        [$student, $document] = $this->temporaryLearner();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson('/registrar/enrollment/reminders', ['document_ids' => [$document->id]])
            ->assertOk();

        $reminder = DocumentReminder::sole();

        $this->assertSame($student->fullName(), $reminder->student_name);
        $this->assertSame('sf9', $reminder->doc_key);
        $this->assertSame($document->to_follow_deadline->toDateString(), $reminder->deadline_at->toDateString());
        $this->assertSame($registrar->id, $reminder->sent_by);
        $this->assertNotNull($reminder->sent_at);

        // Moving the deadline afterwards must not rewrite what already went out.
        $this->actingAs($registrar)->patchJson(
            "/registrar/enrollment/students/{$student->id}/documents/{$document->id}/deadline",
            ['deadline' => now()->addDays(90)->toDateString(), 'reason' => 'Extended']
        )->assertOk();

        $this->assertSame(
            $document->to_follow_deadline->toDateString(),
            $reminder->fresh()->deadline_at->toDateString()
        );
    }

    public function test_a_selection_limits_who_is_reminded(): void
    {
        Mail::fake();

        [, $firstDoc] = $this->temporaryLearner();
        $this->temporaryLearner();

        $this->actingAs($this->registrar())
            ->postJson('/registrar/enrollment/reminders', ['document_ids' => [$firstDoc->id]])
            ->assertOk();

        $this->assertSame(1, DocumentReminder::count());
    }

    /* ---------------- the automatic schedule ---------------- */

    public function test_the_automatic_schedule_fires_once_per_configured_point(): void
    {
        Mail::fake();
        config(['mmsc.admission.document_reminder_days' => [14, 7, 3, 0, -3]]);

        [, $document] = $this->temporaryLearner();

        // 7 days out: the day-7 notice is due, the day-14 one has been passed.
        $document->forceFill(['to_follow_deadline' => now()->addDays(7)])->save();

        $this->artisan('admission:lifecycle')->assertSuccessful();
        $this->assertSame(1, DocumentReminder::count());
        $this->assertSame(7, $document->fresh()->last_reminder_day);
        $this->assertSame(DocumentReminder::AUTOMATIC, DocumentReminder::sole()->reminder_type);

        // Running again the same day must not send a second copy.
        $this->artisan('admission:lifecycle')->assertSuccessful();
        $this->assertSame(1, DocumentReminder::count());

        // Overdue by 3 days: the -3 notice is now due.
        $document->forceFill(['to_follow_deadline' => now()->subDays(3)])->save();
        $this->artisan('admission:lifecycle')->assertSuccessful();
        $this->assertSame(2, DocumentReminder::count());
        $this->assertSame(-3, $document->fresh()->last_reminder_day);
    }

    public function test_automatic_reminders_can_be_switched_off_entirely(): void
    {
        Mail::fake();
        config(['mmsc.admission.document_reminder_days' => []]);

        $this->temporaryLearner();

        $this->artisan('admission:lifecycle')->assertSuccessful();

        $this->assertSame(0, DocumentReminder::count());
    }
}
