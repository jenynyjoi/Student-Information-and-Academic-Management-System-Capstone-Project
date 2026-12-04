<?php

namespace App\Http\Controllers\Guidance;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Support\DocumentOfficeInbox;
use App\Support\GuidancePortalPresenter;
use App\Support\RealtimeSync;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The Guidance Office's workspace.
 *
 * Unlike the Class Adviser, Guidance is school-wide — a counselor legitimately
 * sees every learner, so there is no per-learner ownership check here. What
 * *is* scoped is the other direction: the confidential counseling content this
 * portal can read never leaves it. See {@see GuidancePortalPresenter}.
 */
class GuidancePortalController extends Controller
{
    public function index(Request $request): View
    {
        return view('portal.guidance', [
            'portal' => GuidancePortalPresenter::payload(self::academicYear()),
            'documentRequestSummary' => DocumentOfficeInbox::badgeSummary('guidance', $request->user()),
        ]);
    }

    public static function academicYear(): string
    {
        return (string) config('mmsc.academic_year', '2026-2027');
    }

    /**
     * The shared response every guidance mutation ends with.
     *
     * Declared here and reused by the sibling controllers so a newly added
     * action inherits both the re-derived payload and the broadcast, rather
     * than each remembering to fire them.
     *
     * A guidance decision can move a real Certificate of Good Moral Character
     * request and changes the Guidance line on the Registrar's record drawer,
     * so both of those are told to refetch.
     */
    public static function fresh(Request $request, ?string $message, ?Student $student = null): JsonResponse
    {
        RealtimeSync::guidance($request->user(), [
            RealtimeSync::GUIDANCE_CASES,
            RealtimeSync::GUIDANCE_CLEARANCE,
        ]);

        RealtimeSync::registrar([
            RealtimeSync::STUDENT_RECORDS,
            RealtimeSync::DOCUMENT_REQUESTS,
        ]);

        // The seventh signatory watches all six preceding offices, so a
        // sign-off here moves their board.
        RealtimeSync::schoolHead([RealtimeSync::SCHOOL_HEAD_CLEARANCE]);

        // The family sees a clearance indicator, never a reason sourced from a
        // counseling session.
        if ($student !== null) {
            RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
            'portal' => GuidancePortalPresenter::payload(self::academicYear()),
        ]);
    }

    /**
     * Audit entries from this office describe *what was decided*, never what
     * was discussed. The audit log is read by administrators outside Guidance.
     */
    public static function log(Student $student, string $action, string $severity = 'info'): void
    {
        AuditLog::record(
            $action,
            $student->student_no.' — '.$student->fullName(),
            'guidance',
            $severity,
        );
    }
}
