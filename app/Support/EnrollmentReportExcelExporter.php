<?php

namespace App\Support;

use App\Models\StudentClearance;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class EnrollmentReportExcelExporter
{
    /**
     * Create a generated workbook from the same live dataset used by preview
     * and PDF. Count columns are numeric cells, not formatted text.
     *
     * @param  array<string, mixed>  $report
     */
    public static function make(array $report, ?User $scope = null): string
    {
        if ($scope !== null && in_array($report['key'], [
            EnrollmentReporter::SUMMARY,
            EnrollmentReporter::REQUIREMENTS,
        ], true)) {
            $filters = (array) $report['filters_applied'];
            $filters['finalized_sections_only'] = true;
            $report = EnrollmentReporter::build(
                $scope,
                (string) $report['key'],
                (string) $report['academic_year'],
                $filters,
            );
        }

        $book = new Spreadsheet;
        $properties = $book->getProperties()
            ->setCreator((string) ($report['prepared_by'] ?? ''))
            ->setTitle((string) $report['title'])
            ->setSubject((string) $report['title'])
            ->setCompany((string) $report['school'])
            ->setCreated((int) $report['created_at_timestamp']);

        match ($report['key']) {
            EnrollmentReporter::SUMMARY => self::summaryWorkbook($book, $report, $scope),
            EnrollmentReporter::OCCUPANCY => self::occupancyWorkbook($book, $report),
            SchoolHeadReporter::CLEARANCE => self::clearanceWorkbook($book, $report),
            SchoolHeadReporter::ACADEMIC => self::academicWorkbook($book, $report),
            default => self::tableWorkbook($book, $report),
        };

        $path = tempnam(sys_get_temp_dir(), 'mmsc-enrollment-');
        if ($path === false) {
            throw new \RuntimeException('Could not allocate a temporary workbook path.');
        }

        try {
            $previousTimezone = Date::getDefaultTimezoneOrNull();
            Date::setDefaultTimezone(ReportTimezone::timezone());
            try {
                $writer = new Xlsx($book);
                $writer->setPreCalculateFormulas(false);
                $writer->save($path);
                self::writeFormulaCaches($book, $path);
            } finally {
                Date::setDefaultTimezone($previousTimezone);
            }
        } finally {
            $book->disconnectWorksheets();
        }

        return $path;
    }

    private static function writeFormulaCaches(Spreadsheet $book, string $path): void
    {
        $archive = new \ZipArchive;
        if ($archive->open($path) !== true) {
            throw new \RuntimeException('Could not reopen the generated workbook to write formula values.');
        }

        foreach ($book->getAllSheets() as $index => $sheet) {
            $entry = 'xl/worksheets/sheet'.($index + 1).'.xml';
            $xml = $archive->getFromName($entry);
            if ($xml === false) {
                $archive->close();
                throw new \RuntimeException('Could not read worksheet XML while writing formula values.');
            }

            $caches = [];
            foreach ($sheet->getCoordinates() as $coordinate) {
                $cell = $sheet->getCell($coordinate);
                if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                    $caches[$coordinate] = $cell->getOldCalculatedValue();
                }
            }

            $updated = preg_replace_callback(
                '/<c\b([^>]*)>(.*?)<\/c>/s',
                static function (array $match) use ($caches): string {
                    if (! preg_match('/\br="([^"]+)"/', $match[1], $coordinateMatch)) {
                        return $match[0];
                    }

                    $coordinate = $coordinateMatch[1];
                    if (! array_key_exists($coordinate, $caches) || $caches[$coordinate] === null) {
                        return $match[0];
                    }

                    $cached = $caches[$coordinate];
                    $attributes = $match[1];
                    $body = $match[2];
                    if (is_string($cached) && ! preg_match('/\bt="/', $attributes)) {
                        $attributes .= ' t="str"';
                    }

                    $value = htmlspecialchars((string) $cached, ENT_QUOTES | ENT_XML1, 'UTF-8');
                    if (preg_match('/<v\b[^>]*>.*?<\/v>/s', $body)) {
                        $body = preg_replace('/<v\b[^>]*>.*?<\/v>/s', '<v>'.$value.'</v>', $body, 1);
                    } else {
                        $body = preg_replace('/<\/f>/', '</f><v>'.$value.'</v>', $body, 1);
                    }

                    return '<c'.$attributes.'>'.$body.'</c>';
                },
                $xml,
            );
            if ($updated === null || ! $archive->deleteName($entry) || $archive->addFromString($entry, $updated) === false) {
                $archive->close();
                throw new \RuntimeException('Could not write cached formula values to the workbook.');
            }
        }

        if (! $archive->close()) {
            throw new \RuntimeException('Could not finish writing cached formula values to the workbook.');
        }
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private static function summaryWorkbook(Spreadsheet $book, array $report, ?User $scope): void
    {
        $learners = EnrollmentReporter::learners(
            $scope,
            (string) $report['academic_year'],
            (array) $report['filters_applied'],
        );
        $summary = $book->getActiveSheet();
        $summary->setTitle('Summary');
        self::writeHeader($summary, $report, 'Hide empty grades is a screen and PDF option; Excel always includes all 12 grades.');
        $headerRow = 8;
        $columns = ['Grade / strand', 'Officially enrolled', 'Temporarily enrolled', 'Total enrolled', 'Male', 'Female'];
        if (! $report['sex_recorded']) {
            $columns[] = 'Sex not recorded';
        }
        $columns[] = '% of school';
        $lastColumn = Coordinate::stringFromColumnIndex(count($columns));
        $summary->fromArray($columns, null, 'A'.$headerRow);
        $gradeColumn = 'C';
        $strandColumn = 'D';
        $learnerLastRow = max(9, count($learners) + 8);
        $range = static fn (string $column): string => '$'.$column.'$9:$'.$column.'$'.$learnerLastRow;
        $formulaText = static fn (string $value): string => '"'.str_replace('"', '""', $value).'"';

        $learnerSheet = $book->createSheet();
        $learnerSheet->setTitle('Learners');
        self::writeHeader($learnerSheet, $report);
        $learnerColumns = [
            'Student no.', 'Name', 'Grade', 'Strand', 'Section', 'Sex',
            'Enrollment status', 'Student status', 'Enrollment type', 'Source',
        ];
        $learnerSheet->fromArray($learnerColumns, null, 'A8');
        foreach ($learners as $index => $learner) {
            $learnerSheet->fromArray(array_values($learner), null, 'A'.($index + 9));
        }
        $learnerSheet->setAutoFilter('A8:J'.max(8, count($learners) + 8));
        $learnerSheet->freezePane('B9');
        self::styleHeader($learnerSheet, 'A8:J8');
        self::configurePrint($learnerSheet, 'A8:J'.max(8, count($learners) + 8), 8, true, $report);
        foreach (range('A', 'J') as $column) {
            $learnerSheet->getColumnDimension($column)->setAutoSize(true);
        }
        $learnerSheet->getColumnDimension('B')->setWidth(32);
        $learnerSheet->getTabColor()->setRGB('16A34A');

        $allRows = (array) ($report['summary_rows_all'] ?? $report['summary_rows']);
        $gradeRowNumbers = [];
        $bandRowNumbers = [];
        $bandGradeRows = [];
        $gradeData = [];
        foreach ($allRows as $row) {
            if ($row['kind'] === 'grade') {
                $gradeData[$row['label']] = $row;
            }
        }
        $rowNumber = $headerRow + 1;
        $gradeDataRows = [];
        foreach ($allRows as $row) {
            if ($row['kind'] === 'band_header') {
                $summary->setCellValue('A'.$rowNumber, $row['label']);
                $summary->mergeCells('A'.$rowNumber.':'.Coordinate::stringFromColumnIndex(count($columns)).$rowNumber);
                $summary->getStyle('A'.$rowNumber.':'.Coordinate::stringFromColumnIndex(count($columns)).$rowNumber)
                    ->applyFromArray(self::bandStyle());
                $summary->getRowDimension($rowNumber)->setOutlineLevel(0);
                $rowNumber++;

                continue;
            }

            $kind = $row['kind'];
            $label = $kind === 'strand' ? $row['grade_level'].' - '.$row['label'] : $row['label'];
            $summary->setCellValue('A'.$rowNumber, $label);
            $cached = [
                'official' => (int) $row['official'],
                'temporary' => (int) $row['temporary'],
                'enrolled' => (int) $row['enrolled'],
                'male' => (int) $row['male'],
                'female' => (int) $row['female'],
                'unrecorded' => (int) $row['unrecorded'],
            ];

            if (in_array($kind, ['grade', 'strand'], true)) {
                $gradeRange = $range($gradeColumn);
                $strandRange = $range($strandColumn);
                $sexRange = $range('F');
                $enrollmentStatusRange = $range('G');
                $gradeCriterion = $formulaText((string) ($row['grade_level'] ?? $row['label']));
                $officialFormula = '=COUNTIFS(Learners!'.$gradeRange.','.$gradeCriterion;
                $temporaryFormula = $officialFormula;
                if ($kind === 'strand') {
                    $strandCriteria = ',Learners!'.$strandRange.','.$formulaText((string) $row['label']);
                    $officialFormula .= $strandCriteria;
                    $temporaryFormula .= $strandCriteria;
                }
                $officialFormula .= ',Learners!'.$enrollmentStatusRange.',"Officially Enrolled")';
                $temporaryFormula .= ',Learners!'.$enrollmentStatusRange.',"Temporarily Enrolled")';
                self::formula($summary, 'B'.$rowNumber, $officialFormula, $cached['official']);
                self::formula($summary, 'C'.$rowNumber, $temporaryFormula, $cached['temporary']);
                self::formula($summary, 'D'.$rowNumber, '=SUM(B'.$rowNumber.':C'.$rowNumber.')', $cached['enrolled']);
                self::formula($summary, 'E'.$rowNumber, '=COUNTIFS(Learners!'.$gradeRange.','.$gradeCriterion
                    .($kind === 'strand' ? ',Learners!'.$strandRange.','.$formulaText((string) $row['label']) : '')
                    .',Learners!'.$sexRange.',"Male")', $cached['male']);
                self::formula($summary, 'F'.$rowNumber, '=COUNTIFS(Learners!'.$gradeRange.','.$gradeCriterion
                    .($kind === 'strand' ? ',Learners!'.$strandRange.','.$formulaText((string) $row['label']) : '')
                    .',Learners!'.$sexRange.',"Female")', $cached['female']);
                if (! $report['sex_recorded']) {
                    self::formula($summary, 'G'.$rowNumber, '=COUNTIFS(Learners!'.$gradeRange.','.$gradeCriterion
                        .($kind === 'strand' ? ',Learners!'.$strandRange.','.$formulaText((string) $row['label']) : '')
                        .',Learners!'.$sexRange.',"Not recorded")', $cached['unrecorded']);
                }
                $gradeDataRows[$row['label']] = $rowNumber;
                if ($kind === 'grade') {
                    $gradeRowNumbers[$row['label']] = $rowNumber;
                    $bandGradeRows[$row['band_key']][] = $rowNumber;
                    $summary->getRowDimension($rowNumber)->setOutlineLevel(1);
                    $summary->getStyle('A'.$rowNumber.':'.$lastColumn.$rowNumber)->getFont()->setBold(true);
                } else {
                    $summary->getRowDimension($rowNumber)->setOutlineLevel(2);
                    $summary->getStyle('A'.$rowNumber)->getAlignment()->setIndent(1);
                }
                $rowNumber++;

                continue;
            }

            if ($kind === 'band_total') {
                $summary->setCellValue('A'.$rowNumber, $row['label']);
                foreach (['B', 'C', 'D', 'E', 'F'] as $column) {
                    $field = match ($column) {
                        'B' => 'official', 'C' => 'temporary', 'D' => 'enrolled', 'E' => 'male', default => 'female',
                    };
                    $references = implode(',', array_map(fn (int $r) => $column.$r, $bandGradeRows[$row['band_key']] ?? []));
                    self::formula($summary, $column.$rowNumber, '=SUM('.$references.')', (int) $row[$field]);
                }
                if (! $report['sex_recorded']) {
                    $references = implode(',', array_map(fn (int $r) => 'G'.$r, $bandGradeRows[$row['band_key']] ?? []));
                    self::formula($summary, 'G'.$rowNumber, '=SUM('.$references.')', (int) $row['unrecorded']);
                }
                $bandRowNumbers[$row['band_key']] = $rowNumber;
                $summary->getStyle('A'.$rowNumber.':'.Coordinate::stringFromColumnIndex(count($columns)).$rowNumber)
                    ->getFont()->setBold(true);
                $rowNumber++;

                continue;
            }

            if ($kind === 'grand_total') {
                $summary->setCellValue('A'.$rowNumber, $row['label']);
                foreach (['B', 'C', 'D', 'E', 'F'] as $column) {
                    $field = match ($column) {
                        'B' => 'official', 'C' => 'temporary', 'D' => 'enrolled', 'E' => 'male', default => 'female',
                    };
                    $refs = implode(',', array_map(fn (int $r) => $column.$r, array_values($bandRowNumbers)));
                    self::formula($summary, $column.$rowNumber, '=SUM('.$refs.')', (int) $row[$field]);
                }
                if (! $report['sex_recorded']) {
                    $refs = implode(',', array_map(fn (int $r) => 'G'.$r, array_values($bandRowNumbers)));
                    self::formula($summary, 'G'.$rowNumber, '=SUM('.$refs.')', (int) $row['unrecorded']);
                }
                $summary->getStyle('A'.$rowNumber.':'.Coordinate::stringFromColumnIndex(count($columns)).$rowNumber)
                    ->applyFromArray(self::grandTotalStyle());
                $rowNumber++;
            }
        }

        $totalRow = $gradeDataRows['Grand Total'] ?? null;
        if ($totalRow === null) {
            $totalRow = $rowNumber - 1;
        }
        $lastCountColumn = Coordinate::stringFromColumnIndex(count($columns) - 1);
        foreach ($gradeRowNumbers as $grade => $r) {
            self::formula($summary, $lastColumn.$r, '=IF($D$'.$totalRow.'=0,0,D'.$r.'/$D$'.$totalRow.')', $gradeData[$grade]['percent'] === null ? 0 : $gradeData[$grade]['percent'] / 100);
        }
        foreach ($bandRowNumbers as $band => $r) {
            $bandValue = collect($report['summary_rows_all'])->first(fn (array $candidate) => $candidate['kind'] === 'band_total' && $candidate['band_key'] === $band);
            self::formula($summary, $lastColumn.$r, '=IF($D$'.$totalRow.'=0,0,D'.$r.'/$D$'.$totalRow.')', ($bandValue['percent'] ?? 0) / 100);
        }
        self::formula($summary, $lastColumn.$totalRow, '=IF(D'.$totalRow.'=0,0,D'.$totalRow.'/D'.$totalRow.')', (int) $report['totals']['enrolled'] > 0 ? 1 : 0);

        $summary->setCellValue('A6', 'Filters');
        $summary->setCellValue('B6', (string) $report['filters'].'; all 12 grades always included in Excel');
        $summary->setCellValue('A'.$rowNumber, 'Reconciliation');
        $summary->setCellValue('B'.$rowNumber, $report['reconciliation']['message']);
        $summary->mergeCells('B'.$rowNumber.':'.$lastColumn.$rowNumber);
        $summary->getStyle('A'.$rowNumber.':'.$lastColumn.$rowNumber)->getFont()->setBold(true);
        $summary->getStyle('A1:A6')->getFont()->setBold(true);
        self::styleHeader($summary, 'A8:'.$lastColumn.'8');
        $summary->getStyle('B9:'.$lastCountColumn.$rowNumber)
            ->getNumberFormat()->setFormatCode('#,##0;-#,##0;"—"');
        $summary->getStyle($lastColumn.'9:'.$lastColumn.$rowNumber)
            ->getNumberFormat()->setFormatCode('0.0%;-0.0%;"—"');
        $summary->getStyle('B9:'.$lastColumn.$rowNumber)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $summary->getStyle('B9:'.$lastColumn.$rowNumber)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $summary->getStyle('A8:'.$lastColumn.($rowNumber - 1))->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_HAIR);
        $summary->freezePane('B9');
        $summary->getColumnDimension('A')->setWidth(28);
        foreach (range('B', $lastColumn) as $column) {
            $summary->getColumnDimension($column)->setWidth(14);
        }
        self::configurePrint($summary, 'A1:'.$lastColumn.$rowNumber, 8, true, $report);
        $summary->getTabColor()->setRGB('0D4C8F');

        $leftType = $book->createSheet();
        $leftType->setTitle('Left & Type');
        self::writeHeader($leftType, $report);
        $leftType->fromArray(['Left this year', 'Count', '% of left'], null, 'A8');
        $leftValues = array_values(array_filter($report['summary_panels'][0]['rows'], fn (array $row) => $row['key'] !== 'total'));
        $r = 9;
        foreach ($leftValues as $row) {
            $leftType->setCellValue('A'.$r, $row['label']);
            self::number($leftType, 'B'.$r, (int) $row['count']);
            self::formula($leftType, 'C'.$r, '=IF($B$12=0,0,B'.$r.'/$B$12)', $row['percent'] === null ? 0 : $row['percent'] / 100);
            $r++;
        }
        $leftType->setCellValue('A12', 'Total left');
        self::formula($leftType, 'B12', '=SUM(B9:B11)', (int) $report['totals']['left']);
        self::formula($leftType, 'C12', '=IF(B12=0,0,1)', (int) $report['totals']['left'] > 0 ? 1 : 0);
        $leftType->fromArray(['Enrollment type', 'Count', '% of enrolled'], null, 'A16');
        $typeValues = array_values(array_filter($report['summary_panels'][1]['rows'], fn (array $row) => $row['key'] !== 'total'));
        $r = 17;
        foreach ($typeValues as $row) {
            $leftType->setCellValue('A'.$r, $row['label']);
            self::formula($leftType, 'B'.$r, '=COUNTIF(Learners!'.$range('I').','.$formulaText((string) $row['label']).')', (int) $row['count']);
            self::formula($leftType, 'C'.$r, '=IF($B$22=0,0,B'.$r.'/$B$22)', $row['percent'] === null ? 0 : $row['percent'] / 100);
            $r++;
        }
        $typeTotalRow = $r;
        $leftType->setCellValue('A'.$typeTotalRow, 'Total enrolled');
        self::formula($leftType, 'B'.$typeTotalRow, '=SUM(B17:B'.($typeTotalRow - 1).')', (int) $report['totals']['enrolled']);
        self::formula($leftType, 'C'.$typeTotalRow, '=IF(B'.$typeTotalRow.'=0,0,1)', (int) $report['totals']['enrolled'] > 0 ? 1 : 0);
        $leftType->setCellValue('A'.($typeTotalRow + 2), $report['not_classified_note'] ?? '');
        $leftType->getStyle('A8:C12')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR);
        $leftType->getStyle('A16:C'.$typeTotalRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR);
        $leftType->getStyle('A1:A6')->getFont()->setBold(true);
        self::styleHeader($leftType, 'A8:C8');
        self::styleHeader($leftType, 'A16:C16');
        $leftType->getStyle('B9:B'.$typeTotalRow)->getNumberFormat()->setFormatCode('#,##0;-#,##0;"—"');
        $leftType->getStyle('C9:C'.$typeTotalRow)->getNumberFormat()->setFormatCode('0.0%;-0.0%;"—"');
        $leftType->getStyle('B9:C'.$typeTotalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $leftType->getColumnDimension('A')->setWidth(30);
        $leftType->getColumnDimension('B')->setWidth(14);
        $leftType->getColumnDimension('C')->setWidth(14);
        $leftType->freezePane('B9');
        self::configurePrint($leftType, 'A1:C'.($typeTotalRow + 2), 8, true, $report);
        $leftType->getTabColor()->setRGB('F59E0B');

        $checks = $book->createSheet();
        $checks->setTitle('Checks');
        self::writeHeader($checks, $report);
        $checks->fromArray(['Figure', 'Counted by system at export', 'Recalculated in this workbook', 'Result'], null, 'A8');
        $enrolledInWorkbook = count($learners);
        $leftInWorkbook = array_sum(array_column($leftValues, 'count'));
        $checkRows = [
            ['Total enrolled', (int) $report['totals']['enrolled'], "='Summary'!D{$totalRow}", $enrolledInWorkbook],
            ['Left this year', (int) $report['totals']['left'], "='Left & Type'!B12", $leftInWorkbook],
            ['Registered this year', (int) $report['totals']['registered'], '=B9+B10', $enrolledInWorkbook + $leftInWorkbook],
            ['Male', (int) $report['totals']['male'], '=COUNTIF(Learners!'.$range('F').',"Male")', count(array_filter($learners, fn (array $learner) => $learner['sex'] === 'Male'))],
            ['Female', (int) $report['totals']['female'], '=COUNTIF(Learners!'.$range('F').',"Female")', count(array_filter($learners, fn (array $learner) => $learner['sex'] === 'Female'))],
        ];
        if (! $report['sex_recorded']) {
            $checkRows[] = ['Sex not recorded', (int) $report['totals']['unrecorded'], '=COUNTIF(Learners!'.$range('F').',"Not recorded")', count(array_filter($learners, fn (array $learner) => $learner['sex'] === 'Not recorded'))];
        }
        foreach ($bandRowNumbers as $band => $r) {
            $row = collect($report['summary_rows_all'])->first(fn (array $candidate) => $candidate['kind'] === 'band_total' && $candidate['band_key'] === $band);
            $grades = collect($allRows)
                ->filter(fn (array $candidate) => $candidate['kind'] === 'grade' && $candidate['band_key'] === $band)
                ->pluck('label')
                ->all();
            $recalculated = count(array_filter($learners, fn (array $learner) => in_array($learner['grade'], $grades, true)));
            $checkRows[] = [$row['label'], (int) $row['enrolled'], "='Summary'!D{$r}", $recalculated];
        }
        foreach ($typeValues as $index => $row) {
            $recalculated = count(array_filter($learners, fn (array $learner) => $learner['enrollment_type'] === $row['label']));
            $checkRows[] = [$row['label'].' enrollment type', (int) $row['count'], "='Left & Type'!B".(17 + $index), $recalculated];
        }
        $checkRow = 9;
        foreach ($checkRows as [$label, $counted, $formula, $recalculated]) {
            $checks->setCellValue('A'.$checkRow, $label);
            self::number($checks, 'B'.$checkRow, $counted);
            self::formula($checks, 'C'.$checkRow, $formula, $recalculated);
            self::formula($checks, 'D'.$checkRow, '=IF(B'.$checkRow.'=C'.$checkRow.',"OK","MISMATCH")', $counted === $recalculated ? 'OK' : 'MISMATCH');
            $checkRow++;
        }
        self::styleHeader($checks, 'A8:D8');
        $checks->getStyle('B9:C'.($checkRow - 1))->getNumberFormat()->setFormatCode('#,##0;-#,##0;"—"');
        $checks->getStyle('B9:C'.($checkRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        foreach (['A' => 34, 'B' => 26, 'C' => 32, 'D' => 16] as $column => $width) {
            $checks->getColumnDimension($column)->setWidth($width);
        }
        $checks->freezePane('B9');
        self::configurePrint($checks, 'A1:D'.($checkRow - 1), 8, true, $report);
        $checks->getTabColor()->setRGB('DC2626');
        $book->setActiveSheetIndex(0);
    }

    /** @param array<string, mixed> $report */
    private static function occupancyWorkbook(Spreadsheet $book, array $report): void
    {
        $summary = $book->getActiveSheet();
        $summary->setTitle('Summary');
        self::writeHeader($summary, $report);
        $summary->fromArray([
            'Section ID', 'Grade', 'Strand', 'Section', 'Adviser', 'Capacity', 'Assigned',
            'Open seats', 'Occupancy %', 'Male', 'Female', 'State', 'Readiness',
        ], null, 'A8');
        $learners = $book->createSheet();
        $learners->setTitle('Learners');
        self::writeHeader($learners, $report);
        $learners->fromArray(['Section ID', 'Student No.', 'Learner', 'Grade', 'Strand', 'Section', 'Sex', 'Placement state'], null, 'A8');
        foreach (($report['learner_rows'] ?? []) as $index => $learner) {
            $row = $index + 9;
            $learners->fromArray([
                $learner['section_id'], $learner['student_no'], $learner['name'], $learner['grade'],
                $learner['strand'], $learner['section'], $learner['sex'], $learner['section_state'],
            ], null, 'A'.$row);
        }
        $lastLearner = max(9, count($report['learner_rows'] ?? []) + 8);
        $sectionRange = 'Learners!$A$9:$A$'.$lastLearner;
        $sexRange = 'Learners!$G$9:$G$'.$lastLearner;
        $sectionRows = (array) ($report['section_rows'] ?? []);
        $groupRefs = [];
        $gradeRefs = [];
        $allSectionRows = [];
        $row = 9;
        foreach ($sectionRows as $section) {
            $sectionId = (string) $section['section_id'];
            $summary->setCellValueExplicit('A'.$row, $sectionId, DataType::TYPE_STRING);
            $summary->fromArray([
                $section['grade'], $section['strand'], $section['section'], $section['adviser'],
            ], null, 'B'.$row);
            self::number($summary, 'F'.$row, (int) $section['capacity']);
            self::formula($summary, 'G'.$row, '=COUNTIF('.$sectionRange.',A'.$row.')', (int) $section['assigned']);
            self::formula($summary, 'H'.$row, '=MAX(0,F'.$row.'-G'.$row.')', (int) $section['open_seats']);
            self::formula($summary, 'I'.$row, sprintf('=IF(F%d=0,0,G%d/F%d)', $row, $row, $row), (float) $section['occupancy'] / 100);
            $summary->getStyle('I'.$row)->getNumberFormat()->setFormatCode('0.0%');
            self::formula($summary, 'J'.$row, '=COUNTIFS('.$sectionRange.',A'.$row.','.$sexRange.',"Male")', (int) $section['male']);
            self::formula($summary, 'K'.$row, '=COUNTIFS('.$sectionRange.',A'.$row.','.$sexRange.',"Female")', (int) $section['female']);
            $summary->fromArray([$section['state'], implode(' · ', $section['flags'])], null, 'L'.$row);
            $groupKey = $section['grade'].'|'.$section['strand'];
            $groupRefs[$groupKey][] = $row;
            $gradeRefs[$section['grade']][] = $row;
            $allSectionRows[] = $row;
            $row++;
        }
        $subtotalRows = [];
        foreach (($report['rollups'] ?? []) as $subtotal) {
            $groupKey = $subtotal['grade'].'|'.$subtotal['strand'];
            $refs = $groupRefs[$groupKey] ?? [];
            $summary->setCellValue('D'.$row, $subtotal['section']);
            self::writeOccupancySums($summary, $row, $refs, $subtotal);
            $subtotalRows[$subtotal['grade']][] = $row;
            $row++;
        }
        foreach (($report['grade_rollups'] ?? []) as $gradeTotal) {
            $refs = $gradeRefs[$gradeTotal['grade']] ?? [];
            $summary->setCellValue('D'.$row, $gradeTotal['section']);
            self::writeOccupancySums($summary, $row, $refs, $gradeTotal);
            $row++;
        }
        $totalRow = $row;
        $summary->setCellValue('D'.$totalRow, 'Total');
        self::writeOccupancySums($summary, $totalRow, $allSectionRows, $report['totals'] ?? []);
        $lastSectionRow = max(9, count($sectionRows) + 8);
        $summary->getStyle('A'.$totalRow.':M'.$totalRow)->applyFromArray(self::grandTotalStyle());
        $summary->getStyle('A8:M8')->getAlignment()->setWrapText(true);
        self::styleHeader($summary, 'A8:M8');
        $summary->setAutoFilter('A8:M'.max(8, $totalRow - 1));
        $summary->freezePane('B9');
        $summary->getColumnDimension('A')->setVisible(false);
        foreach (['B' => 14, 'C' => 12, 'D' => 24, 'E' => 24, 'F' => 13, 'G' => 13, 'H' => 13, 'I' => 14, 'J' => 10, 'K' => 10, 'L' => 14, 'M' => 48] as $column => $width) {
            $summary->getColumnDimension($column)->setWidth($width);
        }
        $summary->getStyle('F9:K'.$totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        self::configurePrint($summary, 'A1:M'.$totalRow, 8, true, $report);
        self::styleHeader($learners, 'A8:H8');
        $learners->setAutoFilter('A8:H'.$lastLearner);
        $learners->freezePane('C9');
        foreach (['A' => 14, 'B' => 18, 'C' => 30, 'D' => 14, 'E' => 12, 'F' => 24, 'G' => 15, 'H' => 20] as $column => $width) {
            $learners->getColumnDimension($column)->setWidth($width);
        }
        self::configurePrint($learners, 'A1:H'.$lastLearner, 8, true, $report);
        $learners->getTabColor()->setRGB('16A34A');

        self::checksSheet($book, $report, [
            ['Learner placements equal enrolled learners', (int) ($report['totals']['enrolled'] ?? 0), '=COUNTA(Learners!$B$9:$B$'.$lastLearner.')', count($report['learner_rows'] ?? [])],
            ['Assigned plus unassigned equals enrolled', (int) ($report['totals']['enrolled'] ?? 0), '=G'.$totalRow.'+COUNTIF(Learners!$H$9:$H$'.$lastLearner.',"Unassigned")', (int) ($report['totals']['assigned'] ?? 0) + (int) ($report['totals']['unassigned'] ?? 0)],
            ['Section capacity total', (int) ($report['totals']['capacity'] ?? 0), '=SUM(F9:F'.$lastSectionRow.')', (int) collect($sectionRows)->sum('capacity')],
        ]);
        $book->setActiveSheetIndex(0);
    }

    /** @param array<string, mixed> $totals */
    private static function writeOccupancySums(Worksheet $sheet, int $row, array $refs, array $totals): void
    {
        $reference = static fn (string $column): string => $refs === []
            ? '0'
            : implode(',', array_map(fn (int $r) => $column.$r, $refs));
        foreach (['F' => 'capacity', 'G' => 'assigned', 'H' => 'open_seats', 'J' => 'male', 'K' => 'female'] as $column => $key) {
            self::formula($sheet, $column.$row, '=SUM('.$reference($column).')', (int) ($totals[$key] ?? 0));
        }
        self::formula($sheet, 'I'.$row, '=IF(F'.$row.'=0,0,G'.$row.'/F'.$row.')',
            (int) ($totals['capacity'] ?? 0) > 0 ? (int) ($totals['assigned'] ?? 0) / (int) $totals['capacity'] : 0);
        $sheet->getStyle('I'.$row)->getNumberFormat()->setFormatCode('0.0%');
    }

    /** @param array<string, mixed> $report */
    private static function clearanceWorkbook(Spreadsheet $book, array $report): void
    {
        $learners = (array) ($report['learner_rows_all'] ?? $report['learner_rows'] ?? []);
        $offices = [...($report['by_office']['preceding'] ?? []), $report['by_office']['final'] ?? []];
        $learnerSheet = $book->getActiveSheet();
        $learnerSheet->setTitle('Learners');
        self::writeHeader($learnerSheet, $report);
        $baseColumns = ['Student No.', 'Learner', 'Grade', 'Section', 'Cycle', 'Clearance state', 'Outstanding at'];
        $officeKeys = array_map(fn (array $office) => (string) $office['key'], $offices);
        $officeLabels = array_map(fn (array $office) => (string) $office['label'], $offices);
        $learnerSheet->fromArray([...$baseColumns, ...$officeLabels], null, 'A8');
        foreach ($learners as $index => $learner) {
            $values = [
                $learner['student_no'], $learner['name'], $learner['grade'], $learner['section'],
                $learner['cycle'], $learner['status'], $learner['outstanding'],
            ];
            foreach ($officeKeys as $key) {
                $status = $key === SchoolHeadClearance::DEPARTMENT
                    ? ($learner['final_status'] ?? StudentClearance::PENDING)
                    : ($learner['office_statuses'][$key] ?? StudentClearance::PENDING);
                $values[] = match ($status) {
                    StudentClearance::CLEARED => 'Cleared',
                    StudentClearance::UNCLEARED => 'On hold',
                    default => 'Pending',
                };
            }
            $learnerSheet->fromArray($values, null, 'A'.($index + 9));
        }
        $lastLearner = max(9, count($learners) + 8);
        $bucketColumn = 'F';
        $book->createSheet()->setTitle('Summary');
        $summary = $book->getSheetByName('Summary');
        self::writeHeader($summary, $report);
        $summary->fromArray(['Clearance bucket', 'Learners'], null, 'A8');
        $bucketRows = [];
        foreach ([
            'Fully cleared' => 'Fully cleared',
            'Ready for School Head sign-off' => 'Ready for School Head sign-off',
            'On hold' => 'On hold',
            'Awaiting offices' => 'Awaiting offices',
        ] as $label => $status) {
            $row = 9 + count($bucketRows);
            $bucketRows[] = $row;
            self::number($summary, 'B'.$row, (int) ($report['totals'][match ($status) {
                'Fully cleared' => 'cleared',
                'Ready for School Head sign-off' => 'ready',
                'On hold' => 'on_hold',
                default => 'awaiting',
            }] ?? 0));
            self::formula($summary, 'B'.$row, '=COUNTIF(Learners!$'.$bucketColumn.'$9:$'.$bucketColumn.'$'.$lastLearner.',A'.$row.')',
                (int) ($report['totals'][match ($status) {
                    'Fully cleared' => 'cleared',
                    'Ready for School Head sign-off' => 'ready',
                    'On hold' => 'on_hold',
                    default => 'awaiting',
                }] ?? 0));
            $summary->setCellValue('A'.$row, $label);
        }
        $summary->setCellValue('A13', 'Total enrolled learners');
        self::number($summary, 'B13', (int) ($report['totals']['learners'] ?? 0));
        $summary->fromArray(['Office', 'Cleared', 'On hold', 'Pending', 'Total learners'], null, 'A16');
        $officeRows = [];
        foreach ($offices as $index => $office) {
            $row = 17 + $index;
            $officeRows[] = $row;
            $summary->setCellValue('A'.$row, $office['label']);
            $statusColumn = Coordinate::stringFromColumnIndex(8 + $index);
            foreach (['Cleared' => 'cleared', 'On hold' => 'on_hold', 'Pending' => 'pending'] as $label => $key) {
                $column = match ($label) {
                    'Cleared' => 'B',
                    'On hold' => 'C',
                    default => 'D',
                };
                self::formula($summary, $column.$row, '=COUNTIF(Learners!$'.$statusColumn.'$9:$'.$statusColumn.'$'.$lastLearner.',"'.$label.'")',
                    (int) ($office[$key] ?? 0));
            }
            self::formula($summary, 'E'.$row, '=SUM(B'.$row.':D'.$row.')', (int) ($report['totals']['learners'] ?? 0));
        }
        self::styleHeader($summary, 'A8:B8');
        self::styleHeader($summary, 'A16:E16');
        self::styleHeader($learnerSheet, 'A8:'.Coordinate::stringFromColumnIndex(7 + count($offices)).'8');
        $summary->freezePane('B9');
        $learnerSheet->freezePane('B9');
        foreach (['A' => 38, 'B' => 16, 'C' => 16, 'D' => 16, 'E' => 16] as $column => $width) {
            $summary->getColumnDimension($column)->setWidth($width);
        }
        foreach (range('A', Coordinate::stringFromColumnIndex(7 + count($offices))) as $column) {
            $learnerSheet->getColumnDimension($column)->setWidth($column === 'B' || $column === 'G' ? 32 : 20);
        }
        self::configurePrint($summary, 'A1:E'.(16 + count($offices)), 8, true, $report);
        self::configurePrint($learnerSheet, 'A1:'.Coordinate::stringFromColumnIndex(7 + count($offices)).$lastLearner, 8, true, $report);
        $summary->getTabColor()->setRGB('0D4C8F');
        $learnerSheet->getTabColor()->setRGB('16A34A');

        $checks = [
            ['Learner rows equal enrolled learners', (int) ($report['totals']['learners'] ?? 0), '=COUNTA(Learners!$A$9:$A$'.$lastLearner.')', count($learners)],
            ['Four clearance buckets equal enrolled learners', (int) ($report['totals']['learners'] ?? 0), '=SUM(B9:B12)', array_sum(array_map(fn (string $key) => (int) ($report['totals'][$key] ?? 0), ['cleared', 'ready', 'on_hold', 'awaiting']))],
        ];
        foreach ($officeRows as $row) {
            $checks[] = ['Office '.$row.' totals equal enrolled learners', (int) ($report['totals']['learners'] ?? 0), '=SUM(Summary!B'.$row.':D'.$row.')', (int) ($report['totals']['learners'] ?? 0)];
        }
        self::checksSheet($book, $report, $checks);
        $book->setIndexByName('Summary', 0);
        $book->setActiveSheetIndex(0);
    }

    /** @param array<string, mixed> $report */
    private static function academicWorkbook(Spreadsheet $book, array $report): void
    {
        $summary = $book->getActiveSheet();
        $summary->setTitle('Summary');
        self::writeHeader($summary, $report);
        $summary->fromArray($report['rollup_columns'], null, 'A8');
        foreach (($report['section_rollup'] ?? []) as $index => $rollup) {
            $row = $index + 9;
            $summary->fromArray([
                $rollup['grade'].' — '.$rollup['section'], $rollup['adviser'], $rollup['learners'],
                $rollup['records_started'], $rollup['for_review'], $rollup['accepted'], $rollup['published'],
                $rollup['adviser_signoff'], $rollup['promoted'], $rollup['conditionally_promoted'],
                $rollup['retained'], $rollup['completer'],
            ], null, 'A'.$row);
            foreach (['C', 'D', 'E', 'F', 'G', 'I', 'J', 'K', 'L'] as $column) {
                self::number($summary, $column.$row, (int) $summary->getCell($column.$row)->getValue());
            }
        }
        $lastRollup = max(9, count($report['section_rollup'] ?? []) + 8);
        $summary->setCellValue('A'.($lastRollup + 1), 'Total learners');
        foreach (['C', 'D', 'E', 'F', 'G', 'I', 'J', 'K', 'L'] as $column) {
            $cached = array_sum(array_map(fn (array $row) => (int) $row[match ($column) {
                'C' => 'learners', 'D' => 'records_started', 'E' => 'for_review', 'F' => 'accepted',
                'G' => 'published', 'I' => 'promoted', 'J' => 'conditionally_promoted',
                'K' => 'retained', default => 'completer',
            }], $report['section_rollup'] ?? []));
            self::formula($summary, $column.($lastRollup + 1), '=SUM('.$column.'9:'.$column.$lastRollup.')', $cached);
        }
        $learnerSheet = $book->createSheet();
        $learnerSheet->setTitle('Learners');
        self::writeHeader($learnerSheet, $report);
        $learnerSheet->fromArray($report['columns'], null, 'A8');
        foreach (($report['learner_rows'] ?? []) as $index => $learner) {
            $learnerSheet->fromArray([
                $learner['name'], $learner['student_no'], $learner['grade'], $learner['section'],
                $learner['cycle'], $learner['record_status'], $learner['adviser_signoff'], $learner['eosy_status'],
            ], null, 'A'.($index + 9));
        }
        self::styleHeader($summary, 'A8:L8');
        self::styleHeader($learnerSheet, 'A8:H8');
        $summary->freezePane('C9');
        $learnerSheet->freezePane('B9');
        foreach (['A' => 28, 'B' => 26, 'C' => 12, 'D' => 16, 'E' => 14, 'F' => 12, 'G' => 12, 'H' => 18, 'I' => 12, 'J' => 24, 'K' => 12, 'L' => 12] as $column => $width) {
            $summary->getColumnDimension($column)->setWidth($width);
        }
        foreach (['A' => 30, 'B' => 18, 'C' => 14, 'D' => 24, 'E' => 35, 'F' => 18, 'G' => 18, 'H' => 22] as $column => $width) {
            $learnerSheet->getColumnDimension($column)->setWidth($width);
        }
        self::configurePrint($summary, 'A1:L'.($lastRollup + 1), 8, true, $report);
        self::configurePrint($learnerSheet, 'A1:H'.max(8, count($report['learner_rows'] ?? []) + 8), 8, true, $report);
        self::checksSheet($book, $report, [
            ['Section rollup learners match enrolled count', (int) ($report['summary'][0]['value'] ?? 0), '=SUM(Summary!C9:C'.$lastRollup.')', (int) collect($report['section_rollup'] ?? [])->sum('learners')],
            ['Records started match section rollup', (int) collect($report['section_rollup'] ?? [])->sum('records_started'), '=SUM(Summary!D9:D'.$lastRollup.')', (int) collect($report['section_rollup'] ?? [])->sum('records_started')],
        ]);
        $book->setActiveSheetIndex(0);
    }

    /** @param array<int, array{0: string, 1: int, 2: string, 3: int}> $checks
     * @param  array<string, mixed>  $report
     */
    private static function checksSheet(Spreadsheet $book, array $report, array $checks): void
    {
        $sheet = $book->createSheet();
        $sheet->setTitle('Checks');
        self::writeHeader($sheet, $report);
        $sheet->fromArray(['Check', 'Expected', 'Recalculated', 'Result'], null, 'A8');
        foreach ($checks as $index => [$label, $expected, $formula, $actual]) {
            $row = $index + 9;
            $sheet->setCellValue('A'.$row, $label);
            self::number($sheet, 'B'.$row, $expected);
            self::formula($sheet, 'C'.$row, $formula, $actual);
            self::formula($sheet, 'D'.$row, '=IF(B'.$row.'=C'.$row.',"OK","MISMATCH")', $expected === $actual ? 'OK' : 'MISMATCH');
        }
        self::styleHeader($sheet, 'A8:D8');
        $sheet->getStyle('B9:C'.max(9, count($checks) + 8))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('B9:C'.max(9, count($checks) + 8))->getNumberFormat()->setFormatCode('#,##0;-#,##0;"—"');
        foreach (['A' => 48, 'B' => 16, 'C' => 20, 'D' => 16] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('B9');
        self::configurePrint($sheet, 'A1:D'.max(8, count($checks) + 8), 8, true, $report);
        $sheet->getTabColor()->setRGB('DC2626');
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private static function tableWorkbook(Spreadsheet $book, array $report): void
    {
        $summary = $book->getActiveSheet();
        $summary->setTitle('Summary');
        self::writeHeader($summary, $report);
        $summary->fromArray(['Metric', 'Value'], null, 'A8');
        foreach (($report['summary'] ?? []) as $index => $metric) {
            $row = $index + 9;
            $summary->setCellValue('A'.$row, $metric['label']);
            if (is_numeric($metric['value'])) {
                self::number($summary, 'B'.$row, (int) $metric['value']);
            } else {
                $summary->setCellValue('B'.$row, $metric['value']);
            }
        }
        $sheet = $book->createSheet();
        $sheet->setTitle('Data');
        self::writeHeader($sheet, $report);
        $sheet->fromArray($report['columns'], null, 'A8');
        $row = 9;
        foreach ($report['rows'] as $values) {
            foreach (array_values($values) as $index => $value) {
                $column = Coordinate::stringFromColumnIndex($index + 1);
                $heading = (string) ($report['columns'][$index] ?? '');
                if (preg_match('/(?:count|capacity|assigned|seats|age|applications|online|walk-in|male|female|total|days|requirements|cases|learners|records|cleared|pending|accepted|published)/i', $heading)
                    && is_numeric($value)) {
                    self::number($sheet, $column.$row, (int) $value);
                } else {
                    $sheet->setCellValue($column.$row, $value);
                }
            }
            $row++;
        }
        $lastColumn = Coordinate::stringFromColumnIndex(count($report['columns']));
        self::styleHeader($sheet, 'A8:'.$lastColumn.'8');
        $sheet->getStyle('A8:'.$lastColumn.max(8, $row - 1))->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_HAIR);
        $sheet->freezePane('B9');
        self::configurePrint($sheet, 'A1:'.$lastColumn.max(8, $row - 1), 8, true, $report);
        for ($index = 1; $index <= count($report['columns']); $index++) {
            $column = Coordinate::stringFromColumnIndex($index);
            $sheet->getColumnDimension($column)->setWidth(
                preg_match('/(?:count|capacity|assigned|seats|age|applications|online|walk-in|male|female|total|days|requirements|cases|learners|records|cleared|pending|accepted|published)/i', (string) $report['columns'][$index - 1])
                    ? 14
                    : 28,
            );
        }
        $sheet->getTabColor()->setRGB('0D4C8F');
        self::styleHeader($summary, 'A8:B8');
        $summary->getColumnDimension('A')->setWidth(42);
        $summary->getColumnDimension('B')->setWidth(24);
        self::configurePrint($summary, 'A1:B'.max(8, count($report['summary'] ?? []) + 8), 8, false, $report);

        $lastRow = max(9, count($report['rows']) + 8);
        $checks = [];
        if ($report['key'] === EnrollmentReporter::REQUIREMENTS) {
            $checks[] = ['Outstanding requirement rows match total', (int) ($report['totals']['requirements'] ?? 0), '=COUNTA(Data!$A$9:$A$'.$lastRow.')', count($report['rows'])];
        } elseif ($report['key'] === EnrollmentReporter::PIPELINE) {
            $checks[] = ['Online plus walk-in equals submitted applications', (int) ($report['totals']['applications'] ?? 0), '=Summary!B10+Summary!B11', (int) ($report['totals']['online'] ?? 0) + (int) ($report['totals']['walk_in'] ?? 0)];
        } elseif ($report['key'] === SchoolHeadReporter::WITHDRAWAL) {
            $checks[] = ['Transferred Out plus Withdrawn equals cases filed', (int) ($report['summary'][0]['value'] ?? 0), '=Summary!B10+Summary!B11', (int) ($report['summary'][1]['value'] ?? 0) + (int) ($report['summary'][2]['value'] ?? 0)];
        } else {
            $checks[] = ['Visible data rows match report row count', count($report['rows']), '=COUNTA(Data!$A$9:$A$'.$lastRow.')', count($report['rows'])];
        }
        self::checksSheet($book, $report, $checks);
        $book->setActiveSheetIndex(0);
    }

    /** @param array<string, mixed> $report */
    private static function writeHeader(Worksheet $sheet, array $report, ?string $extraFilter = null): void
    {
        $sheet->setCellValue('A1', $report['school']);
        $sheet->setCellValue('A2', $report['title']);
        $sheet->setCellValue('A3', 'School Year');
        $sheet->setCellValue('B3', $report['academic_year']);
        $sheet->setCellValue('A4', 'Scope');
        $sheet->setCellValue('B4', $report['scope_label']);
        $sheet->setCellValue('A5', 'Counted live at');
        $sheet->setCellValue('B5', $report['counted_at']);
        $sheet->setCellValue('A6', 'Filters');
        $sheet->setCellValue('B6', (string) $report['filters'].($extraFilter ? '; '.$extraFilter : ''));
        $sheet->getStyle('A1:A6')->getFont()->setBold(true);
        $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true)->getColor()->setRGB('0D4C8F');
        $sheet->getStyle('A2')->getFont()->setSize(12)->setBold(true);
    }

    private static function number(Worksheet $sheet, string $cell, int $value): void
    {
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);
        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('#,##0;-#,##0;"—"');
    }

    private static function formula(Worksheet $sheet, string $cell, string $formula, int|float|string $cached): void
    {
        $target = $sheet->getCell($cell);
        $target->setValueExplicit($formula, DataType::TYPE_FORMULA);
        $target->setCalculatedValue($cached);
    }

    /** @return array<string, array<string, mixed>> */
    private static function bandStyle(): array
    {
        return [
            'font' => ['bold' => true, 'color' => ['rgb' => '0D4C8F']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'DBEAFE']],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function grandTotalStyle(): array
    {
        return [
            'font' => ['bold' => true, 'color' => ['rgb' => '0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'BFDBFE']],
            'borders' => ['top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '0D4C8F']]],
        ];
    }

    private static function styleHeader(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '0D4C8F']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EFF6FF']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private static function configurePrint(
        Worksheet $sheet,
        string $area,
        int $repeatHeaderRow,
        bool $landscape,
        array $report,
    ): void {
        $sheet->getPageSetup()->setOrientation($landscape
            ? PageSetup::ORIENTATION_LANDSCAPE
            : PageSetup::ORIENTATION_PORTRAIT);
        $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getPageSetup()->setFitToPage(true);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($repeatHeaderRow, $repeatHeaderRow);
        $sheet->getPageSetup()->setPrintArea($area);
        $sheet->getHeaderFooter()->setOddFooter('&LCounted live '.$report['counted_at'].'&RPage &P of &N');
        $sheet->getPageMargins()->setTop(0.35)->setBottom(0.45)->setLeft(0.25)->setRight(0.25);
        $sheet->setShowGridlines(false);
    }
}
