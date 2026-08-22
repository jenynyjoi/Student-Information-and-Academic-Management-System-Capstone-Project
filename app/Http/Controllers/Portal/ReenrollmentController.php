<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Registrar\YearEndController;
use App\Models\AuditLog;
use App\Models\EnrollmentCandidate;
use App\Models\EnrollmentPeriod;
use App\Models\Student;
use App\Support\RealtimeSync;
use App\Support\ReenrollmentPresenter;
use App\Support\SchoolCalendar;
use App\Support\Strand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A family saying whether their child is coming back.
 *
 * **CONFIRMING INTENT IS NOT ENROLLING, AND IT IS NOT BLOCKED BY MONEY.** The
 * family is telling the school they are returning; that is useful to the school
 * precisely *before* the account is settled, because it is what tells the
 * Registrar how many sections to plan and the Cashier whom to assess. Refusing
 * the answer until the balance clears would withhold the one piece of
 * information the school most needs early, and would tell a family their child
 * cannot come back when the truth is that an invoice is outstanding.
 *
 * So clearance is read on this screen and gates **nothing here**. What it gates
 * is the Registrar's finalization, in {@see YearEndController}.
 *
 * The family writes exactly two things: whether they are returning, and — for a
 * learner entering Senior High — which strand. Everything else about the
 * candidacy was derived from the academic record and is theirs to read, not
 * edit.
 */
class ReenrollmentController extends Controller
{
    public function confirm(Request $request): JsonResponse
    {
        [$student, $candidate] = $this->resolve($request);

        if ($candidate->status !== EnrollmentCandidate::CANDIDATE) {
            throw ValidationException::withMessages([
                'reenrollment' => 'This has already been answered — it is currently "'.$candidate->statusLabel().'".',
            ]);
        }

        /*
         * The one gate Settings puts on a family action: is the re-enrollment
         * window open?
         *
         * Deliberately the *only* one. Confirming intent is still not gated on
         * clearance — telling the school you are coming back is most useful
         * before the account is settled, because it is what sizes next year's
         * sections and tells the Cashier whom to assess. What a date can
         * legitimately say is "not yet" or "you have missed it", and the
         * message names the dates so the family knows which.
         *
         * A school that has set no dates has closed nothing, so this passes.
         */
        if ($closed = SchoolCalendar::periodClosedMessage(EnrollmentPeriod::RE_ENROLLMENT)) {
            throw ValidationException::withMessages(['reenrollment' => $closed]);
        }

        // Senior High streams by strand and only the family can say which, so
        // the choice is required exactly where the rollover flagged it and
        // refused anywhere else — a strand on a Grade 8 candidacy would be a
        // curriculum nobody offers them.
        $rules = ['strand' => ['nullable']];

        if ($candidate->needs_strand_choice) {
            $rules['strand'] = ['required', Rule::in(Strand::codes())];
        }

        $validated = $request->validate($rules, [
            'strand.required' => 'Choose a Senior High track and strand for your child.',
            'strand.in' => 'Choose one of the strands MMSC offers.',
        ]);

        $candidate->forceFill(array_filter([
            'status' => EnrollmentCandidate::INTENT_CONFIRMED,
            'intent_confirmed_at' => now(),
            'intent_confirmed_by' => $request->user()->id,
            'strand' => $candidate->needs_strand_choice ? $validated['strand'] : $candidate->strand,
            'track' => $candidate->needs_strand_choice
                ? Strand::track($validated['strand'])
                : $candidate->track,
        ], fn ($v) => $v !== null))->save();

        AuditLog::record(
            'Re-enrollment intent confirmed for '.$candidate->to_academic_year
                .' — '.$candidate->destinationLabel()
                .' (by '.$request->user()->name.')',
            $student->student_no.' — '.$student->fullName(),
            'enrollment',
        );

        return $this->fresh($request, $student, 'Thank you — we have recorded that '.$student->first_name.' is returning.');
    }

    /**
     * A family saying their child is not coming back.
     *
     * Recorded rather than left as silence: a school planning next year's
     * sections needs to know the difference between "not returning" and "has
     * not answered yet", and the reason is what the Registrar follows up on.
     */
    public function decline(Request $request): JsonResponse
    {
        [$student, $candidate] = $this->resolve($request);

        if ($candidate->status !== EnrollmentCandidate::CANDIDATE) {
            throw ValidationException::withMessages([
                'reenrollment' => 'This has already been answered — it is currently "'.$candidate->statusLabel().'".',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Please tell us briefly why, so the Registrar can help if this was a mistake.',
        ]);

        $candidate->forceFill([
            'status' => EnrollmentCandidate::DECLINED,
            'decline_reason' => $validated['reason'],
            'intent_confirmed_by' => $request->user()->id,
        ])->save();

        AuditLog::record(
            'Re-enrollment declined for '.$candidate->to_academic_year.' — '.$validated['reason'],
            $student->student_no.' — '.$student->fullName(),
            'enrollment',
            'warning',
        );

        return $this->fresh($request, $student, 'We have recorded that '.$student->first_name.' will not be returning.');
    }

    /* ------------------------------------------------------------------ */

    /**
     * @return array{0: Student, 1: EnrollmentCandidate}
     */
    private function resolve(Request $request): array
    {
        if ($request->user()->role === 'parent') {
            // Re-checked through childFor(), which 404s on a learner that is
            // not this guardian's — a parent may hold several children and the
            // id arrives from the request.
            $request->validate(['student_id' => ['required', 'integer']]);
            $student = ParentPortalController::childFor($request, $request->integer('student_id'));
        } else {
            $student = StudentPortalController::studentFor($request);
        }

        if ($student === null) {
            throw ValidationException::withMessages([
                'student' => 'Your learner record is not linked to this account yet.',
            ]);
        }

        $candidate = EnrollmentCandidate::query()
            ->where('student_id', $student->id)
            ->whereNotIn('status', [EnrollmentCandidate::CANCELLED])
            ->latest('id')
            ->first();

        if ($candidate === null) {
            throw ValidationException::withMessages([
                'reenrollment' => 'Re-enrollment is not open for this learner yet.',
            ]);
        }

        return [$student, $candidate];
    }

    private function fresh(Request $request, Student $student, string $message): JsonResponse
    {
        $student->load('clearances');

        // The Registrar's year-end board counts confirmations, so it moves the
        // moment a family answers.
        RealtimeSync::registrar([RealtimeSync::STUDENT_RECORDS]);
        RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::FAMILY_RECORD]);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'reenrollment' => ReenrollmentPresenter::for($student),
        ]);
    }
}
