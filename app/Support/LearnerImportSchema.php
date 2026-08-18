<?php

namespace App\Support;

use App\Models\LearnerImport;

/**
 * The field set each DepEd register carries, and where it lives in the file.
 *
 * One place, because three things read it: the template generator that hands
 * the Registrar a blank form, the parser that reads a filled one back, and the
 * error report that names the column a row failed on. Three copies of a column
 * map would disagree the first time DepEd reissues a form.
 *
 * TWO FILE SHAPES ARE ACCEPTED, deliberately:
 *
 *   DepEd workbook — the real SF1 / SF1-SHS with its merged headers and, for
 *   SHS, two sex-separated row blocks. Read by cell coordinate. This is what
 *   the template buttons hand out and what a school already has on disk.
 *
 *   Flat sheet — a plain header row carrying the same fields, read by column
 *   name. Needed because a `.csv` cannot express the register's merged-cell
 *   layout, and because a school exporting from old software will have
 *   something flat rather than DepEd's form.
 *
 * `LearnerImportParser` decides which it is looking at; it never asks the user.
 */
final class LearnerImportSchema
{
    /**
     * Learner columns in DepEd's SF1 School Register (Elementary – Junior High).
     *
     * Mirrors the write-side map in `Sf1Exporter` — the same form, read rather
     * than written. `name` is one merged cell holding "Last, First, Middle, Ext".
     *
     * @var array<string, string>
     */
    public const K10_COLUMNS = [
        'lrn' => 'B',
        'name' => 'C',
        'sex' => 'G',
        'birth_date' => 'H',
        'age' => 'I',
        'birth_place' => 'J',
        'mother_tongue' => 'L',
        'ip_ethnic_group' => 'M',
        'religion' => 'N',
        'address_street' => 'O',
        'address_barangay' => 'P',
        'address_city' => 'Q',
        'address_province' => 'R',
        'father_name' => 'T',
        'mother_name' => 'V',
        'guardian_name' => 'X',
        'guardian_relation' => 'Y',
        'guardian_mobile' => 'Z',
        'remarks' => 'AA',
    ];

    /**
     * Learner columns in SF1-SHS.
     *
     * A different form, not a variant of the one above: no mother-tongue or IP
     * column at all, the address split across four merged blocks further right,
     * and the header rather than the row carrying the term, track/strand and
     * the TVL course.
     *
     * @var array<string, string>
     */
    public const SHS_COLUMNS = [
        'lrn' => 'A',
        'name' => 'C',
        'sex' => 'G',
        'birth_date' => 'H',
        'age' => 'J',
        'religion' => 'L',
        'address_street' => 'M',
        'address_barangay' => 'N',
        'address_city' => 'R',
        'address_province' => 'U',
        'father_name' => 'W',
        'mother_name' => 'X',
        'guardian_name' => 'Z',
        'guardian_relation' => 'AB',
        'guardian_mobile' => 'AC',
        'remarks' => 'AD',
    ];

    /** Header cells the school context is written into, and read back from. */
    public const K10_HEADER = [
        'school_id' => 'F4',
        'division' => 'N4',
        'district' => 'U4',
        'school_name' => 'F6',
        'school_year' => 'P6',
        'grade_level' => 'U6',
        'section' => 'X6',
    ];

    /**
     * SF1-SHS header inputs.
     *
     * **Every coordinate here is the ANCHOR of the input's merged range**, never
     * a cell inside it and never the label beside it. The form pairs each label
     * merge with an input merge — "Track and Strand" occupies `Z5:AB5` and the
     * blank the encoder fills is `AC5:AF5` — and writing to a non-anchor cell
     * round-trips fine through PhpSpreadsheet while being invisible in Excel.
     * That is exactly how `track_strand` came to point at `AB5`: the template
     * generator wrote there, the parser read it back, every test passed, and a
     * Registrar who typed the track and strand into the real form had it ignored.
     *
     * If DepEd reissues the form, re-derive these from the merge list rather
     * than by eye — `test_every_header_coordinate_is_the_anchor_of_an_input_cell`
     * checks the whole map against the workbook.
     */
    public const SHS_HEADER = [
        'school_name' => 'F3',
        'school_id' => 'M3',
        'district' => 'U3',
        'division' => 'Z3',
        'term' => 'F5',
        'school_year' => 'M5',
        'grade_level' => 'W5',
        'track_strand' => 'AC5',
        'section' => 'F7',
        'course' => 'P7',
    ];

    /**
     * Where the learner rows sit.
     *
     * SF1 runs one block; SF1-SHS runs two — male, then female — which is also
     * the order the register expects them in. The third element is the sex that
     * block implies, used only as a *fallback* when the row's own Sex column was
     * left blank: the Sex column is a single column throughout the form, and
     * what the encoder typed there is what the learner is.
     *
     * @return array<int, array{0: int, 1: int, 2: string|null}>
     */
    public static function rowBlocks(string $template): array
    {
        if ($template === LearnerImport::TEMPLATE_SHS) {
            [$maleStart, $maleEnd] = (array) config('mmsc.sectioning.sf1_shs_male_rows', [11, 50]);
            [$femaleStart, $femaleEnd] = (array) config('mmsc.sectioning.sf1_shs_female_rows', [52, 91]);

            return [
                [(int) $maleStart, (int) $maleEnd, 'Male'],
                [(int) $femaleStart, (int) $femaleEnd, 'Female'],
            ];
        }

        return [[
            (int) config('mmsc.sectioning.sf1_first_data_row', 10),
            (int) config('mmsc.sectioning.sf1_last_data_row', 58),
            null,
        ]];
    }

    /** @return array<string, string> */
    public static function columns(string $template): array
    {
        return $template === LearnerImport::TEMPLATE_SHS ? self::SHS_COLUMNS : self::K10_COLUMNS;
    }

    /** @return array<string, string> */
    public static function header(string $template): array
    {
        return $template === LearnerImport::TEMPLATE_SHS ? self::SHS_HEADER : self::K10_HEADER;
    }

    public static function templatePath(string $template): string
    {
        return $template === LearnerImport::TEMPLATE_SHS
            ? (string) config('mmsc.sectioning.sf1_shs_template')
            : (string) config('mmsc.sectioning.sf1_template');
    }

    /**
     * Every field a flat sheet may carry, in template order, with the header
     * label the CSV template prints and the aliases a real-world export is
     * likely to use instead.
     *
     * The name is split into four columns here rather than one "Last, First,
     * Middle" cell: a flat sheet has the room, and parsing a typed full name
     * back apart gets Filipino compound names wrong far too often to risk on a
     * PSA-exact field — the same reasoning the Edit Info form follows.
     *
     * @return array<string, array{label: string, aliases: array<int, string>, k10: bool, shs: bool}>
     */
    public static function flatFields(): array
    {
        $f = fn (string $label, array $aliases = [], bool $k10 = true, bool $shs = true) => [
            'label' => $label, 'aliases' => $aliases, 'k10' => $k10, 'shs' => $shs,
        ];

        return [
            'lrn' => $f('LRN', ['learner reference number']),
            'last_name' => $f('Last Name', ['surname', 'family name']),
            'first_name' => $f('First Name', ['given name']),
            'middle_name' => $f('Middle Name', ['middle']),
            'suffix' => $f('Name Extension', ['suffix', 'ext', 'extension name']),
            'sex' => $f('Sex', ['gender']),
            'birth_date' => $f('Birth Date', ['birthdate', 'date of birth', 'dob']),
            'age' => $f('Age'),
            'birth_place' => $f('Birth Place', ['birthplace', 'place of birth'], true, false),
            'mother_tongue' => $f('Mother Tongue', [], true, false),
            'ip_ethnic_group' => $f('IP / Ethnic Group', ['ip', 'ethnic group', 'indigenous group'], true, false),
            'religion' => $f('Religion', ['religious affiliation']),
            'address_street' => $f('House No. / Street / Sitio / Purok', ['street', 'address']),
            'address_barangay' => $f('Barangay', ['brgy']),
            'address_city' => $f('Municipality / City', ['city', 'municipality']),
            'address_province' => $f('Province'),
            'father_name' => $f('Father Name', ['father', 'fathers name']),
            'mother_name' => $f('Mother Maiden Name', ['mother', 'mothers maiden name']),
            'guardian_name' => $f('Guardian Name', ['guardian']),
            'guardian_relation' => $f('Guardian Relationship', ['relationship', 'guardian relation']),
            'guardian_mobile' => $f('Parent / Guardian Contact Number', ['contact number', 'contact no', 'mobile']),
            'guardian_email' => $f('Parent / Guardian Email', ['email', 'guardian email']),
            'grade_level' => $f('Grade Level', ['grade']),
            'section' => $f('Section'),
            'term' => $f('Term', ['semester', 'quarter'], false, true),

            /*
             * MMSC writes these as one field — "ACADEMIC TRACK - SCIENCE
             * TECHNOLOGY ENGINEERING AND MATHEMATICS" — matching the single
             * "Track and Strand" cell on the SF1-SHS header. The separate
             * columns stay accepted because a school's own export often has
             * them, and LearnerImportValidator::trackAndStrand() reconciles
             * whichever shape arrives.
             */
            'track_strand' => $f('Track and Strand', ['track strand'], false, true),
            'track' => $f('Track', [], false, true),
            'strand' => $f('Strand', [], false, true),
            'shs_course' => $f('Course / Specialization', ['course', 'specialization'], false, true),
            'student_no' => $f('Student No.', ['student number', 'institutional number']),
            'remarks' => $f('Remarks'),
        ];
    }

    /**
     * The header labels a flat template prints for one register.
     *
     * @return array<int, string>
     */
    public static function flatHeaders(string $template): array
    {
        $key = $template === LearnerImport::TEMPLATE_SHS ? 'shs' : 'k10';

        return collect(self::flatFields())
            ->filter(fn (array $field) => $field[$key])
            ->pluck('label')
            ->values()
            ->all();
    }

    /**
     * Resolve a sheet's header label to a canonical field key.
     *
     * Matched loosely — case, punctuation and spacing are all things a school's
     * own export will differ on, and refusing a file because it says "Birthdate"
     * rather than "Birth Date" would send the Registrar off to edit a
     * spreadsheet by hand for no reason at all.
     */
    public static function resolveFlatHeader(string $label): ?string
    {
        $needle = self::normalise($label);

        if ($needle === '') {
            return null;
        }

        foreach (self::flatFields() as $key => $field) {
            if ($needle === self::normalise($field['label']) || $needle === self::normalise($key)) {
                return $key;
            }

            foreach ($field['aliases'] as $alias) {
                if ($needle === self::normalise($alias)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /** The human label for a field, used by the error report. */
    public static function labelFor(string $field): string
    {
        return self::flatFields()[$field]['label'] ?? ucfirst(str_replace('_', ' ', $field));
    }

    private static function normalise(string $value): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($value)));
    }
}
