<?php

namespace App\Support;

use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\DocumentRequirement;
use App\Models\LearnerImport;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Commits a validated batch.
 *
 * **THIS CLASS DOES FIVE THINGS AND REFUSES THE REST.** Create or update the
 * learner, create or update their enrollment, connect the school context,
 * establish the relationships other modules hang off, and let each module
 * initialise its own records. It does not mark a document submitted, does not
 * assess a peso, does not encode a grade and does not clear an office — an
 * import that did any of those would be writing transactions into a school's
 * records that nobody performed.
 *
 * WHAT EACH MODULE GETS, AND WHY THAT IS ALL:
 *
 * **Documents** — a checklist at Pending, and nothing more. Whether the family
 * has actually handed anything over is the Document workflow's to record.
 *
 * **Accounting** — an enrollment event, and no assessment. `AdmissionAssessor`
 * needs a declared subsidy, a payment plan and a Cashier who has spoken to the
 * family; a figure invented here would be a fee nobody quoted. An unassessed
 * learner reads *Not Yet Assessed*, which is true.
 *
 * **Section and adviser** — the `section_id`, which is the whole mechanism. The
 * adviser's roster reads finalized sections, so the learner appears there with
 * nothing further to do.
 *
 * **Academic records** — the year's row, with `average` and `eosy_result` left
 * null. That is the *context* a result is later written into, not a result.
 * Inferring one from an import would invent a promotion nobody decided.
 *
 * **Clearance** — deliberately nothing. Every office in this system already
 * reads a missing `student_clearances` row as Pending, and pre-creating seven
 * rows per learner would move that assumption out of the code and into the
 * database, where it would then need keeping in step. The learner appears on
 * the Registrar's matrix and the School Head's board the moment they exist.
 */
final class LearnerImporter
{
    /**
     * @param  array<int, array<string, mixed>>  $rows  validated rows
     * @return array{imported: int, updated: int, skipped: int, invalid: int, students: array<int, int>}
     */
    public static function commit(LearnerImport $batch, array $rows, User $actor): array
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $invalid = 0;
        $students = [];
        $sections = [];

        foreach ($rows as $row) {
            if ($row['status'] === LearnerImportValidator::INVALID) {
                $invalid++;

                continue;
            }

            if ($row['status'] === LearnerImportValidator::DUPLICATE
                && $batch->duplicate_policy !== LearnerImport::UPDATE) {
                $skipped++;

                continue;
            }

            $result = DB::transaction(fn () => self::commitRow($batch, $row, $actor));

            $students[] = $result['student']->id;

            if ($result['student']->section_id !== null) {
                $sections[$result['student']->section_id] = $result['student']->section_id;
            }

            $result['created'] ? $imported++ : $updated++;
        }

        self::announce($sections);

        return [
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'invalid' => $invalid,
            'students' => $students,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{student: Student, created: bool}
     */
    private static function commitRow(LearnerImport $batch, array $row, User $actor): array
    {
        $existing = filled($row['lrn'])
            ? Student::where('lrn', $row['lrn'])->first()
            : null;

        // The institutional student number is the school's own key and is never
        // reissued. An existing learner keeps theirs; a new one is given the
        // number on the sheet if there is one, and a fresh one otherwise.
        $studentNo = $existing?->student_no
            ?? (filled($row['student_no']) && ! self::studentNoTaken($row['student_no'])
                ? $row['student_no']
                : self::nextStudentNumber($batch->academic_year));

        $attributes = self::attributes($batch, $row);

        if ($existing !== null) {
            // A legacy migration must not rewrite the learner's current record
            // just because a historical sheet says something different — that
            // is the whole reason the two modes are separate.
            $attributes = $batch->isLegacy()
                ? self::withoutCurrentEnrollment($attributes, $existing)
                : $attributes;

            $existing->forceFill(array_filter(
                $attributes,
                // Blank cells in a re-import mean "not supplied", never "clear
                // what is on file". A Registrar who wants a field emptied does
                // it from Edit Info, where it is audited field by field.
                fn (mixed $value) => $value !== null && $value !== '',
            ))->save();

            self::log($batch, $existing, 'updated', $actor);

            $student = $existing->fresh();
        } else {
            $student = Student::create(array_merge($attributes, [
                'student_no' => $studentNo,
                'student_status' => Student::ACTIVE,
                'source' => Student::SOURCE_IMPORT,
            ]));

            self::log($batch, $student, 'imported', $actor);
        }

        self::initialiseModules($batch, $student);

        return ['student' => $student, 'created' => $existing === null];
    }

    /**
     * The learner master record and its current enrollment, in one shape.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function attributes(LearnerImport $batch, array $row): array
    {
        $isSenior = AcademicTerm::isTermBased($row['grade_level']);

        return [
            'lrn' => $row['lrn'] ?: null,
            'first_name' => $row['first_name'],
            'middle_name' => $row['middle_name'],
            'last_name' => $row['last_name'],
            'suffix' => $row['suffix'],
            'date_of_birth' => $row['birth_date'],
            'gender' => $row['sex'],

            'academic_year' => $batch->academic_year,
            'grade_level' => $row['grade_level'],
            'section_id' => $row['section_id'],

            /*
             * Only Senior High streams by track and strand; the other bands
             * match sections on a null strand rather than an invented value.
             *
             * The register carries the longhand — "SCIENCE TECHNOLOGY
             * ENGINEERING AND MATHEMATICS" — and the record stores the acronym.
             * A learner row, a section name and a class list all read STEM;
             * only the SF1 import and export speak longhand. An unrecognised
             * strand falls through as typed rather than being dropped, so the
             * Registrar can see what the sheet actually said.
             */
            'track' => $isSenior ? ($row['track'] ?? null) : null,
            'strand' => $isSenior ? (Strand::normalise($row['strand']) ?? $row['strand']) : null,
            'shs_course' => $isSenior ? $row['shs_course'] : null,
            'term' => $isSenior ? $row['term'] : null,

            // Chosen by the Registrar for the batch, never assumed. An SF1
            // register of an already-enrolled class is not the same job as a
            // feeder school's incoming list.
            'enrollment_status' => self::enrollmentStatus($batch),

            'place_of_birth' => $row['birth_place'],
            'mother_tongue' => $row['mother_tongue'],
            'ip_ethnic_group' => $row['ip_ethnic_group'],
            'religion' => $row['religion'],

            'address_street' => $row['address_street'],
            'address_barangay' => $row['address_barangay'],
            'address_city' => $row['address_city'],
            'address_province' => $row['address_province'],

            'father_name' => $row['father_name'],
            'mother_name' => $row['mother_name'],
            'guardian_name' => $row['guardian_name'],
            'guardian_relation' => $row['guardian_relation'],
            'guardian_mobile' => $row['guardian_mobile'],
            'guardian_email' => $row['guardian_email'],
        ];
    }

    /**
     * Strip the current-enrollment fields from a legacy update.
     *
     * A historical sheet describes a year the learner has already finished.
     * Letting it overwrite `academic_year`, `grade_level` or `section_id` would
     * move a currently-enrolled Grade 9 learner back into Grade 7 because
     * somebody imported an old register.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private static function withoutCurrentEnrollment(array $attributes, Student $existing): array
    {
        foreach (['academic_year', 'grade_level', 'section_id', 'enrollment_status', 'term', 'track', 'strand', 'shs_course'] as $field) {
            unset($attributes[$field]);
        }

        return $attributes;
    }

    private static function enrollmentStatus(LearnerImport $batch): string
    {
        return $batch->enrollment_status === 'officially_enrolled'
            ? Student::OFFICIALLY_ENROLLED
            : Student::TEMPORARILY_ENROLLED;
    }

    /* ------------------------------------------------------------------
     | Module initialisation
     |----------------------------------------------------------------- */

    private static function initialiseModules(LearnerImport $batch, Student $student): void
    {
        // A legacy migration is describing records that already exist. Raising
        // a fresh document checklist against a learner who submitted their PSA
        // certificate four years ago would hand the Registrar hundreds of
        // outstanding requirements that were satisfied long before the system
        // existed.
        if (! $batch->isLegacy()) {
            self::createDocumentChecklist($student);
        }

        self::createAcademicRecordContext($student);
    }

    /**
     * The document checklist, every item Pending.
     *
     * Created, never satisfied. Whether the family has actually handed anything
     * over is recorded by the office that received it, and an import that
     * pre-ticked the list would have the system asserting a document exists on
     * the strength of a spreadsheet.
     */
    private static function createDocumentChecklist(Student $student): void
    {
        // A learner enrolled through admission already has a checklist against
        // their application — a second one on the student row would show the
        // Registrar the same requirement twice.
        if ($student->admission_application_id !== null) {
            return;
        }

        /*
         * What Settings says this grade owes, falling back to the import
         * default when the school has configured nothing.
         *
         * The same requirement list Admission reads, so a learner arriving on
         * an SF1 register and one arriving through the online form are asked
         * for the same paperwork — which is the whole point of the requirement
         * configuration being one table rather than two lists.
         */
        $configured = DocumentRequirement::forContext($student->grade_level, $student->enrollment_type);

        $keys = array_keys(array_filter($configured));
        $keys = DocumentRequirement::scopedKeys($keys);

        if ($keys === []) {
            $keys = (array) config('mmsc.import.new_intake_documents', []);
        }

        foreach ($keys as $key) {
            AdmissionDocument::firstOrCreate(
                ['student_id' => $student->id, 'doc_key' => $key],
                ['status' => AdmissionDocument::PENDING, 'to_follow' => false, 'source' => AdmissionDocument::SOURCE_IMPORT],
            );
        }
    }

    /**
     * The year's academic record, with no result in it.
     *
     * This is the row an adviser's accepted final grades are later written
     * into — the *context*, not an outcome. `average` and `eosy_result` stay
     * null, exactly as `AdmissionEnroller` leaves a prior-school year: nobody
     * has decided anything yet, and inferring a promotion from an import would
     * invent one.
     */
    private static function createAcademicRecordContext(Student $student): void
    {
        StudentAcademicRecord::firstOrCreate(
            [
                'student_id' => $student->id,
                'school_year' => $student->academic_year,
            ],
            [
                'grade_level' => $student->grade_level,
                'section_name' => $student->section?->displayName(),
                'school' => config('mmsc.school.name'),
                'source' => StudentAcademicRecord::SOURCE_MMSC,
            ],
        );
    }

    /* ------------------------------------------------------------------
     | Downstream notification
     |----------------------------------------------------------------- */

    /**
     * Tell the modules that watch the roster.
     *
     * Fanned out **per batch, not per learner**: `SyncBroadcast` is
     * `ShouldBroadcastNow`, so a five-hundred-row import firing one broadcast
     * per learner would be five hundred synchronous HTTP calls inside a single
     * request — the same reason Sectioning's bulk actions do not fan out per
     * student either.
     *
     * @param  array<int, int>  $sectionIds
     */
    private static function announce(array $sectionIds): void
    {
        if ($sectionIds === []) {
            RealtimeSync::registrar([
                RealtimeSync::STUDENT_RECORDS,
                RealtimeSync::SECTIONING,
                RealtimeSync::ENROLLMENT_STATUS,
            ]);

            return;
        }

        RealtimeSync::registrar([
            RealtimeSync::STUDENT_RECORDS,
            RealtimeSync::SECTIONING,
            RealtimeSync::ENROLLMENT_STATUS,
        ]);

        // Accounting learns there are learners to assess; the School Head's
        // board gains rows. Neither is given a figure or a signature.
        RealtimeSync::accounting([RealtimeSync::ACCOUNTING_CHARGES]);
        RealtimeSync::schoolHead([RealtimeSync::SCHOOL_HEAD_CLEARANCE]);

        RealtimeSync::advisersOf(
            Section::with('adviser')->whereIn('id', array_values($sectionIds))->get(),
            [RealtimeSync::ADVISER_ROSTER],
        );
    }

    /* ------------------------------------------------------------------
     | Numbering and audit
     |----------------------------------------------------------------- */

    /**
     * The next institutional number for the year — 2026-00021.
     *
     * Allocated inside the row's own transaction, and re-read each time rather
     * than counted once for the batch, so two Registrars importing at the same
     * moment cannot both claim the same number.
     */
    private static function nextStudentNumber(string $academicYear): string
    {
        $prefix = substr($academicYear, 0, 4).'-';

        $last = Student::query()
            ->where('student_no', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('student_no')
            ->value('student_no');

        $next = $last === null ? 1 : ((int) substr((string) $last, strlen($prefix))) + 1;

        return $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    private static function studentNoTaken(string $studentNo): bool
    {
        return Student::where('student_no', $studentNo)->exists();
    }

    private static function log(LearnerImport $batch, Student $student, string $verb, User $actor): void
    {
        AuditLog::record(
            'Learner '.$verb.' by batch import '.$batch->reference
                .' ('.$batch->modeLabel().', '.$batch->templateLabel().')',
            $student->student_no.' — '.$student->fullName(),
            'records',
            $verb === 'updated' ? 'warning' : 'info',
        );
    }
}
