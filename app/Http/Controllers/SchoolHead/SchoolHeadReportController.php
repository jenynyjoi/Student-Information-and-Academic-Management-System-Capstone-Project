<?php

namespace App\Http\Controllers\SchoolHead;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AuditLog;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Support\EnrollmentReporter;
use App\Support\EnrollmentReportExcelExporter;
use App\Support\PdfRenderer;
use App\Support\ReportTimezone;
use App\Support\SchoolCalendar;
use App\Support\SchoolHeadReporter;
use App\Support\SchoolHeadScope;
use App\Support\Strand;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SchoolHeadReportController extends Controller
{
    public function metadata(Request $request): JsonResponse
    {
        $head = $request->user();
        $year = SchoolCalendar::activeAcademicYear();
        $enrollment = EnrollmentReporter::metadata($head, $year);
        $clearanceReports = collect(SchoolHeadReporter::keys())->map(fn (string $key) => [
            'key' => $key,
            'label' => SchoolHeadReporter::label($key),
            'note' => (string) config('mmsc.school_head.reports.'.$key.'.note', ''),
            'filters' => SchoolHeadReporter::filtersFor($key),
            'status_label' => match ($key) {
                SchoolHeadReporter::CLEARANCE => 'All clearance states',
                SchoolHeadReporter::WITHDRAWAL => 'All record statuses',
                default => null,
            },
            'status_options_key' => match ($key) {
                SchoolHeadReporter::CLEARANCE => 'clearance',
                SchoolHeadReporter::WITHDRAWAL => 'withdrawal',
                default => null,
            },
        ])->values()->all();

        return response()->json([
            'academic_year' => $year,
            'scope_label' => SchoolHeadScope::describe($head),
            'groups' => [
                ['label' => 'Enrollment', 'reports' => $enrollment['reports']],
                ['label' => 'Clearance & School Head', 'reports' => $clearanceReports],
            ],
            'grade_levels' => $enrollment['grade_levels'],
            'strands' => $enrollment['strands'],
            'sections' => $enrollment['sections'],
            'statuses' => $enrollment['statuses'],
            'status_options' => $enrollment['status_options'],
            'school_head_status_options' => [
                'withdrawal' => [
                    ['key' => Student::TRANSFERRED_OUT, 'label' => Student::STUDENT_STATUS_LABELS[Student::TRANSFERRED_OUT]],
                    ['key' => Student::WITHDRAWN, 'label' => Student::STUDENT_STATUS_LABELS[Student::WITHDRAWN]],
                ],
            ],
            'pdf_available' => $enrollment['pdf_available'],
        ]);
    }

    public function preview(Request $request, string $report): JsonResponse
    {
        $data = $this->dataset($request, $report);
        $this->auditReconciliation($data);
        if (! $data['empty']) {
            $this->audit($data);
        }

        return response()->json([
            'ok' => true,
            'empty' => $data['empty'],
            'message' => $data['empty'] ? $data['empty_message'] : null,
            'report' => $data,
        ]);
    }

    public function download(Request $request, string $report): Response|JsonResponse
    {
        $data = $this->dataset($request, $report);
        $this->auditReconciliation($data);
        if ($data['empty']) {
            return response()->json([
                'ok' => false,
                'empty' => true,
                'title' => $data['title'],
                'message' => $data['empty_message'],
            ], 422);
        }

        $renderer = app(PdfRenderer::class);
        $pdfAvailable = $renderer->available();
        $pdf = $pdfAvailable
            ? $renderer->render(view('reports.school-head.report', ['r' => $data])->render())
            : null;
        if ($pdf === null) {
            return response()->json([
                'ok' => false,
                'empty' => false,
                'fallback' => route('schoolhead.reports.print', [
                    'report' => $data['key'],
                    ...$request->only(['grade_level', 'strand', 'section', 'status', 'hide_empty_grades', 'only_holds', 'show_all']),
                ]),
                'message' => $pdfAvailable
                    ? 'PDF generation failed after the capability check. Opening the printable version — '
                        .'use your browser\'s Print dialog to save it as a PDF.'
                    : 'Chromium is unavailable on this server. Opening the printable version — '
                        .'use your browser\'s Print dialog to save it as a PDF.',
            ], 422);
        }

        $this->audit($data);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->filename($data).'"',
        ]);
    }

    public function print(Request $request, string $report): View|JsonResponse
    {
        $data = $this->dataset($request, $report);
        $this->auditReconciliation($data);
        if ($data['empty']) {
            return response()->json([
                'ok' => false,
                'empty' => true,
                'title' => $data['title'],
                'message' => $data['empty_message'],
            ], 422);
        }

        $this->audit($data);

        return view('reports.school-head.report', ['r' => $data, 'standalone' => true]);
    }

    public function excel(Request $request, string $report): BinaryFileResponse|JsonResponse
    {
        abort_unless(array_key_exists($report, EnrollmentReporter::definitions())
            || in_array($report, SchoolHeadReporter::keys(), true), 404);
        $data = $this->dataset($request, $report);
        $this->auditReconciliation($data);
        if ($data['empty']) {
            return response()->json([
                'ok' => false,
                'empty' => true,
                'title' => $data['title'],
                'message' => $data['empty_message'],
            ], 422);
        }

        $this->audit($data);
        $path = EnrollmentReportExcelExporter::make($data, $request->user());

        return response()->download(
            $path,
            $this->filename($data, 'xlsx'),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        )->deleteFileAfterSend(true);
    }

    public function learners(Request $request, string $report): JsonResponse
    {
        abort_unless($report === EnrollmentReporter::SUMMARY, 404);
        $head = $request->user();
        $metadata = EnrollmentReporter::metadata($head, SchoolCalendar::activeAcademicYear(), false);
        $filters = $this->validatedFilters($request, $metadata, $head, EnrollmentReporter::SUMMARY);
        $cell = Validator::make($request->only([
            'grade_level', 'strand_key', 'enrollment_status', 'student_status', 'gender', 'enrollment_type', 'band', 'population',
        ]), [
            'strand_key' => ['nullable', Rule::in(['__not_recorded', ...$metadata['strands']])],
            'enrollment_status' => ['nullable', Rule::in([Student::OFFICIALLY_ENROLLED, Student::TEMPORARILY_ENROLLED])],
            'student_status' => ['nullable', Rule::in(array_keys(Student::STUDENT_STATUS_LABELS))],
            'gender' => ['nullable', Rule::in(['male', 'female', 'unrecorded'])],
            'enrollment_type' => ['nullable', Rule::in(['__not_classified', ...array_keys(Student::ENROLLMENT_TYPE_LABELS)])],
            'band' => ['nullable', Rule::in(array_keys((array) config('mmsc.school_head.scopes', [])))],
            'population' => ['nullable', Rule::in(['left'])],
        ])->validate();
        if (filled($cell['band'] ?? null)) {
            abort_unless(in_array($cell['band'], SchoolHeadScope::scopesFor($head), true), 404);
        }
        $combined = [...$filters, ...array_filter($cell, fn (mixed $value) => $value !== null && $value !== '')];

        return response()->json(EnrollmentReporter::drilldown($head, SchoolCalendar::activeAcademicYear(), $combined));
    }

    /** @return array<string, mixed> */
    private function dataset(Request $request, string $report): array
    {
        $enrollmentReport = array_key_exists($report, EnrollmentReporter::definitions());
        abort_unless($enrollmentReport || in_array($report, SchoolHeadReporter::keys(), true), 404);

        $head = $request->user();
        $year = SchoolCalendar::activeAcademicYear();
        $metadata = EnrollmentReporter::metadata($head, $year, false);
        $filters = $this->validatedFilters($request, $metadata, $head, $report);

        return $enrollmentReport
            ? EnrollmentReporter::build($head, $report, $year, $filters)
            : SchoolHeadReporter::build($head, $report, $year, $filters);
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request, array $metadata, User $head, string $report): array
    {
        $levels = SchoolHeadScope::levelsFor($head);
        $grade = $request->input('grade_level');
        $enrollmentDefinition = collect(EnrollmentReporter::definitions())->get($report);
        $supported = $enrollmentDefinition['filters'] ?? SchoolHeadReporter::filtersFor($report);
        if (filled($grade) && in_array('grade_level', $supported, true)) {
            abort_unless(in_array($grade, $levels, true), 404);
        }

        $rules = [];
        if (in_array('grade_level', $supported, true)) {
            $rules['grade_level'] = ['nullable', 'string', Rule::in($metadata['grade_levels'])];
        }
        if (in_array('strand', $supported, true)) {
            $rules['strand'] = ['nullable', 'string', Rule::in($metadata['strands'])];
        }
        if (in_array('section', $supported, true)) {
            $rules['section'] = ['nullable', 'integer', Rule::exists('sections', 'id')->where('academic_year', $metadata['academic_year'])];
        }
        if (in_array('status', $supported, true)) {
            $options = $report === SchoolHeadReporter::WITHDRAWAL
                ? [Student::TRANSFERRED_OUT, Student::WITHDRAWN]
                : match ($report) {
                    EnrollmentReporter::OCCUPANCY => [Section::DRAFT, Section::FINALIZED],
                    EnrollmentReporter::PIPELINE => array_keys(AdmissionApplication::REVIEW_STATUSES),
                    SchoolHeadReporter::CLEARANCE => ['on_hold', 'ready', 'awaiting', 'cleared'],
                    EnrollmentReporter::SUMMARY => array_keys(Student::STATUS_LABELS),
                    default => array_keys(Student::STUDENT_STATUS_LABELS),
                };
            $rules['status'] = ['nullable', 'string', Rule::in($options)];
        }
        foreach (['hide_empty_grades', 'only_holds', 'show_all'] as $booleanFilter) {
            if (in_array($booleanFilter, $supported, true)) {
                $rules[$booleanFilter] = ['nullable', 'boolean'];
            }
        }
        $filters = Validator::make($request->only($supported), $rules)->validate();

        if (filled($filters['section'] ?? null)) {
            abort_unless(collect($metadata['sections'])->contains(
                fn (array $section) => (string) $section['id'] === (string) $filters['section']
            ), 404);
        }
        if (filled($filters['grade_level'] ?? null) && filled($filters['strand'] ?? null)
            && ! in_array($filters['grade_level'], ['Grade 11', 'Grade 12'], true)) {
            abort(422, 'A strand filter applies only to Senior High.');
        }
        if (filled($filters['strand'] ?? null) && Strand::normalise($filters['strand']) !== $filters['strand']) {
            abort(422, 'Choose a recognized Senior High strand.');
        }

        return array_filter($filters, fn (mixed $value) => $value !== null && $value !== '');
    }

    /** @param  array<string, mixed>  $data */
    private function audit(array $data): void
    {
        AuditLog::record(
            'School Head report generated — '.$data['title'].' ('.count($data['rows']).' rows)',
            $data['scope_label'].' · S.Y. '.$data['academic_year'].' · Filters: '.$data['filters'].' · Counted live at '.$data['counted_at'],
            'reports',
        );
    }

    /** @param  array<string, mixed>  $data */
    private function auditReconciliation(array $data): void
    {
        if (($data['reconciliation']['ok'] ?? true)) {
            return;
        }

        AuditLog::record(
            $data['title'].' reconciliation failed',
            $data['scope_label'].' · S.Y. '.$data['academic_year'].' · Counted live at '.$data['counted_at'].' · '
                .implode(' ', $data['reconciliation']['errors'] ?? []),
            'reports',
            'warning',
        );
    }

    /** @param  array<string, mixed>  $data */
    private function filename(array $data, string $extension = 'pdf'): string
    {
        return ReportTimezone::filename(
            $data['title'],
            $data['academic_year'],
            $data['scope_key'],
            $extension,
            $data['created_at_timestamp'],
        );
    }
}
