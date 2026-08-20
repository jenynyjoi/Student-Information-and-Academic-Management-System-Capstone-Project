<?php

namespace App\Support;

use App\Models\Section;
use App\Models\Student;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

/**
 * The blank term-results sheet an adviser downloads before an import.
 *
 * FIVE COLUMNS, ONE ROW PER LEARNER: LRN, Learner, Term, General Average,
 * Remarks. MMSC's subject teachers compute their own final ratings off-system
 * and report a term result, so what the adviser consolidates is one figure per
 * learner per cycle — not a grid of learning areas they would be re-keying from
 * somebody else's class record.
 *
 * PRE-FILLED WITH THE CLASS, NOT BLANK. The learners are already down the page
 * with their LRNs and the term already stated; the adviser fills in the average
 * and any remark and nothing else. Handing out an empty grid and asking a school
 * to retype forty names and twelve-digit LRNs is how an import manufactures the
 * errors it then reports back — the same reasoning behind `LearnerImportTemplate`
 * handing out DepEd's own register with the school header already filled in.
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

    public const COL_TERM = 'C';

    public const COL_AVERAGE = 'D';

    public const COL_REMARKS = 'E';

    public const LAST_COLUMN = 'E';

    /**
     * @return array{0: string, 1: string, 2: string} bytes, filename, mime
     */
    public static function workbook(Section $section, string $term): array
    {
        $learners = self::learnersOf($section);

        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Term Results');

        self::header($sheet, $section, $term);
        self::columns($sheet);
        self::learners($sheet, $learners, $term);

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
     * and the parser finds the column row by scanning for `LRN` rather than
     * assuming a coordinate, precisely so this shape works.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public static function csv(Section $section, string $term): array
    {
        $learners = self::learnersOf($section);

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ['LRN', 'Learner', 'Term', 'General Average', 'Remarks']);

        foreach ($learners as $learner) {
            fputcsv($handle, [
                (string) $learner->lrn,
                $learner->fullName(),
                AcademicTerm::label($term),
                '',
                '',
            ]);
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
        $parts = ['MMSC', 'Term-Results', $section->displayName()];

        if (AcademicTerm::isTermBased($section->grade_level)) {
            $parts[] = AcademicTerm::label($term);
        }

        $parts[] = $section->academic_year;

        return trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', implode(' ', $parts)), '-');
    }

    /* ------------------------------------------------------------------ */

    /**
     * The class, in DepEd's sequence — males alphabetically, then females — so a
     * row number here means the same thing it means on SF1 and on the printed
     * roster. One composite key, never `sortBy([fn, fn])`, which calls each
     * closure as a comparator and silently leaves insertion order.
     *
     * @return Collection<int, Student>
     */
    private static function learnersOf(Section $section): Collection
    {
        return $section->students()
            ->get()
            ->filter(fn (Student $s) => ! $s->hasLeft())
            ->sortBy(fn (Student $s) => ($s->gender === 'Female' ? '1' : '0')
                .'|'.mb_strtolower(($s->last_name ?? '').'|'.($s->first_name ?? '')))
            ->values();
    }

    private static function header(Worksheet $sheet, Section $section, string $term): void
    {
        $min = (float) config('mmsc.term_results.min_average', 60);
        $max = (float) config('mmsc.term_results.max_average', 100);

        $lines = [
            (string) config('mmsc.school.name'),
            'TERM RESULTS — '.strtoupper($section->displayName()),
            'S.Y. '.$section->academic_year
                .(AcademicTerm::isTermBased($section->grade_level) ? '  ·  '.AcademicTerm::label($term) : ''),
            'Enter the GENERAL AVERAGE each learner earned for this cycle ('
                .rtrim(rtrim(number_format($min, 2), '0'), '.').'–'
                .rtrim(rtrim(number_format($max, 2), '0'), '.').'). '
                .'Leave it blank if the result is not yet available — a blank is kept as "not yet recorded" and never read as a zero. '
                .'Remarks are optional.',
        ];

        foreach ($lines as $i => $line) {
            $row = $i + 1;
            $sheet->setCellValue('A'.$row, $line);
            $sheet->mergeCells('A'.$row.':'.self::LAST_COLUMN.$row);
            $sheet->getStyle('A'.$row)->getFont()->setBold($i < 2)->setSize($i === 1 ? 12 : ($i === 3 ? 8 : 10));
        }

        $sheet->getStyle('A4')->getAlignment()->setWrapText(true);
        $sheet->getRowDimension(4)->setRowHeight(30);
    }

    private static function columns(Worksheet $sheet): void
    {
        $row = self::FIRST_ROW - 1;

        $sheet->setCellValue(self::COL_LRN.$row, 'LRN');
        $sheet->setCellValue(self::COL_NAME.$row, 'Learner');
        $sheet->setCellValue(self::COL_TERM.$row, 'Term');
        $sheet->setCellValue(self::COL_AVERAGE.$row, 'General Average');
        $sheet->setCellValue(self::COL_REMARKS.$row, 'Remarks');

        $sheet->getStyle(self::COL_LRN.$row.':'.self::LAST_COLUMN.$row)->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $sheet->getRowDimension($row)->setRowHeight(26);
        $sheet->getColumnDimension(self::COL_LRN)->setWidth(16);
        $sheet->getColumnDimension(self::COL_NAME)->setWidth(32);
        $sheet->getColumnDimension(self::COL_TERM)->setWidth(14);
        $sheet->getColumnDimension(self::COL_AVERAGE)->setWidth(16);
        $sheet->getColumnDimension(self::COL_REMARKS)->setWidth(40);
    }

    /** @param  Collection<int, Student>  $learners */
    private static function learners(Worksheet $sheet, Collection $learners, string $term): void
    {
        $row = self::FIRST_ROW;

        foreach ($learners as $learner) {
            // Text, not a number. A twelve-digit LRN written as numeric loses
            // its leading zero and stops matching the learner it names.
            $sheet->setCellValueExplicit(self::COL_LRN.$row, (string) $learner->lrn, DataType::TYPE_STRING);
            $sheet->setCellValue(self::COL_NAME.$row, $learner->fullName());
            $sheet->setCellValue(self::COL_TERM.$row, AcademicTerm::label($term));
            $row++;
        }

        if ($learners->isEmpty()) {
            return;
        }

        $sheet->getStyle(self::COL_LRN.self::FIRST_ROW.':'.self::LAST_COLUMN.($row - 1))
            ->applyFromArray([
                'font' => ['size' => 9],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);

        // The identifying columns are locked visually rather than technically —
        // a protected sheet is one more thing for a school to fight with, and
        // the parser matches on LRN whatever the name column was edited to say.
        $sheet->getStyle(self::COL_LRN.self::FIRST_ROW.':'.self::COL_TERM.($row - 1))
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
    }
}
