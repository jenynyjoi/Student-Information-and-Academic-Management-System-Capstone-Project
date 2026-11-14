<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class EnrollmentReportExcelExporter
{
    /**
     * Create a generated workbook from the same live dataset used by preview
     * and PDF. Count columns are numeric cells, not formatted text.
     *
     * @param  array<string, mixed>  $report
     */
    public static function make(array $report): string
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(substr($report['title'], 0, 31));
        $sheet->setCellValue('A1', $report['school']);
        $sheet->setCellValue('A2', $report['title']);
        $sheet->setCellValue('A3', 'School Year');
        $sheet->setCellValue('B3', $report['academic_year']);
        $sheet->setCellValue('A4', 'Scope');
        $sheet->setCellValue('B4', $report['scope_label']);
        $sheet->setCellValue('A5', 'Counted live at');
        $sheet->setCellValue('B5', $report['counted_at']);
        $sheet->setCellValue('A6', 'Filters');
        $sheet->setCellValue('B6', $report['filters']);
        $headerRow = 8;

        if ($report['key'] === EnrollmentReporter::SUMMARY) {
            $sheet->fromArray($report['columns'], null, 'A'.$headerRow);
            $rowNumber = $headerRow + 1;
            foreach ($report['summary_rows'] as $row) {
                if ($row['kind'] === 'band_header') {
                    $sheet->setCellValue('A'.$rowNumber, $row['label']);
                    $sheet->mergeCells('A'.$rowNumber.':'.\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($report['columns'])).$rowNumber);
                    $sheet->getStyle('A'.$rowNumber)->getFont()->setBold(true);
                    $rowNumber++;

                    continue;
                }

                $cells = [
                    $row['kind'] === 'strand' ? $row['grade_level'].' — '.$row['label'] : $row['label'],
                    $row['official'],
                    $row['temporary'],
                    $row['enrolled'],
                    $row['male'],
                    $row['female'],
                ];
                if (! $report['sex_recorded']) {
                    $cells[] = $row['unrecorded'];
                }
                $cells[] = $row['percent'];
                $sheet->fromArray($cells, null, 'A'.$rowNumber);
                $numberColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($cells) - 1);
                $lastCellColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($cells));
                $sheet->getStyle('B'.$rowNumber.':'.$numberColumn.$rowNumber)
                    ->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle($lastCellColumn.$rowNumber)
                    ->getNumberFormat()->setFormatCode('0.0"%"');
                if (in_array($row['kind'], ['grade', 'band_total', 'grand_total'], true)) {
                    $sheet->getStyle('A'.$rowNumber.':'.\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($cells)).$rowNumber)
                        ->getFont()->setBold(true);
                }
                $rowNumber++;
            }
        } else {
            $sheet->fromArray($report['columns'], null, 'A'.$headerRow);
            $rowNumber = $headerRow + 1;
            foreach ($report['rows'] as $row) {
                $sheet->fromArray($row, null, 'A'.$rowNumber);
                $rowNumber++;
            }
        }

        $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($report['columns']));
        $lastRow = max($headerRow, $sheet->getHighestRow());
        $sheet->getStyle('A1:A6')->getFont()->setBold(true);
        $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true)->getColor()->setRGB('0D4C8F');
        $sheet->getStyle('A2')->getFont()->setSize(12)->setBold(true);
        $sheet->getStyle('A'.$headerRow.':'.$lastColumn.$headerRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '0D4C8F']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EFF6FF']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getStyle('B'.$headerRow.':'.$lastColumn.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->freezePane('A'.($headerRow + 1));
        for ($index = 1; $index <= count($report['columns']); $index++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index))->setAutoSize(true);
        }

        $path = tempnam(sys_get_temp_dir(), 'mmsc-enrollment-');
        if ($path === false) {
            throw new \RuntimeException('Could not allocate a temporary workbook path.');
        }

        try {
            (new Xlsx($book))->save($path);
        } finally {
            $book->disconnectWorksheets();
        }

        return $path;
    }
}
