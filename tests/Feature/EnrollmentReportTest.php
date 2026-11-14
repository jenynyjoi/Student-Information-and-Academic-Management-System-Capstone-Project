<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\EnrollmentCandidate;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Support\AdmissionEnroller;
use App\Support\EnrollmentReporter;
use App\Support\EnrollmentReportExcelExporter;
use App\Support\PdfRenderer;
use App\Support\SchoolCalendar;
use App\Support\SchoolHeadReporter;
use App\Support\SchoolHeadScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Mockery;
use PhpOffice\PhpSpreadsheet\IOFactory;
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
        $this->assertSame('1 enrolled learner(s) are unassigned or in draft sections; School Head reports list finalized sections only.', $report['note_line']);

        $registrarReport = EnrollmentReporter::build(null, EnrollmentReporter::OCCUPANCY, SchoolCalendar::activeAcademicYear());
        $this->assertCount(2, $registrarReport['rows']);
        $this->assertNotFalse(collect($registrarReport['rows'])->first(fn (array $row) => str_contains($row[2], '(Draft)')));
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

        $report = EnrollmentReporter::build(null, EnrollmentReporter::OCCUPANCY, SchoolCalendar::activeAcademicYear());

        $this->assertFalse($report['empty']);
        $this->assertSame('1', $report['summary'][1]['value']);
        $this->actingAs($registrar)->getJson('/registrar/reports/section-occupancy/data')
            ->assertOk()
            ->assertJsonPath('report.empty', false)
            ->assertJsonPath('report.summary.1.value', '1');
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
            $mock->shouldReceive('render')->once()->andReturn(null);
        }));

        $response = $this->actingAs($registrar)
            ->getJson('/registrar/reports/enrollment-summary/pdf?grade_level=Grade%204')
            ->assertStatus(422)
            ->assertJsonPath('empty', false);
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

        $path = EnrollmentReportExcelExporter::make($hiddenEmpty);
        try {
            $sheet = IOFactory::load($path)->getActiveSheet();
            $totalRow = null;
            for ($row = 1; $row <= $sheet->getHighestRow(); $row++) {
                if ($sheet->getCell('A'.$row)->getValue() === 'Grand Total') {
                    $totalRow = $row;
                    break;
                }
            }
            $this->assertNotNull($totalRow);
            $this->assertSame(1, $sheet->getCell('D'.$totalRow)->getValue());
            $this->assertIsInt($sheet->getCell('D'.$totalRow)->getValue());
        } finally {
            @unlink($path);
        }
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
                        $this->assertSame(2, $sheet->getCell('D'.$gradeRow)->getValue());
                        $this->assertSame(2, $sheet->getCell('D'.$totalRow)->getValue());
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
