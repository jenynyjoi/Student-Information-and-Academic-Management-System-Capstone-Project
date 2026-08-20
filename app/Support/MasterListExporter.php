<?php

namespace App\Support;

use App\Models\Section;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use RuntimeException;

/**
 * The Class Master List, written into MMSC's own workbook.
 *
 * `resources/report/MasterList.xlsx` is the school's actual form — its
 * letterhead, its logo, its two-column boys/girls layout and its Prepared-by /
 * Noted-by signature block. This fills that file in rather than drawing a
 * spreadsheet that merely holds the same data, the same discipline
 * {@see Sf1Exporter} follows for DepEd's register: a generated lookalike is a
 * different document, and the school finds that out when somebody refuses to
 * sign it.
 *
 * THE TWO COLUMNS ARE THE FORM, NOT A PRESENTATION CHOICE. Boys run down
 * column B and girls down column F, each as a numbered list, and **each
 * restarts at 1** — the form counts them separately and totals them at the
 * foot. That is why this does not reuse {@see ClassRosterPresenter}'s
 * numbering, which runs 1..n straight through both sexes because SF1 needs it
 * to. Both orderings are correct for their own document, and quietly using one
 * where the other belongs is how a learner's "number 7" stops meaning the same
 * thing on two forms the same school hands out.
 *
 * THE NAME GOES IN THE NUMBER'S OWN CELL. Columns B and F are the wide,
 * left-aligned list columns; C–E and G–H are the narrow gutter the letterhead
 * overflows across. So a row reads "7. DELA CRUZ, JUAN P." in one cell, which
 * is what the blank form's left-aligned "1".."15" are the start of.
 *
 * A CLASS LARGER THAN THE FORM GROWS THE FORM. The blank carries fifteen rows a
 * side; a section with sixteen boys gets a row inserted rather than a learner
 * dropped, and the tally and signature block move down with it. Truncating to
 * fit would produce a document that looks complete and is missing a child —
 * which is exactly the failure {@see Sf1Exporter} refuses outright rather than
 * risk. Here there is room to grow, so it grows.
 */
final class MasterListExporter
{
    /** Where the numbered list starts, and how many rows the blank form has. */
    private const FIRST_ROW = 15;

    private const TEMPLATE_ROWS = 15;

    /** The two list columns — boys on the left, girls on the right. */
    private const COL_BOYS = 'B';

    private const COL_GIRLS = 'F';

    /**
     * Header blanks, above the list. These rows never move.
     */
    private const CELL_TITLE = 'D10';

    private const CELL_ROOM = 'D11';

    private const CELL_SECTION = 'D12';

    /**
     * Rows BELOW the list, as they sit on the blank form.
     *
     * Every one of these moves when the list grows, so nothing addresses them
     * directly — the render passes the shift down. Tally values go in column C,
     * the empty cell the template leaves beside each label in column B.
     */
    private const ROW_BOYS_TOTAL = 32;

    private const ROW_GIRLS_TOTAL = 33;

    private const ROW_TOTAL = 34;

    private const ROW_ADVISER = 35;

    private const ROW_SIGNATORIES = 39;

    /**
     * Populate the form for one section and return the raw .xlsx bytes.
     *
     * @throws RuntimeException when the template is missing — the caller's
     *                          problem to report rather than something to paper over with a
     *                          generated substitute.
     */
    public static function render(Section $section): string
    {
        $path = (string) config('mmsc.sectioning.master_list_template');

        if (! is_file($path)) {
            throw new RuntimeException("The Class Master List template is missing from {$path}.");
        }

        $book = IOFactory::load($path);
        $sheet = $book->getActiveSheet();

        $roster = ClassRosterPresenter::payload($section);

        $boys = array_values($roster['male']);
        $girls = array_values($roster['female']);

        $shift = self::grow($sheet, max(count($boys), count($girls)));

        self::writeHeader($sheet, $section, $roster, $shift);
        self::writeColumn($sheet, self::COL_BOYS, $boys);
        self::writeColumn($sheet, self::COL_GIRLS, $girls);
        self::writeTally($sheet, count($boys), count($girls), $shift);

        return self::toBytes($book);
    }

    public static function filename(Section $section): string
    {
        $slug = preg_replace('/[^A-Za-z0-9]+/', '-', $section->displayName());

        return 'Class-Masterlist-'.trim((string) $slug, '-').'-'.$section->academic_year.'.xlsx';
    }

    /* ------------------------------------------------------------------ */

    /**
     * Make room for a class bigger than the blank form, and report by how much
     * everything below the list has moved.
     *
     * Rows are inserted *inside* the list block, so the tally, the adviser line
     * and the signatures shift down with them and the form stays intact. The
     * new rows inherit the styling of the row above, which is what
     * `insertNewRowBefore` does in Excel's own model.
     */
    private static function grow(Worksheet $sheet, int $longestColumn): int
    {
        $extra = $longestColumn - self::TEMPLATE_ROWS;

        if ($extra < 1) {
            return 0;
        }

        $sheet->insertNewRowBefore(self::FIRST_ROW + self::TEMPLATE_ROWS, $extra);

        return $extra;
    }

    /** @param  array<string, mixed>  $roster */
    private static function writeHeader(Worksheet $sheet, Section $section, array $roster, int $shift): void
    {
        $years = explode('-', (string) $section->academic_year);

        $sheet->setCellValue(
            self::CELL_TITLE,
            'CLASS MASTERLIST SY '.($years[0] ?? '').' - '.($years[1] ?? ''),
        );

        // The form asks for a room; MMSC does not record one against a section,
        // so the blank is left exactly as the template draws it rather than
        // filled with something invented.
        $sheet->setCellValue(self::CELL_ROOM, 'ROOM: ____');
        $sheet->setCellValue(self::CELL_SECTION, 'SECTION: '.$roster['name']);

        $sheet->setCellValue('D'.(self::ROW_ADVISER + $shift), strtoupper((string) $roster['adviser']));

        // Signed-by names come from config, so a change of officer is one edit
        // rather than a hunt through the exporters. Left as the template's own
        // placeholder when the school has not set them — a made-up name on a
        // signature line is worse than a blank one.
        $registrar = trim((string) config('mmsc.school.registrar_name', ''));
        $principal = trim((string) config('mmsc.school.principal_name', ''));

        if ($registrar !== '') {
            $sheet->setCellValue('B'.(self::ROW_SIGNATORIES + $shift), strtoupper($registrar));
        }

        if ($principal !== '') {
            $sheet->setCellValue('F'.(self::ROW_SIGNATORIES + $shift), strtoupper($principal));
        }
    }

    /**
     * One sex's numbered list, down its own column.
     *
     * Restarts at 1 for each column, so the incoming row's `no` — which runs
     * continuously across both sexes for SF1 — is deliberately not used here.
     *
     * Any line the class does not reach keeps the bare number the blank form
     * has: a school writes a late enrollee onto the printed page, and a row
     * blanked out would leave them nowhere to go.
     *
     * @param  array<int, array<string, mixed>>  $learners
     */
    private static function writeColumn(Worksheet $sheet, string $column, array $learners): void
    {
        foreach ($learners as $i => $learner) {
            $sheet->setCellValue(
                $column.(self::FIRST_ROW + $i),
                ($i + 1).'. '.strtoupper((string) $learner['name']),
            );
        }
    }

    private static function writeTally(Worksheet $sheet, int $boys, int $girls, int $shift): void
    {
        $sheet->setCellValue('C'.(self::ROW_BOYS_TOTAL + $shift), $boys);
        $sheet->setCellValue('C'.(self::ROW_GIRLS_TOTAL + $shift), $girls);
        $sheet->setCellValue('C'.(self::ROW_TOTAL + $shift), $boys + $girls);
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
