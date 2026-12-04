<?php

namespace App\Http\Controllers\Canteen;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Support\CanteenPortalPresenter;
use App\Support\DocumentOfficeInbox;
use App\Support\RealtimeSync;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The Canteen's workspace.
 *
 * School-wide like the Library and Guidance — the canteen serves every learner
 * — so there is no per-learner ownership check. What is scoped is what this
 * office may write: its own account ledger and exactly one of the seven
 * clearance rows. It cannot settle an escalated balance, cannot approve its own
 * correction, and cannot touch another office's sign-off.
 */
class CanteenPortalController extends Controller
{
    public function index(Request $request): View
    {
        return view('portal.canteen', [
            'portal' => CanteenPortalPresenter::payload(self::academicYear()),
            'documentRequestSummary' => DocumentOfficeInbox::badgeSummary('canteen', $request->user()),
        ]);
    }

    public static function academicYear(): string
    {
        return (string) config('mmsc.academic_year', '2026-2027');
    }

    /**
     * The shared response every canteen mutation ends with.
     *
     * Declared once and reused by the sibling controllers so a newly added
     * action inherits the re-derived payload and the broadcast rather than each
     * remembering them — the same `fresh()` pattern the Registrar, Guidance and
     * Library controllers use.
     *
     * **Both canteen topics fire together on purpose.** The module spec
     * requires the dashboard and the clearance screen never to disagree, and
     * they are one payload here, so refreshing one without the other is not a
     * saving — it is the bug the rule exists to prevent.
     */
    public static function fresh(
        Request $request,
        ?string $message,
        ?Student $student = null,
        bool $touchedAccounting = false,
    ): JsonResponse {
        RealtimeSync::canteen([
            RealtimeSync::CANTEEN_ACCOUNTS,
            RealtimeSync::CANTEEN_CLEARANCE,
        ]);

        RealtimeSync::registrar([
            RealtimeSync::STUDENT_RECORDS,
            RealtimeSync::DOCUMENT_REQUESTS,
        ]);

        // The seventh signatory watches all six preceding offices, so a
        // sign-off here moves their board.
        RealtimeSync::schoolHead([RealtimeSync::SCHOOL_HEAD_CLEARANCE]);

        if ($touchedAccounting) {
            RealtimeSync::accounting([
                RealtimeSync::ACCOUNTING_CHARGES,
                RealtimeSync::ACCOUNTING_ADJUSTMENTS,
            ]);
        }

        if ($student !== null) {
            RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
            'portal' => CanteenPortalPresenter::payload(self::academicYear()),
        ]);
    }

    public static function log(Student $student, string $action, string $severity = 'info'): void
    {
        AuditLog::record(
            $action,
            $student->student_no.' — '.$student->fullName(),
            'canteen',
            $severity,
        );
    }
}
