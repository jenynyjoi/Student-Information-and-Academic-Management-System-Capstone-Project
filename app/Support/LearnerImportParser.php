<?php

namespace App\Support;

use App\Models\LearnerImport;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * Reads an uploaded register into canonical rows.
 *
 * Parsing only. It does not decide whether a row is any good — that is
 * {@see LearnerImportValidator} — and it does not touch the database. The
 * separation matters because the same parse runs three times for one batch
 * (preview, error export, commit) and must produce the same thing each time.
 *
 * **THE TEMPLATE IS DETECTED, NOT DECLARED.** A Registrar who picks "SHS" and
 * uploads the K-10 register has made a mistake worth catching, and a file that
 * is neither is refused outright rather than half-read: an import that silently
 * mapped the wrong columns would write a learner's birthplace into their
 * religion for forty rows and look like it worked.
 */
final class LearnerImportParser
{
    /** What a parse produced. */
    public const LAYOUT_DEPED = 'deped';

    public const LAYOUT_FLAT = 'flat';

    /**
     * @return array{
     *     template: string,
     *     layout: string,
     *     header: array<string, string>,
     *     rows: array<int, array<string, mixed>>,
     *     truncated: bool,
     * }
     *
     * @throws RuntimeException when the file is not a register this system reads
     */
    public static function parse(string $path, ?string $originalName = null): array
    {
        $extension = strtolower(pathinfo($originalName ?? $path, PATHINFO_EXTENSION));

        if (! in_array($extension, (array) config('mmsc.import.accepted_extensions', []), true)) {
            throw new RuntimeException(
                'Invalid Template — this system reads .xlsx, .xls and .csv files only.'
            );
        }

        try {
            $book = IOFactory::load($path);
        } catch (\Throwable $e) {
            throw new RuntimeException('That file could not be opened as a spreadsheet: '.$e->getMessage());
        }

        $sheet = $book->getActiveSheet();

        $template = self::detectDepEdTemplate($sheet);

        return $template !== null
            ? self::parseDepEd($sheet, $template)
            : self::parseFlat($sheet);
    }

    /* ------------------------------------------------------------------
     | DepEd workbook
     |----------------------------------------------------------------- */

    /**
     * Which official register this is, or null if it is a flat sheet.
     *
     * Keyed off the form's own title in A1 rather than the filename, which a
     * school will have renamed, and rather than the column headers, which the
     * merged cells make unreliable to read.
     */
    private static function detectDepEdTemplate(Worksheet $sheet): ?string
    {
        $title = mb_strtolower(trim((string) $sheet->getCell('A1')->getValue()));

        if (! str_contains($title, 'school form 1') && ! str_contains($title, 'school register')) {
            return null;
        }

        return str_contains($title, 'senior high')
            ? LearnerImport::TEMPLATE_SHS
            : LearnerImport::TEMPLATE_K10;
    }

    /**
     * @return array{template: string, layout: string, header: array<string, string>, rows: array<int, array<string, mixed>>, truncated: bool}
     */
    private static function parseDepEd(Worksheet $sheet, string $template): array
    {
        $header = [];

        foreach (LearnerImportSchema::header($template) as $key => $cell) {
            $header[$key] = self::text($sheet->getCell($cell));
        }

        // SF1-SHS writes track and strand into one header cell; the two are
        // separated here rather than at every read site.
        if ($template === LearnerImport::TEMPLATE_SHS && filled($header['track_strand'] ?? null)) {
            // MMSC writes both halves into the register's single "Track and
            // Strand" cell — "ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING
            // AND MATHEMATICS". Split once, here, using the same rule the
            // validator applies to a flat sheet.
            [$track, $strand] = LearnerImportValidator::splitTrackStrand((string) $header['track_strand']);
            $header['track'] = $track;
            $header['strand'] = $strand;
        }

        $columns = LearnerImportSchema::columns($template);
        $rows = [];
        $max = (int) config('mmsc.import.max_rows', 5000);
        $truncated = false;

        foreach (LearnerImportSchema::rowBlocks($template) as [$start, $end, $blockSex]) {
            for ($r = $start; $r <= $end; $r++) {
                $values = [];

                foreach ($columns as $field => $column) {
                    $values[$field] = self::text($sheet->getCell($column.$r));
                }

                /*
                 * A register is printed with far more rows than any section
                 * fills, so most of it is legitimately blank — and the blank
                 * SF1-SHS ships with 1…40 already typed down its first column,
                 * which a plain emptiness check reads as eighty learners with
                 * nothing but an LRN.
                 *
                 * The NAME cell is what settles it. It is the one field the
                 * register's own instruction requires of every learner row, so
                 * a row without one is not a learner however much pre-printed
                 * furniture sits beside it.
                 */
                if (self::isFurniture($values)) {
                    continue;
                }

                if (count($rows) >= $max) {
                    $truncated = true;
                    break 2;
                }

                $values = self::splitName($values);
                $values['birth_date'] = self::date($sheet->getCell($columns['birth_date'].$r));

                // What the block asserts, kept alongside what the cell says so
                // the validator can report the disagreement rather than guess.
                $values['block_sex'] = $blockSex;

                $rows[] = [
                    'sheet_row' => $r,
                    'number' => count($rows) + 1,
                    'values' => $values,
                ];
            }
        }

        return [
            'template' => $template,
            'layout' => self::LAYOUT_DEPED,
            'header' => $header,
            'rows' => $rows,
            'truncated' => $truncated,
        ];
    }

    /* ------------------------------------------------------------------
     | Flat sheet
     |----------------------------------------------------------------- */

    /**
     * @return array{template: string, layout: string, header: array<string, string>, rows: array<int, array<string, mixed>>, truncated: bool}
     */
    private static function parseFlat(Worksheet $sheet): array
    {
        $headerRow = self::findHeaderRow($sheet);

        if ($headerRow === null) {
            throw new RuntimeException(
                'Invalid Template — no recognisable header row was found. Download one of the templates above, '
                .'or make sure the first row names its columns (LRN, Last Name, First Name, and so on).'
            );
        }

        $map = [];
        $highestColumn = $sheet->getHighestDataColumn($headerRow);
        $lastIndex = Coordinate::columnIndexFromString($highestColumn);

        for ($i = 1; $i <= $lastIndex; $i++) {
            $column = Coordinate::stringFromColumnIndex($i);
            $field = LearnerImportSchema::resolveFlatHeader(self::text($sheet->getCell($column.$headerRow)));

            if ($field !== null && ! isset($map[$field])) {
                $map[$field] = $column;
            }
        }

        foreach (['last_name', 'first_name'] as $required) {
            if (! isset($map[$required])) {
                throw new RuntimeException(
                    'Invalid Template — the sheet has no "'.LearnerImportSchema::labelFor($required).'" column. '
                    .'Download a template to see the expected columns.'
                );
            }
        }

        // A sheet carrying a term, track or strand column is describing Senior
        // High; anything else is read as the Elementary – JHS register.
        $template = collect(['term', 'track', 'strand', 'track_strand', 'shs_course'])
            ->contains(fn (string $key) => isset($map[$key]))
            ? LearnerImport::TEMPLATE_SHS
            : LearnerImport::TEMPLATE_K10;

        $rows = [];
        $max = (int) config('mmsc.import.max_rows', 5000);
        $truncated = false;
        $highestRow = $sheet->getHighestDataRow();

        for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
            $values = [];

            foreach ($map as $field => $column) {
                $values[$field] = self::text($sheet->getCell($column.$r));
            }

            if (self::isBlank($values)) {
                continue;
            }

            if (count($rows) >= $max) {
                $truncated = true;
                break;
            }

            if (isset($map['birth_date'])) {
                $values['birth_date'] = self::date($sheet->getCell($map['birth_date'].$r));
            }

            $values['block_sex'] = null;

            $rows[] = [
                'sheet_row' => $r,
                'number' => count($rows) + 1,
                'values' => $values,
            ];
        }

        return [
            'template' => $template,
            'layout' => self::LAYOUT_FLAT,
            'header' => [],
            'rows' => $rows,
            'truncated' => $truncated,
        ];
    }

    /**
     * The first row in the top of the sheet that resolves at least three known
     * column names.
     *
     * Three rather than one, because a stray "Section" label sitting above the
     * real table would otherwise be mistaken for the header and swallow the
     * first learner.
     */
    private static function findHeaderRow(Worksheet $sheet): ?int
    {
        $highest = min($sheet->getHighestDataRow(), 20);

        for ($r = 1; $r <= $highest; $r++) {
            $hits = 0;
            $lastIndex = Coordinate::columnIndexFromString(
                $sheet->getHighestDataColumn($r)
            );

            for ($i = 1; $i <= min($lastIndex, 60); $i++) {
                $column = Coordinate::stringFromColumnIndex($i);

                if (LearnerImportSchema::resolveFlatHeader(self::text($sheet->getCell($column.$r))) !== null) {
                    $hits++;
                }
            }

            if ($hits >= 3) {
                return $r;
            }
        }

        return null;
    }

    /* ------------------------------------------------------------------
     | Cell helpers
     |----------------------------------------------------------------- */

    private static function text(Cell $cell): string
    {
        $value = $cell->getValue();

        if ($value === null) {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        // Collapse the runs of whitespace a hand-typed register is full of,
        // without touching the spelling — a name is a PSA-exact field.
        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }

    /**
     * A birth date, whichever way the sheet stored it.
     *
     * Excel keeps dates as serial numbers, and a register typed by hand will
     * have text in every format a person might use. Returns null rather than a
     * guess when it cannot tell, so the validator reports a bad date instead of
     * filing an invented one.
     */
    private static function date(Cell $cell): ?string
    {
        $value = $cell->getValue();

        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value) && ExcelDate::isDateTime($cell)) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        $text = trim((string) $value);

        // Tried strictly first, and in a defined order, because 03/04/2012 is a
        // real date in two of these formats and only the register's own
        // convention (mm/dd/yyyy) can settle which. Carbon throws rather than
        // returning false on a mismatch, so each attempt is guarded.
        foreach (['Y-m-d', 'm/d/Y', 'n/j/Y', 'd/m/Y', 'M j, Y', 'F j, Y', 'd-M-Y', 'Y/m/d'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $text);
            } catch (\Throwable) {
                continue;
            }

            if ($parsed !== false && $parsed->format($format) === $text) {
                return $parsed->format('Y-m-d');
            }
        }

        try {
            return Carbon::parse($text)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Split the register's single "Last Name, First Name, Name Extension,
     * Middle Name" cell.
     *
     * DepEd's own ordering, which is why this is safe here where guessing at a
     * free-typed full name elsewhere is not: the commas are part of the form's
     * instruction, not a convention the encoder chose.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function splitName(array $values): array
    {
        if (blank($values['name'] ?? null)) {
            return $values;
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', (string) $values['name'])), 'strlen'));

        $values['last_name'] = $parts[0] ?? '';
        $values['first_name'] = $parts[1] ?? '';

        // Three parts is ambiguous between "Last, First, Middle" and
        // "Last, First, Ext". DepEd's column instruction puts the extension
        // third, so a token that looks like one is read as one and anything
        // else is taken as the middle name.
        if (count($parts) >= 4) {
            $values['suffix'] = $parts[2];
            $values['middle_name'] = $parts[3];
        } elseif (count($parts) === 3) {
            if (self::looksLikeSuffix($parts[2])) {
                $values['suffix'] = $parts[2];
            } else {
                $values['middle_name'] = $parts[2];
            }
        }

        return $values;
    }

    private static function looksLikeSuffix(string $token): bool
    {
        $normalised = strtoupper(str_replace('.', '', trim($token)));

        return in_array($normalised, ['JR', 'SR', 'II', 'III', 'IV', 'V', 'VI'], true);
    }

    /**
     * Whether a register row is pre-printed furniture rather than a learner.
     *
     * The blank SF1-SHS ships with 1…40 typed down the column the form labels
     * LRN, so plain emptiness is not enough — eighty of those would read as
     * eighty learners carrying nothing but a number.
     *
     * A row is furniture only when it has no name *and* nothing else in it
     * except a bare short integer where the LRN belongs. A row with a real
     * twelve-digit LRN and no name is a half-typed learner, and it is passed
     * through so the validator can say so — silently dropping it would lose a
     * child from the import with nothing on screen to explain it.
     *
     * @param  array<string, mixed>  $values
     */
    private static function isFurniture(array $values): bool
    {
        if (filled($values['name'] ?? null)) {
            return false;
        }

        $lrn = trim((string) ($values['lrn'] ?? ''));

        if ($lrn !== '' && ! (ctype_digit($lrn) && strlen($lrn) <= 3)) {
            return false;
        }

        $rest = $values;
        unset($rest['lrn']);

        return self::isBlank($rest);
    }

    /** @param  array<string, mixed>  $values */
    private static function isBlank(array $values): bool
    {
        foreach ($values as $key => $value) {
            if ($key === 'block_sex') {
                continue;
            }

            if (filled($value)) {
                return false;
            }
        }

        return true;
    }
}
