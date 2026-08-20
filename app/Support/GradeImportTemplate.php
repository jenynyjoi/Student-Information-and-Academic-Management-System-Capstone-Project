<?php

namespace App\Support;

use App\Models\Section;
use App\Models\Student;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use RuntimeException;

/**
 * The blank grade sheet an adviser downloads before an import.
 *
 * PRE-FILLED WITH THE CLASS, NOT BLANK. The learners are already down the side
 * with their LRNs, and the cycle's learning areas are already across the top;
 * the adviser fills in ratings and nothing else. Handing out an empty grid and
 * asking a school to retype forty names and twelve-digit LRNs is how an import
 * manufactures the errors it then reports back — the same reasoning behind
 * `LearnerImportTemplate` handing out DepEd's own register with the school
 * header already filled in.
 *
 * ONE SHEET PER CLASS PER CYCLE, LEARNERS DOWN AND SUBJECTS ACROSS. That is the
 * shape of the class record an adviser is already consolidating from their
 * subject teachers, so it is one upload rather than one per learning area.
 *
 * The LRN is the key the parser matches on and is written as text — Excel eats a
 * leading zero out of a twelve-digit number, and the same trap is guarded in
 * `Sf1Exporter` for exactly the same column.
 */
final class GradeImportTemplate
{
    /** Where the learner rows begin. Everything above is header. */
    public const FIRST_ROW = 7;

    public const COL_LRN = 'A';

    public const COL_NAME = 'B';

    /** The first column a learning area occupies. */
    public const FIRST_SUBJECT_COLUMN = 3;

    /**
     * @return array{0: string, 1: string, 2: string} bytes, filename, mime
     */
    public static function workbook(Section $section, string $term): array
    {
        [$subjects, $learners] = self::context($section, $term);

        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Final Grades');

        self::header($sheet, $section, $term, count($subjects));
        self::columns($sheet, $subjects);
        self::learners($sheet, $learners, count($subjects));

        $writer = new XlsxWriter($book);

        ob_start();
        $writer->save('php://output');
        $bytes = (string) ob_get_clean();

        $book->disconnectWorksheets();

        return [
            $bytes,
            self::filename($section, $term).'.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
    }

    /**
     * The flat alternative, for a school exporting from older software.
     *
     * Same columns, no styling and no header block — a `.csv` cannot carry one,
     * and the parser reads the column row rather than a fixed coordinate
     * precisely so this shape works.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public static function csv(Section $section, string $term): array
    {
        [$subjects, $learners] = self::context($section, $term);

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, array_merge(['LRN', 'Learner'], array_map(fn (array $s) => $s['name'], $subjects)));

        foreach ($learners as $learner) {
            fputcsv($handle, array_merge(
                [(string) $learner->lrn, $learner->fullName()],
                array_fill(0, count($subjects), ''),
            ));
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        // A BOM, so Excel opens it as UTF-8 rather than mangling the ñ in half
        // the surnames in the country.
        return ["\xEF\xBB\xBF".$csv, self::filename($section, $term).'.csv', 'text/csv'];
    }

    public static function filename(Section $section, string $term): string
    {
        $parts = ['MMSC', 'Final-Grades', $section->displayName()];

        if (AcademicTerm::isTermBased($section->grade_level)) {
            $parts[] = AcademicTerm::label($term);
        }

        $parts[] = $section->academic_year;

        return trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', implode(' ', $parts)), '-');
    }

    /* ------------------------------------------------------------------ */

    /**
     * @return array{0: array<int, array{code: string, name: string, source: string}>, 1: Collection<int, Student>}
     */
    private static function context(Section $section, string $term): array
    {
        $subjects = Curriculum::subjects($section->grade_level, $section->strand, $term);

        if ($subjects === []) {
            throw new RuntimeException(
                Curriculum::unconfiguredNotice($section->grade_level, $section->strand, $term)
            );
        }

        // DepEd's sequence — males alphabetically, then females — so a row
        // number here means the same thing it means on SF1 and on the printed
        // roster. One composite key, never `sortBy([fn, fn])`, which calls each
        // closure as a comparator and silently leaves insertion order.
        $learners = $section->students()
            ->get()
            ->filter(fn (Student $s) => ! $s->hasLeft())
            ->sortBy(fn (Student $s) => ($s->gender === 'Female' ? '1' : '0')
                .'|'.mb_strtolower(($s->last_name ?? '').'|'.($s->first_name ?? '')))
            ->values();

        return [$subjects, $learners];
    }

    private static function header(Worksheet $sheet, Section $section, string $term, int $subjectCount): void
    {
        $last = self::columnLetter(self::FIRST_SUBJECT_COLUMN + $subjectCount - 1);

        $lines = [
            (string) config('mmsc.school.name'),
            'FINAL GRADES — '.strtoupper($section->displayName()),
            'S.Y. '.$section->academic_year
                .(AcademicTerm::isTermBased($section->grade_level) ? '  ·  '.AcademicTerm::label($term) : ''),
            'Enter the FINAL rating for each learning area. Leave a cell blank if the rating is not yet available — '
                .'a blank is kept as "not yet encoded" and never read as a zero.',
        ];

        foreach ($lines as $i => $line) {
            $row = $i + 1;
            $sheet->setCellValue('A'.$row, $line);
            $sheet->mergeCells('A'.$row.':'.$last.$row);
            $sheet->getStyle('A'.$row)->getFont()->setBold($i < 2)->setSize($i === 1 ? 12 : ($i === 3 ? 8 : 10));
        }

        $sheet->getStyle('A4')->getAlignment()->setWrapText(true);
        $sheet->getRowDimension(4)->setRowHeight(24);
    }

    /** @param  array<int, array{code: string, name: string, source: string}>  $subjects */
    private static function columns(Worksheet $sheet, array $subjects): void
    {
        $row = self::FIRST_ROW - 1;

        $sheet->setCellValue(self::COL_LRN.$row, 'LRN');
        $sheet->setCellValue(self::COL_NAME.$row, 'Learner');

        foreach ($subjects as $i => $subject) {
            $sheet->setCellValue(self::columnLetter(self::FIRST_SUBJECT_COLUMN + $i).$row, $subject['name']);
        }

        $last = self::columnLetter(self::FIRST_SUBJECT_COLUMN + count($subjects) - 1);

        $sheet->getStyle(self::COL_LRN.$row.':'.$last.$row)->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $sheet->getRowDimension($row)->setRowHeight(34);
        $sheet->getColumnDimension(self::COL_LRN)->setWidth(16);
        $sheet->getColumnDimension(self::COL_NAME)->setWidth(32);

        for ($i = 0; $i < count($subjects); $i++) {
            $sheet->getColumnDimension(self::columnLetter(self::FIRST_SUBJECT_COLUMN + $i))->setWidth(13);
        }
    }

    /** @param  Collection<int, Student>  $learners */
    private static function learners(Worksheet $sheet, Collection $learners, int $subjectCount): void
    {
        $row = self::FIRST_ROW;

        foreach ($learners as $learner) {
            // Text, not a number. A twelve-digit LRN written as numeric loses
            // its leading zero and stops matching the learner it names.
            $sheet->setCellValueExplicit(self::COL_LRN.$row, (string) $learner->lrn, DataType::TYPE_STRING);
            $sheet->setCellValue(self::COL_NAME.$row, $learner->fullName());
            $row++;
        }

        if ($learners->isEmpty()) {
            return;
        }

        $last = self::columnLetter(self::FIRST_SUBJECT_COLUMN + $subjectCount - 1);

        $sheet->getStyle(self::COL_LRN.self::FIRST_ROW.':'.$last.($row - 1))
            ->applyFromArray([
                'font' => ['size' => 9],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);

        // The identifying columns are locked visually rather than technically —
        // a protected sheet is one more thing for a school to fight with, and
        // the parser matches on LRN whatever the name column was edited to say.
        $sheet->getStyle(self::COL_LRN.self::FIRST_ROW.':'.self::COL_NAME.($row - 1))
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
    }

    private static function columnLetter(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }
}
