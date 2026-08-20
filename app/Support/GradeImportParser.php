<?php

namespace App\Support;

use App\Models\Section;
use App\Models\Student;
use App\Models\StudentReportCard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;
use RuntimeException;

/**
 * Reads a filled-in term-results sheet and says exactly what would happen.
 *
 * ONE FIGURE PER LEARNER, NOT A GRID. The sheet carries LRN, Learner, Term,
 * General Average and Remarks — the school's own computed term result, which is
 * what MMSC's subject teachers report to the adviser. There is no learning-area
 * layer to reconcile, so a row either names a learner and a valid average or it
 * says why it cannot.
 *
 * TWO VERDICTS, AND ONLY TWO. A row either imports or it does not. There is no
 * "duplicate" tier here the way there is in the learner batch import, and the
 * difference is worth stating: importing a learner twice creates a second child
 * in the register, which is a decision somebody has to make. Re-importing a term
 * result simply corrects it — a school uploading a fixed sheet is doing the
 * ordinary thing, and asking them to confirm each overwrite would train them to
 * click through the confirmation that matters.
 *
 * THE COLUMN ROW IS FOUND, NOT ASSUMED. The sheet handed out has a four-line
 * header the school may add to, and the flat CSV alternative has none at all.
 * The parser scans down for the row carrying an `LRN` cell and reads the other
 * columns from beside it — so a school that inserted a line above the table has
 * not broken the import, and one that shipped a bare CSV never needed the header.
 *
 * A BLANK AVERAGE IS NOT A ZERO. It is a result not yet available, which is a
 * real and common state mid-term, and the row is reported as having nothing to
 * import rather than recording the learner as having scored nothing.
 *
 * THE TERM COLUMN IS INFORMATIONAL. The cycle being imported is the one the
 * adviser selected on screen, re-derived server-side; a Term column that
 * disagrees is reported so the adviser knows they may have grabbed the wrong
 * sheet, but it never silently redirects the write to another cycle.
 */
final class GradeImportParser
{
    /** @param  array<int, array<string, mixed>>  $rows */
    private function __construct(
        public readonly Section $section,
        public readonly string $term,
        private readonly array $rows,
    ) {}

    public static function read(UploadedFile $file, Section $section, string $term): self
    {
        $grid = self::grid($file);
        [$headerIndex, $columns] = self::headerRow($grid);

        if ($headerIndex === null) {
            throw new RuntimeException(
                'This file has no LRN column, so there is no way to tell which learner each row belongs to. '
                    .'Download the sheet for this class and fill that in instead.'
            );
        }

        $map = self::mapColumns($columns);

        if (! isset($map['average'])) {
            throw new RuntimeException(
                'This file has no General Average column, so there is nothing to import. '
                    .'Download the sheet for this class and fill that in instead.'
            );
        }

        return new self(
            $section,
            $term,
            self::rows($grid, $headerIndex, $map, $section, $term),
        );
    }

    /* ------------------------------------------------------------------
     | Reading the file
     |----------------------------------------------------------------- */

    /** @return array<int, array<int, mixed>> */
    private static function grid(UploadedFile $file): array
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_file($path)) {
            throw new RuntimeException('The uploaded file could not be read.');
        }

        try {
            $extension = strtolower((string) $file->getClientOriginalExtension());

            if (in_array($extension, ['csv', 'txt'], true)) {
                $reader = new CsvReader;
                $reader->setInputEncoding('UTF-8');
                $book = $reader->load($path);
            } else {
                $reader = IOFactory::createReaderForFile($path);
                $reader->setReadDataOnly(true);
                $book = $reader->load($path);
            }
        } catch (\Throwable) {
            throw new RuntimeException(
                'This file could not be opened as a spreadsheet. Upload the .xlsx or .csv sheet downloaded for this class.'
            );
        }

        $grid = $book->getActiveSheet()->toArray(null, true, false, false);
        $book->disconnectWorksheets();

        return $grid;
    }

    /**
     * Find the row carrying the column headings.
     *
     * @param  array<int, array<int, mixed>>  $grid
     * @return array{0: int|null, 1: array<int, string>}
     */
    private static function headerRow(array $grid): array
    {
        foreach ($grid as $index => $row) {
            foreach ((array) $row as $cell) {
                if (self::key((string) $cell) === 'lrn') {
                    return [$index, array_map(fn ($c) => trim((string) $c), (array) $row)];
                }
            }

            // Only the top of the sheet is header. Scanning the whole file would
            // let a learner named "LRN" in a remarks column restart the table.
            if ($index > 20) {
                break;
            }
        }

        return [null, []];
    }

    /**
     * Which spreadsheet column is which field.
     *
     * Matched on the heading normalised for case, spacing and punctuation, so
     * "General Average", "GENERAL AVERAGE" and "general_average" all resolve.
     * Several spellings are accepted for the average because a school exporting
     * from older software rarely uses DepEd's exact wording.
     *
     * @param  array<int, string>  $columns
     * @return array<string, int>
     */
    private static function mapColumns(array $columns): array
    {
        $aliases = [
            'lrn' => 'lrn',
            'learner' => 'name',
            'name' => 'name',
            'learnername' => 'name',
            'studentname' => 'name',
            'student' => 'name',
            'term' => 'term',
            'cycle' => 'term',
            'generalaverage' => 'average',
            'average' => 'average',
            'genave' => 'average',
            'ga' => 'average',
            'finalaverage' => 'average',
            'finalgrade' => 'average',
            'remarks' => 'remarks',
            'remark' => 'remarks',
            'note' => 'remarks',
            'notes' => 'remarks',
        ];

        $map = [];

        foreach ($columns as $index => $heading) {
            $field = $aliases[self::key($heading)] ?? null;

            // First column wins. A sheet with two "Remarks" columns is odd but
            // harmless; silently taking the last would be the surprising choice.
            if ($field !== null && ! isset($map[$field])) {
                $map[$field] = $index;
            }
        }

        return $map;
    }

    /**
     * Every learner row, with its verdict.
     *
     * @param  array<int, array<int, mixed>>  $grid
     * @param  array<string, int>  $map
     * @return array<int, array<string, mixed>>
     */
    private static function rows(array $grid, int $headerIndex, array $map, Section $section, string $term): array
    {
        $learners = $section->students()->get()->keyBy(fn (Student $s) => self::digits((string) $s->lrn));

        // Which learners are already closed for this cycle, in one query rather
        // than one per row — a submitted card locks its result, and the import
        // has to say so per learner rather than discovering it at write time.
        $locked = StudentReportCard::query()
            ->whereIn('student_id', $learners->pluck('id'))
            ->where('academic_year', $section->academic_year)
            ->where('term', $term)
            ->get()
            ->reject(fn (StudentReportCard $c) => $c->isEditable())
            ->keyBy('student_id');

        $out = [];
        $seen = [];

        foreach ($grid as $index => $raw) {
            if ($index <= $headerIndex) {
                continue;
            }

            $row = (array) $raw;
            $lrn = self::digits((string) ($row[$map['lrn'] ?? 0] ?? ''));

            if ($lrn === '' && self::isBlank($row)) {
                continue;
            }

            $out[] = self::row($index, $row, $lrn, $map, $learners, $locked, $seen, $term);
        }

        return $out;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     * @param  Collection<string, Student>  $learners
     * @param  Collection<int, StudentReportCard>  $locked
     * @param  array<string, true>  $seen
     * @return array<string, mixed>
     */
    private static function row(
        int $index,
        array $row,
        string $lrn,
        array $map,
        Collection $learners,
        Collection $locked,
        array &$seen,
        string $term,
    ): array {
        $line = $index + 1;
        $issues = [];
        $notes = [];

        $student = $lrn === '' ? null : $learners->get($lrn);

        if ($lrn === '') {
            $issues[] = 'No LRN in this row, so there is no way to tell which learner it belongs to.';
        } elseif ($student === null) {
            $issues[] = 'No learner in this class carries LRN '.$lrn.'.';
        } elseif (isset($seen[$lrn])) {
            $issues[] = 'LRN '.$lrn.' appears more than once in this file.';
        } elseif ($locked->has($student->id)) {
            $issues[] = $student->fullName().'\'s entry has already been submitted for review, '
                .'so their result can no longer be changed.';
        }

        if ($lrn !== '') {
            $seen[$lrn] = true;
        }

        /*
         * The Term column, when present, is checked but never obeyed. The cycle
         * written to is the one the adviser chose on screen — a sheet naming
         * another term is very likely the wrong download, and saying so is more
         * use than quietly filing Term 1 marks under Term 2.
         */
        $sheetTerm = trim((string) ($row[$map['term'] ?? -1] ?? ''));

        if ($sheetTerm !== '' && self::key($sheetTerm) !== self::key(AcademicTerm::label($term))
            && self::key($sheetTerm) !== self::key($term)) {
            $notes[] = 'This row says "'.$sheetTerm.'" but the import is filing '.AcademicTerm::label($term).'.';
        }

        $average = null;
        $raw = trim((string) ($row[$map['average']] ?? ''));

        if ($raw === '') {
            $issues[] = 'No general average on this row.';
        } elseif (! is_numeric($raw)) {
            $issues[] = '"'.$raw.'" is not a number.';
        } else {
            $min = (float) config('mmsc.term_results.min_average', 60);
            $max = (float) config('mmsc.term_results.max_average', 100);
            $number = (float) $raw;

            if ($number < $min || $number > $max) {
                $issues[] = $raw.' is outside the '.rtrim(rtrim(number_format($min, 2), '0'), '.')
                    .'–'.rtrim(rtrim(number_format($max, 2), '0'), '.')
                    .' range a general average may take.';
            } else {
                $average = round($number, (int) config('mmsc.term_results.decimals', 2));
            }
        }

        $remarks = trim((string) ($row[$map['remarks'] ?? -1] ?? '')) ?: null;

        return [
            'line' => $line,
            'lrn' => $lrn,
            'name' => $student?->fullName() ?? trim((string) ($row[$map['name'] ?? 1] ?? '')),
            'student' => $student,
            'student_id' => $student?->id,
            'average' => $average,
            'remarks' => $remarks,
            'notes' => $notes,
            'issues' => $issues,
            'valid' => $issues === [],
        ];
    }

    /* ------------------------------------------------------------------
     | What the preview shows
     |----------------------------------------------------------------- */

    /** @return array<int, array<string, mixed>> */
    public function importable(): array
    {
        return array_values(array_filter($this->rows, fn (array $r) => $r['valid']));
    }

    public function validCount(): int
    {
        return count($this->importable());
    }

    public function invalidCount(): int
    {
        return count($this->rows) - $this->validCount();
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            'section' => $this->section->displayName(),
            'term' => $this->term,
            'term_label' => AcademicTerm::label($this->term),

            'total' => count($this->rows),
            'valid' => $this->validCount(),
            'invalid' => $this->invalidCount(),

            'rows' => array_map(fn (array $r) => [
                'line' => $r['line'],
                'lrn' => $r['lrn'],
                'name' => $r['name'],
                'average' => $r['average'],
                'remarks' => $r['remarks'],
                'notes' => $r['notes'],
                'issues' => $r['issues'],
                'valid' => $r['valid'],
            ], $this->rows),
        ];
    }

    /* ------------------------------------------------------------------ */

    /** @param  array<int, mixed>  $row */
    private static function isBlank(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /** Case, spacing and punctuation removed, so "General Average" matches "GENERAL  AVERAGE". */
    private static function key(string $value): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim($value)));
    }

    /** An LRN read back out of a spreadsheet may arrive as `1.36271E+11`; digits are what match. */
    private static function digits(string $value): string
    {
        return (string) preg_replace('/\D/', '', $value);
    }
}
