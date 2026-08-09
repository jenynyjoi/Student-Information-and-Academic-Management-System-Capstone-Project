<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Support\AdmissionSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
     * Normalise a PH mobile number down to its digits (max 11, e.g. 09171234567).
     */
    private function normaliseMobile(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        return substr(preg_replace('/\D/', '', $value), 0, 11) ?: null;
    }

    public function saveStep(Request $request): JsonResponse
    {
        $application = $this->application();
        $this->guardEditable($application);

        $step = (int) $request->input('step', 0);

        $data = match ($step) {
            0 => $this->validateProgramStep($request),
            1 => $this->validatePersonalStep($request),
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
        $this->validateStepsForAdvance($application, $step, (int) $request->input('target_step', $step));

        // Drafts advance the furthest-reached step but never rewind it, so
        // jumping back to edit an earlier section doesn't lose your place.
        // Casting matters: max(null, 0) returns null in PHP, which would violate
        // the column's NOT NULL constraint on a freshly-created draft.
        $application->forceFill([
            'current_step' => max((int) $application->current_step, min($step + 1, 3)),
        ])->save();

        return response()->json([
            'ok' => true,
            'application' => $this->present($application->fresh('documents')),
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
    private function validateProgramStep(Request $request): array
    {
        $validated = $request->validate([
            'grade_level' => ['nullable', Rule::in(array_keys(AdmissionApplication::GRADE_LEVELS))],
            'shs_track' => ['nullable', Rule::in(array_keys(AdmissionApplication::SHS_TRACKS))],
            'shs_strand' => ['nullable', 'string', 'max:60'],
            'applicant_type' => ['nullable', Rule::in(array_keys(AdmissionApplication::APPLICANT_TYPES))],
            'prev_school_name' => ['nullable', 'string', 'max:255'],
            'prev_school_type' => ['nullable', Rule::in(['Public', 'Private', 'International', 'Homeschool', 'ALS'])],
            'last_grade_completed' => ['nullable', 'string', 'max:30'],
            'school_year_completed' => ['nullable', 'string', 'max:30'],
            'lrn' => ['nullable', 'string', 'regex:/^\d{12}$/'],
            'transfer_reason' => ['nullable', 'string', 'max:60'],
            'voucher_status' => ['nullable', Rule::in(['no', 'yes'])],
            'voucher_type' => ['nullable', Rule::in(array_keys(AdmissionApplication::VOUCHER_TYPES))],
        ], [
            'lrn.regex' => 'The LRN must be exactly 12 digits.',
        ]);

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
    private function validatePersonalStep(Request $request): array
    {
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

            'address_street' => ['nullable', 'string', 'max:200'],
            'address_barangay' => ['nullable', 'string', 'max:120'],
            'address_city' => ['nullable', 'string', 'max:120'],
            'address_province' => ['nullable', 'string', 'max:120'],
            'address_zip' => ['nullable', 'string', 'max:10'],
            'telephone_no' => ['nullable', 'string', 'max:30'],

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
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'guardian_mobile' => ['nullable', 'string', 'max:20'],
        ]);

        // "No middle name" is authoritative over whatever is in the box.
        if ($validated['no_middle_name'] ?? false) {
            $validated['middle_name'] = null;
        }

        foreach (['father_mobile', 'mother_mobile', 'guardian_mobile'] as $field) {
            if (array_key_exists($field, $validated)) {
                $validated[$field] = $this->normaliseMobile($validated[$field]);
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
        $this->guardEditable($application);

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
                'status' => 'pending',
                'remarks' => null,
            ]
        );

        return response()->json([
            'ok' => true,
            'application' => $this->present($application->fresh('documents')),
        ]);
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
            'application' => $this->present($application->fresh('documents')),
        ]);
    }

    /**
     * Mark a deferrable document (Form 137/SF10) as "to follow" instead of uploading now.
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

        $application->documents()->updateOrCreate(
            ['doc_key' => $docKey],
            ['to_follow' => ! ($doc?->to_follow ?? false)]
        );

        return response()->json([
            'ok' => true,
            'application' => $this->present($application->fresh('documents')),
        ]);
    }

    public function submit(Request $request): JsonResponse
    {
        $application = $this->application();
        $this->guardEditable($application);

        if (! $request->boolean('consent')) {
            throw ValidationException::withMessages([
                'consent' => 'You must agree to the Data Privacy Terms and Conditions.',
            ]);
        }

        $this->validateForSubmission($application);

        DB::transaction(function () use ($application) {
            $application->forceFill([
                'reference_code' => $application->reference_code
                    ?: AdmissionApplication::generateReferenceCode($application->academic_year),
                'status' => AdmissionApplication::STATUS_SUBMITTED,
                'consent_at' => now(),
                'submitted_at' => now(),
                'current_step' => 3,
            ])->save();
        });

        return response()->json([
            'ok' => true,
            'application' => $this->present($application->fresh('documents')),
        ]);
    }

    /**
     * The full required-field ruleset, applied only at submit time so that
     * partially-filled drafts can still be saved and resumed.
     */
    private function validateForSubmission(AdmissionApplication $application): void
    {
        $errors = array_merge(
            $this->programStepErrors($application),
            $this->personalStepErrors($application),
            $this->documentStepErrors($application),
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
    private function validateStepsForAdvance(AdmissionApplication $application, int $from, int $to): void
    {
        for ($step = max($from, 0); $step < $to; $step++) {
            $errors = match ($step) {
                0 => $this->programStepErrors($application),
                1 => $this->personalStepErrors($application),
                2 => $this->documentStepErrors($application),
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
    private function requireFilled(AdmissionApplication $application, array $fields): array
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
    private function programStepErrors(AdmissionApplication $application): array
    {
        $errors = $this->requireFilled($application, [
            'grade_level' => 'Select a program level.',
            'applicant_type' => 'Select an applicant type.',
            'prev_school_name' => $application->applicant_type === 'transferee'
                ? 'Enter the school last attended.'
                : 'Enter the school graduated from.',
            'school_year_completed' => 'Select the last school year.',
            'prev_school_type' => 'Select the school type.',
        ]);

        if ($application->grade_level === 'shs') {
            $errors += $this->requireFilled($application, [
                'shs_track' => 'Select an SHS track.',
                'shs_strand' => 'Select an SHS strand.',
            ]);
        }

        if ($application->applicant_type === 'transferee') {
            $errors += $this->requireFilled($application, [
                'last_grade_completed' => 'Select the last grade/level completed.',
                'lrn' => 'LRN is required for transferees.',
            ]);
        }

        if (in_array($application->grade_level, ['jhs', 'shs'], true) && $application->voucher_status === 'yes') {
            $errors += $this->requireFilled($application, [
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
    private function personalStepErrors(AdmissionApplication $application): array
    {
        $errors = $this->requireFilled($application, [
            'first_name' => 'Enter the first name.',
            'last_name' => 'Enter the last name.',
            'date_of_birth' => 'Enter the date of birth.',
            'gender' => 'Select the gender at birth.',
            'place_of_birth' => 'Enter the place of birth.',
            'nationality' => 'Select a nationality.',
            'address_street' => 'Enter the house no. / street / subdivision.',
            'address_barangay' => 'Enter the barangay.',
            'address_city' => 'Enter the city / municipality.',
            'address_province' => 'Enter the province.',
            'guardian_name' => 'Enter the guardian\'s full name.',
            'guardian_relation' => 'Select the guardian\'s relationship to the student.',
            'guardian_email' => 'Enter the guardian\'s email address.',
        ]);

        if (! $application->no_middle_name && blank($application->middle_name)) {
            $errors['middle_name'] = 'Enter a middle name, or tick "No middle name".';
        }

        if (blank($application->guardian_mobile)) {
            $errors['guardian_mobile'] = 'Enter the guardian\'s contact number.';
        } elseif (strlen($application->guardian_mobile) !== 11) {
            $errors['guardian_mobile'] = 'Enter a valid 11-digit mobile number.';
        }

        if ($application->has_sibling && blank($application->siblings)) {
            $errors['siblings'] = 'Add at least one sibling, or select "No".';
        }

        return $errors;
    }

    /**
     * Step 3 — the document checklist. Deferred documents count as satisfied
     * where `allow_to_follow` permits it; everything else must be uploaded.
     *
     * @return array<string, string>
     */
    private function documentStepErrors(AdmissionApplication $application): array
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
     * The application shape the Alpine front-end consumes.
     *
     * @return array<string, mixed>
     */
    public function present(AdmissionApplication $application): array
    {
        $documents = $application->documents->keyBy('doc_key');

        return [
            'reference_code' => $application->reference_code,
            'status' => $application->status,
            'current_step' => $application->current_step,
            'submitted_at' => $application->submitted_at?->toIso8601String(),
            'academic_year' => $application->academic_year,
            'provisional' => $application->isProvisional(),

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
                'guardian_email' => $application->guardian_email ?? $application->google_email,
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
                        'review_status' => $row?->status ?? 'pending',
                        'remarks' => $row?->remarks,
                    ];
                })
                ->values()
                ->all(),
        ];
    }
}
