<?php

namespace App\Http\Controllers\SchoolHead;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Support\DocumentOfficeInbox;
use App\Support\RealtimeSync;
use App\Support\SchoolCalendar;
use App\Support\SchoolHeadPortalPresenter;
use App\Support\SchoolHeadScope;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The School Head's workspace.
 *
 * Supervision, exception approval and the final sign-off — nothing else. This
 * module never encodes a grade, never records a payment, never issues a book and
 * never writes another office's clearance row. What it *can* do is see across
 * all six of them, which no other portal can, and that is its whole value.
 *
 * SCOPE IS BY GRADE LEVEL. A school may run separate principals for Elementary,
 * Junior High and Senior High, so every learner this controller resolves goes
 * through {@see ownedStudent()} — a 404 rather than a 403, on the same reasoning
 * as the Class Adviser's: a Senior High principal should not be able to discover
 * whether a Grade 3 learner exists by the shape of the error.
 */
class SchoolHeadPortalController extends Controller
{
    public function index(Request $request): View
    {
        return view('portal.school-head', [
            'portal' => SchoolHeadPortalPresenter::payload($request->user(), self::academicYear()),
            'documentRequestSummary' => DocumentOfficeInbox::badgeSummary('school_head', $request->user()),
        ]);
    }

    public static function academicYear(): string
    {
        return SchoolCalendar::activeAcademicYear();
    }

    /**
     * The single authorisation point for every School Head endpoint.
     *
     * 404 rather than 403 for the same reason the adviser's does: an out-of-scope
     * learner should be indistinguishable from one who does not exist.
     */
    public static function ownedStudent(Request $request, Student $student): Student
    {
        abort_unless(SchoolHeadScope::covers($request->user(), $student), 404);

        $student->load([
            'section',
            'clearances.updatedBy',
            'reportCards',
            'withdrawals',
            'escalations',
        ]);

        return $student;
    }

    /**
     * The shared response every School Head mutation ends with.
     *
     * Declared once so a newly added action inherits the re-derived payload and
     * the broadcasts rather than each remembering them — the same `fresh()`
     * pattern the Registrar, Guidance, Library and Canteen controllers use.
     *
     * Both School Head topics fire together on purpose: the dashboard, the
     * monitoring table and the sign-off screen are one payload, and §13 of the
     * module spec requires they never disagree.
     */
    public static function fresh(Request $request, ?string $message, ?Student $student = null): JsonResponse
    {
        RealtimeSync::schoolHead([
            RealtimeSync::SCHOOL_HEAD_CLEARANCE,
            RealtimeSync::SCHOOL_HEAD_ESCALATIONS,
        ]);

        // A School Head signature is the last of the seven, so it moves the
        // Registrar's own screens: a withdrawal becomes finalizable and a
        // clearance-gated document request can be released.
        RealtimeSync::registrar([
            RealtimeSync::STUDENT_RECORDS,
            RealtimeSync::DOCUMENT_REQUESTS,
        ]);

        if ($student !== null) {
            RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
            'portal' => SchoolHeadPortalPresenter::payload($request->user(), self::academicYear()),
        ]);
    }

    /**
     * Audit under `clearance` rather than a `school_head` kind of its own.
     *
     * A School Head decision is read by the Registrar and the Board, and filing
     * it under a subject only this office uses would hide it from exactly the
     * people the override rule exists to inform.
     */
    public static function log(Student $student, string $action, string $severity = 'info'): void
    {
        AuditLog::record(
            $action,
            $student->student_no.' — '.$student->fullName(),
            'clearance',
            $severity,
        );
    }
}
