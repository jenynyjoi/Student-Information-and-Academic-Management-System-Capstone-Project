<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\StudentWithdrawal;
use App\Support\EnrollmentStatusPresenter;
use App\Support\GuidanceClearance;
use App\Support\RealtimeSync;
use App\Support\StudentRecordsPresenter;
use App\Support\WithdrawalCharge;
use App\Support\Lrn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The official student record.
 *
 * Each status axis is set on its own, because each answers a different
 * question. Suspending a learner does not un-enroll them; recording that they
 * were Promoted does not change where they stand today; and a clearance hold
 * changes neither. Anything that writes here writes to the audit trail with
 * the value it replaced.
 */
class StudentRecordController extends Controller
{
    public function show(Student $student): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'record' => StudentRecordsPresenter::record($student),
        ]);
    }

    /**
     * Where the learner stands right now.
     *
     * Never Promoted / Retained — those are an end-of-year result and live on
     * their own field, and never Transferee / Balik-Aral, which describe how
     * somebody arrived rather than how they are doing.
     */
    public function updateStudentStatus(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'student_status' => ['required', Rule::in(array_keys(Student::STUDENT_STATUS_LABELS))],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $previous = $student->studentStatusLabel();

        if ($student->student_status === $validated['student_status']) {
            throw ValidationException::withMessages([
                'student_status' => "This learner is already {$previous}.",
            ]);
        }

        $student->forceFill(['student_status' => $validated['student_status']])->save();

        $this->log(
            $student,
            "Student status changed: {$previous} → {$student->studentStatusLabel()}"
                .($validated['reason'] ?? null ? " — {$validated['reason']}" : ''),
            $validated['student_status'] === Student::ACTIVE ? 'info' : 'warning'
        );

        return $this->fresh($student, 'Student status updated');
    }

    /**
     * The end-of-year result.
     *
     * Recorded alongside the current status, never instead of it — a promoted
     * learner is still Active until the year actually rolls over. A completer
     * additionally becomes an alumnus, which is a lifecycle stage and so goes
     * to its own field rather than into the EOSY value.
     */
    public function updateEosyStatus(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'eosy_status' => ['required', Rule::in(array_keys(Student::EOSY_LABELS))],
        ]);

        $previous = $student->eosyLabel() ?? 'not recorded';

        $student->forceFill([
            'eosy_status' => $validated['eosy_status'],
            'eosy_recorded_by' => $request->user()->name,
            'eosy_recorded_at' => now(),
        ])->save();

        $this->log($student, "EOSY status recorded: {$previous} → {$student->eosyLabel()}");

        return $this->fresh($student, 'EOSY status recorded');
    }

    /**
     * Lifecycle after school. Separate from the EOSY result on purpose: a
     * learner is a Completer *and then* an alumnus, and folding the second
     * into the first loses the ability to say when they stopped being a
     * current learner.
     */
    public function updatePostSchoolStatus(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'post_school_status' => ['nullable', Rule::in(array_keys(Student::POST_SCHOOL_LABELS))],
        ]);

        if (filled($validated['post_school_status'] ?? null) && $student->eosy_status !== Student::EOSY_COMPLETER) {
            throw ValidationException::withMessages([
                'post_school_status' => 'Only a learner recorded as Completer / Graduated can be marked Alumni.',
            ]);
        }

        $previous = $student->postSchoolLabel() ?? 'none';

        $student->forceFill(['post_school_status' => $validated['post_school_status'] ?: null])->save();

        $this->log($student, 'Post-school status changed: '.$previous.' → '.($student->postSchoolLabel() ?? 'none'));

        return $this->fresh($student, 'Post-school status updated');
    }

    /**
     * The SF10's own state.
     *
     * Set from this record's workflow and nothing else. A learner with an
     * outstanding canteen account or an unreturned book is a clearance matter;
     * it has no bearing on whether MMSC holds their permanent academic record,
     * and wiring the two together is how a school ends up withholding a child's
     * academic history over a small debt.
     */
    public function updateSf10(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'sf10_status' => ['required', Rule::in(array_keys(Student::SF10_LABELS))],
            'sf10_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $previous = $student->sf10Label();

        $student->forceFill([
            'sf10_status' => $validated['sf10_status'],
            'sf10_note' => $validated['sf10_note'] ?? null,
        ])->save();

        $this->log($student, "SF10 status changed: {$previous} → {$student->sf10Label()}");

        return $this->fresh($student, 'SF10 status updated');
    }

    /**
     * Sight a batch-imported learner's own requirement — the same "hard copy
     * sighted" act the walk-in intake and onsite verification already record,
     * for the one route that raises a checklist with no application and so no
     * scan to verify against. Toggles, so a Registrar who ticks the wrong row
     * can undo it before it feeds {@see Student::canBeMadeOfficial()}.
     *
     * Scoped to this student's own directly-raised documents only — an
     * application-sourced checklist item goes through Admission Review
     * instead, which is where its scan actually lives.
     */
    public function toggleDirectDocument(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'doc_key' => ['required', 'string'],
        ]);

        $doc = $student->directDocuments->firstWhere('doc_key', $validated['doc_key']);

        if ($doc === null) {
            throw ValidationException::withMessages([
                'doc_key' => 'That requirement is not on this learner\'s checklist.',
            ]);
        }

        $name = EnrollmentStatusPresenter::documentName(null, $doc->doc_key);
        $nowVerified = ! $doc->isVerified();

        $doc->forceFill($nowVerified ? [
            'status' => AdmissionDocument::VERIFIED_ORIGINAL,
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ] : [
            'status' => AdmissionDocument::PENDING,
            'verified_at' => null,
            'verified_by' => null,
        ])->save();

        $this->log($student, ($nowVerified ? 'Document verified — ' : 'Document verification undone — ').$name);

        RealtimeSync::registrar([RealtimeSync::STUDENT_RECORDS]);

        return $this->fresh($student, $nowVerified ? "{$name} marked verified" : "{$name} verification undone");
    }

    /* ------------------------------------------------------------------
     | Editing the learner's own details
     |----------------------------------------------------------------- */

    /**
     * Correct a learner's identity, guardian or address.
     *
     * Names, sex and date of birth have to match the PSA birth certificate —
     * they are what DepEd matches a learner on in the LIS, and a typo here
     * follows the child through every form for the rest of their schooling.
     * So every change is written to the audit trail field by field, with the
     * value it replaced and the Registrar's reason.
     *
     * The student number is not editable. It is the key the rest of the SIS
     * refers to this learner by, and reissuing it would orphan their history.
     */
    public function updateInfo(Request $request, Student $student): JsonResponse
    {
        if ($request->has('lrn')) {
            $request->merge(['lrn' => Lrn::normalize($request->input('lrn'))]);
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'lrn' => ['required', 'string', 'regex:/^\d{12}$/'],
            'gender' => ['nullable', Rule::in(['Male', 'Female'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],

            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_relation' => ['nullable', 'string', 'max:40'],
            'guardian_mobile' => ['nullable', 'string', 'max:20'],
            'guardian_email' => ['nullable', 'email', 'max:120'],

            'address_street' => ['nullable', 'string', 'max:160'],
            'address_barangay' => ['nullable', 'string', 'max:80'],
            'address_city' => ['nullable', 'string', 'max:80'],
            'address_province' => ['nullable', 'string', 'max:80'],
            'address_zip' => ['nullable', 'string', 'max:10'],

            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'lrn.required' => 'LRN is required',
            'lrn.regex' => 'An LRN is exactly 12 digits.',
            'reason.required' => 'Give a reason — corrections to a learner record are accountable.',
            'date_of_birth.before' => 'A date of birth cannot be in the future.',
        ]);

        $reason = $validated['reason'];
        unset($validated['reason']);

        if (Lrn::taken(
            $validated['lrn'],
            studentId: $student->id,
            applicationId: $student->admission_application_id,
        )) {
            throw ValidationException::withMessages(['lrn' => Lrn::message($validated['lrn'])]);
        }

        // A learner may genuinely have no middle name; blank has to clear the
        // field rather than be skipped as "nothing was typed".
        $changes = [];

        foreach ($validated as $field => $value) {
            $value = is_string($value) ? (trim($value) ?: null) : $value;
            $before = $student->{$field};

            if ($field === 'date_of_birth') {
                $before = $student->date_of_birth?->toDateString();
            }

            if ((string) $before === (string) $value) {
                continue;
            }

            $changes[] = self::LABELS[$field].': '.($before ?: 'blank').' → '.($value ?: 'blank');
            $student->{$field} = $value;
        }

        if ($changes === []) {
            throw ValidationException::withMessages([
                'record' => 'Nothing was changed.',
            ]);
        }

        $student->save();

        $this->log(
            $student,
            'Learner information corrected — '.implode('; ', $changes).' — '.$reason,
            'warning'
        );

        return $this->fresh($student, 'Learner information updated');
    }

    /** Field names as the Registrar sees them, for the audit entry. */
    private const LABELS = [
        'first_name' => 'First name',
        'middle_name' => 'Middle name',
        'last_name' => 'Last name',
        'suffix' => 'Suffix',
        'lrn' => 'LRN',
        'gender' => 'Sex',
        'date_of_birth' => 'Date of birth',
        'guardian_name' => 'Guardian',
        'guardian_relation' => 'Guardian relationship',
        'guardian_mobile' => 'Mobile number',
        'guardian_email' => 'Guardian email',
        'address_street' => 'House / Street',
        'address_barangay' => 'Barangay',
        'address_city' => 'City / Municipality',
        'address_province' => 'Province',
        'address_zip' => 'ZIP',
    ];

    /* ------------------------------------------------------------------
     | Withdrawal
     |----------------------------------------------------------------- */

    /**
     * File a withdrawal.
     *
     * This is what actually changes the learner's Student Status — to
     * Transferred Out or Withdrawn, immediately. "Pending clearance" is not a
     * status of its own; it is what the seven offices still owe, tracked on
     * the withdrawal case and surfaced on the record as a hold, not a second
     * status sitting alongside the real one.
     */
    public function initiateWithdrawal(Request $request, Student $student): JsonResponse
    {
        if ($student->hasLeft()) {
            throw ValidationException::withMessages([
                'withdrawal' => 'This learner is already '.$student->studentStatusLabel().'.',
            ]);
        }

        if ($student->withdrawals()->where('status', StudentWithdrawal::PENDING)->exists()) {
            throw ValidationException::withMessages([
                'withdrawal' => 'A withdrawal is already in progress for this learner.',
            ]);
        }

        $validated = $request->validate([
            'effective_date' => ['required', 'date'],
            'reason' => ['required', Rule::in(config('mmsc.withdrawal.reasons', []))],
            'destination_school' => ['nullable', 'string', 'max:160'],
            'letter' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'reason.in' => 'Choose one of the school\'s withdrawal reasons.',
        ]);

        $charge = WithdrawalCharge::for($student, $validated['effective_date']);
        $outcome = WithdrawalCharge::outcomeFor($validated['reason']);
        $previousStatus = $student->student_status ?: Student::ACTIVE;

        $letter = $request->file('letter');
        $path = $letter?->store("withdrawals/{$student->id}", 'local');

        $withdrawal = $student->withdrawals()->create([
            'effective_date' => $validated['effective_date'],
            'reason' => $validated['reason'],
            'destination_school' => $validated['destination_school'] ?? null,
            'letter_path' => $path,
            'letter_original_name' => $letter?->getClientOriginalName(),

            // Snapshotted as quoted — a later change to the fee table must not
            // restate what this family was told on this date.
            'charge_amount' => $charge['amount'],
            'charge_percent' => $charge['percent'],
            'charge_band' => $charge['band'],
            'charge_basis' => $charge['basis'],

            'status' => StudentWithdrawal::PENDING,
            'outcome_status' => $outcome,
            'previous_student_status' => $previousStatus,
            'submitted_by' => $request->user()->id,
            'submitted_at' => now(),
        ]);

        $student->forceFill(['student_status' => $outcome])->save();

        $this->routeClearance($student);

        // Guidance's own task for a departing learner. A task, not a judgement:
        // it lands as "Exit interview pending" and says nothing about conduct.
        // Governed by mmsc.guidance.require_exit_interview, so a school that
        // does not interview every leaver raises nothing.
        GuidanceClearance::raiseExitInterview($student, $withdrawal->reason);

        $this->log(
            $student,
            "Withdrawal filed — {$previousStatus} → {$student->studentStatusLabel()}, effective "
                .$withdrawal->effective_date->format('M j, Y')
                .', reason: '.$withdrawal->reason
                .', charge PHP '.number_format($charge['amount']).' ('.$charge['band'].')'
                .' — clearance still owed from '.count(StudentWithdrawal::clearanceOffices()).' office(s)',
            'warning'
        );

        return $this->fresh($student, $student->fullName().' is now '.$student->studentStatusLabel()
            .' — clearance routed to '.count(StudentWithdrawal::clearanceOffices()).' offices');
    }

    /**
     * Open a clearance task for each office that has to sign a withdrawal.
     *
     * An office that already cleared this learner for the year keeps its
     * sign-off; only the ones with nothing on file get a pending task, so
     * filing a withdrawal never wipes work an office has already done.
     */
    private function routeClearance(Student $student): void
    {
        foreach (StudentWithdrawal::clearanceOffices() as $department) {
            StudentClearance::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_year' => $student->academic_year,
                    'department' => $department,
                ],
                ['status' => StudentClearance::PENDING],
            );
        }
    }

    /**
     * Close out a withdrawal once every office has signed.
     *
     * The learner's Student Status changed the moment the withdrawal was
     * filed — this does not touch it again. What finishes here is the
     * clearance case itself: it stops appearing as owed, and SF10 release
     * (already open again the instant Accounting and Library cleared) gets a
     * formal record that the whole round is closed, not just quietly true.
     */
    public function completeWithdrawal(Request $request, Student $student): JsonResponse
    {
        $withdrawal = $student->withdrawals()->where('status', StudentWithdrawal::PENDING)->first();

        if ($withdrawal === null) {
            throw ValidationException::withMessages([
                'withdrawal' => 'There is no withdrawal in progress for this learner.',
            ]);
        }

        $student->load('clearances');
        $withdrawal->setRelation('student', $student);

        $outstanding = $withdrawal->outstandingOffices();

        if ($outstanding !== []) {
            $labels = collect($outstanding)
                ->map(fn (string $key) => StudentClearance::departments()[$key] ?? $key)
                ->implode(', ');

            throw ValidationException::withMessages([
                'withdrawal' => "Still awaiting clearance from: {$labels}.",
            ]);
        }

        $withdrawal->forceFill([
            'status' => StudentWithdrawal::COMPLETED,
            'completed_by' => $request->user()->id,
            'completed_at' => now(),
        ])->save();

        // The learner leaves the class roster only now, and only from a draft
        // section — a finalized roster is an official document, and removing a
        // name from one silently is exactly what "finalized" exists to prevent.
        if ($student->section && ! $student->section->is_finalized) {
            $student->forceFill(['section_id' => null])->save();
        }

        $this->log(
            $student,
            'Withdrawal clearance completed — all '.count(StudentWithdrawal::clearanceOffices())
                ." office(s) signed, {$student->studentStatusLabel()} stands, SF10 release hold lifted",
            'warning'
        );

        return $this->fresh($student, 'Withdrawal clearance completed for '.$student->fullName());
    }

    /**
     * Cancel a withdrawal in progress, restoring the Student Status the
     * learner held *before* filing — not blindly resetting to Active, since
     * they may have been Suspended, or something else, when the family asked
     * to leave.
     */
    public function cancelWithdrawal(Request $request, Student $student): JsonResponse
    {
        $withdrawal = $student->withdrawals()->where('status', StudentWithdrawal::PENDING)->first();

        if ($withdrawal === null) {
            throw ValidationException::withMessages([
                'withdrawal' => 'There is no withdrawal in progress for this learner.',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Give a reason — the family was told this withdrawal was filed.',
        ]);

        $withdrawal->forceFill([
            'status' => StudentWithdrawal::CANCELLED,
            'cancel_reason' => $validated['reason'],
        ])->save();

        $previous = $student->studentStatusLabel();
        $restored = $withdrawal->previous_student_status ?: Student::ACTIVE;

        $student->forceFill(['student_status' => $restored])->save();

        $this->log(
            $student,
            "Withdrawal cancelled — {$previous} → {$student->fresh()->studentStatusLabel()} — ".$validated['reason'],
            'warning'
        );

        return $this->fresh($student, 'Withdrawal cancelled — the learner stays on the roster');
    }

    /* ------------------------------------------------------------------ */

    private function log(Student $student, string $action, string $severity = 'info'): void
    {
        AuditLog::record(
            $action,
            $student->student_no.' — '.$student->fullName(),
            'student-record',
            $severity
        );
    }

    private function fresh(Student $student, string $message): JsonResponse
    {
        $student->refresh();

        return response()->json([
            'ok' => true,
            'message' => $message,
            'record' => StudentRecordsPresenter::record($student),
            'records' => StudentRecordsPresenter::payload(config('mmsc.academic_year', '2026-2027')),
        ]);
    }
}
