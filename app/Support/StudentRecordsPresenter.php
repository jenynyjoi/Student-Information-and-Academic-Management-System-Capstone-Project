<?php

namespace App\Support;

use App\Http\Controllers\Registrar\RegistrarPortalController;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\StudentClearance;
use App\Models\StudentWithdrawal;
use Illuminate\Support\Collection;

/**
 * The Registrar's master list, and one learner's full record behind it.
 *
 * Every status the screen shows is read from its own column. The master list
 * used to carry a single "Status" chip that had to mean enrollment, lifecycle
 * and EOSY result all at once, which meant it could only ever tell the truth
 * about one of them at a time.
 */
final class StudentRecordsPresenter
{
    /**
     * Counts learners by gender across the currently active school year and
     * groups them into the same grade bands the dashboard chart expects.
     *
     * @return array<int, array{level: string, male: int, female: int, total: int, malePct: string, femalePct: string, counts: string}>
     */
    public static function genderDistribution(string $academicYear): array
    {
        $students = Student::query()
            ->where('academic_year', $academicYear)
            ->select(['grade_level', 'gender'])
            ->get();

        $bands = [
            ['label' => 'Grades 1–6', 'min' => 1, 'max' => 6],
            ['label' => 'Grades 7–10', 'min' => 7, 'max' => 10],
            ['label' => 'Grades 11–12', 'min' => 11, 'max' => 12],
        ];

        return collect($bands)->map(function (array $band) use ($students): array {
            $rows = $students->filter(function (Student $student) use ($band): bool {
                $grade = $student->grade_level;
                if (! is_string($grade) && ! is_numeric($grade)) {
                    return false;
                }

                preg_match('/(\d+)/', (string) $grade, $matches);
                $gradeNumber = $matches[1] ?? null;

                return $gradeNumber !== null
                    && (int) $gradeNumber >= $band['min']
                    && (int) $gradeNumber <= $band['max'];
            });

            $male = $rows->filter(function (Student $student): bool {
                $gender = strtolower(trim((string) ($student->gender ?? '')));

                return in_array($gender, ['male', 'm'], true);
            })->count();

            $female = $rows->filter(function (Student $student): bool {
                $gender = strtolower(trim((string) ($student->gender ?? '')));

                return in_array($gender, ['female', 'f'], true);
            })->count();

            $total = $male + $female;
            $malePct = $total > 0 ? round(($male / $total) * 100) : 0;
            $femalePct = $total > 0 ? round(($female / $total) * 100) : 0;

            return [
                'level' => $band['label'],
                'male' => $male,
                'female' => $female,
                'total' => $total,
                'malePct' => $malePct.'%',
                'femalePct' => $femalePct.'%',
                'counts' => $total > 0 ? $male.' / '.$female : '0 / 0',
            ];
        })->values()->all();
    }

    /** @return array<string, mixed> */
    public static function payload(string $academicYear): array
    {
        /*
         * Every relation the row builder touches is loaded here, and the list
         * is deliberately short. Against a remote database each round trip
         * costs roughly 280ms, so the cost of this screen is the NUMBER of
         * queries rather than their complexity — `correctionRequests` in
         * particular was being asked per learner by
         * `Student::hasOpenCorrectionRequest()`, which is 49 round trips and
         * fourteen seconds on a roster this size.
         *
         * Only the columns the master list actually renders are selected on the
         * correction side: the row needs to know whether an open ticket exists,
         * never what it says.
         */
        $students = Student::query()
            ->with([
                'section',
                'clearances',
                'withdrawals',
                'correctionRequests:id,student_id,status',
            ])
            ->where('academic_year', $academicYear)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $enrollmentCounts = Student::query()
            ->countsAsEnrolled()
            ->selectRaw('enrollment_status, count(*) as aggregate')
            ->groupBy('enrollment_status')
            ->pluck('aggregate', 'enrollment_status');

        return array_merge(self::blank(), [
            'rows' => $students->map(fn (Student $s) => self::row($s))->all(),
            'grades' => self::grades($students),
            'sections' => self::sections($students),
            'total' => $students->count(),
            'enrollment_counts' => [
                'enrolled' => (int) $enrollmentCounts->sum(),
                'temporary' => (int) ($enrollmentCounts[Student::TEMPORARILY_ENROLLED] ?? 0),
            ],
        ]);
    }

    /**
     * The master list's shape with no learners in it.
     *
     * The roster is five round trips against a remote database, so it is
     * fetched immediately after the page paints rather than before — the
     * Registrar sees the admission queue and the statistic cards first, and
     * the Student Records tab and the Dashboard's two status donuts fill in a
     * moment later behind their own loaders. See the note on
     * {@see RegistrarPortalController}.
     *
     * The status vocabularies are the real ones: they are class constants and
     * cost nothing, and every filter dropdown on the screen is built from them.
     *
     * @return array<string, mixed>
     */
    public static function blank(): array
    {
        return [
            'rows' => [],
            'grades' => [],
            'sections' => [],
            'enrollment_statuses' => Student::STATUS_LABELS,
            'student_statuses' => Student::STUDENT_STATUS_LABELS,
            'enrollment_types' => Student::ENROLLMENT_TYPE_LABELS,
            'eosy_statuses' => Student::EOSY_LABELS,
            'post_school_statuses' => Student::POST_SCHOOL_LABELS,
            'sf10_statuses' => Student::SF10_LABELS,
            'total' => 0,
            'enrollment_counts' => ['enrolled' => 0, 'temporary' => 0],
        ];
    }

    /**
     * One master-list row. Each status axis carries its own label and colours,
     * so the table can show them side by side without the view deciding what
     * any of them mean.
     *
     * @return array<string, mixed>
     */
    public static function row(Student $student): array
    {
        $sf10 = $student->sf10Color();

        return [
            'id' => $student->id,
            'student_no' => $student->student_no,
            'lrn' => $student->lrn,
            'name' => $student->fullName(),

            'grade_level' => $student->grade_level,
            'section_id' => $student->section_id,
            'section' => $student->section?->displayName(),
            // Sectioning is still a draft until the Registrar finalizes it, and
            // the master list is a Registrar screen — so it shows the draft
            // placement, clearly marked as one.
            'section_status' => $student->section?->statusKey(),
            'section_draft' => $student->section !== null && ! $student->section->is_finalized,

            'enrollment_status' => $student->statusLabel(),
            'enrollment_bg' => $student->statusColor()['bg'],
            'enrollment_fg' => $student->statusColor()['fg'],

            'student_status' => $student->studentStatusLabel(),
            'student_status_key' => $student->student_status,
            'student_status_bg' => $student->studentStatusColor()['bg'],
            'student_status_fg' => $student->studentStatusColor()['fg'],

            'enrollment_type' => $student->enrollmentTypeLabel(),
            'enrollment_type_bg' => $student->enrollmentTypeColor()['bg'],
            'enrollment_type_fg' => $student->enrollmentTypeColor()['fg'],

            'eosy_status' => $student->eosyLabel(),
            'eosy_key' => $student->eosy_status,
            'eosy_bg' => $student->eosyColor()['bg'],
            'eosy_fg' => $student->eosyColor()['fg'],

            'post_school_status' => $student->postSchoolLabel(),

            'sf10' => $student->sf10Label(),
            'sf10_key' => $student->sf10_status,
            'sf10_fg' => $sf10['fg'],
            'sf10_icon' => $sf10['icon'],
            'sf10_note' => $student->sf10_note,

            'clearance_hold' => $student->isOnClearanceHold(),
            // A filed withdrawal already changed Student Status — this badge
            // is what still says "clearance not yet closed out" beside it.
            'withdrawal_pending' => $student->relationLoaded('withdrawals')
                && $student->pendingWithdrawal() !== null,

            // Whether transfer credentials may be released right now — never
            // whether MMSC has the record (that is `sf10` above). Shown at a
            // glance so the Registrar doesn't open the record to find out a
            // release would be refused at the counter.
            'sf10_release_hold' => $student->sf10ReleaseOnHold(),

            // This family has raised a correction the Registrar has not decided
            // yet. Surfaced on the master list as well as in the drawer — a
            // request nobody notices is a request nobody answers.
            'correction_pending' => $student->hasOpenCorrectionRequest(),
        ];
    }

    /**
     * Everything behind "Open record": the four tabs, each from its own source.
     *
     * @return array<string, mixed>
     */
    public static function record(Student $student): array
    {
        $student->loadMissing([
            'section.adviser', 'clearances.updatedBy', 'academicRecords',
            'application.documents', 'directDocuments',
        ]);

        $student->loadMissing('withdrawals');

        return [
            'header' => self::header($student),
            'basic' => self::basicInformation($student),
            // The raw values behind Basic Information, for the Edit Info form.
            // Separate from `basic` on purpose: that one is display-shaped
            // (grouped, formatted, blanks dropped) and this one is the record.
            'editable' => self::editable($student),
            'documents' => self::documents($student),
            // The SF10 requirement, kept apart from `documents`: it isn't an
            // AdmissionDocument row at all — DepEd Order 54 s. 2016 moves a
            // permanent record school-to-school, not by upload, so this reads
            // sf10_status and the outbound record-transfer workflow instead.
            'sf10' => self::sf10Record($student),
            // Only set for a batch-imported learner still Temporarily
            // Enrolled — an admission-sourced one already has this exact
            // conversion on the Enrollment Status screen, and null here keeps
            // the button from being offered twice for the same act.
            'conversion' => self::conversion($student),
            'academic_history' => self::academicHistory($student),
            'clearance' => self::clearance($student),
            'withdrawal' => self::withdrawal($student),
            'audit' => self::audit($student),
        ];
    }

    /** @return array<string, mixed> */
    private static function editable(Student $student): array
    {
        return [
            'first_name' => StudentText::uppercase($student->first_name),
            'middle_name' => StudentText::uppercase($student->middle_name),
            'last_name' => StudentText::uppercase($student->last_name),
            'suffix' => StudentText::uppercase($student->suffix),
            'lrn' => $student->lrn,
            'gender' => $student->gender,
            'date_of_birth' => $student->date_of_birth?->format('Y-m-d'),

            'guardian_name' => StudentText::uppercase($student->guardian_name),
            'guardian_relation' => $student->guardian_relation,
            'guardian_mobile' => $student->guardian_mobile,
            'guardian_email' => $student->guardian_email,

            'address_street' => StudentText::uppercase($student->address_street),
            'address_barangay' => StudentText::uppercase($student->address_barangay),
            'address_city' => StudentText::uppercase($student->address_city),
            'address_province' => StudentText::uppercase($student->address_province),
            'address_zip' => $student->address_zip,
        ];
    }

    /**
     * The withdrawal in progress, plus what filing one today would cost.
     *
     * The quote is recomputed on every load rather than cached: the charge
     * depends on how far into the school year the request is filed, so a figure
     * from yesterday can already be wrong.
     *
     * @return array<string, mixed>
     */
    private static function withdrawal(Student $student): array
    {
        $pending = $student->pendingWithdrawal();
        $today = now()->toDateString();
        $quote = WithdrawalCharge::for($student, $today);

        $offices = collect(StudentWithdrawal::clearanceOffices())
            ->map(fn (string $key) => [
                'key' => $key,
                'label' => StudentClearance::departments()[$key] ?? $key,
                'cleared' => $student->clearances
                    ->where('academic_year', $student->academic_year)
                    ->where('department', $key)
                    ->where('status', StudentClearance::CLEARED)
                    ->isNotEmpty(),
            ])
            ->values()
            ->all();

        return [
            'can_file' => $pending === null && ! $student->hasLeft(),
            'reasons' => array_values((array) config('mmsc.withdrawal.reasons', [])),
            'transfer_reasons' => array_values((array) config('mmsc.withdrawal.transfer_reasons', [])),
            'today' => $today,

            // What today's filing would be charged, for the modal's preview.
            'quote' => [
                'amount' => $quote['amount'],
                'amount_label' => 'PHP '.number_format($quote['amount']),
                'percent' => $quote['percent'],
                'band' => $quote['band'],
                'basis' => $quote['basis'],
                'chargeable_label' => 'PHP '.number_format($quote['chargeable']),
            ],

            'offices' => $offices,
            'offices_cleared' => collect($offices)->where('cleared', true)->count(),

            'pending' => $pending === null ? null : [
                'id' => $pending->id,
                'status' => $pending->status,
                'status_label' => $pending->statusLabel(),
                'effective_date' => $pending->effective_date?->format('M j, Y'),
                'reason' => $pending->reason,
                'destination_school' => $pending->destination_school,
                'letter' => $pending->letter_original_name,
                'charge_label' => 'PHP '.number_format((int) $pending->charge_amount),
                'charge_band' => $pending->charge_band,
                'charge_basis' => $pending->charge_basis,
                // Already the learner's current status, not a future one — the
                // withdrawal changed it the moment it was filed. Clearance
                // below is what is still owed, not what this is waiting on.
                'outcome_label' => Student::STUDENT_STATUS_LABELS[$pending->outcome_status] ?? $pending->outcome_status,
                'submitted_by' => $pending->submittedBy?->name,
                'submitted_at' => $pending->submitted_at?->format('M j, Y g:i A'),
                'outstanding' => collect($pending->setRelation('student', $student)->outstandingOffices())
                    ->map(fn (string $key) => StudentClearance::departments()[$key] ?? $key)
                    ->values()
                    ->all(),
            ],
        ];
    }

    /**
     * The three clearance-driven indicators, kept apart from Student Status on
     * purpose: a withdrawn learner is Withdrawn either way, and these say
     * whether that withdrawal's paperwork — and specifically the release of
     * transfer credentials — is actually finished yet.
     *
     * @return array<string, mixed>
     */
    private static function holdIndicators(Student $student): array
    {
        $complete = $student->clearanceComplete();

        $financialStatus = $student->financialClearanceStatus();
        // "Outstanding" rather than the generic "Uncleared" — this is the one
        // line a family understands as "there is a balance."
        $financialLabel = match ($financialStatus) {
            StudentClearance::CLEARED => 'Cleared',
            StudentClearance::UNCLEARED => 'Outstanding',
            default => 'Pending',
        };
        $financialColors = StudentClearance::STATUS_COLORS[$financialStatus] ?? StudentClearance::STATUS_COLORS[StudentClearance::PENDING];

        $releaseHold = $student->sf10ReleaseOnHold();
        $releaseReasons = $student->sf10ReleaseHoldDepartments()
            ->map(fn (StudentClearance $c) => StudentClearance::departments()[$c->department] ?? $c->department)
            ->values()
            ->all();

        return [
            'clearance' => [
                'complete' => $complete,
                'label' => $complete ? 'All Cleared' : 'Pending',
                'bg' => $complete ? '#dcfce7' : '#fef3c7',
                'fg' => $complete ? '#15803d' : '#a16207',
            ],
            'financial_clearance' => [
                'status' => $financialStatus,
                'label' => $financialLabel,
                'bg' => $financialColors['bg'],
                'fg' => $financialColors['fg'],
            ],
            'sf10_release' => [
                'on_hold' => $releaseHold,
                'label' => $releaseHold ? 'On Hold' : 'Available',
                'bg' => $releaseHold ? '#fee2e2' : '#dcfce7',
                'fg' => $releaseHold ? '#b91c1c' : '#15803d',
                'reasons' => $releaseReasons,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function header(Student $student): array
    {
        $row = self::row($student);

        return $row + [
            'adviser' => $student->section?->adviser?->name,
            'program' => $student->strand ? 'SHS — '.strtoupper($student->strand) : null,
            'sex' => $student->gender,
            'birth_date' => $student->date_of_birth?->format('M j, Y'),
            'age' => $student->date_of_birth?->age,
            // Clearance / Financial Clearance / SF10 Release — separate from
            // Student Status, shown alongside it rather than folded into it.
            'hold' => self::holdIndicators($student),

            // A provenance badge, not a status: only surfaced when it isn't
            // the common case, the same "flag the exception" convention
            // is_walk_in and correction_pending already follow — admission is
            // the overwhelming majority of records, so naming it on every
            // single one would be noise with no informational value.
            'source' => $student->source ?: Student::SOURCE_ADMISSION,
            'source_label' => ($student->source && $student->source !== Student::SOURCE_ADMISSION) ? $student->sourceLabel() : null,
        ];
    }

    /**
     * Basic Information, grouped the way the admission form collected it.
     *
     * @return array<string, mixed>
     */
    private static function basicInformation(Student $student): array
    {
        $application = $student->application;

        return [
            'personal' => array_filter([
                'Full Name' => $student->fullName(),
                'Date of Birth' => StudentText::uppercase($student->date_of_birth?->format('F j, Y')),
                'Sex' => StudentText::uppercase($student->gender),
                'Place of Birth' => StudentText::uppercase($student->place_of_birth),
                'Nationality' => StudentText::uppercase($student->nationality),
                'Religion' => StudentText::uppercase($student->religion),
                'Mother Tongue' => StudentText::uppercase($student->mother_tongue),
            ], fn ($v) => filled($v)),

            'program' => array_filter([
                'Student No.' => $student->student_no,
                'LRN' => $student->lrn,
                'Grade Level' => StudentText::uppercase($student->grade_level),
                // A draft placement is labelled as one here too — the record
                // screen must not imply a class that could still change.
                'Section' => $student->section
                    ? StudentText::uppercase($student->section->displayName().($student->section->is_finalized ? '' : ' (Draft)'))
                    : 'NOT YET SECTIONED',
                'Track / Strand' => $student->strand ? strtoupper($student->strand) : null,
                'Enrollment Type' => StudentText::uppercase($student->enrollmentTypeLabel()),
                'Enrollment Status' => StudentText::uppercase($student->statusLabel()),
                'Current Student Status' => StudentText::uppercase($student->studentStatusLabel()),
            ], fn ($v) => filled($v)),

            'address' => array_filter([
                'House / Street' => StudentText::uppercase($student->address_street),
                'Barangay' => StudentText::uppercase($student->address_barangay),
                'City / Municipality' => StudentText::uppercase($student->address_city),
                'Province' => StudentText::uppercase($student->address_province),
                'ZIP' => $student->address_zip,
            ], fn ($v) => filled($v)),

            'family' => array_filter([
                'Father' => self::person($student->father_name, $student->father_occupation, $student->father_mobile),
                'Mother' => self::person($student->mother_name, $student->mother_occupation, $student->mother_mobile),
                'Guardian' => self::person($student->guardian_name, $student->guardian_relation, $student->guardian_mobile),
                'Guardian Email' => $student->guardian_email,
                'Telephone' => $application?->telephone_no,
            ], fn ($v) => filled($v)),
        ];
    }

    private static function person(?string $name, ?string $detail, ?string $contact): ?string
    {
        if (blank($name)) {
            return null;
        }

        return StudentText::uppercase(collect([$name, $detail, $contact])->filter()->implode(' · '));
    }

    /**
     * The requirements checklist, with scan and hard copy tracked separately —
     * a verified scan is not a document in the drawer.
     *
     * Two routes raise a checklist and this reads both, because Documents &
     * Compliance is the one place the Registrar checks regardless of where a
     * learner came from — not a screen that only means something for an
     * admission-sourced record:
     *
     *   Admission   the applicant's own declared checklist —
     *               `documentChecklist()` derives which items apply (ESC,
     *               voucher, Good Moral…) from what they answered, so an
     *               inapplicable item is omitted rather than shown Not
     *               Applicable.
     *   Batch import  a fixed, always-required set
     *               (`mmsc.import.new_intake_documents`) raised directly
     *               against the learner, with no applicant answers behind it
     *               to derive anything conditional from.
     *
     * A learner is only ever one or the other — `LearnerImporter` refuses to
     * raise a checklist against a student who already has an application — so
     * there is nothing to merge here, only to branch on.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function documents(Student $student): array
    {
        $application = $student->application;

        return $application !== null
            ? self::admissionDocuments($application)
            : self::importedDocuments($student);
    }

    /** @return array<int, array<string, mixed>> */
    private static function admissionDocuments(AdmissionApplication $application): array
    {
        $rows = $application->documents->keyBy('doc_key');

        return collect($application->documentChecklist())
            ->map(fn (array $definition) => self::documentRow(
                $definition['key'],
                $definition['name'],
                (bool) ($definition['required'] ?? true),
                $rows->get($definition['key']),
            ))
            ->all();
    }

    /**
     * The same row shape, built from the learner's own direct requirements
     * instead of an application's declared checklist — every item MMSC always
     * asks a new intake for, so `required` is always true.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function importedDocuments(Student $student): array
    {
        return $student->directDocuments
            ->sortBy('doc_key')
            ->map(fn (AdmissionDocument $doc) => self::documentRow(
                $doc->doc_key,
                EnrollmentStatusPresenter::documentName(null, $doc->doc_key),
                true,
                $doc,
            ))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private static function documentRow(string $key, string $name, bool $required, ?AdmissionDocument $doc): array
    {
        return [
            'key' => $key,
            'name' => $name,
            'required' => $required,

            'scan' => self::scanState($doc),
            'hard_copy' => self::hardCopyState($doc),
            'received_at' => $doc?->received_at?->format('M j, Y')
                ?? $doc?->verified_at?->format('M j, Y'),
            'status' => $doc?->statusLabel() ?? 'Missing',
            'remarks' => $doc?->remarks,

            // The Affidavit of Undertaking block, only where one was actually
            // demanded — never true for an imported checklist, which raises
            // nothing beyond the plain requirement.
            'affidavit' => $doc?->requires_affidavit ? [
                'status' => $doc->affidavitLabel(),
                'deadline' => $doc->to_follow_deadline?->format('M j, Y'),
                'verified' => $doc->affidavit_status === AdmissionDocument::AFFIDAVIT_VERIFIED,
                'source' => $doc->to_follow_reason,
            ] : null,
        ];
    }

    /**
     * The "Confirm Official Enrollment" gate for a batch-imported learner.
     *
     * `EnrollmentStatusController::makeOfficial()` already performs this exact
     * act for an admission-sourced learner, offered from the Enrollment
     * Status screen — but that screen builds its rows from
     * `fulfillmentDocuments()`, which is always empty with no application, so
     * an imported learner never appears there to be actioned through it. This
     * is the same act, surfaced where an imported learner's checklist is
     * actually visible, reading the same {@see Student::canBeMadeOfficial()}
     * gate so there is only one rule for what "ready" means.
     *
     * @return array<string, mixed>|null
     */
    private static function conversion(Student $student): ?array
    {
        if ($student->source !== Student::SOURCE_IMPORT || ! $student->isTemporary()) {
            return null;
        }

        $unverified = $student->directDocuments
            ->reject(fn (AdmissionDocument $doc) => $doc->isVerified())
            ->map(fn (AdmissionDocument $doc) => EnrollmentStatusPresenter::documentName(null, $doc->doc_key))
            ->values()
            ->all();

        return [
            'can_make_official' => $student->canBeMadeOfficial(),
            'unverified' => $unverified,
        ];
    }

    /**
     * The SF10 requirement — never an AdmissionDocument row. DepEd Order 54
     * s. 2016 moves a permanent record school-to-school, not by upload, so
     * this reads `sf10_status` and the outbound record-transfer request MMSC
     * raised for it, the same "SF10 workflow" the Basic Information dropdown
     * also writes to.
     *
     * @return array<string, mixed>
     */
    private static function sf10Record(Student $student): array
    {
        $color = $student->sf10Color();
        $request = $student->latestOutboundSf10Request();

        return [
            'status' => $student->sf10_status,
            'label' => $student->sf10Label(),
            'fg' => $color['fg'],
            'icon' => $color['icon'],

            // Never offered once on file — a second request against an
            // already-satisfied requirement is not a real action.
            'can_request' => $student->sf10_status !== Student::SF10_ON_FILE,

            'request' => $request === null ? null : [
                'id' => $request->id,
                'reference' => $request->reference,
                'status' => $request->status,
                'status_label' => $request->statusLabel(),
                'status_bg' => $request->statusColor()['bg'],
                'status_fg' => $request->statusColor()['fg'],
                'school_name' => $request->school_name,
                'sent_at' => $request->sent_at?->format('M j, Y'),
                'is_closed' => $request->isClosed(),
            ],
        ];
    }

    /** @return array{label: string, bg: string, fg: string} */
    private static function scanState(?AdmissionDocument $doc): array
    {
        return match (true) {
            $doc === null || blank($doc->path) => ['label' => 'Missing', 'bg' => '#fee2e2', 'fg' => '#b91c1c'],
            $doc->isVerified() => ['label' => 'Verified', 'bg' => '#dcfce7', 'fg' => '#15803d'],
            default => ['label' => 'Pending', 'bg' => '#fef3c7', 'fg' => '#a16207'],
        };
    }

    /**
     * Only a sighted original counts as a hard copy — that is exactly what
     * `verified_original` records, at onsite verification or at the counter.
     *
     * @return array{label: string, bg: string, fg: string}
     */
    private static function hardCopyState(?AdmissionDocument $doc): array
    {
        return match (true) {
            $doc === null => ['label' => 'Missing', 'bg' => '#fee2e2', 'fg' => '#b91c1c'],
            $doc->status === AdmissionDocument::VERIFIED_ORIGINAL => ['label' => 'Received', 'bg' => '#dcfce7', 'fg' => '#15803d'],
            default => ['label' => 'Pending', 'bg' => '#fef3c7', 'fg' => '#a16207'],
        };
    }

    /**
     * Year by year, read-only. No request log lives here — an SF10 request is a
     * document-request workflow, not an academic result.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function academicHistory(Student $student): array
    {
        return $student->academicRecords
            ->sortBy('school_year')
            ->values()
            ->map(fn (StudentAcademicRecord $r) => [
                'school_year' => $r->school_year,
                'grade_level' => $r->grade_level,
                'section' => $r->section_name,
                'school' => $r->school,
                'average' => $r->average !== null ? number_format((float) $r->average, 2) : null,
                'result' => $r->resultLabel(),
                'result_bg' => $r->resultColor()['bg'],
                'result_fg' => $r->resultColor()['fg'],
                'source' => $r->source,
            ])
            ->all();
    }

    /**
     * The seven offices, live. A department with nothing on file reads as
     * Pending — an office that has not spoken has not cleared anybody.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function clearance(Student $student): array
    {
        $rows = $student->clearances
            ->where('academic_year', $student->academic_year)
            ->keyBy('department');

        return collect(StudentClearance::departments())
            ->map(function (string $label, string $key) use ($rows) {
                /** @var StudentClearance|null $row */
                $row = $rows->get($key);

                $status = $row?->status ?? StudentClearance::PENDING;
                $colors = StudentClearance::STATUS_COLORS[$status] ?? StudentClearance::STATUS_COLORS[StudentClearance::PENDING];

                return [
                    'key' => $key,
                    'label' => $label,
                    'status' => $status,
                    'status_label' => StudentClearance::STATUS_LABELS[$status] ?? 'Pending',
                    'bg' => $colors['bg'],
                    'fg' => $colors['fg'],
                    'reason' => $row?->reason,
                    'updated_by' => $row?->updatedBy?->name,
                    'updated_at' => $row?->updated_at?->format('M j, Y g:i A'),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The record's own audit trail, matched on the student number so entries
     * survive a rename.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function audit(Student $student): array
    {
        return AuditLog::query()
            ->where('subject', 'like', $student->student_no.'%')
            ->orderByDesc('id')
            ->limit(40)
            ->get()
            ->map(fn (AuditLog $log) => [
                'action' => $log->action,
                'actor' => $log->actor_name,
                'role' => $log->actor_role,
                'severity' => $log->severity,
                'at' => $log->created_at?->format('M j, Y g:i A'),
            ])
            ->all();
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<int, string>
     */
    private static function grades(Collection $students): array
    {
        return collect(['All grade levels'])
            ->merge(
                $students->pluck('grade_level')->filter()->unique()
                    ->sortBy(fn (string $l) => (int) filter_var($l, FILTER_SANITIZE_NUMBER_INT))
            )
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<int, string>
     */
    private static function sections(Collection $students): array
    {
        return collect(['All sections'])
            ->merge($students->map(fn (Student $s) => $s->section?->displayName())->filter()->unique()->sort())
            ->values()
            ->all();
    }
}
