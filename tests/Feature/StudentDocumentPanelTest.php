<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\SchoolRecordRequest;
use App\Models\Student;
use App\Models\User;
use App\Support\AdmissionEnroller;
use App\Support\StudentRecordsPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Documents & Compliance, and the SF10 requirement inside it.
 *
 * The panel reads {@see StudentRecordsPresenter::documents()} regardless of
 * where a learner came from — admission or batch import — rather than the
 * import-raised checklist sitting in the database invisible to everyone, which
 * is what it did before this. SF10 is deliberately not part of that checklist:
 * it is tracked through `sf10_status` and the outbound record-transfer
 * workflow, and this file is what proves the two stay in sync.
 */
class StudentDocumentPanelTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(): User
    {
        return User::create([
            'name' => 'Ma. Rosario Cruz', 'email' => 'registrar@mmsc.edu.ph',
            'password' => 'password', 'role' => 'registrar', 'status' => 'Active',
        ]);
    }

    private function importedLearner(array $overrides = []): Student
    {
        return Student::create(array_merge([
            'student_no' => '2026-00001',
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz',
            'gender' => 'Male',
            'academic_year' => config('mmsc.academic_year', '2026-2027'),
            'grade_level' => 'Grade 8',
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
            'student_status' => Student::ACTIVE,
            'source' => Student::SOURCE_IMPORT,
            'sf10_status' => Student::SF10_NOT_ON_FILE,
        ], $overrides));
    }

    /* ------------------------------------------------------------------
     | Source provenance
     |------------------------------------------------------------------ */

    public function test_a_new_admission_enrollment_is_sourced_as_admission(): void
    {
        $application = AdmissionApplication::create([
            'google_id' => 'g-1', 'google_email' => 'p@gmail.com',
            'guardian_email' => 'p@gmail.com', 'guardian_name' => 'Marites Cruz',
            'first_name' => 'Ana', 'last_name' => 'Santos',
            'grade_level' => 'elem', 'applicant_type' => 'new', 'gender' => 'Female',
            'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            'reference_code' => 'MMSC-2026-00001',
            'submitted_at' => now(),
        ]);

        AdmissionEnroller::enroll($application, Student::OFFICIALLY_ENROLLED);
        $student = Student::sole();

        $this->assertSame(Student::SOURCE_ADMISSION, $student->source);
        $this->assertNull(StudentRecordsPresenter::record($student)['header']['source_label']);
    }

    public function test_an_imported_learner_is_sourced_as_batch_import_and_the_header_names_it(): void
    {
        $student = $this->importedLearner();

        $this->assertSame(Student::SOURCE_IMPORT, $student->source);
        $this->assertSame('Batch Import', StudentRecordsPresenter::record($student)['header']['source_label']);
    }

    /* ------------------------------------------------------------------
     | The checklist, read regardless of where it was raised
     |------------------------------------------------------------------ */

    public function test_an_imported_learners_checklist_is_visible_in_the_documents_panel(): void
    {
        $student = $this->importedLearner();

        foreach (['psa', 'photo', 'sf9'] as $key) {
            AdmissionDocument::create([
                'student_id' => $student->id, 'doc_key' => $key,
                'status' => AdmissionDocument::PENDING, 'source' => AdmissionDocument::SOURCE_IMPORT,
            ]);
        }

        $documents = StudentRecordsPresenter::record($student)['documents'];

        $this->assertCount(3, $documents);
        $this->assertSame(['photo', 'psa', 'sf9'], collect($documents)->pluck('key')->sort()->values()->all());
        $this->assertTrue(collect($documents)->every(fn (array $d) => $d['status'] === 'Pending Review'));

        // Everyone MMSC's own intake list names is required — there is no
        // per-applicant context to derive an optional one from.
        $this->assertTrue(collect($documents)->every(fn (array $d) => $d['required'] === true));
    }

    public function test_a_verified_imported_document_reads_verified_not_missing(): void
    {
        $student = $this->importedLearner();

        AdmissionDocument::create([
            'student_id' => $student->id, 'doc_key' => 'psa',
            'status' => AdmissionDocument::VERIFIED_ORIGINAL,
            'source' => AdmissionDocument::SOURCE_IMPORT,
        ]);

        $row = collect(StudentRecordsPresenter::record($student)['documents'])->firstWhere('key', 'psa');

        $this->assertSame('Received', $row['hard_copy']['label']);
        $this->assertStringContainsString('Verified', $row['status']);
    }

    public function test_a_learner_with_no_application_and_no_import_checklist_shows_an_empty_panel(): void
    {
        $student = $this->importedLearner(); // no AdmissionDocument rows created

        $this->assertSame([], StudentRecordsPresenter::record($student)['documents']);
    }

    /* ------------------------------------------------------------------
     | SF10 — never a checklist row
     |------------------------------------------------------------------ */

    public function test_sf10_never_appears_as_a_checklist_row(): void
    {
        $student = $this->importedLearner();

        AdmissionDocument::create([
            'student_id' => $student->id, 'doc_key' => 'psa',
            'status' => AdmissionDocument::PENDING, 'source' => AdmissionDocument::SOURCE_IMPORT,
        ]);

        $keys = collect(StudentRecordsPresenter::record($student)['documents'])->pluck('key');

        $this->assertFalse($keys->contains('sf10'));
    }

    public function test_the_sf10_panel_defaults_to_not_on_file_with_no_request_and_an_offered_action(): void
    {
        $student = $this->importedLearner();

        $sf10 = StudentRecordsPresenter::record($student)['sf10'];

        $this->assertSame('not_on_file', $sf10['status']);
        $this->assertTrue($sf10['can_request']);
        $this->assertNull($sf10['request']);
    }

    public function test_creating_an_outbound_sf10_request_advances_the_requirement_to_requested(): void
    {
        $registrar = $this->registrar();
        $student = $this->importedLearner();

        $this->actingAs($registrar)->postJson('/registrar/record-transfers/outbound', [
            'student_id' => $student->id,
            'reason' => 'Transfer in',
            'school_name' => 'St. Jerome Academy',
            'documents' => ['sf10'],
            'method' => 'email',
        ])->assertOk();

        $student->refresh();
        $this->assertSame(Student::SF10_REQUESTED, $student->sf10_status);

        $sf10 = StudentRecordsPresenter::record($student)['sf10'];
        $this->assertSame('requested', $sf10['status']);
        $this->assertNotNull($sf10['request']);
        $this->assertSame('St. Jerome Academy', $sf10['request']['school_name']);
        $this->assertTrue($sf10['can_request']);
    }

    /** A request naming other records, not SF10, must not touch sf10_status. */
    public function test_an_outbound_request_that_does_not_ask_for_sf10_leaves_the_requirement_alone(): void
    {
        $registrar = $this->registrar();
        $student = $this->importedLearner();

        $this->actingAs($registrar)->postJson('/registrar/record-transfers/outbound', [
            'student_id' => $student->id,
            'reason' => 'Transfer in',
            'school_name' => 'St. Jerome Academy',
            'documents' => ['good_moral'],
            'method' => 'email',
        ])->assertOk();

        $this->assertSame(Student::SF10_NOT_ON_FILE, $student->fresh()->sf10_status);
        $this->assertNull(StudentRecordsPresenter::record($student->fresh())['sf10']['request']);
    }

    public function test_verifying_the_outbound_record_marks_sf10_on_file(): void
    {
        $registrar = $this->registrar();
        $student = $this->importedLearner();

        $this->actingAs($registrar)->postJson('/registrar/record-transfers/outbound', [
            'student_id' => $student->id, 'reason' => 'Transfer in',
            'school_name' => 'St. Jerome Academy', 'documents' => ['sf10'], 'method' => 'email',
        ]);

        $transfer = SchoolRecordRequest::first();

        $this->actingAs($registrar)->post("/registrar/record-transfers/{$transfer->id}/received");
        $this->actingAs($registrar)->postJson("/registrar/record-transfers/{$transfer->id}/verify")->assertOk();

        $student->refresh();
        $this->assertSame(Student::SF10_ON_FILE, $student->sf10_status);

        $sf10 = StudentRecordsPresenter::record($student)['sf10'];
        $this->assertSame('on_file', $sf10['status']);
        $this->assertFalse($sf10['can_request']);
        $this->assertSame('verified', $sf10['request']['status']);
    }

    /** Verifying a record that was never about SF10 must not fabricate one on file. */
    public function test_verifying_a_non_sf10_request_does_not_mark_sf10_on_file(): void
    {
        $registrar = $this->registrar();
        $student = $this->importedLearner();

        $this->actingAs($registrar)->postJson('/registrar/record-transfers/outbound', [
            'student_id' => $student->id, 'reason' => 'Transfer in',
            'school_name' => 'St. Jerome Academy', 'documents' => ['good_moral'], 'method' => 'email',
        ]);

        $transfer = SchoolRecordRequest::first();
        $this->actingAs($registrar)->post("/registrar/record-transfers/{$transfer->id}/received");
        $this->actingAs($registrar)->postJson("/registrar/record-transfers/{$transfer->id}/verify")->assertOk();

        $this->assertSame(Student::SF10_NOT_ON_FILE, $student->fresh()->sf10_status);
    }

    /** A record already on file is not put back to "requested" by a fresh ask. */
    public function test_a_new_sf10_request_never_downgrades_a_record_already_on_file(): void
    {
        $registrar = $this->registrar();
        $student = $this->importedLearner(['sf10_status' => Student::SF10_ON_FILE]);

        $this->actingAs($registrar)->postJson('/registrar/record-transfers/outbound', [
            'student_id' => $student->id, 'reason' => 'Continuing record completion',
            'school_name' => 'St. Jerome Academy', 'documents' => ['sf10'], 'method' => 'email',
        ])->assertOk();

        $this->assertSame(Student::SF10_ON_FILE, $student->fresh()->sf10_status);
    }

    /* ------------------------------------------------------------------
     | The "Confirm Official Enrollment" gate for a batch-imported learner
     |------------------------------------------------------------------ */

    public function test_an_imported_learner_cannot_be_made_official_while_the_checklist_is_unverified(): void
    {
        $student = $this->importedLearner();

        AdmissionDocument::create([
            'student_id' => $student->id, 'doc_key' => 'psa',
            'status' => AdmissionDocument::PENDING, 'source' => AdmissionDocument::SOURCE_IMPORT,
        ]);

        $this->assertFalse($student->canBeMadeOfficial());

        $conversion = StudentRecordsPresenter::record($student)['conversion'];
        $this->assertFalse($conversion['can_make_official']);
        $this->assertContains('PSA Birth Certificate', $conversion['unverified']);
    }

    public function test_an_imported_learner_with_no_checklist_at_all_can_be_made_official(): void
    {
        // Legacy migration raises no checklist at all — nothing to verify
        // must not be mistaken for something outstanding.
        $student = $this->importedLearner();

        $this->assertTrue($student->canBeMadeOfficial());
        $this->assertTrue(StudentRecordsPresenter::record($student)['conversion']['can_make_official']);
    }

    public function test_verifying_every_import_document_unlocks_official_enrollment(): void
    {
        $registrar = $this->registrar();
        $student = $this->importedLearner();

        foreach (['psa', 'photo', 'sf9'] as $key) {
            AdmissionDocument::create([
                'student_id' => $student->id, 'doc_key' => $key,
                'status' => AdmissionDocument::PENDING, 'source' => AdmissionDocument::SOURCE_IMPORT,
            ]);
        }

        foreach (['psa', 'photo', 'sf9'] as $key) {
            $this->actingAs($registrar)
                ->postJson("/registrar/records/students/{$student->id}/documents/verify", ['doc_key' => $key])
                ->assertOk();
        }

        $this->assertTrue($student->fresh()->canBeMadeOfficial());

        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/make-official")
            ->assertOk();

        $this->assertSame(Student::OFFICIALLY_ENROLLED, $student->fresh()->enrollment_status);
    }

    public function test_confirming_official_enrollment_is_refused_while_a_requirement_is_unverified(): void
    {
        $registrar = $this->registrar();
        $student = $this->importedLearner();

        AdmissionDocument::create([
            'student_id' => $student->id, 'doc_key' => 'psa',
            'status' => AdmissionDocument::PENDING, 'source' => AdmissionDocument::SOURCE_IMPORT,
        ]);

        $this->actingAs($registrar)
            ->postJson("/registrar/enrollment/students/{$student->id}/make-official")
            ->assertStatus(422);

        $this->assertSame(Student::TEMPORARILY_ENROLLED, $student->fresh()->enrollment_status);
    }

    public function test_toggling_a_direct_document_verifies_then_undoes(): void
    {
        $registrar = $this->registrar();
        $student = $this->importedLearner();

        $doc = AdmissionDocument::create([
            'student_id' => $student->id, 'doc_key' => 'psa',
            'status' => AdmissionDocument::PENDING, 'source' => AdmissionDocument::SOURCE_IMPORT,
        ]);

        $this->actingAs($registrar)
            ->postJson("/registrar/records/students/{$student->id}/documents/verify", ['doc_key' => 'psa'])
            ->assertOk();
        $this->assertTrue($doc->fresh()->isVerified());

        $this->actingAs($registrar)
            ->postJson("/registrar/records/students/{$student->id}/documents/verify", ['doc_key' => 'psa'])
            ->assertOk();
        $this->assertFalse($doc->fresh()->isVerified());
    }

    public function test_toggling_an_unknown_doc_key_is_refused(): void
    {
        $registrar = $this->registrar();
        $student = $this->importedLearner();

        $this->actingAs($registrar)
            ->postJson("/registrar/records/students/{$student->id}/documents/verify", ['doc_key' => 'good_moral'])
            ->assertStatus(422);
    }

    /** An admission-sourced learner keeps using the Enrollment Status screen — this panel offers nothing. */
    public function test_an_admission_sourced_learner_has_no_conversion_block_here(): void
    {
        $application = AdmissionApplication::create([
            'google_id' => 'g-2', 'google_email' => 'p2@gmail.com',
            'guardian_email' => 'p2@gmail.com', 'guardian_name' => 'Marites Cruz',
            'first_name' => 'Ana', 'last_name' => 'Santos',
            'grade_level' => 'elem', 'applicant_type' => 'new', 'gender' => 'Female',
            'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_AWAITING_PAYMENT,
            'reference_code' => 'MMSC-2026-00002',
            'submitted_at' => now(),
        ]);

        AdmissionEnroller::enroll($application, Student::TEMPORARILY_ENROLLED);
        $student = Student::sole();

        $this->assertNull(StudentRecordsPresenter::record($student)['conversion']);
    }

    public function test_the_latest_outbound_sf10_request_is_the_one_the_panel_reports(): void
    {
        $registrar = $this->registrar();
        $student = $this->importedLearner();

        $this->actingAs($registrar)->postJson('/registrar/record-transfers/outbound', [
            'student_id' => $student->id, 'reason' => 'Transfer in',
            'school_name' => 'First School', 'documents' => ['sf10'], 'method' => 'email',
        ]);

        $this->actingAs($registrar)->postJson('/registrar/record-transfers/outbound', [
            'student_id' => $student->id, 'reason' => 'Transfer in',
            'school_name' => 'Second School', 'documents' => ['sf10'], 'method' => 'email',
        ]);

        $latest = $student->fresh()->latestOutboundSf10Request();

        $this->assertSame('Second School', $latest->school_name);
    }
}
