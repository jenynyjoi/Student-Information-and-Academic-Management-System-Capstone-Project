<?php

namespace App\Support;

use App\Models\Section;
use App\Models\Student;
use App\Models\StudentReportCard;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use RuntimeException;

/**
 * DepEd School Form 5 — Report on Promotion and Learning Progress & Achievement.
 *
 * Written into DepEd's own workbook (`resources/deped/SF5-K12.xlsx`), the same
 * discipline {@see Sf1Exporter} and {@see MasterListExporter} follow: a
 * generated lookalike is a different document, and a school finds that out when
 * the Division refuses it.
 *
 * **THE REGISTRAR NEVER RETYPES ANY OF THIS.** Every figure comes from the
 * report cards the adviser already submitted and the Registrar already
 * approved. SF5's own guidelines say the adviser supplies the general average
 * from the learner's Form 138 — which is exactly `student_report_cards`, so the
 * form is generated from the approved promotion records rather than transcribed
 * into a second time.
 *
 * **IT IS PART OF PROMOTION, NOT A MODULE.** There is no SF5 screen; the
 * Registrar generates it from the year-end Promotion review once a section is
 * approved. SF5 is the *output* of that decision, and giving it a home of its
 * own would invite it to be produced from data nobody approved.
 *
 * THE FORM'S OWN STRUCTURE, and the two things about it worth knowing:
 *
 *   - Learners sit in **two fixed blocks** — male rows 13–32, female rows 34–59
 *     — with TOTAL MALE on 33 and TOTAL FEMALE / COMBINED on 60 / 61. DepEd's
 *     sequence is males alphabetically then females, which is what
 *     {@see ClassRosterPresenter} already produces, so the on-screen list and
 *     this form agree about who is where.
 *   - `A9`/`B9`/`F9`… are the column *headers*, merged three rows deep. The
 *     data starts at 13. Writing to a header because it carries the field's
 *     name is the SF1-SHS anchor bug, and the same care applies here: every
 *     coordinate below is an input blank, verified by its underline.
 *
 * **DROPOUTS AND TRANSFERRED-OUT LEARNERS ARE EXCLUDED**, per the form's own
 * guideline 1 (D.O. 4, s. 2014) — {@see Student::hasLeft()} is the filter, so
 * this is not a rule the caller has to remember.
 */
final class Sf5Exporter
{
    /** Header input blanks — the anchors, never the labels beside them. */
    private const HEADER = [
        'region' => 'C3',
        'division' => 'E3',
        'district' => 'J3',
        'school_id' => 'C5',
        'school_year' => 'G5',
        'curriculum' => 'J5',
        'school_name' => 'C7',
        'grade_level' => 'J7',
        'section' => 'M7',
    ];

    /** Per-learner columns, on that learner's row. */
    private const COLUMNS = [
        'lrn' => 'A',
        'name' => 'B',
        'general_average' => 'F',
        'action_taken' => 'G',
        'failed_areas' => 'I',
    ];

    /** The two fixed learner blocks, and the rows that total them. */
    private const MALE_ROWS = [13, 32];

    private const FEMALE_ROWS = [34, 59];

    private const ROW_TOTAL_MALE = 33;

    private const ROW_TOTAL_FEMALE = 60;

    private const ROW_COMBINED = 61;

    /** Where the block totals go — the LRN column, beside the label in B/C. */
    private const COL_BLOCK_TOTAL = 'A';

    /**
     * Summary table: status → the first row of each merged pair.
     * Columns M / N / O are male / female / total.
     */
    private const SUMMARY_ROWS = [
        Student::EOSY_PROMOTED => 15,
        Student::EOSY_CONDITIONALLY_PROMOTED => 17,
        Student::EOSY_RETAINED => 19,
    ];

    /**
     * Learning Progress & Achievement bands, by general average.
     * Each is `[floor, row]`, checked high to low.
     */
    private const ACHIEVEMENT_BANDS = [
        [90, 32],   // Outstanding (90-100)
        [85, 30],   // Very Satisfactory (85-89)
        [80, 28],   // Satisfactory (80-84)
        [75, 26],   // Fairly Satisfactory (75-79)
        [0, 24],    // Did Not Meet Expectations (74 and below)
    ];

    /** Signature name slots, above each printed role. */
    private const CELL_ADVISER = 'L36';

    private const CELL_SCHOOL_HEAD = 'L41';

    /**
     * How SF5 words each action. Deliberately the form's vocabulary, not the
     * system's: `students.eosy_status` carries "Conditionally Promoted", which
     * this form prints as "CONDITIONAL" in its own header and guidelines.
     */
    private const ACTION_LABELS = [
        Student::EOSY_PROMOTED => 'PROMOTED',
        Student::EOSY_CONDITIONALLY_PROMOTED => 'CONDITIONAL',
        Student::EOSY_RETAINED => 'RETAINED',
        Student::EOSY_COMPLETER => 'PROMOTED',
    ];

    /**
     * Populate SF5 for one section and return the raw .xlsx bytes.
     *
     * @throws RuntimeException when the template is missing, or the section
     *                          holds more learners of one sex than the form has rows — both are
     *                          the caller's problem to report rather than silently truncate a
     *                          child off a promotion report.
     */
    public static function render(Section $section): string
    {
        $path = (string) config('mmsc.sectioning.sf5_template');

        if (! is_file($path)) {
            throw new RuntimeException("The DepEd SF5 template is missing from {$path}.");
        }

        $book = IOFactory::load($path);
        $sheet = $book->getActiveSheet();

        [$male, $female] = self::learners($section);

        self::assertFits($male, self::MALE_ROWS, 'male');
        self::assertFits($female, self::FEMALE_ROWS, 'female');

        self::writeHeader($sheet, $section);
        self::writeBlock($sheet, $male, self::MALE_ROWS[0], $section);
        self::writeBlock($sheet, $female, self::FEMALE_ROWS[0], $section);
        self::writeTotals($sheet, count($male), count($female));
        self::writeSummary($sheet, $male, $female, $section);
        self::writeSignatories($sheet, $section);

        return self::toBytes($book);
    }

    public static function filename(Section $section): string
    {
        $slug = preg_replace('/[^A-Za-z0-9]+/', '-', $section->displayName());

        return 'SF5-'.trim((string) $slug, '-').'-'.$section->academic_year.'.xlsx';
    }

    /* ------------------------------------------------------------------ */

    /**
     * The learners this form reports on, split by sex in DepEd's sequence.
     *
     * Guideline 1: dropouts and transferred-out learners are excluded. That is
     * applied here rather than left to the caller, so no screen can produce an
     * SF5 that lists a child who left in October.
     *
     * @return array{0: array<int, Student>, 1: array<int, Student>}
     */
    private static function learners(Section $section): array
    {
        $section->loadMissing(['students.reportCards', 'adviser']);

        $sorted = $section->students
            ->reject(fn (Student $s) => $s->hasLeft())
            ->sortBy(fn (Student $s) => mb_strtolower(($s->last_name ?? '').'|'.($s->first_name ?? '')))
            ->values();

        return [
            $sorted->filter(fn (Student $s) => $s->gender !== 'Female')->values()->all(),
            $sorted->filter(fn (Student $s) => $s->gender === 'Female')->values()->all(),
        ];
    }

    /**
     * @param  array<int, Student>  $learners
     * @param  array{0: int, 1: int}  $rows
     */
    private static function assertFits(array $learners, array $rows, string $label): void
    {
        $capacity = $rows[1] - $rows[0] + 1;

        if (count($learners) > $capacity) {
            throw new RuntimeException(
                'This section has '.count($learners).' '.$label.' learners and DepEd\'s SF5 form has room for '
                .$capacity.'. Split the section across two forms rather than leaving a learner off.'
            );
        }
    }

    private static function writeHeader(Worksheet $sheet, Section $section): void
    {
        $values = [
            'region' => SchoolGovernance::school('region'),
            'division' => SchoolGovernance::school('division'),
            'district' => SchoolGovernance::school('district'),
            'school_id' => SchoolGovernance::school('deped_school_id'),
            'school_year' => $section->academic_year,
            'curriculum' => SchoolGovernance::school('curriculum'),
            'school_name' => SchoolGovernance::school('name'),
            'grade_level' => $section->grade_level,
            'section' => $section->name,
        ];

        foreach ($values as $key => $value) {
            $sheet->setCellValue(self::HEADER[$key], (string) ($value ?? ''));
        }
    }

    /**
     * One block of learners, from `$firstRow` down.
     *
     * @param  array<int, Student>  $learners
     */
    private static function writeBlock(Worksheet $sheet, array $learners, int $firstRow, Section $section): void
    {
        foreach ($learners as $i => $student) {
            $row = $firstRow + $i;
            $card = self::card($student, $section);

            // TYPE_STRING or Excel eats the leading zero on an LRN, the same
            // trap Sf1Exporter documents.
            $sheet->setCellValueExplicit(
                self::COLUMNS['lrn'].$row,
                (string) ($student->lrn ?? ''),
                DataType::TYPE_STRING,
            );

            $sheet->setCellValue(self::COLUMNS['name'].$row, self::formalName($student));

            // Blank rather than zero where no result was recorded: "not
            // assessed" and "scored nothing" are different facts, and a 0 on a
            // promotion report is a claim about a child.
            $average = $card?->general_average;
            $sheet->setCellValue(
                self::COLUMNS['general_average'].$row,
                $average === null ? '' : self::formatAverage((float) $average),
            );

            $sheet->setCellValue(
                self::COLUMNS['action_taken'].$row,
                $card?->eosy_result === null ? '' : (self::ACTION_LABELS[$card->eosy_result] ?? ''),
            );

            // The learning areas the learner did not meet expectations in. The
            // adviser names these; this system has no per-subject marks to
            // derive them from, which is why `back_subjects` is typed.
            $sheet->setCellValue(self::COLUMNS['failed_areas'].$row, (string) ($card?->back_subjects ?? ''));
        }
    }

    private static function writeTotals(Worksheet $sheet, int $male, int $female): void
    {
        $sheet->setCellValue(self::COL_BLOCK_TOTAL.self::ROW_TOTAL_MALE, $male);
        $sheet->setCellValue(self::COL_BLOCK_TOTAL.self::ROW_TOTAL_FEMALE, $female);
        $sheet->setCellValue(self::COL_BLOCK_TOTAL.self::ROW_COMBINED, $male + $female);
    }

    /**
     * The two summary tables: promotion status, and achievement by average.
     *
     * Counted from the same cards written above rather than tallied by hand, so
     * the tables and the rows can never disagree.
     *
     * @param  array<int, Student>  $male
     * @param  array<int, Student>  $female
     */
    private static function writeSummary(Worksheet $sheet, array $male, array $female, Section $section): void
    {
        $status = [];
        $bands = [];

        foreach (['M' => $male, 'F' => $female] as $sex => $group) {
            foreach ($group as $student) {
                $card = self::card($student, $section);

                if ($card === null) {
                    continue;
                }

                if ($card->eosy_result !== null && isset(self::SUMMARY_ROWS[$card->eosy_result])) {
                    $row = self::SUMMARY_ROWS[$card->eosy_result];
                    $status[$row][$sex] = ($status[$row][$sex] ?? 0) + 1;
                }

                if ($card->general_average !== null) {
                    $row = self::bandRow((float) $card->general_average);
                    $bands[$row][$sex] = ($bands[$row][$sex] ?? 0) + 1;
                }
            }
        }

        foreach ([$status, $bands] as $table) {
            foreach ($table as $row => $counts) {
                $m = $counts['M'] ?? 0;
                $f = $counts['F'] ?? 0;

                $sheet->setCellValue('M'.$row, $m);
                $sheet->setCellValue('N'.$row, $f);
                $sheet->setCellValue('O'.$row, $m + $f);
            }
        }
    }

    private static function bandRow(float $average): int
    {
        foreach (self::ACHIEVEMENT_BANDS as [$floor, $row]) {
            if ($average >= $floor) {
                return $row;
            }
        }

        return self::ACHIEVEMENT_BANDS[array_key_last(self::ACHIEVEMENT_BANDS)][1];
    }

    /**
     * Prepared by the adviser, certified by the School Head — the form's own
     * two signatories. Left blank where the school has not named one, because
     * an invented name on a signature line is worse than a blank one.
     */
    private static function writeSignatories(Worksheet $sheet, Section $section): void
    {
        $adviser = $section->adviser?->name;

        if (filled($adviser)) {
            $sheet->setCellValue(self::CELL_ADVISER, strtoupper($adviser));
        }

        $head = trim(SchoolGovernance::school('principal_name'));

        if ($head !== '') {
            $sheet->setCellValue(self::CELL_SCHOOL_HEAD, strtoupper($head));
        }
    }

    /**
     * The learner's applicable card for this section's cycle.
     *
     * Senior High finalizes per term, so the EOSY result lives on the *last*
     * cycle's card — Term 3 — not on whichever term happens to be current.
     * Everything below Senior High has one card for the year.
     */
    private static function card(Student $student, Section $section): ?StudentReportCard
    {
        $term = AcademicTerm::isTermBased($section->grade_level)
            ? AcademicTerm::TERM_3
            : AcademicTerm::FULL_YEAR;

        return $student->reportCards
            ->where('academic_year', $section->academic_year)
            ->firstWhere('term', $term);
    }

    /** SF5 asks for "Last Name, First Name, Middle Name". */
    private static function formalName(Student $student): string
    {
        $last = trim((string) $student->last_name);
        $suffix = trim((string) $student->suffix);

        return trim(collect([
            $suffix === '' ? $last : $last.' '.$suffix,
            trim((string) $student->first_name),
            trim((string) $student->middle_name),
        ])->filter()->implode(', '));
    }

    /**
     * "Whole numbers for non-honor", per the column header. A learner whose
     * average carries decimals is rendered whole unless it is meaningful —
     * the form asks for it, and a 87.00 in a column of 87s reads as a mistake.
     */
    private static function formatAverage(float $average): string
    {
        return fmod($average, 1.0) === 0.0
            ? (string) (int) $average
            : rtrim(rtrim(number_format($average, 2, '.', ''), '0'), '.');
    }

    private static function toBytes(Spreadsheet $book): string
    {
        $writer = new XlsxWriter($book);

        ob_start();
        $writer->save('php://output');
        $bytes = (string) ob_get_clean();

        $book->disconnectWorksheets();

        return $bytes;
    }
}
