<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\ReactivationRequest;
use App\Models\Student;
use App\Models\User;
use App\Support\AdmissionEnroller;
use App\Support\AdmissionNotifier;
use App\Support\ReactivationEligibility;
use App\Support\RealtimeSync;
use App\Support\StudentLedger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReactivationController extends Controller
{
    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate(['lrn' => ['required', 'string', 'size:12'], 'birthdate' => ['required', 'date_format:Y-m-d'], 'requested_by' => ['required', 'string', 'min:2', 'max:120'], 'email' => ['required', 'email', 'max:255'], 'mobile' => ['required', 'string', 'regex:/^(?=.*\d)[0-9()+\-\s]{7,30}$/']]);
        $student = Student::where('lrn', $data['lrn'])->whereDate('date_of_birth', $data['birthdate'])->first();
        if (! $student || ! ReactivationEligibility::eligible($student)) {
            return response()->json(['ok' => true, 'message' => 'If your record is eligible, your request has been submitted.']);
        }
        self::expireForStudent($student);
        if ($student->reactivationRequests()->where('status', ReactivationRequest::PENDING)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->exists()) {
            return response()->json(['ok' => true, 'message' => 'If your record is eligible, your request has been submitted.']);
        }
        $row = DB::transaction(function () use ($student, $data) {
            $locked = Student::whereKey($student->id)->lockForUpdate()->firstOrFail();
            if (! ReactivationEligibility::eligible($locked) || self::hasOpenRequest($locked)) {
                return null;
            }
            $code = self::nextCode();

            return ReactivationRequest::create(['student_id' => $locked->id, 'reference_code' => $code, 'requested_by' => $data['requested_by'], 'contact_email' => $data['email'], 'contact_mobile' => AdmissionApplicationController::normaliseMobile($data['mobile']), 'status' => ReactivationRequest::PENDING, 'proposed_grade' => ReactivationEligibility::proposedGrade($locked), 'expires_at' => ReactivationRequest::validityDeadline(now())]);
        });
        if (! $row) {
            return response()->json(['ok' => true, 'message' => 'If your record is eligible, your request has been submitted.']);
        }
        AuditLog::record('Balik-Aral request submitted — '.$row->reference_code, 'Public returning-student request', 'enrollment');
        RealtimeSync::registrar([RealtimeSync::REACTIVATIONS]);
        try {
            Mail::raw('Your returning-student request was received. Reference: '.$row->reference_code, fn ($m) => $m->to($row->contact_email)->subject('MMSC returning-student request received'));
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['ok' => true, 'message' => 'If your record is eligible, your request has been submitted.']);
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']])['q']);
        $rows = Student::query()->where(function ($query) use ($q) {
            $query->where('student_no', 'like', '%'.$q.'%')->orWhere('lrn', 'like', '%'.$q.'%')->orWhere('first_name', 'like', '%'.$q.'%')->orWhere('last_name', 'like', '%'.$q.'%');
        })->orderBy('last_name')->limit(30)->get()->filter(fn (Student $s) => ReactivationEligibility::eligible($s))->map(fn (Student $s) => ['id' => $s->id, 'name' => $s->fullName(), 'student_no' => $s->student_no, 'grade' => $s->grade_level])->values();

        return response()->json(['rows' => $rows]);
    }

    public function show(ReactivationRequest $reactivation): JsonResponse
    {
        $s = $reactivation->student;
        $ledger = StudentLedger::for($s);
        $balance = (int) $ledger['totals']['balance'];

        return response()->json(['request' => $this->present($reactivation), 'record' => ['name' => $s->fullName(), 'student_no' => $s->student_no, 'grade' => $s->grade_level, 'academic_year' => $s->academic_year, 'eosy_status' => $s->eosy_status, 'proposed_grade' => $reactivation->proposed_grade, 'records' => $s->academicRecords()->orderByDesc('school_year')->limit(5)->get(['school_year', 'grade_level', 'eosy_result'])->toArray(), 'prior_balance' => $balance, 'prior_obligations' => $ledger['lines'], 'balance_blocking' => config('mmsc.balik_aral.require_prior_balance_settled', false) && $balance > 0]]);
    }

    public function approve(Request $request, ReactivationRequest $reactivation): JsonResponse
    {
        $strands = collect(AdmissionApplication::SHS_STRANDS)->flatten(1)->pluck('value')->all();
        $data = $request->validate(['confirmed_grade' => ['required', Rule::in(self::grades())], 'strand' => ['nullable', Rule::in($strands)], 'grade_note' => ['nullable', 'string', 'min:10', 'max:1000'], 'voucher_type' => ['nullable', Rule::in(array_keys(AdmissionApplication::VOUCHER_TYPES))]]);

        return DB::transaction(function () use ($request, $reactivation, $data) {
            $r = ReactivationRequest::whereKey($reactivation->id)->lockForUpdate()->firstOrFail();
            if (! $r->isOpen()) {
                throw ValidationException::withMessages(['request' => 'This request is closed or expired.']);
            }
            $s = Student::whereKey($r->student_id)->lockForUpdate()->firstOrFail();
            if (config('mmsc.balik_aral.require_prior_balance_settled', false) && StudentLedger::balanceFor($s) > 0) {
                throw ValidationException::withMessages(['balance' => 'Prior-year balance must be settled before approval.']);
            }
            if (! ReactivationEligibility::eligible($s)) {
                throw ValidationException::withMessages(['request' => 'This learner is no longer eligible.']);
            }
            if ($r->proposed_grade === null && blank($data['grade_note'])) {
                throw ValidationException::withMessages(['grade_note' => 'Explain the grade decision when no grade can be proposed.']);
            }
            $latest = $s->academicRecords()->whereNotNull('eosy_result')->orderByDesc('school_year')->first();
            $completedGrade = (int) preg_replace('/\D/', '', (string) $latest?->grade_level);
            $gradeNumber = (int) preg_replace('/\D/', '', $data['confirmed_grade']);
            $band = $gradeNumber <= 6 ? 'elem' : ($gradeNumber <= 10 ? 'jhs' : 'shs');
            $chosenStrand = $band === 'shs' ? ($data['strand'] ?? $s->strand) : null;
            $isGradeTenCompleter = $completedGrade === 10 || ($s->eosy_status === Student::EOSY_COMPLETER && (int) preg_replace('/\D/', '', (string) $s->grade_level) === 10);
            if ($data['confirmed_grade'] === 'Grade 11' && $isGradeTenCompleter && blank($chosenStrand)) {
                throw ValidationException::withMessages(['strand' => 'Choose a strand for a learner completing Grade 10.']);
            }
            if ($band === 'shs' && blank($chosenStrand)) {
                throw ValidationException::withMessages(['strand' => 'Choose a strand for Senior High.']);
            }
            $voucher = $data['voucher_type'] ?? null;
            $app = AdmissionApplication::create(['google_id' => 'balik-aral-'.Str::uuid(), 'google_email' => 'balik-aral+'.Str::uuid().'@'.AdmissionApplication::PLACEHOLDER_EMAIL_DOMAIN, 'reference_code' => $r->reference_code, 'status' => AdmissionApplication::STATUS_SUBMITTED, 'current_step' => 4, 'academic_year' => config('mmsc.academic_year'), 'grade_level' => $band, 'shs_track' => $band === 'shs' ? ($chosenStrand ? self::trackFor($chosenStrand) : null) : null, 'shs_strand' => $band === 'shs' ? $chosenStrand : null, 'applicant_type' => 'continuing', 'last_grade_completed' => $latest?->grade_level, 'balik_aral_grade' => $data['confirmed_grade'], 'lrn' => $s->lrn, 'first_name' => $s->first_name, 'middle_name' => $s->middle_name, 'last_name' => $s->last_name, 'suffix' => $s->suffix, 'date_of_birth' => $s->date_of_birth, 'gender' => $s->gender, 'guardian_name' => $r->requested_by, 'guardian_email' => $r->contact_email, 'guardian_mobile' => $r->contact_mobile, 'voucher_status' => $voucher ? 'yes' : 'no', 'voucher_type' => $voucher, 'submitted_at' => now(), 'expires_at' => ReactivationRequest::validityDeadline(now()), 'onsite_verified_at' => now(), 'review_status' => AdmissionApplication::REVIEW_AWAITING_PAYMENT, 'source' => 'balik_aral', 'student_id' => $s->id]);
            foreach ($app->documentChecklist() as $item) {
                AdmissionDocument::create(['admission_application_id' => $app->id, 'doc_key' => $item['key'], 'status' => AdmissionDocument::VERIFIED_ORIGINAL, 'source' => 'admission', 'verified_by' => $request->user()->id, 'verified_at' => now()]);
            }
            $r->forceFill(['status' => ReactivationRequest::APPROVED, 'decided_by' => $request->user()->id, 'decided_at' => now(), 'decision_reason' => $data['grade_note'] ?? 'Approved', 'confirmed_grade' => $data['confirmed_grade'], 'strand' => $chosenStrand, 'voucher_type' => $voucher, 'admission_application_id' => $app->id])->save();
            AuditLog::record('Balik-Aral request approved — '.$r->reference_code, $s->fullName(), 'enrollment', 'warning');
            RealtimeSync::registrar([RealtimeSync::REACTIVATIONS]);

            return response()->json(['ok' => true, 'request' => $this->present($r->fresh()), 'application_id' => $app->id]);
        });
    }

    public function decline(Request $request, ReactivationRequest $reactivation): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);
        $reactivation = DB::transaction(function () use ($request, $reactivation, $data) {
            $locked = ReactivationRequest::whereKey($reactivation->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->isOpen(), 422);
            $locked->forceFill(['status' => ReactivationRequest::DECLINED, 'decided_by' => $request->user()->id, 'decided_at' => now(), 'decision_reason' => $data['reason']])->save();
            AuditLog::record('Balik-Aral request declined — '.$locked->reference_code, $locked->student->fullName(), 'enrollment', 'warning');

            return $locked;
        });
        RealtimeSync::registrar([RealtimeSync::REACTIVATIONS]);

        return response()->json(['ok' => true, 'request' => $this->present($reactivation)]);
    }

    public function verifyDocument(Request $request, AdmissionApplication $application, AdmissionDocument $document): JsonResponse
    {
        abort_unless($application->source === 'balik_aral' && $document->admission_application_id === $application->id, 404);
        $document->forceFill(['status' => AdmissionDocument::VERIFIED_ORIGINAL, 'verified_by' => $request->user()->id, 'verified_at' => now()])->save();
        AuditLog::record('Balik-Aral document sighted — '.$document->doc_key, $application->reference_code, 'admission');
        RealtimeSync::registrar([RealtimeSync::REACTIVATIONS]);

        return response()->json(['ok' => true]);
    }

    public function confirmEnrollment(Request $request, ReactivationRequest $reactivation): JsonResponse
    {
        $email = $request->validate(['confirmed_email' => ['required', 'email', 'max:255']])['confirmed_email'];
        $credential = DB::transaction(function () use ($reactivation, $request, $email) {
            $r = ReactivationRequest::whereKey($reactivation->id)->lockForUpdate()->firstOrFail();
            $app = AdmissionApplication::whereKey($r->admission_application_id)->lockForUpdate()->firstOrFail();
            if ($app->review_status !== AdmissionApplication::REVIEW_PAYMENT_CLEARED) {
                throw ValidationException::withMessages(['payment' => 'Accounting must clear payment before enrollment.']);
            }
            if ($app->documents()->where('status', '!=', AdmissionDocument::VERIFIED_ORIGINAL)->exists()) {
                throw ValidationException::withMessages(['documents' => 'Sight every required original before enrollment.']);
            }
            $student = Student::whereKey($app->student_id)->lockForUpdate()->firstOrFail();
            $user = $student->user_id ? User::whereKey($student->user_id)->lockForUpdate()->first() : null;
            if (! $user) {
                throw ValidationException::withMessages(['account' => 'No existing learner portal account is linked to this record.']);
            }
            $password = Str::password(12);
            $user->forceFill(['password' => Hash::make($password), 'must_change_password' => true])->save();
            $app->forceFill(['guardian_email' => $email]);
            AdmissionEnroller::reactivate($app, $r->confirmed_grade);
            $app->forceFill(['review_status' => AdmissionApplication::REVIEW_OFFICIALLY_ENROLLED, 'enrolled_at' => now(), 'expires_at' => null, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();
            $r->forceFill(['contact_email' => $email])->save();
            AuditLog::record('Balik-Aral enrollment confirmed — '.$r->reference_code, $student->fullName(), 'enrollment', 'warning');
            if (strcasecmp((string) $user->email, $email) !== 0) {
                AuditLog::record('Balik-Aral credential sent to confirmed alternate contact; account email unchanged', $student->fullName(), 'security', 'warning');
            }

            return ['email' => $email, 'name' => $student->fullName(), 'login' => $user->email, 'password' => $password, 'reference' => $r->reference_code, 'student' => $student->fresh(['user', 'parentUser'])];
        });
        AdmissionNotifier::returningCredential($credential['email'], $credential['name'], $credential['login'], $credential['password'], $credential['reference']);
        $student = $credential['student'];
        RealtimeSync::registrar([RealtimeSync::REACTIVATIONS, RealtimeSync::STUDENT_RECORDS, RealtimeSync::SECTIONING, RealtimeSync::ENROLLMENT_STATUS]);
        if ($student) {
            RealtimeSync::family($student->user, $student->parentUser, [RealtimeSync::STUDENT_RECORDS]);
        }

        return response()->json(['ok' => true]);
    }

    public function index(): JsonResponse
    {
        self::expireGlobally();
        $rows = ReactivationRequest::with('student', 'application')
            ->where(function ($query) {
                $query->where('status', ReactivationRequest::PENDING)
                    ->orWhere(function ($approved) {
                        $approved->where('status', ReactivationRequest::APPROVED)
                            ->whereHas('application', fn ($application) => $application->whereIn('review_status', [AdmissionApplication::REVIEW_AWAITING_PAYMENT, AdmissionApplication::REVIEW_PAYMENT_CLEARED]));
                    });
            })
            ->latest()
            ->get()
            ->map(fn ($r) => $this->present($r));

        return response()->json(['rows' => $rows, 'count' => $rows->count()]);
    }

    public function beginFromRecord(Request $request, Student $student): JsonResponse
    {
        abort_unless(ReactivationEligibility::eligible($student), 422);
        $row = DB::transaction(function () use ($student) {
            $locked = Student::whereKey($student->id)->lockForUpdate()->firstOrFail();
            self::expireForStudent($locked);
            if (self::hasOpenRequest($locked)) {
                return $locked->reactivationRequests()->whereIn('status', [ReactivationRequest::PENDING, ReactivationRequest::APPROVED])->latest()->first();
            }

            return ReactivationRequest::create(['student_id' => $locked->id, 'reference_code' => self::nextCode(), 'requested_by' => $locked->guardian_name ?: 'Registrar initiated', 'contact_email' => $locked->guardian_email ?: ($locked->user?->email ?? ''), 'contact_mobile' => $locked->guardian_mobile ?: '0000000', 'status' => ReactivationRequest::PENDING, 'proposed_grade' => ReactivationEligibility::proposedGrade($locked), 'expires_at' => ReactivationRequest::validityDeadline(now())]);
        });
        AuditLog::record('Balik-Aral review opened from student record — '.$row->reference_code, $student->fullName(), 'enrollment');
        RealtimeSync::registrar([RealtimeSync::REACTIVATIONS]);

        return response()->json(['ok' => true, 'request' => $this->present($row)]);
    }

    private function present(ReactivationRequest $r): array
    {
        return ['id' => $r->id, 'reference_code' => $r->reference_code, 'name' => $r->student?->fullName(), 'student_no' => $r->student?->student_no, 'status' => $r->status, 'requested_by' => $r->requested_by, 'email' => $r->contact_email, 'mobile' => $r->contact_mobile, 'proposed_grade' => $r->proposed_grade, 'confirmed_grade' => $r->confirmed_grade, 'expires_at' => $r->expires_at?->toDateString(), 'application_id' => $r->admission_application_id, 'review_status' => $r->application?->review_status];
    }

    private static function hasOpenRequest(Student $student): bool
    {
        return $student->reactivationRequests()->where(function ($q) {
            $q->where(function ($pending) {
                $pending->where('status', ReactivationRequest::PENDING)->where(fn ($expiry) => $expiry->whereNull('expires_at')->orWhere('expires_at', '>', now()));
            })
                ->orWhere(function ($approved) {
                    $approved->where('status', ReactivationRequest::APPROVED)->whereHas('application', fn ($app) => $app->whereIn('review_status', [AdmissionApplication::REVIEW_AWAITING_PAYMENT, AdmissionApplication::REVIEW_PAYMENT_CLEARED]));
                });
        })->exists();
    }

    private static function expireForStudent(Student $student): void
    {
        $student->reactivationRequests()->where('status', ReactivationRequest::PENDING)->whereNotNull('expires_at')->where('expires_at', '<=', now())->get()->each(function (ReactivationRequest $r) use ($student) {
            $r->forceFill(['status' => ReactivationRequest::EXPIRED])->save();
            AuditLog::record('Balik-Aral request expired — '.$r->reference_code, $student->fullName(), 'enrollment');
        });
    }

    private static function expireGlobally(): void
    {
        ReactivationRequest::with('student')->where('status', ReactivationRequest::PENDING)->whereNotNull('expires_at')->where('expires_at', '<=', now())->get()->each(function (ReactivationRequest $r) {
            $r->forceFill(['status' => ReactivationRequest::EXPIRED])->save();
            AuditLog::record('Balik-Aral request expired — '.$r->reference_code, $r->student?->fullName() ?? $r->reference_code, 'enrollment');
        });
    }

    private static function grades(): array
    {
        return array_map(fn ($i) => 'Grade '.$i, range(1, 12));
    }

    private static function trackFor(?string $strand): ?string
    {
        foreach (AdmissionApplication::SHS_STRANDS as $track => $rows) {
            if (collect($rows)->contains('value', $strand)) {
                return $track;
            }
        }

        return null;
    }

    private static function nextCode(): string
    {
        return DB::transaction(function () {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::select('select pg_advisory_xact_lock(71026007)');
            }
            $year = substr((string) config('mmsc.academic_year'), 0, 4);
            $last = ReactivationRequest::where('reference_code', 'like', 'BA-'.$year.'-%')->orderByDesc('id')->value('reference_code');
            $next = $last ? ((int) substr($last, -5)) + 1 : 1;

            return 'BA-'.$year.'-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
        });
    }
}
