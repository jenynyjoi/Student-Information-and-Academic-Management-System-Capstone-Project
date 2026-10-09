<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admission\AdmissionAddressStepRequest;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Support\AdmissionSession;
use App\Support\Lrn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmissionApplicationController extends Controller
{
    private const MAX_UPLOAD_KB = 5120; // 5 MB per the on-screen upload guidelines

    /**
     * Create-or-fetch the signed-in applicant's draft application.
     */
    private function application(): AdmissionApplication
    {
        $identity = AdmissionSession::get();

        $application = AdmissionApplication::with('documents')
            ->where('google_id', $identity['google_id'])
            ->latest('id')
            ->first();

        if (! $application) {
            $application = AdmissionApplication::create([
                'google_id' => $identity['google_id'],
                'google_email' => $identity['email'],
                'google_name' => $identity['name'],
                'google_avatar' => $identity['avatar'],
                'guardian_email' => $identity['email'],
                'status' => AdmissionApplication::STATUS_DRAFT,
                'current_step' => 0,
                'voucher_status' => 'no',
            ]);

            $application->setRelation('documents', collect());
        }

        return $application;
    }

    private function guardEditable(AdmissionApplication $application): void
    {
        if ($application->isSubmitted()) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been submitted and can no longer be edited.',
            ]);
        }
    }

    /**
     * A submitted application is frozen — except for what the Registrar is
     * actively waiting on: a replacement for a flagged document, a deferred
     * document now in hand, and (elsewhere) the Affidavit of Undertaking.
     * MMSC has no separate applicant tracking portal, so all of those come
     * back through this same admission access.
     */
    private function guardResubmittable(AdmissionApplication $application, ?AdmissionDocument $doc): void
    {
        if (! $application->isSubmitted()) {
            return;
        }

        if ($application->isTerminal()) {
            throw ValidationException::withMessages([
                'application' => 'This application is closed. Please contact the Office of the Registrar.',
            ]);
        }

        $reopened = [
            AdmissionDocument::FOR_RESUBMISSION,
            AdmissionDocument::TO_FOLLOW_APPROVED,
            AdmissionDocument::TO_FOLLOW_DECLINED,
        ];

        if (! in_array($doc?->status, $reopened, true)) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been submitted. Only documents the Registrar is still waiting on can be uploaded.',
            ]);
        }
    }

    /**
     * Normalise a PH mobile number down to its digits (max 11, e.g. 09171234567).
     */
    public static function normaliseMobile(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        return substr(preg_replace('/\D/', '', $value), 0, 11) ?: null;
    }

    public function saveStep(AdmissionAddressStepRequest $request): JsonResponse
    {
        $application = $this->application();
        $this->guardEditable($application);

        $step = (int) $request->input('step', 0);

        $data = match ($step) {
            0 => self::validateProgramStep($request, $application),
            1 => self::validatePersonalStep($request),
            default => [],
        };

        // filler_type is chosen at the intake gate, before the numbered steps begin.
        if ($request->has('filler_type')) {
            $data['filler_type'] = $request->validate([
                'filler_type' => ['nullable', Rule::in(['parent', 'student'])],
            ])['filler_type'];
        }

        // Persist what was typed before gating, so a step that fails validation
        // still keeps its work while the applicant fixes the errors.
        $application->fill($data)->save();

        // Only then may the applicant move on — and current_step must not
        // advance past a step that was just rejected.
        self::validateStepsForAdvance($application, $step, (int) $request->input('target_step', $step));

        // Drafts advance the furthest-reached step but never rewind it, so
        // jumping back to edit an earlier section doesn't lose your place.
        // Casting matters: max(null, 0) returns null in PHP, which would violate
        // the column's NOT NULL constraint on a freshly-created draft.
        $application->forceFill([
            'current_step' => max((int) $application->current_step, min($step + 1, 3)),
        ])->save();

        return response()->json([
            'ok' => true,
            'application' => self::present($application->fresh('documents')),
        ]);
    }

    /**
     * Step 1 — program selection & educational background.
     *
     * Draft-tolerant: fields may be blank while the applicant is still filling
     * the form. Enum/format correctness is enforced here; presence is enforced
     * at submit time by {@see validateForSubmission()}.
     *
     * @return array<string, mixed>
     */
    public static function validateProgramStep(Request $request, ?AdmissionApplication $application = null): array
    {
        if ($request->input('school_year_completed') === 'Other') {
            $request->merge([
                'school_year_completed_other' => AdmissionApplication::normalizeSchoolYearLabel(
                    $request->input('school_year_completed_other')
                ),
            ]);
        }

        $lastGradeRule = ['nullable', 'string', 'max:30'];
        if ($request->input('applicant_type') === 'transferee') {
            $gradeRanges = [
                'elem' => range(1, 6),
                'jhs' => range(7, 10),
                'shs' => range(11, 12),
            ];
            $allowedGrades = collect($gradeRanges[$request->input('grade_level')] ?? [])
                ->map(fn (int $grade) => 'Grade '.$grade)
                ->all();

            if ($allowedGrades !== []) {
                $lastGradeRule[] = Rule::in($allowedGrades);
            }
        }

        $validated = $request->validate([
            'grade_level' => ['nullable', Rule::in(array_keys(AdmissionApplication::GRADE_LEVELS))],
            'shs_track' => ['nullable', Rule::in(array_keys(AdmissionApplication::SHS_TRACKS))],
            'shs_strand' => ['nullable', 'string', 'max:60'],
            'applicant_type' => ['nullable', Rule::in(array_keys(AdmissionApplication::APPLICANT_TYPES))],
            'prev_school_name' => ['nullable', 'string', 'max:255'],
            'prev_school_type' => ['nullable', Rule::in(array_keys(AdmissionApplication::SCHOOL_TYPES))],
            'last_grade_completed' => $lastGradeRule,
            'school_year_completed' => ['nullable', 'string', 'max:30'],
            'school_year_completed_other' => ['nullable', 'string', 'max:30'],
            'lrn' => ['nullable', 'digits:12'],
            'transfer_reason' => ['nullable', 'string', 'max:60'],
            'voucher_status' => ['nullable', Rule::in(['no', 'yes'])],
            'voucher_type' => ['nullable', Rule::in(array_keys(AdmissionApplication::VOUCHER_TYPES))],
        ], [
            'lrn.required' => 'LRN is required',
            'lrn.digits' => 'The LRN must contain exactly 12 digits and numbers only.',
        ]);

        if (filled($validated['lrn'] ?? null)
            && Lrn::taken($validated['lrn'], applicationId: $application?->id)) {
            throw ValidationException::withMessages(['lrn' => Lrn::message($validated['lrn'])]);
        }

        if (($validated['school_year_completed'] ?? null) === 'Other'
            && filled($validated['school_year_completed_other'] ?? null)
            && ! AdmissionApplication::isSchoolYearLabel($validated['school_year_completed_other'])) {
            throw ValidationException::withMessages([
                'school_year_completed_other' => 'Use the format SY 0000-0000, for example SY 2025-2026.',
            ]);
        }

        if (($validated['school_year_completed'] ?? null) !== 'Other') {
            $validated['school_year_completed_other'] = null;
        }

        // A strand only exists within its track — drop stale values when the
        // track changes or the applicant moves off Senior High.
        if (($validated['grade_level'] ?? null) !== 'shs') {
            $validated['shs_track'] = null;
            $validated['shs_strand'] = null;
        } elseif (filled($validated['shs_strand'] ?? null)) {
            $valid = collect(AdmissionApplication::SHS_STRANDS[$validated['shs_track'] ?? ''] ?? [])
                ->pluck('value')->all();

            if (! in_array($validated['shs_strand'], $valid, true)) {
                $validated['shs_strand'] = null;
            }
        }

        $automaticVoucherType = AdmissionApplication::automaticVoucherType($validated);
        if ($automaticVoucherType !== null) {
            $validated['voucher_status'] = 'yes';
            $validated['voucher_type'] = $automaticVoucherType;
        } elseif (($validated['voucher_type'] ?? null) === 'Public JHS Graduate') {
            $validated['voucher_status'] = 'no';
            $validated['voucher_type'] = null;
        }

        // Vouchers are only offered for JHS/SHS.
        if (! in_array($validated['grade_level'] ?? null, ['jhs', 'shs'], true)) {
            $validated['voucher_status'] = 'no';
            $validated['voucher_type'] = null;
        } elseif (($validated['voucher_status'] ?? 'no') === 'no') {
            $validated['voucher_type'] = null;
        }

        // "Reason for transfer" and "last grade completed" are transferee-only.
        if (($validated['applicant_type'] ?? null) !== 'transferee') {
            $validated['transfer_reason'] = null;
            $validated['last_grade_completed'] = null;
        }

        return $validated;
    }

    /**
     * Step 2 — student personal information, address, siblings, parents, guardian.
     *
     * @return array<string, mixed>
     */
    public static function validatePersonalStep(Request $request, ?AdmissionApplication $application = null): array
    {
        foreach (['address_street', 'address_barangay', 'address_city', 'address_province', 'address_zip', 'telephone_no'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => trim($request->input($field))]);
            }
        }

        $validated = $request->validate([
            'first_name' => ['nullable', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'no_middle_name' => ['nullable', 'boolean'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'suffix' => ['nullable', Rule::in(['Jr.', 'Sr.', 'II', 'III', 'IV', 'V'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(['Male', 'Female'])],
            'place_of_birth' => ['nullable', 'string', 'max:150'],
            'nationality' => ['nullable', 'string', 'max:60'],
            'religion' => ['nullable', 'string', 'max:60'],
            'mother_tongue' => ['nullable', 'string', 'max:60'],

            // DepEd's SF1 asks every learner for their IP (Ethnic Group), so
            // the register can be filled from the record rather than chased
            // afterwards. Optional, and deliberately free text: the list of
            // recognised groups is long, regional, and not ours to shorten.
            'ip_ethnic_group' => ['nullable', 'string', 'max:80'],

            'address_street' => ['nullable', 'string', 'max:255'],
            'address_barangay' => ['nullable', 'string', 'max:100'],
            'address_city' => ['nullable', 'string', 'max:120'],
            'address_province' => ['nullable', 'string', 'max:120'],
            'address_zip' => ['nullable', 'string', 'regex:/^\d{4}$/'],
            'telephone_no' => ['nullable', 'string', 'regex:/^\d{1,15}$/'],

            'has_sibling' => ['nullable', 'boolean'],
            'siblings' => ['nullable', 'array', 'max:10'],
            'siblings.*.name' => ['nullable', 'string', 'max:120'],
            'siblings.*.grade' => ['nullable', 'string', 'max:40'],

            'father_name' => ['nullable', 'string', 'max:120'],
            'father_occupation' => ['nullable', 'string', 'max:120'],
            'father_mobile' => ['nullable', 'string', 'max:20'],
            'mother_name' => ['nullable', 'string', 'max:120'],
            'mother_occupation' => ['nullable', 'string', 'max:120'],
            'mother_mobile' => ['nullable', 'string', 'max:20'],

            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_relation' => ['nullable', Rule::in(['Mother', 'Father', 'Grandparent', 'Sibling', 'Legal Guardian', 'Other'])],
            'guardian_email' => self::guardianEmailRules((bool) $application?->is_walk_in),
            'guardian_mobile' => ['nullable', 'string', 'max:20'],
        ], [
            'date_of_birth.date' => 'Enter a valid date of birth.',
            'date_of_birth.before' => 'Date of birth must be before today.',
            'guardian_email.required' => 'Enter the guardian\'s email address.',
            'guardian_email.email' => 'Enter a valid guardian email address.',
        ]);

        // "No middle name" is authoritative over whatever is in the box.
        if ($validated['no_middle_name'] ?? false) {
            $validated['middle_name'] = null;
        }

        foreach (['father_mobile', 'mother_mobile', 'guardian_mobile'] as $field) {
            if (array_key_exists($field, $validated)) {
                $validated[$field] = self::normaliseMobile($validated[$field]);
            }
        }

        // Drop blank sibling rows; clear the list entirely when "No" is selected.
        if (! ($validated['has_sibling'] ?? false)) {
            $validated['siblings'] = null;
        } elseif (isset($validated['siblings'])) {
            $validated['siblings'] = collect($validated['siblings'])
                ->filter(fn ($s) => filled($s['name'] ?? null) || filled($s['grade'] ?? null))
                ->values()
                ->all();
        }

        return $validated;
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        $application = $this->application();

        $allowedKeys = collect($application->documentChecklist())->pluck('key')->all();

        $request->validate([
            'doc_key' => ['required', Rule::in($allowedKeys)],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.self::MAX_UPLOAD_KB],
        ], [
            'doc_key.in' => 'That document is not part of your requirements checklist.',
            'file.max' => 'Maximum file size is 5 MB.',
            'file.mimes' => 'Supported formats are JPG, PNG, and PDF.',
        ]);

        $file = $request->file('file');
        $docKey = $request->string('doc_key')->toString();

        $existing = $application->documents->firstWhere('doc_key', $docKey);

        $this->guardResubmittable($application, $existing);

        $isReplacement = $existing?->status === AdmissionDocument::FOR_RESUBMISSION;

        // Documents contain PSA birth certificates and other sensitive records,
        // so they go to the private disk — never public storage.
        $path = $file->store("admission-documents/{$application->id}", 'local');

        if ($existing?->path) {
            Storage::disk('local')->delete($existing->path);
        }

        $application->documents()->updateOrCreate(
            ['doc_key' => $docKey],
            [
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
                'to_follow' => false,
                'status' => AdmissionDocument::PENDING,
                'remarks' => null,
                'flag_reason' => null,
                'to_follow_reason' => null,
                'to_follow_expected_at' => null,
                'verified_at' => null,
                'verified_by' => null,
            ]
        );

        if ($isReplacement) {
            $this->returnToReview($application->fresh('documents'));
        }

        return response()->json([
            'ok' => true,
            'application' => self::present($application->fresh('documents')),
        ]);
    }

    /**
     * A replacement for a flagged document puts the application back in the
     * Registrar's queue — as "Pending Review — Resubmission", so the queue can
     * tell a fresh submission apart from one that has already been round the
     * loop once, without inventing a separate workflow state for it.
     */
    private function returnToReview(AdmissionApplication $application): void
    {
        if ($application->flaggedDocuments()->isNotEmpty()) {
            return; // Still waiting on other replacements.
        }

        $application->forceFill([
            'review_status' => AdmissionApplication::REVIEW_PENDING,
            'resubmission' => true,
        ])->save();
    }

    public function removeDocument(Request $request): JsonResponse
    {
        $application = $this->application();
        $this->guardEditable($application);

        $request->validate(['doc_key' => ['required', 'string']]);

        $doc = $application->documents->firstWhere('doc_key', $request->input('doc_key'));

        if ($doc) {
            if ($doc->path) {
                Storage::disk('local')->delete($doc->path);
            }
            $doc->delete();
        }

        return response()->json([
            'ok' => true,
            'application' => self::present($application->fresh('documents')),
        ]);
    }

    /**
     * File — or withdraw — a "To Follow" request on a deferrable document.
     *
     * Deferring is a request, not a decision: MMSC needs to know *why* the
     * document isn't coming now and when the applicant expects it, so both are
     * required here and the document lands on the Registrar's desk as
     * "To Follow — Pending Approval" rather than quietly counting as satisfied.
     */
    public function toggleToFollow(Request $request): JsonResponse
    {
        $application = $this->application();
        $this->guardEditable($application);

        $deferrable = collect($application->documentChecklist())
            ->where('allow_to_follow', true)
            ->pluck('key')
            ->all();

        $request->validate([
            'doc_key' => ['required', Rule::in($deferrable)],
        ], [
            'doc_key.in' => 'This document cannot be deferred.',
        ]);

        $docKey = $request->string('doc_key')->toString();
        $doc = $application->documents->firstWhere('doc_key', $docKey);

        if ($doc?->path) {
            throw ValidationException::withMessages([
                'doc_key' => 'Remove the uploaded file first before marking this as "to follow".',
            ]);
        }

        // Undoing a deferral needs no explanation — clear it and stop.
        if ($doc?->to_follow) {
            $doc->forceFill([
                'to_follow' => false,
                'status' => AdmissionDocument::PENDING,
                'to_follow_reason' => null,
                'to_follow_expected_at' => null,
            ])->save();

            return response()->json([
                'ok' => true,
                'application' => self::present($application->fresh('documents')),
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:400'],
        ], [
            'reason.required' => 'Tell the Registrar why this document cannot be submitted yet.',
        ]);

        $application->documents()->updateOrCreate(
            ['doc_key' => $docKey],
            [
                'to_follow' => true,
                'status' => AdmissionDocument::TO_FOLLOW_PENDING,
                'to_follow_reason' => $validated['reason'],
                'to_follow_decline_reason' => null,
            ]
        );

        return response()->json([
            'ok' => true,
            'application' => self::present($application->fresh('documents')),
        ]);
    }

    /**
     * Upload the signed Affidavit of Undertaking the Registrar asked for when
     * approving a "To Follow" request. Stored alongside the document it backs,
     * on the same private disk.
     */
    public function uploadAffidavit(Request $request): JsonResponse
    {
        $application = $this->application();

        $request->validate([
            'doc_key' => ['required', 'string'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.self::MAX_UPLOAD_KB],
        ], [
            'file.max' => 'Maximum file size is 5 MB.',
            'file.mimes' => 'Supported formats are JPG, PNG, and PDF.',
        ]);

        $doc = $application->documents->firstWhere('doc_key', $request->input('doc_key'));

        $awaiting = [AdmissionDocument::AFFIDAVIT_PENDING, AdmissionDocument::AFFIDAVIT_FOR_RESUBMISSION];

        if (! $doc || ! $doc->requires_affidavit || ! in_array($doc->affidavit_status, $awaiting, true)) {
            throw ValidationException::withMessages([
                'doc_key' => 'No Affidavit of Undertaking is being requested for this document.',
            ]);
        }

        $file = $request->file('file');
        $path = $file->store("admission-documents/{$application->id}/affidavits", 'local');

        if ($doc->affidavit_path) {
            Storage::disk('local')->delete($doc->affidavit_path);
        }

        $doc->forceFill([
            'affidavit_path' => $path,
            'affidavit_original_name' => $file->getClientOriginalName(),
            'affidavit_status' => AdmissionDocument::AFFIDAVIT_SUBMITTED,
            'affidavit_remarks' => null,
        ])->save();

        return response()->json([
            'ok' => true,
            'application' => self::present($application->fresh('documents')),
        ]);
    }

    public function submit(Request $request): JsonResponse
    {
        $application = $this->application();
        $this->guardEditable($application);

        foreach (['address_street', 'address_barangay', 'address_city', 'address_province', 'address_zip', 'telephone_no'] as $field) {
            if (is_string($application->{$field})) {
                $application->{$field} = trim($application->{$field});
            }
        }
        $application->save();

        if (! $request->boolean('consent')) {
            throw ValidationException::withMessages([
                'consent' => 'You must agree to the Data Privacy Terms and Conditions.',
            ]);
        }

        self::validateForSubmission($application);

        DB::transaction(function () use ($application) {
            $submittedAt = now();

            $application->forceFill([
                'reference_code' => $application->reference_code
                    ?: AdmissionApplication::generateReferenceCode($application->academic_year),
                'status' => AdmissionApplication::STATUS_SUBMITTED,
                'consent_at' => $submittedAt,
                'submitted_at' => $submittedAt,
                'current_step' => 3,

                // Submission hands the application to the Registrar; the
                // validity clock starts here too (MMSC house rule, see config).
                'review_status' => AdmissionApplication::REVIEW_PENDING,
                'resubmission' => false,
                'expires_at' => AdmissionApplication::validityDeadline($submittedAt),
            ])->save();
        });

        return response()->json([
            'ok' => true,
            'application' => self::present($application->fresh('documents')),
        ]);
    }

    /**
     * The full required-field ruleset, applied only at submit time so that
     * partially-filled drafts can still be saved and resumed.
     */
    public static function validateForSubmission(AdmissionApplication $application): void
    {
        $application->assertWalkInContactEmail();

        $errors = array_merge(
            self::programStepErrors($application),
            self::personalStepErrors($application),
            self::documentStepErrors($application),
        );

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Gate forward navigation: every step from where the applicant stands up to
     * where they are heading must be complete before they may move past it.
     * Going backwards, or saving in place, stays draft-tolerant.
     */
    public static function validateStepsForAdvance(AdmissionApplication $application, int $from, int $to): void
    {
        for ($step = max($from, 0); $step < $to; $step++) {
            $errors = match ($step) {
                0 => self::programStepErrors($application),
                1 => self::personalStepErrors($application),
                2 => self::documentStepErrors($application),
                default => [],
            };

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        }
    }

    /**
     * @param  array<string, string>  $fields  field name => message when blank
     * @return array<string, string>
     */
    public static function requireFilled(AdmissionApplication $application, array $fields): array
    {
        return collect($fields)
            ->filter(fn (string $message, string $field) => blank($application->{$field}))
            ->all();
    }

    /**
     * Step 1 — program selection & educational background.
     *
     * @return array<string, string>
     */
    public static function programStepErrors(AdmissionApplication $application): array
    {
        $errors = self::requireFilled($application, [
            'grade_level' => 'Select a program level.',
            'applicant_type' => 'Select an applicant type.',
            'prev_school_name' => $application->applicant_type === 'transferee'
                ? 'Enter the school last attended.'
                : 'Enter the school graduated from.',
            'school_year_completed' => 'Select the last school year.',
            'prev_school_type' => 'Select the school type.',
        ]);

        if ($application->grade_level === 'shs') {
            $errors += self::requireFilled($application, [
                'shs_track' => 'Select an SHS track.',
                'shs_strand' => 'Select an SHS strand.',
            ]);
        }

        if ($application->school_year_completed === 'Other') {
            if (blank($application->school_year_completed_other)) {
                $errors['school_year_completed_other'] = 'Enter the school year completed.';
            } elseif (! AdmissionApplication::isSchoolYearLabel(
                AdmissionApplication::normalizeSchoolYearLabel($application->school_year_completed_other)
            )) {
                $errors['school_year_completed_other'] = 'Use the format SY 0000-0000, for example SY 2025-2026.';
            }
        }

        if ($application->applicant_type === 'transferee') {
            $errors += self::requireFilled($application, [
                'last_grade_completed' => 'Select the last grade/level completed.',
            ]);
        }

        if (blank($application->lrn)) {
            $errors['lrn'] = 'LRN is required';
        } elseif (! preg_match('/^\d{12}$/', (string) $application->lrn)) {
            $errors['lrn'] = 'The LRN must be exactly 12 digits.';
        } elseif (Lrn::taken($application->lrn, applicationId: $application->id)) {
            $errors['lrn'] = Lrn::message((string) $application->lrn);
        }

        if (in_array($application->grade_level, ['jhs', 'shs'], true) && $application->voucher_status === 'yes') {
            $errors += self::requireFilled($application, [
                'voucher_type' => 'Select a voucher type.',
            ]);
        }

        return $errors;
    }

    /**
     * Step 2 — personal details, address, parents & guardian.
     *
     * @return array<string, string>
     */
    public static function personalStepErrors(AdmissionApplication $application): array
    {
        $errors = self::requireFilled($application, [
            'first_name' => 'Enter the first name.',
            'last_name' => 'Enter the last name.',
            'date_of_birth' => 'Enter the date of birth.',
            'gender' => 'Select the gender at birth.',
            'place_of_birth' => 'Enter the place of birth.',
            'nationality' => 'Select a nationality.',
            'address_street' => 'Enter the house no. / street / subdivision.',
            'address_barangay' => 'Enter the barangay.',
            'address_city' => 'Enter the city / municipality.',
            'address_province' => 'Enter a province or region.',
            'guardian_name' => 'Enter the guardian\'s full name.',
            'guardian_relation' => 'Select the guardian\'s relationship to the student.',
        ]);

        if ($application->is_walk_in && blank($application->guardian_email)) {
            $errors['guardian_email'] = 'Enter the guardian\'s email address.';
        }

        if (filled($application->guardian_email)) {
            $emailErrors = Validator::make(
                ['guardian_email' => $application->guardian_email],
                ['guardian_email' => self::guardianEmailRules((bool) $application->is_walk_in)],
                [
                    'guardian_email.email' => 'Enter a valid guardian email address.',
                ],
            )->errors()->messages();

            if (isset($emailErrors['guardian_email'])) {
                $errors['guardian_email'] = $emailErrors['guardian_email'][0];
            }
        }

        if (! $application->no_middle_name && blank($application->middle_name)) {
            $errors['middle_name'] = 'Enter a middle name, or tick "No middle name".';
        }

        if (blank($application->guardian_mobile)) {
            $errors['guardian_mobile'] = 'Enter the guardian\'s contact number.';
        } elseif (strlen($application->guardian_mobile) !== 11) {
            $errors['guardian_mobile'] = 'Enter a valid 11-digit mobile number.';
        }

        if (filled($application->address_zip) && ! preg_match('/^\d{4}$/', (string) $application->address_zip)) {
            $errors['address_zip'] = 'Zip code must be exactly 4 digits.';
        }
        if (filled($application->telephone_no) && ! preg_match('/^\d{1,15}$/', (string) $application->telephone_no)) {
            $errors['telephone_no'] = 'Telephone number may contain up to 15 digits only.';
        }

        if ($application->has_sibling && blank($application->siblings)) {
            $errors['siblings'] = 'Add at least one sibling, or select "No".';
        }

        return $errors;
    }

    /**
     * Guardian addresses must be syntactically real and may never use the
     * application's internal placeholder domain. DNS is configurable because
     * it is unsuitable for local/offline validation.
     *
     * @return array<int, mixed>
     */
    private static function guardianEmailRules(bool $required): array
    {
        $emailRules = ['rfc'];

        if (config('mmsc.admission.email_dns_validation', false)) {
            $emailRules[] = 'dns';
        }

        return [
            $required ? 'required' : 'nullable',
            'email:'.implode(',', $emailRules),
            'max:255',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (AdmissionApplication::isPlaceholderEmail(is_string($value) ? $value : null)) {
                    $fail('Use a real email address, not an internal placeholder address.');
                }
            },
        ];
    }

    /**
     * Step 3 — the document checklist. Deferred documents count as satisfied
     * where `allow_to_follow` permits it; everything else must be uploaded.
     *
     * @return array<string, string>
     */
    public static function documentStepErrors(AdmissionApplication $application): array
    {
        $missing = $application->missingRequiredDocuments();

        if ($missing === []) {
            return [];
        }

        $names = collect($application->documentChecklist())
            ->whereIn('key', $missing)
            ->pluck('name')
            ->implode(', ');

        return ['documents' => "Upload the remaining required documents: {$names}."];
    }

    /**
     * Let an applicant re-open a document they uploaded themselves.
     */
    public function downloadDocument(string $docKey): StreamedResponse
    {
        $application = AdmissionSession::application();

        abort_if($application === null, 404);

        $doc = $application->documents->firstWhere('doc_key', $docKey);

        abort_if($doc === null || blank($doc->path), 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($doc->path), 404);

        return $disk->download($doc->path, $doc->original_name);
    }

    /**
     * The blank Affidavit of Undertaking template — attached to the
     * "To Follow" approval email, and linked from it as a backstop since some
     * mail clients strip attachments. No applicant data, so no session or
     * `admission` middleware is required to fetch it.
     */
    public function downloadAffidavitTemplate(): BinaryFileResponse
    {
        $path = resource_path('deped/Affidavit of Undertaking.docx');

        abort_unless(is_file($path), 404);

        return response()->download($path, 'Affidavit of Undertaking.docx');
    }

    /**
     * The application shape the Alpine front-end consumes.
     *
     * @return array<string, mixed>
     */
    public static function present(AdmissionApplication $application): array
    {
        $documents = $application->documents->keyBy('doc_key');

        return [
            'reference_code' => $application->reference_code,
            'status' => $application->status,
            'current_step' => $application->current_step,
            'submitted_at' => $application->submitted_at?->toIso8601String(),
            'academic_year' => $application->academic_year,
            'provisional' => $application->isProvisional(),

            // Where the Registrar has taken it since submission. Drives the
            // post-submission panel on the confirmation screen — the applicant
            // has no separate tracking portal, so this page is where they find
            // out something is being asked of them.
            'review_status' => $application->review_status,
            'review_status_label' => $application->review_status ? $application->reviewStatusLabel() : null,
            'review_status_color' => $application->review_status ? $application->reviewStatusColor() : null,
            'onsite_scheduled_at' => $application->onsite_scheduled_at?->toIso8601String(),
            'onsite_schedule_label' => $application->onsite_scheduled_at?->format('l, F j, Y — g:i A'),
            'rejection_reason' => $application->rejection_reason,
            'registrar_remarks' => $application->registrar_remarks,
            'expires_at' => $application->expires_at?->format('F j, Y'),

            'fields' => [
                'filler_type' => $application->filler_type,
                'grade_level' => $application->grade_level,
                'shs_track' => $application->shs_track,
                'shs_strand' => $application->shs_strand,
                'applicant_type' => $application->applicant_type,
                'prev_school_name' => $application->prev_school_name,
                'prev_school_type' => $application->prev_school_type,
                'last_grade_completed' => $application->last_grade_completed,
                'school_year_completed' => $application->school_year_completed,
                'school_year_completed_other' => $application->school_year_completed_other,
                'lrn' => $application->lrn,
                'transfer_reason' => $application->transfer_reason,
                'voucher_status' => $application->voucher_status ?? 'no',
                'voucher_type' => $application->voucher_type,

                'first_name' => $application->first_name,
                'middle_name' => $application->middle_name,
                'no_middle_name' => (bool) $application->no_middle_name,
                'last_name' => $application->last_name,
                'suffix' => $application->suffix,
                'date_of_birth' => $application->date_of_birth?->format('Y-m-d'),
                'gender' => $application->gender,
                'place_of_birth' => $application->place_of_birth,
                'nationality' => $application->nationality ?? 'Filipino',
                'religion' => $application->religion,
                'mother_tongue' => $application->mother_tongue,
                'ip_ethnic_group' => $application->ip_ethnic_group,

                'address_street' => $application->address_street,
                'address_barangay' => $application->address_barangay,
                'address_city' => $application->address_city,
                'address_province' => $application->address_province,
                'address_zip' => $application->address_zip,
                'telephone_no' => $application->telephone_no,

                'has_sibling' => (bool) $application->has_sibling,
                'siblings' => $application->siblings ?: [['name' => '', 'grade' => '']],

                'father_name' => $application->father_name,
                'father_occupation' => $application->father_occupation,
                'father_mobile' => $application->father_mobile,
                'mother_name' => $application->mother_name,
                'mother_occupation' => $application->mother_occupation,
                'mother_mobile' => $application->mother_mobile,

                'guardian_name' => $application->guardian_name,
                'guardian_relation' => $application->guardian_relation,
                'guardian_email' => $application->contactEmail(),
                'guardian_mobile' => $application->guardian_mobile,
            ],

            'documents' => collect($application->documentChecklist())
                ->map(function (array $doc) use ($documents) {
                    $row = $documents->get($doc['key']);

                    return $doc + [
                        'file' => $row?->original_name,
                        // Ignore a stale deferral on a document that is no longer
                        // deferrable — otherwise the card renders dimmed as "TO
                        // FOLLOW" with no Undo button, stranding the applicant.
                        'to_follow' => (bool) ($row?->to_follow ?? false) && $doc['allow_to_follow'],
                        'review_status' => $row?->status ?? AdmissionDocument::PENDING,
                        'review_status_label' => $row?->statusLabel() ?? AdmissionDocument::STATUS_LABELS[AdmissionDocument::PENDING],
                        'review_status_color' => $row?->statusColor() ?? AdmissionDocument::STATUS_COLORS[AdmissionDocument::PENDING],
                        'remarks' => $row?->remarks,
                        'flag_reason' => $row?->flag_reason,

                        // What the applicant asked for, and what MMSC decided.
                        'to_follow_reason' => $row?->to_follow_reason,
                        'to_follow_expected_at' => $row?->to_follow_expected_at?->format('Y-m-d'),
                        'to_follow_deadline' => $row?->to_follow_deadline?->format('F j, Y'),
                        'to_follow_declined_reason' => $row?->to_follow_decline_reason,

                        'requires_affidavit' => (bool) ($row?->requires_affidavit ?? false),
                        'affidavit_status' => $row?->affidavit_status,
                        'affidavit_label' => $row?->affidavitLabel(),
                        'affidavit_file' => $row?->affidavit_original_name,
                        'affidavit_remarks' => $row?->affidavit_remarks,

                        // What a submitted application may still act on.
                        'needs_replacement' => in_array($row?->status, [
                            AdmissionDocument::FOR_RESUBMISSION,
                            AdmissionDocument::TO_FOLLOW_DECLINED,
                        ], true),
                        // A deferral the Registrar approved: still owed, and the
                        // applicant hands it in through this same page.
                        'needs_outstanding_upload' => $row?->status === AdmissionDocument::TO_FOLLOW_APPROVED,
                        'needs_affidavit_upload' => (bool) ($row?->requires_affidavit ?? false) && in_array(
                            $row?->affidavit_status,
                            [AdmissionDocument::AFFIDAVIT_PENDING, AdmissionDocument::AFFIDAVIT_FOR_RESUBMISSION],
                            true
                        ),
                    ];
                })
                ->values()
                ->all(),
        ];
    }
}
