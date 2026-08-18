<?php

namespace App\Http\Controllers\SchoolHead;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\PdfRenderer;
use App\Support\SchoolHeadReporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The School Head's four reports, as real PDFs.
 *
 * Rendered through headless Chromium via {@see PdfRenderer}, the same stack the
 * admission E-Application sheet uses, and for the same reason: the layout is CSS
 * that dompdf and mPDF do not support, and a PHP renderer would mean maintaining
 * a second, visually degraded copy of every template. `render()` returns null
 * whenever Node or Chromium is missing, and this controller then hands back the
 * printable page instead — the feature degrades rather than failing.
 *
 * **A REPORT WITH NOTHING IN IT IS SAID, NOT DRAWN.** The school is not running
 * yet: no clearances signed, no withdrawals filed, no exceptions raised. An
 * export of headers over an empty table looks like a broken feature, and a
 * School Head would reasonably file a bug about it. So every dataset carries an
 * `empty` flag and a message naming what is missing and which office produces
 * it, and the endpoints return that message rather than a hollow document.
 */
class SchoolHeadReportController extends Controller
{
    /**
     * Whether a report has anything to say yet — asked by the portal before it
     * offers a download, so the button explains itself instead of failing.
     */
    public function preview(Request $request, string $report): JsonResponse
    {
        $data = self::dataset($request, $report);

        return response()->json([
            'ok' => true,
            'key' => $data['key'],
            'title' => $data['title'],
            'empty' => $data['empty'],
            'message' => $data['empty'] ? $data['empty_message'] : null,
            'row_count' => count($data['rows']),
            'summary' => $data['summary'],
        ]);
    }

    /**
     * The PDF.
     *
     * Falls back to the printable page — never a broken download — when
     * Chromium is unavailable, and to a plain explanation when there is nothing
     * to report.
     */
    public function download(Request $request, string $report): Response|JsonResponse
    {
        $data = self::dataset($request, $report);

        if ($data['empty']) {
            return response()->json([
                'ok' => false,
                'empty' => true,
                'title' => $data['title'],
                'message' => $data['empty_message'],
            ], 422);
        }

        $html = view('reports.school-head.report', ['r' => $data])->render();
        $pdf = app(PdfRenderer::class)->render($html);

        if ($pdf === null) {
            // Chromium is not usable here. Send them to the printable page,
            // which their browser can save as a PDF itself.
            return response()->json([
                'ok' => false,
                'empty' => false,
                'fallback' => route('schoolhead.reports.print', [
                    'report' => $data['key'],
                    ...$request->only(['grade_level', 'strand', 'section']),
                ]),
                'message' => 'PDF rendering is not available on this server. Opening the printable version — '
                    .'use your browser\'s Print dialog to save it as a PDF.',
            ], 422);
        }

        AuditLog::record(
            'School Head report generated — '.$data['title'].' ('.count($data['rows']).' rows)',
            $data['scope_label'].' · S.Y. '.$data['academic_year'],
            'reports',
        );

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.self::filename($data).'"',
        ]);
    }

    /**
     * The same document as a printable web page.
     *
     * Where the download route redirects when Chromium is missing, and a
     * legitimate destination in its own right — a School Head who wants to read
     * it on screen should not have to download a file first. It does **not**
     * auto-open the print dialog: a native dialog renders its own preview, and
     * firing `window.print()` on load stacks two previews on top of each other.
     */
    public function print(Request $request, string $report): View
    {
        return view('reports.school-head.report', [
            'r' => self::dataset($request, $report),
            'standalone' => true,
        ]);
    }

    /* ------------------------------------------------------------------ */

    /** @return array<string, mixed> */
    private static function dataset(Request $request, string $report): array
    {
        abort_unless(in_array($report, SchoolHeadReporter::keys(), true), 404);

        return SchoolHeadReporter::build(
            $request->user(),
            $report,
            SchoolHeadPortalController::academicYear(),
            $request->only(['grade_level', 'strand', 'section']),
        );
    }

    /** @param  array<string, mixed>  $data */
    private static function filename(array $data): string
    {
        return 'MMSC-'.str_replace(' ', '-', $data['title']).'-'.$data['academic_year'].'.pdf';
    }
}
