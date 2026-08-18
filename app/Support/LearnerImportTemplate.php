<?php

namespace App\Support;

use App\Models\LearnerImport;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * The blank forms the Registrar downloads before an import.
 *
 * The workbook handed out is **DepEd's own register**, pre-filled with the
 * school header and left blank below it — the same discipline `Sf1Exporter`
 * follows on the way out. A school encoding into the form it already knows is a
 * school that will not mis-key a column, and the file that comes back is the
 * one the parser reads by coordinate rather than by guesswork.
 *
 * A flat CSV is offered alongside it, and not as an afterthought: a `.csv`
 * cannot express the register's merged headers and two sex-separated blocks, so
 * a school exporting from old software needs a shape it can actually produce.
 */
final class LearnerImportTemplate
{
    /**
     * DepEd's register with the school header filled in and no learners.
     *
     * @throws RuntimeException when the template file is missing — the caller's
     *                          problem to report, not something to paper over with a generated lookalike
     */
    public static function workbook(string $template, array $context = []): string
    {
        $path = LearnerImportSchema::templatePath($template);

        if (! is_file($path)) {
            throw new RuntimeException(
                'The DepEd '.LearnerImport::TEMPLATE_LABELS[$template].' template is missing from '.$path.'.'
            );
        }

        $book = IOFactory::load($path);
        $sheet = $book->getActiveSheet();

        $values = array_merge([
            'school_id' => (string) config('mmsc.school.deped_id'),
            'school_name' => (string) config('mmsc.school.name'),
            'division' => (string) config('mmsc.school.division'),
            'district' => (string) config('mmsc.school.district'),
            'school_year' => (string) ($context['academic_year'] ?? config('mmsc.academic_year')),
            'grade_level' => (string) ($context['grade_level'] ?? ''),
            'section' => (string) ($context['section'] ?? ''),
        ], self::seniorHighHeader($template, $context));

        foreach (LearnerImportSchema::header($template) as $key => $cell) {
            if (array_key_exists($key, $values)) {
                // Written as text, not as whatever Excel would infer. A DepEd
                // School ID and a school year both look numeric and both lose
                // something when treated as numbers — the same trap the SF1
                // exporter guards LRNs against.
                $sheet->setCellValueExplicit($cell, $values[$key], DataType::TYPE_STRING);
            }
        }

        self::clearPrefilledRowNumbers($sheet, $template);

        return self::bytes($book, $template);
    }

    /**
     * Empty the LRN column of the blank register.
     *
     * The SF1-SHS file ships with 1…40 already typed down it, which is the row
     * numbering somebody added rather than data — but it sits in the column the
     * form labels LRN, so a Registrar handed that template would type each LRN
     * beside a stray number and the parser would have to guess which was which.
     * Cleared here, once, rather than worked around at every read.
     */
    private static function clearPrefilledRowNumbers(Worksheet $sheet, string $template): void
    {
        $column = LearnerImportSchema::columns($template)['lrn'];

        foreach (LearnerImportSchema::rowBlocks($template) as [$start, $end]) {
            for ($row = $start; $row <= $end; $row++) {
                if (is_numeric($sheet->getCell($column.$row)->getValue())) {
                    $sheet->setCellValue($column.$row, null);
                }
            }
        }
    }

    /** @return array<string, string> */
    private static function seniorHighHeader(string $template, array $context): array
    {
        if ($template !== LearnerImport::TEMPLATE_SHS) {
            return [];
        }

        [$track, $strand] = LearnerImportValidator::trackAndStrand([], $context);

        return [
            'term' => filled($context['term'] ?? null)
                ? AcademicTerm::label((string) $context['term'])
                : '',

            // One cell, written the way MMSC writes it: "Track - Strand".
            'track_strand' => (string) LearnerImportValidator::formatTrackStrand($track, $strand),
            'course' => (string) ($context['shs_course'] ?? ''),
        ];
    }

    public static function filename(string $template, array $context = []): string
    {
        $parts = array_filter([
            'MMSC',
            $template === LearnerImport::TEMPLATE_SHS ? 'SF1-SHS' : 'SF1',
            'Import-Template',
            (string) ($context['grade_level'] ?? ''),
            (string) ($context['section'] ?? ''),
            (string) ($context['academic_year'] ?? config('mmsc.academic_year')),
        ]);

        $slug = preg_replace('/[^A-Za-z0-9]+/', '-', implode(' ', $parts));

        return trim((string) $slug, '-')
            .($template === LearnerImport::TEMPLATE_SHS ? '.xlsx' : '.xls');
    }

    /**
     * The flat alternative — one header row and one worked example.
     *
     * The example row is there because a blank template teaches nothing about
     * the format a date or an LRN is expected in, and the most common reason an
     * import fails is a column typed the way the encoder assumed rather than the
     * way the sheet meant.
     */
    public static function csv(string $template): string
    {
        $headers = LearnerImportSchema::flatHeaders($template);
        $example = self::exampleRow($template);

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, $headers);
        fputcsv($handle, $example);

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        // A BOM, so Excel opens the file as UTF-8 rather than mangling the ñ in
        // half the surnames in the country.
        return "\xEF\xBB\xBF".$csv;
    }

    public static function csvFilename(string $template): string
    {
        return $template === LearnerImport::TEMPLATE_SHS
            ? 'MMSC-Learner-Import-SHS.csv'
            : 'MMSC-Learner-Import-K10.csv';
    }

    /** @return array<int, string> */
    private static function exampleRow(string $template): array
    {
        $senior = $template === LearnerImport::TEMPLATE_SHS;

        $values = [
            'lrn' => '136271090845',
            'last_name' => 'Dela Cruz',
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'suffix' => '',
            'sex' => 'M',
            'birth_date' => '2012-04-09',
            'age' => '14',
            'birth_place' => 'Dasmariñas City, Cavite',
            'mother_tongue' => 'Tagalog',
            'ip_ethnic_group' => '',
            'religion' => 'Roman Catholic',
            'address_street' => '123 Mabini St., Green Meadows Subd.',
            'address_barangay' => 'Burol II',
            'address_city' => 'Dasmariñas City',
            'address_province' => 'Cavite',
            'father_name' => 'Dela Cruz, Ricardo M.',
            'mother_name' => 'Santos, Maria L.',
            'guardian_name' => 'Santos, Maria L.',
            'guardian_relation' => 'Mother',
            'guardian_mobile' => '09171234567',
            'guardian_email' => 'maria.santos@example.com',
            'grade_level' => $senior ? 'Grade 11' : 'Grade 8',
            'section' => $senior ? 'STEM A' : 'Rizal',
            'term' => 'Term 1',
            'track_strand' => 'ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS',
            'track' => 'ACADEMIC TRACK',
            'strand' => 'SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS',
            'shs_course' => '',
            'student_no' => '',
            'remarks' => '',
        ];

        $key = $senior ? 'shs' : 'k10';

        return collect(LearnerImportSchema::flatFields())
            ->filter(fn (array $field) => $field[$key])
            ->map(fn (array $field, string $name) => $values[$name] ?? '')
            ->values()
            ->all();
    }

    private static function bytes(Spreadsheet $book, string $template): string
    {
        $writer = IOFactory::createWriter(
            $book,
            $template === LearnerImport::TEMPLATE_SHS ? 'Xlsx' : 'Xls',
        );

        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }
}
