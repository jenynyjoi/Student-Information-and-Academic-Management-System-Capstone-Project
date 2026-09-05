<?php

namespace App\Support;

use App\Models\LearnerImport;
use App\Models\Section;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Every row gets a verdict, and every rejection gets a reason a Registrar can
 * act on.
 *
 * Three verdicts, and the middle one exists because collapsing it into the
 * others would lose the fact the Registrar most needs:
 *
 *   valid      ready to import
 *   duplicate  this LRN is already a learner here — a decision, not a fault
 *   invalid    something in the row is wrong and must be fixed in the sheet
 *
 * A duplicate is **not** an error. It is the ordinary case when re-importing a
 * corrected sheet, and the whole point of Step 7 is that the Registrar chooses
 * between skipping it and updating the record. Filing it as invalid would push
 * them to "fix" a row that is perfectly correct.
 *
 * Nothing here writes anything. The validator is run again at commit against
 * the live database, so an LRN that became a duplicate while the preview was on
 * screen is caught at the point it matters rather than waved through.
 */
final class LearnerImportValidator
{
    public const VALID = 'valid';

    public const DUPLICATE = 'duplicate';

    public const INVALID = 'invalid';

    /**
     * How MMSC writes the Senior High track and strand: one field, the two
     * halves separated by a hyphen. Shown verbatim in every error that mentions
     * either, because "a track is required" means nothing to somebody looking at
     * a single "Track and Strand" cell on the register.
     */
    public const TRACK_STRAND_EXAMPLE = 'ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS';

    /**
     * @param  array<int, array<string, mixed>>  $rows  from LearnerImportParser
     * @param  array<string, mixed>  $context  the Registrar's chosen year/grade/section/etc.
     * @return array<int, array<string, mixed>>
     */
    public static function check(array $rows, string $template, array $context): array
    {
        $existing = self::existingLearners($rows);
        $sections = self::sections((string) ($context['academic_year'] ?? ''));

        // An LRN repeated *inside the file* is its own problem: the second
        // occurrence would otherwise be judged against a database that has not
        // seen the first one yet.
        $seen = [];

        return collect($rows)
            ->map(function (array $row) use ($template, $context, $existing, $sections, &$seen) {
                $checked = self::row($row, $template, $context, $existing, $sections, $seen);

                if (filled($checked['lrn'])) {
                    $seen[$checked['lrn']] = ($seen[$checked['lrn']] ?? 0) + 1;
                }

                return $checked;
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $context
     * @param  Collection<string, Student>  $existing
     * @param  Collection<string, Section>  $sections
     * @param  array<string, int>  $seen
     * @return array<string, mixed>
     */
    private static function row(
        array $row,
        string $template,
        array $context,
        Collection $existing,
        Collection $sections,
        array $seen,
    ): array {
        $v = $row['values'];
        $errors = [];

        $lrn = self::digits((string) ($v['lrn'] ?? ''));
        $lastName = trim((string) ($v['last_name'] ?? ''));
        $firstName = trim((string) ($v['first_name'] ?? ''));

        /* ---- LRN: 12 digits, DepEd's persistent learner identifier ---- */

        $duplicateInFile = ($seen[$lrn] ?? 0) > 0;

        if ($lrn === '') {
            $errors[] = self::error('lrn', 'LRN is required',
                'Enter the learner\'s 12-digit LRN from the DepEd LIS. Example: 136271090845');
        } elseif (strlen($lrn) !== 12) {
            $errors[] = self::error('lrn', 'LRN must contain exactly 12 digits — this one has '.strlen($lrn).'.',
                'Example: 136271090845. A short LRN is usually a lost leading zero — format the column as '
                    .'Text in Excel before typing, then re-enter it.');
        } elseif ($duplicateInFile) {
            $errors[] = self::error('lrn', 'Duplicate LRN '.$lrn.' appears more than once in the uploaded file.',
                'Remove the duplicate row, or correct whichever LRN was mistyped.');
        }

        /* ---- Name ---- */

        if ($lastName === '') {
            $errors[] = self::error('last_name', 'A last name is required.',
                'On the register the NAME cell is one field, written '
                    .'"Last Name, First Name, Name Extension, Middle Name". Example: Dela Cruz, Juan, Jr., Santos');
        }

        if ($firstName === '') {
            $errors[] = self::error('first_name', 'A first name is required.',
                'On the register the NAME cell is one field, written '
                    .'"Last Name, First Name, Name Extension, Middle Name". Example: Dela Cruz, Juan, Jr., Santos');
        }

        /*
         * ---- Sex ----
         *
         * The Sex column is what the encoder typed, and it wins. SF1-SHS prints
         * its learners in two blocks and the block position used to be treated
         * as a second opinion, which produced "this learner is in the male block
         * but the Sex column says Female" against a register whose Sex column is
         * the same single column throughout — a contradiction the Registrar had
         * no useful way to act on.
         *
         * The block is now only a *fallback*, for the rows where the column was
         * left blank because the block already said it.
         */
        $sex = self::sex((string) ($v['sex'] ?? '')) ?? ($v['block_sex'] ?? null);

        if ($sex === null) {
            $errors[] = self::error(
                'sex',
                'Sex is required, and must be M or F.',
                'Enter M for male or F for female. Male and Female are also accepted.'
            );
        }

        /* ---- Birth date ---- */

        $birthDate = $v['birth_date'] ?? null;

        if (blank($birthDate)) {
            $errors[] = self::error('birth_date', 'A valid birth date is required.',
                'The register asks for mm/dd/yyyy. Example: 04/09/2012 (or 2012-04-09).');
        } else {
            try {
                $parsed = Carbon::parse((string) $birthDate);

                if ($parsed->isFuture()) {
                    $errors[] = self::error('birth_date', 'The birth date is in the future.', 'Check the year.');
                } elseif ($parsed->year < (int) config('mmsc.import.earliest_birth_year', 1990)) {
                    $errors[] = self::error(
                        'birth_date',
                        'The birth date is earlier than the school records learners from ('.$parsed->year.').',
                        'Check the year — this is usually a typo in the century.'
                    );
                }
            } catch (\Throwable) {
                $errors[] = self::error('birth_date', 'The birth date could not be read as a date.',
                    'The register asks for mm/dd/yyyy. Example: 04/09/2012');
                $birthDate = null;
            }
        }

        /* ---- Grade level ---- */

        $grade = self::gradeLevel((string) ($v['grade_level'] ?? $context['grade_level'] ?? ''));

        if ($grade === null) {
            $errors[] = self::error('grade_level', 'A grade level is required.',
                'Set the batch grade level above, or add a Grade Level column to the sheet. '
                    .'Example: Grade 8. MMSC runs Grade 1 to Grade 12.');
        } elseif ($template === LearnerImport::TEMPLATE_SHS && ! AcademicTerm::isTermBased($grade)) {
            $errors[] = self::error('grade_level', $grade.' is not a Senior High grade, but this is the SF1-SHS register.',
                'Import Grade 1 to Grade 10 learners with the Elementary – JHS template instead.');
        } elseif ($template === LearnerImport::TEMPLATE_K10 && AcademicTerm::isTermBased($grade)) {
            $errors[] = self::error('grade_level', $grade.' is a Senior High grade, but this is the Elementary – JHS register.',
                'Import Grade 11 and Grade 12 learners with the Senior High template instead.');
        }

        /* ---- Senior High context ---- */

        $term = null;
        $track = null;
        $strand = null;

        if ($grade !== null && AcademicTerm::isTermBased($grade)) {
            $term = self::term((string) ($v['term'] ?? $context['term'] ?? ''));

            /*
             * Track and strand arrive as one field in DepEd's own layout — the
             * SF1-SHS header has a single "Track and Strand" cell, and MMSC
             * writes it as "ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND
             * MATHEMATICS". Split once here, so every error below can name the
             * half that is actually missing rather than telling the Registrar
             * "a track is required" about a field they never saw.
             */
            [$track, $strand] = self::trackAndStrand($v, $context);

            if ($term === null) {
                $errors[] = self::error(
                    'term',
                    'Senior High is enrolled by term, and this batch has no term.',
                    'Choose Term 1, Term 2 or Term 3 above — Senior High runs three terms a school year.'
                );
            }

            if ($track === null || $strand === null) {
                $errors[] = self::error(
                    'track_strand',
                    'Senior High needs both a track and a strand, written as "Track - Strand".',
                    'Example: '.self::TRACK_STRAND_EXAMPLE.'  ·  Set it for the whole batch above, '
                        .'or fill the "Track and Strand" header on the register.'
                );
            }
        }

        /* ---- Section ---- */

        $sectionName = trim((string) ($v['section'] ?? $context['section'] ?? ''));
        $section = null;

        if ($sectionName !== '' && $grade !== null) {
            $section = $sections->get(self::sectionKey($grade, $sectionName));

            if ($section === null && ! config('mmsc.import.create_missing_sections', false)) {
                $errors[] = self::error(
                    'section',
                    'No section "'.$sectionName.'" exists for '.$grade.' in '.($context['academic_year'] ?? 'this school year').'.',
                    'Create it in Sectioning first, or set the batch section to Unassigned and place the learners '
                        .'afterwards. The name must match exactly — "Rizal", not "Rizal Section".'
                );
            }
        }

        /* ---- Duplicate LRN ---- */

        $match = $lrn !== '' ? $existing->get($lrn) : null;
        // A duplicate LRN is rejected, whether it is already in the master
        // register or repeated in this upload. It must never be silently
        // skipped or used to overwrite another learner.
        $duplicate = $match !== null || $duplicateInFile;

        if ($match !== null) {
            $errors[] = self::error(
                'lrn',
                'LRN '.$lrn.' is already registered in the system.',
                'Use the existing learner record instead of importing this row again.'
            );
        }

        $status = $duplicate ? self::DUPLICATE : ($errors !== [] ? self::INVALID : self::VALID);

        return [
            'number' => $row['number'],
            'sheet_row' => $row['sheet_row'],
            'status' => $status,

            'lrn' => $lrn,
            'name' => self::displayName($lastName, $firstName, (string) ($v['middle_name'] ?? ''), (string) ($v['suffix'] ?? '')),
            'last_name' => $lastName,
            'first_name' => $firstName,
            'middle_name' => trim((string) ($v['middle_name'] ?? '')) ?: null,
            'suffix' => trim((string) ($v['suffix'] ?? '')) ?: null,

            'sex' => $sex,
            'birth_date' => $birthDate,
            'grade_level' => $grade,
            'section' => $sectionName ?: null,
            'section_id' => $section?->id,
            'term' => $term,
            'track' => $track,
            'strand' => $strand,
            'track_strand' => self::formatTrackStrand($track, $strand),
            'shs_course' => trim((string) ($v['shs_course'] ?? $context['shs_course'] ?? '')) ?: null,

            'birth_place' => trim((string) ($v['birth_place'] ?? '')) ?: null,
            'mother_tongue' => trim((string) ($v['mother_tongue'] ?? '')) ?: null,
            'ip_ethnic_group' => trim((string) ($v['ip_ethnic_group'] ?? '')) ?: null,
            'religion' => trim((string) ($v['religion'] ?? '')) ?: null,

            'address_street' => trim((string) ($v['address_street'] ?? '')) ?: null,
            'address_barangay' => trim((string) ($v['address_barangay'] ?? '')) ?: null,
            'address_city' => trim((string) ($v['address_city'] ?? '')) ?: null,
            'address_province' => trim((string) ($v['address_province'] ?? '')) ?: null,

            'father_name' => trim((string) ($v['father_name'] ?? '')) ?: null,
            'mother_name' => trim((string) ($v['mother_name'] ?? '')) ?: null,
            'guardian_name' => trim((string) ($v['guardian_name'] ?? '')) ?: null,
            'guardian_relation' => trim((string) ($v['guardian_relation'] ?? '')) ?: null,
            'guardian_mobile' => self::mobile((string) ($v['guardian_mobile'] ?? '')),
            'guardian_email' => trim((string) ($v['guardian_email'] ?? '')) ?: null,
            'student_no' => trim((string) ($v['student_no'] ?? '')) ?: null,
            'remarks' => trim((string) ($v['remarks'] ?? '')) ?: null,

            'errors' => $errors,

            // What the Registrar is shown against a duplicate: the existing
            // record, so "Keep existing / Use imported" is a real comparison
            // rather than an abstract choice.
            'existing' => $match === null ? null : self::existingSnapshot($match),
        ];
    }

    /* ------------------------------------------------------------------
     | Lookups
     |----------------------------------------------------------------- */

    /**
     * Learners already on file, keyed by LRN.
     *
     * Looked up once for the whole batch rather than per row — five thousand
     * individual queries against a remote database is the difference between an
     * import taking seconds and timing out.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return Collection<string, Student>
     */
    private static function existingLearners(array $rows): Collection
    {
        $lrns = collect($rows)
            ->map(fn (array $row) => self::digits((string) ($row['values']['lrn'] ?? '')))
            ->filter()
            ->unique()
            ->values();

        if ($lrns->isEmpty()) {
            return collect();
        }

        return Student::query()
            ->with('section')
            ->whereIn('lrn', $lrns->all())
            ->get()
            ->keyBy('lrn');
    }

    /** @return Collection<string, Section> */
    private static function sections(string $academicYear): Collection
    {
        if ($academicYear === '') {
            return collect();
        }

        return Section::query()
            ->where('academic_year', $academicYear)
            ->get()
            ->keyBy(fn (Section $s) => self::sectionKey($s->grade_level, $s->name));
    }

    private static function sectionKey(string $grade, string $name): string
    {
        return mb_strtolower(trim($grade).'|'.trim($name));
    }

    /** @return array<string, mixed> */
    private static function existingSnapshot(Student $student): array
    {
        return [
            'id' => $student->id,
            'student_no' => $student->student_no,
            'name' => $student->fullName(),
            'grade_level' => $student->grade_level,
            'section' => $student->section?->displayName(),
            'academic_year' => $student->academic_year,
            'enrollment_status' => $student->statusLabel(),

            // The fields a re-import most often differs on, shown side by side
            // so "Use imported" is an informed choice rather than a blanket one.
            'fields' => [
                'guardian_name' => $student->guardian_name,
                'guardian_mobile' => $student->guardian_mobile,
                'guardian_email' => $student->guardian_email,
                'address_street' => $student->address_street,
                'address_barangay' => $student->address_barangay,
                'address_city' => $student->address_city,
                'religion' => $student->religion,
                'mother_tongue' => $student->mother_tongue,
                'ip_ethnic_group' => $student->ip_ethnic_group,
            ],
        ];
    }

    /* ------------------------------------------------------------------
     | Normalisation
     |----------------------------------------------------------------- */

    /**
     * Resolve the track and the strand from whatever the sheet or the batch
     * supplied.
     *
     * Three shapes are accepted, because all three occur in practice: the
     * combined "Track - Strand" field MMSC writes on the register, separate
     * Track and Strand columns on a flat export, and a combined value in one
     * with the other left blank. Whichever arrives, both halves come out — or
     * neither does, and the caller reports it with the example above.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $context
     * @return array{0: string|null, 1: string|null}
     */
    public static function trackAndStrand(array $values, array $context = []): array
    {
        $pick = fn (string $key) => trim((string) ($values[$key] ?? $context[$key] ?? '')) ?: null;

        $track = $pick('track');
        $strand = $pick('strand');

        // A combined value may arrive in its own field, or typed into either
        // half. Split whichever one carries the separator.
        foreach ([$pick('track_strand'), $track, $strand] as $candidate) {
            if ($track !== null && $strand !== null) {
                break;
            }

            [$left, $right] = self::splitTrackStrand($candidate);

            if ($left !== null && $right !== null) {
                $track = $left;
                $strand = $right;
            }
        }

        return [$track, $strand];
    }

    /**
     * Split "ACADEMIC TRACK - STEM" into its two halves.
     *
     * Only a real separator counts. A hyphen inside a strand name is common
     * enough ("TVL - Home Economics") that the split takes the *first* one and
     * leaves the rest with the strand, which is the way MMSC writes it.
     *
     * @return array{0: string|null, 1: string|null}
     */
    public static function splitTrackStrand(?string $value): array
    {
        if (blank($value)) {
            return [null, null];
        }

        foreach ([' - ', ' – ', ' — ', '-', '–', '—', '/', '|'] as $separator) {
            if (str_contains($value, $separator)) {
                $parts = array_map('trim', explode($separator, $value, 2));

                return [$parts[0] ?: null, ($parts[1] ?? '') ?: null];
            }
        }

        return [null, null];
    }

    /** The one-field form the register and the record both display. */
    public static function formatTrackStrand(?string $track, ?string $strand): ?string
    {
        if (blank($track) && blank($strand)) {
            return null;
        }

        return trim(trim((string) $track).' - '.trim((string) $strand), ' -');
    }

    public static function digits(string $value): string
    {
        return (string) preg_replace('/\D+/', '', $value);
    }

    public static function sex(string $value): ?string
    {
        $key = mb_strtolower(trim($value));

        return config('mmsc.import.sex_values')[$key] ?? null;
    }

    /**
     * "8", "Grade 8", "G8" and "GRADE 8" all mean the same thing on a real
     * sheet.
     *
     * MMSC runs Grade 1 to Grade 12 and has no Kinder, so anything outside that
     * range resolves to null and is reported rather than invented.
     */
    public static function gradeLevel(string $value): ?string
    {
        $text = trim($value);

        if ($text === '') {
            return null;
        }

        if (preg_match('/(\d{1,2})/', $text, $m)) {
            $n = (int) $m[1];

            return $n >= 1 && $n <= 12 ? 'Grade '.$n : null;
        }

        return null;
    }

    /**
     * Accepts "1", "1st", "First", "Term 1" and the system's own `term1`.
     *
     * MMSC runs three terms in Senior High and nothing else has terms at all,
     * so anything outside 1–3 is refused rather than rounded into range.
     */
    public static function term(string $value): ?string
    {
        $text = mb_strtolower(trim($value));

        if ($text === '') {
            return null;
        }

        foreach ([
            AcademicTerm::TERM_3 => ['3', 'third'],
            AcademicTerm::TERM_2 => ['2', 'second'],
            AcademicTerm::TERM_1 => ['1', 'first'],
        ] as $term => $needles) {
            foreach ($needles as $needle) {
                if (str_contains($text, $needle)) {
                    return $term;
                }
            }
        }

        return null;
    }

    /**
     * A contact number as typed. Kept as digits so 0917-123-4567 and
     * 0917 123 4567 are the same number, but never truncated or "corrected" —
     * a landline or a mistyped mobile is the Registrar's to notice.
     */
    public static function mobile(string $value): ?string
    {
        $digits = self::digits($value);

        return $digits === '' ? null : $digits;
    }

    private static function displayName(string $last, string $first, string $middle, string $suffix): string
    {
        $name = trim($last.', '.$first, ', ');

        if (trim($middle) !== '') {
            $name .= ' '.$middle;
        }

        if (trim($suffix) !== '') {
            $name .= ' '.$suffix;
        }

        return trim($name) ?: '(blank)';
    }

    /** @return array<string, string> */
    private static function error(string $field, string $message, string $suggestion): array
    {
        return [
            'field' => $field,
            'label' => LearnerImportSchema::labelFor($field),
            'message' => $message,
            'suggestion' => $suggestion,
        ];
    }
}
