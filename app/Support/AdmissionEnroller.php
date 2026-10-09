<?php

namespace App\Support;

use App\Console\Commands\ActivatePendingPortalAccounts;
use App\Models\AdmissionApplication;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns an approved application into an enrolled learner.
 *
 * Two things happen here, and both are what "enrolled" actually means:
 * the master {@see Student} record the rest of the SIS hangs off, and the
 * portal accounts the family signs in with. Which accounts are owed is school
 * policy — Elementary is run through the parent, JHS/SHS learners get their
 * own login — so it comes from `config('mmsc.admission.portal_accounts')`.
 *
 * The applicant never creates an account: credentials are generated here and
 * emailed to the address on the admission application.
 */
final class AdmissionEnroller
{
    /** Reactivate the linked master record after Accounting has cleared payment. */
    public static function reactivate(AdmissionApplication $application, string $grade): Student
    {
        $student = Student::whereKey($application->student_id)->firstOrFail();
        $status = $application->enrollsTemporarily()
            ? Student::TEMPORARILY_ENROLLED
            : Student::OFFICIALLY_ENROLLED;

        $student->forceFill([
            'academic_year' => $application->academic_year,
            'grade_level' => $grade,
            'strand' => $grade === 'Grade 11' || $grade === 'Grade 12' ? $application->shs_strand : null,
            'track' => $grade === 'Grade 11' || $grade === 'Grade 12' ? $application->shs_track : null,
            'student_status' => Student::ACTIVE,
            'enrollment_type' => Student::TYPE_BALIK_ARAL,
            'enrollment_status' => $status,
            'section_id' => null,
            'eosy_status' => null,
            'guardian_name' => $application->guardian_name,
            'guardian_email' => $application->guardian_email,
            'guardian_mobile' => $application->guardian_mobile,
        ])->save();

        $student->academicRecords()->updateOrCreate(
            ['school_year' => $application->academic_year],
            ['grade_level' => $grade, 'school' => config('mmsc.school.name', 'My Messiah School of Cavite'), 'source' => StudentAcademicRecord::SOURCE_MMSC, 'eosy_result' => null, 'average' => null]
        );

        return $student->fresh();
    }

    /**
     * Enroll the applicant: create or update their student record, then issue
     * whatever portal accounts they are owed.
     *
     * Temporary and official enrollment both land here. A temporarily enrolled
     * learner is on the class roster and attending, so they need a student
     * record and a login just as much as an official one — the difference is
     * the status the record carries, not whether it exists.
     *
     * @return array<int, array{portal: string, email: string, password: string}>
     */
    public static function enroll(AdmissionApplication $application, string $enrollmentStatus): array
    {
        $application->assertWalkInContactEmail();

        $student = self::upsertStudent($application, $enrollmentStatus);

        $credentials = self::issuePortalAccounts($application, $student);

        // Link the logins back onto the student record, so the roster knows
        // who can sign in without going through the admission row.
        $student->forceFill([
            'user_id' => $application->fresh()->student_user_id,
            'parent_user_id' => $application->fresh()->parent_user_id,
        ])->save();

        return $credentials;
    }

    /**
     * The master student record.
     *
     * Idempotent: re-running it when a temporary enrollment becomes official
     * updates the existing row rather than issuing a second student number.
     */
    private static function upsertStudent(AdmissionApplication $application, string $enrollmentStatus): Student
    {
        $existing = Student::where('admission_application_id', $application->id)->first();

        // The entry grade the Cashier confirmed on the assessment is the
        // authoritative one — they had the family in front of them. Only fall
        // back to deriving it if no assessment was ever drawn up.
        $gradeLevel = $application->assessment?->grade_label
            ?? AdmissionAssessor::entryGrade($application);

        $attributes = [
            'admission_application_id' => $application->id,
            'lrn' => Lrn::normalize($application->lrn),
            'first_name' => $application->first_name,
            'middle_name' => $application->middle_name,
            'last_name' => $application->last_name,
            'suffix' => $application->suffix,
            'date_of_birth' => $application->date_of_birth,
            'gender' => $application->gender,
            'academic_year' => $application->academic_year,
            'grade_level' => $gradeLevel,
            // Only Senior High streams by strand; sections for the other bands
            // match on a null strand, so leave it null rather than inventing one.
            'strand' => $application->grade_level === 'shs' ? $application->shs_strand : null,
            'enrollment_status' => $enrollmentStatus,
            'guardian_name' => $application->guardian_name,
            'guardian_relation' => $application->guardian_relation,
            'guardian_mobile' => $application->guardian_mobile,
            'guardian_email' => $application->contactEmail(),
            'address_street' => $application->address_street,
            'address_barangay' => $application->address_barangay,
            'address_city' => $application->address_city,
            'address_province' => $application->address_province,
            'address_zip' => $application->address_zip,

            // Personal details DepEd's SF1 asks for. Carried across so the
            // export and the record screen read one source rather than
            // reaching back into the admission row for half the form.
            'place_of_birth' => $application->place_of_birth,
            'nationality' => $application->nationality,
            'religion' => $application->religion,
            'mother_tongue' => $application->mother_tongue,
            'ip_ethnic_group' => $application->ip_ethnic_group,
            'father_name' => $application->father_name,
            'father_occupation' => $application->father_occupation,
            'father_mobile' => $application->father_mobile,
            'mother_name' => $application->mother_name,
            'mother_occupation' => $application->mother_occupation,
            'mother_mobile' => $application->mother_mobile,

            'sf10_status' => self::sf10Status($application),
        ];

        if ($existing) {
            // Student Status and Enrollment Type are the Registrar's to set
            // once the learner is on the roster — re-running the enroller when
            // a temporary enrollment becomes official must not quietly reset a
            // suspension back to Active.
            $existing->forceFill($attributes)->save();

            return $existing;
        }

        $student = Student::create($attributes + [
            'student_no' => Student::generateStudentNumber($application->academic_year),
            'student_status' => Student::ACTIVE,
            'enrollment_type' => $application->applicant_type === 'transferee'
                ? Student::TYPE_TRANSFEREE
                : Student::TYPE_NEW,
            'source' => Student::SOURCE_ADMISSION,
        ]);

        self::seedAcademicHistory($student, $application);

        return $student;
    }

    /**
     * Whether MMSC holds the learner's permanent academic record.
     *
     * Derived from the record document itself — verified means it is on file,
     * an approved deferral means it has been asked for, anything else means it
     * is not here. Never from a clearance: an unreturned library book has no
     * bearing on whether a child's academic record exists in the drawer.
     */
    private static function sf10Status(AdmissionApplication $application): string
    {
        $record = $application->documents->firstWhere('doc_key', 'sf9');

        if ($record === null) {
            return Student::SF10_NOT_ON_FILE;
        }

        if ($record->isVerified()) {
            return Student::SF10_ON_FILE;
        }

        return $record->isDeferred() || filled($record->path)
            ? Student::SF10_REQUESTED
            : Student::SF10_NOT_ON_FILE;
    }

    /**
     * The one year of history admission actually establishes: the grade the
     * transferee last completed, and where.
     *
     * Average and EOSY result are deliberately left null — the application does
     * not capture them, and inferring "Promoted" from the fact that somebody
     * moved schools would be inventing an academic result.
     */
    private static function seedAcademicHistory(Student $student, AdmissionApplication $application): void
    {
        if (blank($application->last_grade_completed) || blank($application->prev_school_name)) {
            return;
        }

        $student->academicRecords()->updateOrCreate(
            ['school_year' => $application->school_year_completed ?: 'Prior to '.$application->academic_year],
            [
                'grade_level' => $application->last_grade_completed,
                'school' => $application->prev_school_name,
                'source' => StudentAcademicRecord::SOURCE_ADMISSION,
            ]
        );
    }

    /**
     * @return array<int, array{portal: string, username: string, email: string, password: string}>
     *                                                                                              The freshly created accounts, with their one-time passwords. Only
     *                                                                                              returned here — the hash is all that is stored. Empty while
     *                                                                                              `portal_access_enabled` is off; see {@see accountStatus()}.
     */
    public static function issuePortalAccounts(AdmissionApplication $application, ?Student $student = null): array
    {
        $issued = [];

        foreach (self::accountTypesFor($application) as $type) {
            $account = match ($type) {
                'student' => self::issueStudent($application),
                'parent' => self::issueParent($application),
                default => null,
            };

            if ($account !== null) {
                $issued[] = $account;
            }
        }

        // Accounts are created either way — only the credentials wait.
        return self::accessEnabled() ? $issued : [];
    }

    /**
     * The school's default for this grade band, overridden by whatever the
     * family chose.
     *
     * Two independent choices sit on top of the band default. A JHS/SHS learner
     * normally gets their own login and the family may decline it from the
     * tracking portal; an Elementary family may ask for one. From Junior High
     * up the *parent* account also becomes declinable — but only once the
     * learner is enrolled, so that choice lives on the student record and this
     * only sees it when a record already exists.
     *
     * @return array<int, string>
     */
    public static function accountTypesFor(AdmissionApplication $application, ?Student $student = null): array
    {
        $types = $application->portalAccountTypes();

        if ($application->student_portal_opt_in !== null) {
            $types = $application->student_portal_opt_in
                ? array_values(array_unique([...$types, 'student']))
                : array_values(array_diff($types, ['student']));
        }

        // The queue screens eager-load `student` precisely so this does not
        // become one round trip per application; only fall back to a query
        // when the caller handed us neither.
        $student ??= $application->relationLoaded('student')
            ? $application->student
            : Student::where('admission_application_id', $application->id)->first();

        if ($student && ! $student->parentPortalEnabled()) {
            $types = array_values(array_diff($types, ['parent']));
        }

        return array_values($types);
    }

    public static function accessEnabled(): bool
    {
        return (bool) config('mmsc.admission.portal_access_enabled', false);
    }

    /**
     * A held-back account is created but cannot sign in — AuthController
     * rejects "Pending Activation" — so an enrolled family never lands in a
     * portal that is still showing fixture data.
     */
    private static function accountStatus(): string
    {
        return self::accessEnabled() ? 'Active' : 'Pending Activation';
    }

    /**
     * @return array{portal: string, username: string, email: string, password: string}|null
     */
    private static function issueStudent(AdmissionApplication $application): ?array
    {
        if ($application->student_user_id !== null) {
            return null;
        }

        // The Google address on the application usually belongs to the parent —
        // for Elementary it always does — so the learner gets a school address
        // rather than inheriting a login the parent already uses.
        $email = self::uniqueEmail(self::studentEmail($application));

        $password = self::studentPassword($application->date_of_birth);

        $user = User::create([
            'name' => $application->full_name,
            'email' => $email,
            'password' => $password,
            'role' => 'student',
            'status' => self::accountStatus(),
            'must_change_password' => self::accessEnabled(),
        ]);

        $application->forceFill(['student_user_id' => $user->id])->save();

        return [
            'portal' => 'student',
            // The institutional address is the issued username. Student-number
            // sign-in remains available as a compatibility option.
            'username' => $email,
            'email' => $email,
            'password' => $password,
        ];
    }

    /**
     * @return array{portal: string, username: string, email: string, password: string}|null
     */
    private static function issueParent(AdmissionApplication $application): ?array
    {
        if ($application->parent_user_id !== null) {
            return null;
        }

        $email = $application->contactEmail();

        if (blank($email)) {
            if ($application->is_walk_in) {
                throw ValidationException::withMessages([
                    'guardian_email' => 'Enter the guardian\'s email address before creating the Parent Portal account.',
                ]);
            }

            return null;
        }

        // A guardian with another child already at MMSC keeps their existing
        // login — one parent, one account, both children under it. Every child
        // links through `students.parent_user_id`, which is what the Parent
        // Portal's switcher reads.
        $existing = User::where('email', $email)->first();

        if ($existing) {
            $application->forceFill(['parent_user_id' => $existing->id])->save();

            return null;
        }

        $password = self::parentPassword();

        $user = User::create([
            'name' => $application->guardian_name ?: ($application->google_name ?: 'Parent / Guardian'),
            'email' => $email,
            'password' => $password,
            'role' => 'parent',
            'status' => self::accountStatus(),
            'must_change_password' => self::accessEnabled(),
        ]);

        $application->forceFill(['parent_user_id' => $user->id])->save();

        return [
            'portal' => 'parent',
            'username' => $email,
            'email' => $email,
            'password' => $password,
        ];
    }

    /**
     * lastname + firstname, e.g. Jenny Joy A. Orquiola ->
     * orquiolajenny@mmsc.edu.ph — no dots, no spaces, one run-on handle.
     */
    private static function studentEmail(AdmissionApplication $application): string
    {
        $domain = config('mmsc.admission.student_email_domain', 'mmsc.edu.ph');

        $clean = fn (?string $value) => Str::of((string) $value)
            ->trim()
            ->lower()
            ->ascii()
            ->replaceMatches('/[^a-z0-9]+/', '')
            ->value();

        $last = $clean($application->last_name);
        $first = $clean($application->first_name);
        $handle = $last.$first;

        return ($handle ?: 'learner').'@'.$domain;
    }

    /** Suffix the local part until the address is free (juan.cruz2@…). */
    private static function uniqueEmail(string $email): string
    {
        if (! User::where('email', $email)->exists()) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);

        $n = 2;
        while (User::where('email', "{$local}{$n}@{$domain}")->exists()) {
            $n++;
        }

        return "{$local}{$n}@{$domain}";
    }

    /*
    | One-time passwords.
    |
    | Both follow the school's published pattern (see
    | `mmsc.admission.portal_credentials`) so a family can recognise a genuine
    | credential email, and both are typed exactly once: every account issued
    | here carries `must_change_password`, and the first session is spent
    | replacing them. They are readable rather than strong on purpose — their
    | whole lifetime is one login — which is precisely why they cannot be
    | allowed to survive it.
    */

    /**
     * MMSC-2018-X9k2 — school, the learner's birth year, four random.
     *
     * Public: {@see ActivatePendingPortalAccounts} issues
     * a fresh one for an account created before `portal_access_enabled` was
     * flipped on, and needs the identical pattern a family already recognises
     * from every other credential email — not a second implementation of it.
     */
    public static function studentPassword(?\DateTimeInterface $dateOfBirth = null): string
    {
        $year = $dateOfBirth?->format('Y') ?? now()->format('Y');

        return implode('-', [self::schoolAbbr(), $year, self::token('student_random_length', 4)]);
    }

    /** MMSC-P-72a91b — school, the parent marker, six random. Public for the same reason as {@see studentPassword()}. */
    public static function parentPassword(): string
    {
        return implode('-', [self::schoolAbbr(), 'P', self::token('parent_random_length', 6)]);
    }

    private static function schoolAbbr(): string
    {
        return (string) config('mmsc.admission.portal_credentials.school_abbr', 'MMSC');
    }

    /**
     * Mixed-case alphanumerics, minus the characters a family reading one off a
     * screen reliably mistypes — O/0, I/l/1 are the whole reason a credential
     * gets retyped three times before anyone suspects the account.
     */
    private static function token(string $configKey, int $default): string
    {
        $length = (int) config("mmsc.admission.portal_credentials.{$configKey}", $default);

        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';

        return collect(range(1, max(1, $length)))
            ->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])
            ->implode('');
    }
}
