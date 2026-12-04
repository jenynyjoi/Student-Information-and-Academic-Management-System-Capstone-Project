<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Support\DocumentOfficeInbox;
use App\Support\LibraryPortalPresenter;
use App\Support\RealtimeSync;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The Library's workspace.
 *
 * Like Guidance and unlike the Class Adviser, the Library is school-wide — a
 * librarian legitimately lends to every learner — so there is no per-learner
 * ownership check. What is scoped is the other direction: this office may write
 * loans, accountabilities and exactly one of the seven clearance rows, and
 * nothing else. It cannot record a payment, and there is no route that lets it
 * try.
 */
class LibraryPortalController extends Controller
{
    public function index(Request $request): View
    {
        return view('portal.library', [
            'portal' => LibraryPortalPresenter::payload(self::academicYear()),
            'documentRequestSummary' => DocumentOfficeInbox::badgeSummary('library', $request->user()),
        ]);
    }

    public static function academicYear(): string
    {
        return (string) config('mmsc.academic_year', '2026-2027');
    }

    /**
     * The shared response every library mutation ends with.
     *
     * Declared once and reused by the sibling controllers so a newly added
     * action inherits both the re-derived payload and the broadcast, rather
     * than each having to remember them — the same `fresh()` pattern the
     * Registrar and Guidance controllers use.
     *
     * Three audiences get told, because a library action can move three
     * screens at once: the Library's own board, the Registrar's clearance line
     * (Library is one of the seven, and gates Good Standing outright), and —
     * when an assessment was posted — the Cashier's queue.
     */
    public static function fresh(
        Request $request,
        ?string $message,
        ?Student $student = null,
        bool $touchedAccounting = false,
    ): JsonResponse {
        RealtimeSync::library([
            RealtimeSync::LIBRARY_CIRCULATION,
            RealtimeSync::LIBRARY_CLEARANCE,
        ]);

        RealtimeSync::registrar([
            RealtimeSync::STUDENT_RECORDS,
            RealtimeSync::DOCUMENT_REQUESTS,
        ]);

        // The seventh signatory watches all six preceding offices, so a
        // sign-off here moves their board.
        RealtimeSync::schoolHead([RealtimeSync::SCHOOL_HEAD_CLEARANCE]);

        if ($touchedAccounting) {
            RealtimeSync::accounting([RealtimeSync::ACCOUNTING_CHARGES]);
        }

        // The family sees their own library standing and what they owe.
        if ($student !== null) {
            RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
            'portal' => LibraryPortalPresenter::payload(self::academicYear()),
        ]);
    }

    public static function log(Student $student, string $action, string $severity = 'info'): void
    {
        AuditLog::record(
            $action,
            $student->student_no.' — '.$student->fullName(),
            'library',
            $severity,
        );
    }
}
