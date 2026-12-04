<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\EnrollmentCandidate;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;
use App\Support\AdmissionEnroller;
use App\Support\EnrollmentReporter;
use App\Support\EnrollmentReportExcelExporter;
use App\Support\PdfRenderer;
use App\Support\SchoolCalendar;
use App\Support\SchoolHeadClearance;
use App\Support\SchoolHeadReporter;
use App\Support\SchoolHeadScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Mockery;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class EnrollmentReportTest extends TestCase
{
    use RefreshDatabase;

    private int $number = 0;

    private function user(string $role, string $name = 'Test User'): User
    {
        return User::create([
            'name' => $name,
            'email' => $role.'-'.uniqid().'@mmsc.edu.ph',
            'password' => 'password',
            'role' => $role,
            'status' => 'Active',
        ]);
    }

    private function learner(array $attributes = []): Student
    {
        $number = ++$this->number;

        return Student::create(array_merge([
            'student_no' => 'RPT-'.str_pad((string) $number, 5, '0', STR_PAD_LEFT),
            'lrn' => '12345678'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
            'first_name' => 'Learner'.$number,
            'last_name' => 'Report',
            'gender' => 'Male',
            'academic_year' => SchoolCalendar::activeAcademicYear(),
            'grade_level' => 'Grade 4',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
            'source' => Student::SOURCE_MANUAL,
        ], $attributes));
    }

    private function application(array $attributes = []): AdmissionApplication
    {
        static $id = 0;
        $id++;

        return AdmissionApplication::create(array_merge([
            'google_id' => 'report-google-'.$id,
            'google_email' => 'applicant'.$id.'@gmail.com',
            'academic_year' => SchoolCalendar::activeAcademicYear(),
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PENDING,
            'grade_level' => 'elem',
            'submitted_at' => now()->subDays($id),
        ], $attributes));
    }

    public function test_both_report_portals_are_role_gated_and_only_get_routes(): void
    {
        $student = $this->user('student');
        $this->actingAs($student)->getJson('/registrar/reports/metadata')->assertForbidden();
        $this->actingAs($student)->getJson('/school-head/reports/metadata')->assertForbidden();

        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            if (str_starts_with($name, 'registrar.reports.') || str_starts_with($name, 'schoolhead.reports.')) {
                $this->assertSame(['GET', 'HEAD'], $route->methods(), $name);
                $this->assertDoesNotMatchRegularExpression('/(?:enrol|assess|payment|clear|promote|force|bulk)/i', $name);
            }
        }
    }

    public function test_enrollment_summary_reconciles_enrolled_left_and_unrecorded_sex(): void
    {
        $this->learner(['gender' => null]);
        $this->learner([
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
            'student_status' => Student::SUSPENDED,
        ]);
        $this->learner(['student_status' => Student::TRANSFERRED_OUT]);
        $this->learner(['student_status' => Student::WITHDRAWN]);
        $this->learner(['student_status' => Student::DROPPED]);

        $report = EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear());

        $this->assertFalse($report['empty']);
        $this->assertSame('2', $report['summary'][0]['value']);
        $this->assertSame('3', $report['summary'][1]['value']);
        $this->assertSame('5', $report['summary'][2]['value']);
        $grade = collect($report['rows'])->firstWhere(0, 'Grade 4');
        $this->assertSame('2', $grade[3]);
        $this->assertSame('1', $grade[6]);

        $registrar = $this->user('registrar');
        $this->actingAs($registrar)->getJson('/registrar/sync/student-records')
            ->assertOk()
            ->assertJsonPath('enrollment_counts.enrolled', 2)
            ->assertJsonPath('enrollment_counts.temporary', 1);
    }

    public function test_applicants_and_next_year_candidates_are_not_added_to_the_enrolled_total(): void
    {
        $student = $this->learner();
        $this->application();
        EnrollmentCandidate::create([
            'student_id' => $student->id,
            'from_academic_year' => SchoolCalendar::activeAcademicYear(),
            'to_academic_year' => '2027-2028',
            'from_grade_level' => $student->grade_level,
            'to_grade_level' => 'Grade 5',
            'outcome' => Student::EOSY_PROMOTED,
            'status' => EnrollmentCandidate::CANDIDATE,
        ]);

        $report = EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear());

        $this->assertSame('1', $report['summary'][0]['value']);
        $this->assertSame('1', $report['summary'][2]['value']);
        $this->assertSame('Returning next year (intent, not enrollment)', $report['panels'][2]['title']);
        $this->assertSame('1', $report['panels'][2]['rows'][2][1]);
    }

    public function test_legacy_senior_high_strands_are_grouped_by_normalized_code(): void
    {
        $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);
        $this->learner(['grade_level' => 'Grade 11', 'strand' => 'stem']);

        $report = EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear());
        $stem = collect($report['rows'])->firstWhere(0, 'Grade 11 — STEM');

        $this->assertNotNull($stem);
        $this->assertSame('2', $stem[3]);
        $this->assertCount(1, collect($report['rows'])->filter(fn (array $row) => str_starts_with($row[0], 'Grade 11 —')));
    }

    public function test_outstanding_requirements_are_one_row_per_document_for_temporary_learners(): void
    {
        $student = $this->learner([
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
            'source' => Student::SOURCE_IMPORT,
        ]);
        foreach (['psa', 'photo'] as $key) {
            AdmissionDocument::create([
                'student_id' => $student->id,
                'doc_key' => $key,
                'status' => AdmissionDocument::PENDING,
                'source' => AdmissionDocument::SOURCE_IMPORT,
            ]);
        }

        $report = EnrollmentReporter::build(null, EnrollmentReporter::REQUIREMENTS, SchoolCalendar::activeAcademicYear());

        $this->assertFalse($report['empty']);
        $this->assertCount(2, $report['rows']);
        $this->assertSame(['Batch Import', 'Batch Import'], array_column($report['rows'], 7));
        $this->assertSame('2', $report['summary'][0]['value']);
        $this->assertSame(1, collect(EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear())['rows'])
            ->filter(fn (array $row) => $row[0] === 'Grand Total')->sum(fn (array $row) => (int) $row[3]));
    }

    public function test_pipeline_counts_applications_and_resubmission_under_pending_review(): void
    {
        $this->application(['resubmission' => true]);
        $this->application(['is_walk_in' => true, 'review_status' => AdmissionApplication::REVIEW_AWAITING_PAYMENT]);
        $this->application(['review_status' => AdmissionApplication::REVIEW_REJECTED]);

        $report = EnrollmentReporter::build(null, EnrollmentReporter::PIPELINE, SchoolCalendar::activeAcademicYear());
        $pending = collect($report['rows'])->firstWhere(0, AdmissionApplication::REVIEW_STATUSES[AdmissionApplication::REVIEW_PENDING]);
        $awaiting = collect($report['rows'])->firstWhere(0, AdmissionApplication::REVIEW_STATUSES[AdmissionApplication::REVIEW_AWAITING_PAYMENT]);

        $this->assertSame('1', $pending[1]);
        $this->assertSame('1', $awaiting[3]);
        $this->assertSame('1', $report['panels'][1]['rows'][0][0]);
        $this->assertSame('3', $report['summary'][0]['value']);
        $this->assertStringContainsString('never enrolled learners', $report['note_line']);
    }

    public function test_school_head_is_scoped_and_only_sees_finalized_sections(): void
    {
        $head = $this->user('school_head', 'Scoped Principal');
        SchoolHeadScope::assign($head, 'jhs');
        $final = Section::create([
            'academic_year' => SchoolCalendar::activeAcademicYear(),
            'grade_level' => 'Grade 8',
            'name' => 'Final',
            'capacity' => 30,
            'is_finalized' => true,
        ]);
        $draft = Section::create([
            'academic_year' => SchoolCalendar::activeAcademicYear(),
            'grade_level' => 'Grade 8',
            'name' => 'Draft',
            'capacity' => 30,
            'is_finalized' => false,
        ]);
        $this->learner(['grade_level' => 'Grade 8', 'section_id' => $draft->id]);
        $this->learner(['grade_level' => 'Grade 3']);

        $this->actingAs($head)->getJson('/school-head/reports/metadata')
            ->assertOk()
            ->assertJsonPath('scope_label', 'Junior High School')
            ->assertJsonMissing(['label' => $draft->displayName().' (Draft)'])
            ->assertJsonFragment(['label' => $final->displayName()]);
        $this->actingAs($head)->getJson('/school-head/reports/enrollment-summary/data?grade_level=Grade%203')
            ->assertNotFound();

        $report = EnrollmentReporter::build($head, EnrollmentReporter::OCCUPANCY, SchoolCalendar::activeAcademicYear());
        $this->assertCount(1, $report['rows']);
        $this->assertSame('School Head reports list finalized sections only.', $report['note_line']);
        $this->assertSame(1, $report['totals']['in_draft']);
        $this->assertSame(0, $report['totals']['unassigned']);
        $this->assertSame(0, $report['totals']['in_finalized']);

        $registrarReport = EnrollmentReporter::build(null, EnrollmentReporter::OCCUPANCY, SchoolCalendar::activeAcademicYear());
        $this->assertCount(2, $registrarReport['rows']);
        $this->assertSame('Draft', collect($registrarReport['rows'])->firstWhere(10, 'Draft')[10]);
        $this->assertSame('Draft', collect($registrarReport['section_rows'])->firstWhere('state', 'Draft')['state']);
    }

    public function test_unassigned_school_head_sees_the_whole_school_and_report_names_the_band_scope(): void
    {
        $head = $this->user('school_head');
        $this->learner(['grade_level' => 'Grade 2']);
        $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);

        $this->actingAs($head)->getJson('/school-head/reports/metadata')
            ->assertOk()
            ->assertJsonPath('scope_label', 'Whole school')
            ->assertJsonFragment(['grade_levels' => [
                'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
                'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12',
            ]]);
        $report = EnrollmentReporter::build($head, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear());
        $this->assertSame('Whole school', $report['scope_label']);
    }

    public function test_section_occupancy_is_printable_when_unplaced_learners_are_the_report_data(): void
    {
        $registrar = $this->user('registrar');
        $this->learner(['grade_level' => 'Grade 2']);
        Section::create([
            'academic_year' => SchoolCalendar::activeAcademicYear(),
            'grade_level' => 'Grade 2',
            'name' => 'Empty QA Section',
            'capacity' => 30,
            'is_finalized' => false,
        ]);

        $report = EnrollmentReporter::build(null, EnrollmentReporter::OCCUPANCY, SchoolCalendar::activeAcademicYear());

        $this->assertFalse($report['empty']);
        $this->assertSame('1', $report['summary'][1]['value']);
        $emptySection = collect($report['section_rows'])->firstWhere('section', 'Empty QA Section');
        $this->assertContains('Empty section', $emptySection['flags']);
        $this->assertNotContains('Below finalize minimum', $emptySection['flags']);
        $this->actingAs($registrar)->getJson('/registrar/reports/section-occupancy/data')
            ->assertOk()
            ->assertJsonPath('report.empty', false)
            ->assertJsonPath('report.summary.1.value', '1');
        $this->actingAs($registrar)->get('/registrar/reports/section-occupancy/print')
            ->assertOk()
            ->assertSee('Empty section')
            ->assertSee('Empty QA Section')
            ->assertSee('needs 20 more');
    }

    public function test_report_datasets_keep_natural_grade_order(): void
    {
        $grade12 = $this->learner([
            'grade_level' => 'Grade 12',
            'strand' => 'STEM',
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
            'source' => Student::SOURCE_IMPORT,
        ]);
        $grade11 = $this->learner([
            'grade_level' => 'Grade 11',
            'strand' => 'HUMSS',
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
            'source' => Student::SOURCE_IMPORT,
        ]);
        $grade7 = $this->learner([
            'grade_level' => 'Grade 7',
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
            'source' => Student::SOURCE_IMPORT,
        ]);

        foreach ([$grade12, $grade11, $grade7] as $student) {
            AdmissionDocument::create([
                'student_id' => $student->id,
                'doc_key' => 'psa',
                'status' => AdmissionDocument::PENDING,
                'source' => AdmissionDocument::SOURCE_IMPORT,
            ]);
        }
        foreach ([
            ['Grade 12', 'Twelve'],
            ['Grade 11', 'Eleven'],
            ['Grade 7', 'Seven'],
        ] as [$grade, $name]) {
            $section = Section::create([
                'academic_year' => SchoolCalendar::activeAcademicYear(),
                'grade_level' => $grade,
                'name' => $name,
                'capacity' => 30,
                'is_finalized' => true,
            ]);
            Student::where('grade_level', $grade)->update(['section_id' => $section->id]);
        }

        $year = SchoolCalendar::activeAcademicYear();
        $occupancy = EnrollmentReporter::build(null, EnrollmentReporter::OCCUPANCY, $year);
        $requirements = EnrollmentReporter::build(null, EnrollmentReporter::REQUIREMENTS, $year);
        $clearance = SchoolHeadReporter::build(null, SchoolHeadReporter::CLEARANCE, $year);
        $academic = SchoolHeadReporter::build(null, SchoolHeadReporter::ACADEMIC, $year);

        $this->assertSame(
            ['Grade 7', 'Grade 11', 'Grade 12'],
            array_column($occupancy['section_rows'], 'grade'),
        );
        $this->assertSame(
            ['Grade 7', 'Grade 11', 'Grade 12'],
            array_column($requirements['rows'], 2),
        );
        $this->assertSame(
            ['Grade 7', 'Grade 11', 'Grade 12'],
            array_column($clearance['learner_rows_all'], 'grade'),
        );
        $this->assertSame(
            ['Grade 7', 'Grade 11', 'Grade 12'],
            collect($academic['learner_rows'])->pluck('grade')->unique()->values()->all(),
        );
    }

    public function test_clearance_buckets_distinguish_holds_from_pending_and_reconcile_by_office(): void
    {
        $held = $this->learner(['grade_level' => 'Grade 7']);
        $awaiting = $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);
        $dropped = $this->learner([
            'grade_level' => 'Grade 9',
            'student_status' => Student::DROPPED,
        ]);

        foreach (SchoolHeadClearance::precedingOffices() as $office => $label) {
            StudentClearance::create([
                'student_id' => $held->id,
                'academic_year' => $held->academic_year,
                'department' => $office,
                'status' => StudentClearance::CLEARED,
            ]);
        }
        StudentClearance::create([
            'student_id' => $held->id,
            'academic_year' => $held->academic_year,
            'department' => SchoolHeadClearance::DEPARTMENT,
            'status' => StudentClearance::UNCLEARED,
            'reason' => 'Manual sign-off hold',
        ]);

        $report = SchoolHeadReporter::build(null, SchoolHeadReporter::CLEARANCE, SchoolCalendar::activeAcademicYear());

        $this->assertSame(2, $report['totals']['learners']);
        $this->assertSame(1, $report['totals']['on_hold']);
        $this->assertSame(1, $report['totals']['awaiting']);
        $this->assertSame(0, $report['totals']['ready']);
        $this->assertSame(0, $report['totals']['cleared']);
        $this->assertSame(1, $report['by_office']['final']['on_hold']);
        $this->assertSame(1, $report['by_office']['final']['pending']);
        $this->assertSame(2, $report['by_office']['final']['cleared']
            + $report['by_office']['final']['on_hold']
            + $report['by_office']['final']['pending']);
        $heldRow = collect($report['learner_rows_all'])->firstWhere('student_no', $held->student_no);
        $awaitingRow = collect($report['learner_rows_all'])->firstWhere('student_no', $awaiting->student_no);
        $this->assertStringContainsString('On hold: School Head - Manual sign-off hold', $heldRow['outstanding']);
        $this->assertSame(1, substr_count($awaitingRow['outstanding'], 'All 6 offices pending'));
        $this->assertSame('Term 1 (assumed: term dates not set)', $awaitingRow['cycle']);
        $this->assertNotContains($dropped->student_no, array_column($report['learner_rows_all'], 'student_no'));
        $this->assertTrue($report['reconciliation']['ok']);
        $this->assertArrayNotHasKey('confidential_notes', $report);
        $this->assertArrayNotHasKey('sessions', $report['learner_rows_all'][0]);

        $this->actingAs($this->user('registrar'))->get('/registrar/reports/clearance/print')
            ->assertOk()
            ->assertSee('Term 1 (assumed: term dates not set)')
            ->assertSee('All 6 offices pending');
        $this->get('/registrar/reports/clearance/excel')->assertOk();
    }

    public function test_empty_report_returns_a_422_and_names_its_producer(): void
    {
        $registrar = $this->user('registrar');
        $this->actingAs($registrar)->getJson('/registrar/reports/enrollment-summary/pdf')
            ->assertStatus(422)
            ->assertJsonPath('empty', true)
            ->assertJsonPath('title', 'Enrollment Summary')
            ->assertJsonFragment(['message' => 'No learners are registered for this active school year within this report scope. The Registrar creates the student records through enrollment or learner import.']);
    }

    public function test_report_generation_is_audited_and_pdf_falls_back_to_printable_page(): void
    {
        $registrar = $this->user('registrar');
        $student = $this->learner();
        $this->instance(PdfRenderer::class, Mockery::mock(PdfRenderer::class, function ($mock) {
            $mock->shouldReceive('available')->once()->andReturn(false);
            $mock->shouldReceive('render')->never();
        }));

        $response = $this->actingAs($registrar)
            ->getJson('/registrar/reports/enrollment-summary/pdf?grade_level=Grade%204')
            ->assertStatus(422)
            ->assertJsonPath('empty', false)
            ->assertJsonPath('message', 'Chromium is unavailable on this server. Opening the printable version — use your browser\'s Print dialog to save it as a PDF.');
        $this->assertStringContainsString('/registrar/reports/enrollment-summary/print', $response->json('fallback'));

        $fallback = $response->json('fallback');
        $printUrl = parse_url($fallback, PHP_URL_PATH).'?'.parse_url($fallback, PHP_URL_QUERY);
        $this->get($printUrl)->assertOk()
            ->assertSee('Enrollment Summary')
            ->assertSee('Counted live')
            ->assertSee('Sex recorded for all learners')
            ->assertSee('1 enrolled + 0 left = 1 registered this year');
        $this->assertDatabaseHas('audit_logs', [
            'kind' => 'reports',
            'action' => 'Registrar report generated — Enrollment Summary (2 rows)',
        ]);
    }

    public function test_not_classified_reconciles_without_guessing_and_admission_sets_a_type(): void
    {
        $unclassified = $this->learner(['enrollment_type' => null]);
        $this->learner(['enrollment_type' => Student::TYPE_CONTINUING]);

        $report = EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear());
        $typePanel = collect($report['summary_panels'])->firstWhere('key', 'enrollment_type');
        $notClassified = collect($typePanel['rows'])->firstWhere('key', 'not_classified');
        $typeTotal = collect($typePanel['rows'])->firstWhere('key', 'total');

        $this->assertNull($unclassified->fresh()->enrollment_type);
        $this->assertSame(1, $notClassified['count']);
        $this->assertSame(2, $typeTotal['count']);
        $this->assertTrue($report['reconciliation']['ok']);

        $application = AdmissionApplication::create([
            'google_id' => 'enrollment-type-google',
            'google_email' => 'enrollment-type@gmail.com',
            'guardian_email' => 'enrollment-type@gmail.com',
            'first_name' => 'Nina',
            'last_name' => 'Reyes',
            'lrn' => '123456789991',
            'grade_level' => 'jhs',
            'applicant_type' => 'transferee',
            'gender' => 'Female',
            'last_grade_completed' => 'Grade 7',
            'prev_school_name' => 'Imus Institute',
            'academic_year' => SchoolCalendar::activeAcademicYear(),
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            'reference_code' => 'MMSC-2026-07991',
            'submitted_at' => now(),
        ]);
        AdmissionEnroller::enroll($application, Student::OFFICIALLY_ENROLLED);

        $this->assertSame(
            Student::TYPE_TRANSFEREE,
            Student::where('admission_application_id', $application->id)->sole()->enrollment_type,
        );
    }

    public function test_summary_band_and_strand_subtotals_and_percentages_reconcile(): void
    {
        $this->learner(['grade_level' => 'Grade 4']);
        $this->learner(['grade_level' => 'Grade 8']);
        $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);
        $this->learner(['grade_level' => 'Grade 11', 'strand' => 'stem']);
        $this->learner(['grade_level' => 'Grade 12', 'strand' => 'HUMSS']);

        $report = EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear(), [
            'hide_empty_grades' => false,
        ]);
        $rows = collect($report['summary_rows']);
        $gradeEleven = $rows->first(fn (array $row) => $row['kind'] === 'grade' && $row['label'] === 'Grade 11');
        $stem = $rows->first(fn (array $row) => $row['kind'] === 'strand'
            && $row['grade_level'] === 'Grade 11' && $row['label'] === 'STEM');
        $gradeTwelve = $rows->first(fn (array $row) => $row['kind'] === 'grade' && $row['label'] === 'Grade 12');
        $humss = $rows->first(fn (array $row) => $row['kind'] === 'strand'
            && $row['grade_level'] === 'Grade 12' && $row['label'] === 'HUMSS');
        $grand = $rows->firstWhere('kind', 'grand_total');
        $bandRows = $rows->where('kind', 'band_total');
        $gradeRows = $rows->where('kind', 'grade');

        $this->assertSame($stem['enrolled'], $gradeEleven['enrolled']);
        $this->assertSame($humss['enrolled'], $gradeTwelve['enrolled']);
        $this->assertSame(5, $grand['enrolled']);
        $this->assertSame($grand['enrolled'], $bandRows->sum('enrolled'));
        $this->assertEqualsWithDelta(100.0, $gradeRows->sum('percent'), 0.6);
        $this->assertEqualsWithDelta(100.0, $bandRows->sum('percent'), 0.2);
        $this->assertTrue($report['reconciliation']['ok']);

        $bands = [
            'Elementary subtotal' => ['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'],
            'Junior High subtotal' => ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10'],
            'Senior High subtotal' => ['Grade 11', 'Grade 12'],
        ];
        foreach ($bands as $label => $grades) {
            $bandRow = $rows->first(fn (array $row) => $row['kind'] === 'band_total' && $row['label'] === $label);
            $expected = $rows->filter(fn (array $row) => $row['kind'] === 'grade' && in_array($row['label'], $grades, true))
                ->sum('enrolled');
            $this->assertSame($expected, $bandRow['enrolled']);
        }
    }

    public function test_a_reconciliation_mismatch_is_shown_and_audited_as_a_warning(): void
    {
        $this->learner(['grade_level' => 'Grade 13']);

        $response = $this->actingAs($this->user('registrar'))
            ->getJson('/registrar/reports/enrollment-summary/data')
            ->assertOk()
            ->assertJsonPath('report.reconciliation.ok', false)
            ->assertJsonPath('report.empty', false);

        $this->assertStringContainsString('Grade table grand total', implode(' ', $response->json('report.reconciliation.errors')));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'Enrollment Summary reconciliation failed',
            'severity' => 'warning',
        ]);
    }

    public function test_drilldown_matches_left_and_enrollment_cells_and_exposes_only_audit_fields(): void
    {
        $this->learner([
            'grade_level' => 'Grade 4',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'gender' => 'Male',
            'enrollment_type' => Student::TYPE_CONTINUING,
        ]);
        $this->learner([
            'grade_level' => 'Grade 4',
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
            'gender' => 'Female',
            'enrollment_type' => null,
        ]);
        $this->learner([
            'grade_level' => 'Grade 4',
            'student_status' => Student::TRANSFERRED_OUT,
        ]);
        $report = EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear());

        $official = $this->actingAs($this->user('registrar'))
            ->getJson('/registrar/reports/enrollment-summary/learners?grade_level=Grade%204&enrollment_status=officially_enrolled')
            ->assertOk()
            ->assertJsonPath('count', 1);
        $left = $this->getJson('/registrar/reports/enrollment-summary/learners?grade_level=Grade%204&student_status=transferred_out')
            ->assertOk()
            ->assertJsonPath('count', 1);
        $male = $this->getJson('/registrar/reports/enrollment-summary/learners?grade_level=Grade%204&gender=male')
            ->assertOk()
            ->assertJsonPath('count', 1);
        $unclassified = $this->getJson('/registrar/reports/enrollment-summary/learners?grade_level=Grade%204&enrollment_type=__not_classified')
            ->assertOk()
            ->assertJsonPath('count', 1);

        $this->assertSame(
            collect($report['summary_rows'])->first(fn (array $row) => $row['kind'] === 'grade' && $row['label'] === 'Grade 4')['official'],
            $official->json('count'),
        );
        $this->assertSame(
            collect($report['summary_rows'])->first(fn (array $row) => $row['kind'] === 'grade' && $row['label'] === 'Grade 4')['male'],
            $male->json('count'),
        );
        $this->assertSame(Student::STUDENT_STATUS_LABELS[Student::TRANSFERRED_OUT], $left->json('learners.0.student_status'));
        $this->assertSame(1, $unclassified->json('count'));
        $this->assertArrayNotHasKey('lrn', $official->json('learners.0'));
        $this->assertArrayNotHasKey('guardian_email', $official->json('learners.0'));
        $this->assertArrayNotHasKey('guardian_mobile', $official->json('learners.0'));
        $this->assertArrayNotHasKey('clearance', $official->json('learners.0'));
    }

    public function test_school_head_drilldown_is_band_scoped_and_has_a_constant_query_count(): void
    {
        $head = $this->user('school_head');
        SchoolHeadScope::assign($head, 'jhs');
        $student = $this->learner(['grade_level' => 'Grade 8']);
        $this->learner(['grade_level' => 'Grade 3']);

        $this->actingAs($head)
            ->getJson('/school-head/reports/enrollment-summary/learners?grade_level=Grade%203')
            ->assertNotFound();

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });
        $result = EnrollmentReporter::drilldown($head, SchoolCalendar::activeAcademicYear(), [
            'grade_level' => 'Grade 8',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
        ]);
        $this->assertSame(1, $result['count']);
        $this->assertSame($student->student_no, $result['learners'][0]['student_no']);
        $this->assertLessThanOrEqual(3, $queries);
        $this->assertArrayNotHasKey('lrn', $result['learners'][0]);
        $this->assertArrayNotHasKey('guardian_email', $result['learners'][0]);
    }

    public function test_hide_empty_grades_changes_rows_without_changing_totals_and_excel_uses_numeric_totals(): void
    {
        $this->learner(['grade_level' => 'Grade 4']);
        $visibleEmpty = EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear(), [
            'hide_empty_grades' => false,
        ]);
        $hiddenEmpty = EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear(), [
            'hide_empty_grades' => true,
        ]);

        $this->assertGreaterThan(count($hiddenEmpty['summary_rows']), count($visibleEmpty['summary_rows']));
        $this->assertSame($visibleEmpty['totals'], $hiddenEmpty['totals']);
        $this->assertNotContains('Senior High', array_column($hiddenEmpty['summary_rows'], 'label'));
        $this->assertContains('Elementary', array_column($visibleEmpty['summary_rows'], 'label'));

        $path = EnrollmentReportExcelExporter::make($hiddenEmpty);
        try {
            $book = IOFactory::load($path);
            $sheet = $book->getSheetByName('Summary');
            $totalRow = null;
            $gradeRows = [];
            for ($row = 1; $row <= $sheet->getHighestRow(); $row++) {
                if (preg_match('/^Grade (?:[1-9]|1[0-2])$/', (string) $sheet->getCell('A'.$row)->getValue())) {
                    $gradeRows[] = (string) $sheet->getCell('A'.$row)->getValue();
                }
                if ($sheet->getCell('A'.$row)->getValue() === 'Grand Total') {
                    $totalRow = $row;
                    break;
                }
            }
            $this->assertNotNull($totalRow);
            $this->assertStringStartsWith('=SUM(', $sheet->getCell('D'.$totalRow)->getValue());
            $this->assertEquals(1, $sheet->getCell('D'.$totalRow)->getCalculatedValue());
            $this->assertCount(12, $gradeRows);
            $this->assertSame('1', $this->cachedCellValue($path, 1, 'D'.$totalRow));
        } finally {
            @unlink($path);
        }
    }

    public function test_report_timestamps_and_filenames_use_manila_display_time(): void
    {
        $this->travelTo(Carbon::create(2026, 11, 14, 3, 0, 5, 'UTC'));
        $registrar = $this->user('registrar', 'Ana Reyes');
        $this->actingAs($registrar);
        $this->learner();

        $expected = 'Nov 14, 2026 - 11:00:05 AM PHT';
        $report = EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear());
        $this->assertSame($expected, $report['counted_at']);

        $this->getJson('/registrar/reports/enrollment-summary/data')
            ->assertOk()
            ->assertJsonPath('report.counted_at', $expected);
        $this->get('/registrar/reports/enrollment-summary/print')
            ->assertOk()
            ->assertSee($expected);

        $path = EnrollmentReportExcelExporter::make($report);
        try {
            $book = IOFactory::load($path);
            $this->assertSame($expected, $book->getSheetByName('Summary')->getCell('B5')->getValue());
            $this->assertSame('Ana Reyes', $book->getProperties()->getCreator());
            $archive = new \ZipArchive;
            $this->assertTrue($archive->open($path));
            $properties = $archive->getFromName('docProps/core.xml');
            $archive->close();
            $this->assertStringContainsString('2026-11-14T11:00:05+08:00', $properties);
        } finally {
            @unlink($path);
        }

        $response = $this->get('/registrar/reports/enrollment-summary/excel');
        $response->assertOk();
        $this->assertStringContainsString(
            'MMSC-Enrollment-Summary-2026-2027-whole-school-2026-11-14.xlsx',
            $response->headers->get('content-disposition'),
        );
        $this->travelBack();
    }

    public function test_summary_uses_dashes_for_zero_denominator_percentages_and_blank_signatures(): void
    {
        config([
            'mmsc.school.registrar_name' => '',
            'mmsc.school.principal_name' => '',
        ]);
        $registrar = $this->user('registrar', 'Ana Reyes');
        $this->actingAs($registrar);
        $this->learner(['grade_level' => 'Grade 8']);

        $report = EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear(), [
            'hide_empty_grades' => false,
        ]);
        $elementary = collect($report['summary_rows'])->firstWhere('kind', 'band_total');
        $left = collect($report['summary_panels'])->firstWhere('key', 'left');
        $this->assertNull($elementary['percent']);
        $this->assertNull($left['rows'][0]['percent']);
        $this->assertSame('1 learners have no enrollment type on record.', $report['not_classified_note']);

        $this->get('/registrar/reports/enrollment-summary/print?hide_empty_grades=0')
            ->assertOk()
            ->assertSee('—')
            ->assertSee('1 learners have no enrollment type on record.')
            ->assertSee('Ana Reyes')
            ->assertDontSee('REGISTRAR NAME')
            ->assertDontSee('PRINCIPAL NAME')
            ->assertSee('Noted by · School Head');
    }

    public function test_summary_workbook_has_numeric_zeros_formulas_cached_values_and_checks(): void
    {
        $this->learner(['grade_level' => 'Grade 4', 'gender' => 'Male', 'enrollment_type' => null]);
        $this->learner(['grade_level' => 'Grade 12', 'gender' => 'Male']);
        $report = EnrollmentReporter::build(null, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear(), [
            'hide_empty_grades' => true,
        ]);

        $path = EnrollmentReportExcelExporter::make($report);
        try {
            $formulaBook = IOFactory::load($path);
            $summary = $formulaBook->getSheetByName('Summary');
            $gradeRows = [];
            $bandRows = [];
            $grandRow = null;
            for ($row = 9; $row <= $summary->getHighestRow(); $row++) {
                $label = (string) $summary->getCell('A'.$row)->getValue();
                if (preg_match('/^Grade (?:[1-9]|1[0-2])$/', $label)) {
                    $gradeRows[$label] = $row;
                } elseif (str_ends_with($label, 'subtotal')) {
                    $bandRows[$label] = $row;
                } elseif ($label === 'Grand Total') {
                    $grandRow = $row;
                }
            }
            $this->assertCount(12, $gradeRows);
            $this->assertStringStartsWith('=SUM(', $summary->getCell('D'.$bandRows['Elementary subtotal'])->getValue());
            $this->assertStringStartsWith('=SUM(', $summary->getCell('D'.$grandRow)->getValue());
            $this->assertStringStartsWith('=COUNTIFS(', $summary->getCell('E'.$gradeRows['Grade 4'])->getValue());
            $this->assertStringStartsWith('=COUNTIFS(', $summary->getCell('F'.$gradeRows['Grade 12'])->getValue());

            $this->assertSame('1', $this->cachedCellValue($path, 1, 'D'.$bandRows['Elementary subtotal']));
            $this->assertSame('0', $this->cachedCellValue($path, 1, 'C'.$gradeRows['Grade 7']));
            $this->assertSame('0', $this->cachedCellValue($path, 1, 'F'.$gradeRows['Grade 12']));
            $this->assertSame((string) $report['totals']['enrolled'], $this->cachedCellValue($path, 1, 'D'.$grandRow));

            $learners = $formulaBook->getSheetByName('Learners');
            $this->assertSame($report['totals']['enrolled'], $learners->getHighestRow() - 8);
            $this->assertNotContains('LRN', $learners->rangeToArray('A8:J8')[0]);
            $checks = $formulaBook->getSheetByName('Checks');
            for ($row = 9; $row <= $checks->getHighestRow(); $row++) {
                $this->assertSame('OK', $checks->getCell('D'.$row)->getCalculatedValue());
                $this->assertSame('OK', $this->cachedCellValue($path, 4, 'D'.$row));
            }
        } finally {
            @unlink($path);
        }

        $report['totals']['enrolled']++;
        $mismatchPath = EnrollmentReportExcelExporter::make($report);
        try {
            $checks = IOFactory::load($mismatchPath)->getSheetByName('Checks');
            $this->assertSame('MISMATCH', $checks->getCell('D9')->getCalculatedValue());
            $this->assertSame('MISMATCH', $this->cachedCellValue($mismatchPath, 4, 'D9'));
        } finally {
            @unlink($mismatchPath);
        }
    }

    public function test_school_head_workbook_contains_only_scoped_finalized_learners(): void
    {
        $head = $this->user('school_head', 'Scoped Principal');
        SchoolHeadScope::assign($head, 'jhs');
        $final = Section::create([
            'academic_year' => SchoolCalendar::activeAcademicYear(),
            'grade_level' => 'Grade 8',
            'name' => 'Final',
            'capacity' => 30,
            'is_finalized' => true,
        ]);
        $draft = Section::create([
            'academic_year' => SchoolCalendar::activeAcademicYear(),
            'grade_level' => 'Grade 8',
            'name' => 'Draft',
            'capacity' => 30,
            'is_finalized' => false,
        ]);
        $this->learner(['grade_level' => 'Grade 8', 'section_id' => $final->id]);
        $this->learner(['grade_level' => 'Grade 8', 'section_id' => $draft->id]);
        $this->learner(['grade_level' => 'Grade 3']);

        $report = EnrollmentReporter::build($head, EnrollmentReporter::SUMMARY, SchoolCalendar::activeAcademicYear());
        $path = EnrollmentReportExcelExporter::make($report, $head);
        try {
            $book = IOFactory::load($path);
            $learners = $book->getSheetByName('Learners');
            $this->assertSame(1, $learners->getHighestRow() - 8);
            $this->assertSame('RPT-00001', $learners->getCell('A9')->getValue());
            $grandRow = $this->findLabelRow($book->getSheetByName('Summary'), 'Grand Total');
            $this->assertSame(1, $book->getSheetByName('Summary')->getCell('D'.$grandRow)->getCalculatedValue());
            $this->assertStringContainsString('Finalized sections only', (string) $book->getSheetByName('Summary')->getCell('B6')->getValue());
        } finally {
            @unlink($path);
        }
    }

    private function findLabelRow(Worksheet $sheet, string $label): int
    {
        for ($row = 1; $row <= $sheet->getHighestRow(); $row++) {
            if ($sheet->getCell('A'.$row)->getValue() === $label) {
                return $row;
            }
        }

        $this->fail('Missing row '.$label);
    }

    private function cachedCellValue(string $path, int $worksheetNumber, string $coordinate): string
    {
        $archive = new \ZipArchive;
        $this->assertTrue($archive->open($path));
        $xml = $archive->getFromName('xl/worksheets/sheet'.$worksheetNumber.'.xml');
        $archive->close();
        $this->assertIsString($xml);
        $cellPattern = '/<c\b[^>]*\br="'.preg_quote($coordinate, '/').'"[^>]*>(.*?)<\/c>/s';
        $this->assertSame(1, preg_match($cellPattern, $xml, $cell));
        $this->assertSame(1, preg_match('/<v>(.*?)<\/v>/s', $cell[1], $value));

        return html_entity_decode($value[1], ENT_QUOTES | ENT_XML1);
    }

    public function test_excel_download_returns_a_binary_file_response_for_both_report_portals(): void
    {
        $this->learner(['grade_level' => 'Grade 4']);
        $temporary = $this->learner([
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
            'source' => Student::SOURCE_IMPORT,
        ]);
        AdmissionDocument::create([
            'student_id' => $temporary->id,
            'doc_key' => 'psa',
            'status' => AdmissionDocument::PENDING,
            'source' => AdmissionDocument::SOURCE_IMPORT,
        ]);

        foreach ([
            ['role' => 'registrar', 'path' => 'registrar'],
            ['role' => 'school_head', 'path' => 'school-head'],
        ] as $portal) {
            foreach ([EnrollmentReporter::SUMMARY, EnrollmentReporter::REQUIREMENTS] as $report) {
                $response = $this->actingAs($this->user($portal['role']))
                    ->get('/'.$portal['path'].'/reports/'.$report.'/excel');
                $response->assertOk()
                    ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                $this->assertInstanceOf(
                    BinaryFileResponse::class,
                    $response->baseResponse
                );

                $path = $response->baseResponse->getFile()->getPathname();
                try {
                    $sheet = IOFactory::load($path)->getActiveSheet();
                    $this->assertSame(
                        EnrollmentReporter::definitions()[$report]['label'],
                        $sheet->getCell('A2')->getValue()
                    );
                    if ($report === EnrollmentReporter::SUMMARY) {
                        $gradeRow = null;
                        $totalRow = null;
                        for ($row = 1; $row <= $sheet->getHighestRow(); $row++) {
                            if ($sheet->getCell('A'.$row)->getValue() === 'Grade 4') {
                                $gradeRow = $row;
                            }
                            if ($sheet->getCell('A'.$row)->getValue() === 'Grand Total') {
                                $totalRow = $row;
                            }
                        }
                        $this->assertNotNull($gradeRow);
                        $this->assertNotNull($totalRow);
                        $this->assertStringStartsWith('=SUM(', $sheet->getCell('D'.$gradeRow)->getValue());
                        $this->assertStringStartsWith('=SUM(', $sheet->getCell('D'.$totalRow)->getValue());
                        $expectedEnrolled = $portal['role'] === 'school_head' ? 0 : 2;
                        $this->assertSame((string) $expectedEnrolled, $this->cachedCellValue($path, 1, 'D'.$gradeRow));
                        $this->assertSame((string) $expectedEnrolled, $this->cachedCellValue($path, 1, 'D'.$totalRow));
                    }
                } finally {
                    @unlink($path);
                }
            }
        }
    }

    public function test_registrar_cannot_request_school_head_exception_report(): void
    {
        $this->actingAs($this->user('registrar'))
            ->getJson('/registrar/reports/exception-approval/data')
            ->assertNotFound();
    }

    public function test_each_enrollment_dataset_has_a_constant_query_count(): void
    {
        $learner = $this->learner(['enrollment_status' => Student::TEMPORARILY_ENROLLED]);
        AdmissionDocument::create([
            'student_id' => $learner->id,
            'doc_key' => 'psa',
            'status' => AdmissionDocument::PENDING,
            'source' => AdmissionDocument::SOURCE_IMPORT,
        ]);
        $this->application();
        Section::create([
            'academic_year' => SchoolCalendar::activeAcademicYear(),
            'grade_level' => 'Grade 4',
            'name' => 'Query Count',
            'capacity' => 30,
            'is_finalized' => false,
        ]);
        $head = $this->user('school_head');

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });
        foreach (array_keys(EnrollmentReporter::definitions()) as $key) {
            $before = $queries;
            EnrollmentReporter::build(null, $key, SchoolCalendar::activeAcademicYear());
            $this->assertLessThanOrEqual(15, $queries - $before, "{$key} issued ".($queries - $before).' queries');
        }
        foreach (SchoolHeadReporter::keys() as $key) {
            $before = $queries;
            SchoolHeadReporter::build($head, $key, SchoolCalendar::activeAcademicYear());
            $this->assertLessThanOrEqual(15, $queries - $before, "{$key} issued ".($queries - $before).' queries');
        }
    }

    public function test_registrar_reports_reuse_the_school_head_clearance_datasets_without_exception_report(): void
    {
        $metadata = $this->actingAs($this->user('registrar'))->getJson('/registrar/reports/metadata')->assertOk();
        $groups = $metadata->json('groups');
        $keys = collect($groups)->flatMap(fn (array $group) => collect($group['reports'])->pluck('key'))->all();

        $this->assertContains(SchoolHeadReporter::CLEARANCE, $keys);
        $this->assertContains(SchoolHeadReporter::WITHDRAWAL, $keys);
        $this->assertContains(SchoolHeadReporter::ACADEMIC, $keys);
        $this->assertNotContains(SchoolHeadReporter::EXCEPTION, $keys);
    }

    public function test_report_metadata_limits_filters_and_describes_the_pdf_fallback(): void
    {
        $this->instance(PdfRenderer::class, Mockery::mock(PdfRenderer::class, function ($mock) {
            $mock->shouldReceive('available')->twice()->andReturn(false);
            $mock->shouldReceive('render')->never();
        }));

        $registrarMetadata = $this->actingAs($this->user('registrar'))
            ->getJson('/registrar/reports/metadata')
            ->assertOk()
            ->assertJsonPath('pdf_available', false);
        $schoolHeadMetadata = $this->actingAs($this->user('school_head'))
            ->getJson('/school-head/reports/metadata')
            ->assertOk()
            ->assertJsonPath('pdf_available', false);

        $expectedFilters = [
            'enrollment-summary' => ['grade_level', 'strand', 'section', 'status', 'hide_empty_grades'],
            'section-occupancy' => ['grade_level', 'strand', 'section', 'status'],
            'outstanding-requirements' => ['grade_level', 'strand', 'section'],
            'admission-pipeline' => ['grade_level', 'strand', 'status'],
            'clearance' => ['grade_level', 'strand', 'section', 'status', 'only_holds', 'show_all'],
            'withdrawal' => ['grade_level', 'strand', 'section', 'status'],
            'academic' => ['grade_level', 'strand', 'section', 'show_all'],
            'exception' => ['grade_level', 'strand'],
        ];
        $registrarReports = collect($registrarMetadata->json('groups'))
            ->flatMap(fn (array $group) => $group['reports'])
            ->keyBy('key');
        $schoolHeadReports = collect($schoolHeadMetadata->json('groups'))
            ->flatMap(fn (array $group) => $group['reports'])
            ->keyBy('key');

        foreach (array_diff_key($expectedFilters, ['exception' => true]) as $key => $filters) {
            $this->assertSame($filters, $registrarReports[$key]['filters']);
        }
        foreach ($expectedFilters as $key => $filters) {
            $this->assertSame($filters, $schoolHeadReports[$key]['filters']);
        }
        $this->assertSame('All clearance states', $registrarReports['clearance']['status_label']);
        $this->assertSame('All record statuses', $registrarReports['withdrawal']['status_label']);

        $this->actingAs($this->user('registrar'))->get('/registrar')
            ->assertOk()
            ->assertSee('Open printable')
            ->assertSee('use Print / Save as PDF')
            ->assertSee("reportPreview.key === '".SchoolHeadReporter::ACADEMIC."'", false)
            ->assertDontSee('PDF rendering is not available');
        $this->actingAs($this->user('school_head'))->get('/school-head')
            ->assertOk()
            ->assertSee('Open printable')
            ->assertSee('use Print / Save as PDF')
            ->assertSee("reportPreview.key === '".SchoolHeadReporter::ACADEMIC."'", false)
            ->assertSee("this.reportChoice === '".SchoolHeadReporter::ACADEMIC."'", false)
            ->assertDontSee('PDF rendering is not available');
    }

    public function test_enrollment_report_content_omits_marks_money_and_quarter_vocabulary(): void
    {
        $this->learner();
        foreach (array_keys(EnrollmentReporter::definitions()) as $key) {
            $report = EnrollmentReporter::build(null, $key, SchoolCalendar::activeAcademicYear());
            $content = strtolower(json_encode($report));
            $this->assertStringNotContainsString('average', $content);
            $this->assertStringNotContainsString('₱', $content);
            $this->assertStringNotContainsString('quarter', $content);
            $this->assertStringNotContainsString('semester', $content);
        }
    }
}
