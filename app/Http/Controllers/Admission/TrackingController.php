<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AuditLog;
use App\Support\AdmissionNotifier;
use App\Support\AdmissionSession;
use App\Support\AdmissionTracker;
use App\Support\OnsiteScheduler;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The Admission Tracking Portal.
 *
 * Reached from the "Track My Application" button on the submission
 * confirmation, and by signing in again with the same Google account — there
 * is no separate password, because an applicant holds no portal account until
 * the Registrar enrolls them.
 *
 * Deliberately NOT behind the `admission` middleware: the page has to be able
 * to render its own signed-out state and offer the Google button, rather than
 * bouncing a parent who followed a link from an email to a 401.
 */
class TrackingController extends Controller
{
    public function show(): View
    {
        $application = AdmissionSession::application();

        // The fee assessment and its receipts are only needed on this page.
        $application?->load(['assessment', 'payments']);

        return view('admission.track', [
            'identity' => AdmissionSession::get(),
            'googleConfigured' => filled(config('services.google.client_id')),
            // A draft that was never submitted has no status to track — the
            // applicant belongs back in the form, not on a status page.
            'application' => $application?->isSubmitted()
                ? AdmissionTracker::present($application)
                : null,
            'hasDraft' => $application !== null && ! $application->isSubmitted(),
        ]);
    }

    /**
     * Whether the learner should get their own login once enrolled.
     *
     * Offered to Junior and Senior High families only; Elementary is run
     * through the parent, and the Parent Portal is never optional either way.
     */
    public function updatePortalChoice(Request $request): JsonResponse
    {
        $application = AdmissionSession::application();

        abort_if($application === null, 404);

        if (! in_array($application->grade_level, ['jhs', 'shs'], true)) {
            throw ValidationException::withMessages([
                'student_portal_opt_in' => 'A separate student login is not offered at this grade level.',
            ]);
        }

        if ($application->review_status === AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED) {
            throw ValidationException::withMessages([
                'student_portal_opt_in' => 'Enrollment is already complete — ask the Registrar to change portal access.',
            ]);
        }

        $validated = $request->validate([
            'student_portal_opt_in' => ['required', 'boolean'],
        ]);

        $application->forceFill([
            'student_portal_opt_in' => $validated['student_portal_opt_in'],
        ])->save();

        return response()->json([
            'ok' => true,
            'application' => AdmissionTracker::present($application->fresh('documents')),
        ]);
    }

    /** The configured alternative dates shown only after the applicant asks to reschedule. */
    public function onsiteDates(): JsonResponse
    {
        $application = AdmissionSession::application();
        abort_if($application === null, 404);
        $this->assertReschedulable($application);

        return response()->json([
            'current_date' => $application->onsite_scheduled_at?->toDateString(),
            'dates' => collect(OnsiteScheduler::rescheduleDates($application->id))
                ->reject(fn (array $date) => $date['date'] === $application->onsite_scheduled_at?->toDateString())
                ->take(OnsiteScheduler::applicantDateChoices())
                ->values(),
        ]);
    }

    /** Apply a self-service reschedule immediately against a locked capacity row. */
    public function rescheduleOnsite(Request $request): JsonResponse
    {
        $application = AdmissionSession::application();
        abort_if($application === null, 404);
        $this->assertReschedulable($application);
        $validated = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $date = CarbonImmutable::createFromFormat('Y-m-d', $validated['date'])->startOfDay();

        if ($date->toDateString() === $application->onsite_scheduled_at?->toDateString()) {
            throw ValidationException::withMessages(['date' => 'Choose a different appointment date.']);
        }

        $previousDate = $application->onsite_scheduled_at?->format('F j, Y');
        $startTime = (string) config('mmsc.admission.onsite_scheduling.operating_hours.start', '07:00');
        $updated = DB::transaction(function () use ($application, $date, $startTime) {
            $locked = AdmissionApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            $this->assertReschedulable($locked);
            OnsiteScheduler::lockRequestedDate($date, $locked->id);
            [$hour, $minute] = array_pad(explode(':', $startTime), 2, '0');
            $locked->forceFill([
                'onsite_scheduled_at' => $date->setTime((int) $hour, (int) $minute),
            ])->save();

            return $locked;
        }, 3);

        OnsiteScheduler::forgetOccupancy();
        $updated = $updated->fresh('documents');
        AuditLog::record(
            'Applicant rescheduled onsite verification from '.$previousDate.' to '.$date->format('F j, Y')
                .' — '.$updated->reference_code.' — '.($updated->full_name ?: $updated->contactEmail()),
            $updated->reference_code.' — '.($updated->full_name ?: $updated->contactEmail()),
            'admission',
            'info',
        );
        AdmissionNotifier::onsiteRescheduled($updated);

        return response()->json([
            'ok' => true,
            'message' => 'Your appointment is now scheduled for '.$date->format('F j, Y').'.',
            'application' => AdmissionTracker::present($updated),
        ]);
    }

    private function assertReschedulable(AdmissionApplication $application): void
    {
        if ($application->review_status !== AdmissionApplication::REVIEW_AWAITING_ONSITE
            || $application->onsite_scheduled_at === null) {
            throw ValidationException::withMessages([
                'date' => 'A different onsite date can only be requested while an appointment is confirmed.',
            ]);
        }
    }
}
