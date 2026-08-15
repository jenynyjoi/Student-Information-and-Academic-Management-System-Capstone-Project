<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Support\DocumentRequestPresenter;
use App\Support\EnrollmentStatusPresenter;
use App\Support\RecordTransferPresenter;
use App\Support\SectioningPresenter;
use App\Support\StudentRecordsPresenter;
use Illuminate\Http\JsonResponse;

/**
 * The background-refetch half of real-time sync: one GET per topic in
 * {@see RealtimeSync}, each returning exactly the slice of data that topic's
 * name promises — nothing more, so a client invalidating one query key never
 * pulls the whole workspace down to satisfy it.
 *
 * Every action here reuses the same static payload builder the page's own
 * `index()` calls to seed itself, so a refetch can never disagree with what a
 * fresh page load would have shown.
 */
class RegistrarSyncController extends Controller
{
    public function admissionQueue(): JsonResponse
    {
        return response()->json(RegistrarPortalController::queuePayload());
    }

    public function sectioning(): JsonResponse
    {
        return response()->json(SectioningPresenter::payload(config('mmsc.academic_year', '2026-2027')));
    }

    public function enrollmentStatus(): JsonResponse
    {
        return response()->json(EnrollmentStatusPresenter::payload(config('mmsc.academic_year', '2026-2027')));
    }

    public function studentRecords(): JsonResponse
    {
        return response()->json(StudentRecordsPresenter::payload(config('mmsc.academic_year', '2026-2027')));
    }

    public function corrections(): JsonResponse
    {
        return response()->json(CorrectionReviewController::queuePayload());
    }

    public function transfers(): JsonResponse
    {
        return response()->json(TransferReviewController::queuePayload());
    }

    public function documentRequests(): JsonResponse
    {
        return response()->json(DocumentRequestPresenter::registrarQueue());
    }

    /**
     * Outbound and Inbound together — they are two tabs of one screen, and a
     * Registrar watching one wants the other current too.
     */
    public function recordTransfers(): JsonResponse
    {
        return response()->json(RecordTransferPresenter::payload());
    }
}
