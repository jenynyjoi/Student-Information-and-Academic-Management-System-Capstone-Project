<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Models\Student;
use App\Support\AdviserPortalPresenter;
use App\Support\ClassRosterPresenter;
use App\Support\DocumentOfficeInbox;
use App\Support\MasterListExporter;
use App\Support\Sf1Exporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The Class Adviser's own workspace.
 *
 * Every adviser endpoint in this namespace resolves its subject through
 * {@see AdviserPortalPresenter::owns()} — the adviser's *finalized* sections —
 * and 404s otherwise. That is the only authorisation check any of them needs:
 * there is no way to name a learner outside your own advisory, so there is
 * nothing further to authorise.
 */
class AdviserPortalController extends Controller
{
    public function index(Request $request): View
    {
        return view('portal.adviser', [
            'portal' => AdviserPortalPresenter::payload($request->user(), self::academicYear()),
            'documentRequestSummary' => DocumentOfficeInbox::badgeSummary('adviser', $request->user()),
        ]);
    }

    /**
     * The class roster, through the same presenter the Registrar's two
     * entrances use — so an adviser and a Registrar looking at the same class
     * can never be shown a different list.
     */
    public function roster(Request $request, Section $section): JsonResponse
    {
        self::assertOwnSection($request, $section);

        return response()->json(['roster' => ClassRosterPresenter::payload($section)]);
    }

    /** DepEd School Form 1, written into DepEd's own workbook by Sf1Exporter. */
    public function exportSf1(Request $request, Section $section): Response
    {
        self::assertOwnSection($request, $section);

        $section->load('students');

        try {
            $bytes = Sf1Exporter::render($section);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['export' => $e->getMessage()]);
        }

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename="'.Sf1Exporter::filename($section).'"',
        ]);
    }

    /**
     * The Class Master List, on MMSC's own letterhead form.
     *
     * An .xlsx written into the school's real template rather than a PDF drawn
     * from scratch, so what comes out is the document the adviser and the
     * Registrar actually sign. Needs no Chromium, so there is no fallback path.
     */
    public function exportRoster(Request $request, Section $section): Response|StreamedResponse
    {
        self::assertOwnSection($request, $section);

        try {
            $bytes = MasterListExporter::render($section);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['export' => $e->getMessage()]);
        }

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.MasterListExporter::filename($section).'"',
        ]);
    }

    /* ------------------------------------------------------------------
     | Shared guards — used by every controller in this namespace
     |----------------------------------------------------------------- */

    public static function academicYear(): string
    {
        return (string) config('mmsc.academic_year', '2026-2027');
    }

    /**
     * The learner, or a 404.
     *
     * 404 rather than 403 on purpose: an adviser asking after a learner who is
     * not theirs should not learn whether that learner exists.
     */
    public static function ownedStudent(Request $request, Student $student): Student
    {
        abort_unless(
            AdviserPortalPresenter::owns($request->user(), $student, self::academicYear()),
            404
        );

        return $student;
    }

    public static function assertOwnSection(Request $request, Section $section): void
    {
        abort_unless(
            $section->is_finalized
                && $section->adviser_id === $request->user()->id
                && $section->academic_year === self::academicYear(),
            404
        );
    }
}
