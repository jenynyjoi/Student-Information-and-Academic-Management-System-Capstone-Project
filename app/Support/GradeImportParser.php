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
 * Reads a filled-in grade sheet and says exactly what would happen.
 *
 * TWO VERDICTS, AND ONLY TWO. A row either imports or it does not. There is no
 * "duplicate" tier here the way there is in the learner batch import, and the
 * difference is worth stating: importing a learner twice creates a second child
 * in the register, which is a decision somebody has to make. Re-importing a
 * grade simply corrects it — a school uploading a fixed sheet is doing the
 * ordinary thing, and asking them to confirm each overwrite would train them to
 * click through the confirmation that matters.
 *
 * THE COLUMN ROW IS FOUND, NOT ASSUMED. The sheet handed out has a four-line
 * header the school may add to, and the flat CSV alternative has none at all.
 * The parser scans down for the row carrying an `LRN` cell and reads the
 * learning areas from beside it — so a school that inserted a line above the
 * table has not broken the import, and one that shipped a bare CSV never needed
 * the header in the first place.
 *
 * A COLUMN THAT MATCHES NOTHING IS REPORTED, NEVER GUESSED AT. Fuzzy-matching a
 * heading onto the nearest learning area is how "Filipino" quietly becomes
 * "Filipino II" and forty ratings land in the wrong subject. Matching is on the
 * subject's name or its code, normalised for case, spacing and punctuation, and
 * anything else is named back to the adviser as unrecognised.
 *
 * A BLANK CELL IS NOT A ZERO. It is a rating not yet available, which is a real
 * and common state mid-encoding, and it leaves the learning area outstanding
 * rather than failing the learner in it.
 */
final class GradeImportParser
{
    /** @param  array<int, array<string, mixed>>  $rows */
    private function __construct(
        public readonly Section $section,
        public readonly string $term,
        private readonly array $rows,
        /** @var array<int, array{code: string, name: string, source: string}> */
        private readonly array $subjects,
        /** @var array<int, string> */
        private readonly array $unrecognisedColumns,
        /** @var array<int, string> */
        private readonly array $missingColumns,
    ) {}

    public static function read(UploadedFile $file, Section $section, string $term): self
    {
        $subjects = Curriculum::subjects($section->grade_level, $section->strand, $term);

        if ($subjects === []) {
            throw new RuntimeException(
                Curriculum::unconfiguredNotice($section->grade_level, $section->strand, $term)
            );
        }

        $grid = self::grid($file);
        [$headerIndex, $columns] = self::headerRow($grid);

        if ($headerIndex === null) {
            throw new RuntimeException(
                'This file has no LRN column, so there is no way to tell which learner each row belongs to. '
                    .'Download the sheet for this class and fill that in instead.'
            );
        }

        [$map, $unrecognised] = self::mapSubjects($columns, $subjects);

        $missing = collect($subjects)
            ->reject(fn (array $s) => in_array($s['code'], array_values($map), true))
            ->map(fn (array $s) => $s['name'])
            ->values()
            ->all();

        return new self(
            $section,
            $term,
            self::rows($grid, $headerIndex, $columns, $map, $subjects, $section, $term),
            $subjects,
            $unrecognised,
            $missing,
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
     * Which spreadsheet column holds which learning area.
     *
     * @param  array<int, string>  $columns
     * @param  array<int, array{code: string, name: string, source: string}>  $subjects
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    private static function mapSubjects(array $columns, array $subjects): array
    {
        $byKey = [];

        foreach ($subjects as $subject) {
            $byKey[self::key($subject['name'])] = $subject['code'];
            $byKey[self::key($subject['code'])] = $subject['code'];
        }

        $map = [];
        $unrecognised = [];

        foreach ($columns as $index => $heading) {
            $key = self::key($heading);

            if ($key === '' || in_array($key, ['lrn', 'learner', 'name', 'learnername', 'studentname', 'student'], true)) {
                continue;
            }

            if (isset($byKey[$key])) {
                $map[$index] = $byKey[$key];

                continue;
            }

            $unrecognised[] = $heading;
        }

        return [$map, $unrecognised];
    }

    /**
     * Every learner row, with its verdict.
     *
     * @param  array<int, array<int, mixed>>  $grid
     * @param  array<int, string>  $columns
     * @param  array<int, string>  $map
     * @param  array<int, array{code: string, name: string, source: string}>  $subjects
     * @return array<int, array<string, mixed>>
     */
    private static function rows(
        array $grid,
        int $headerIndex,
        array $columns,
        array $map,
        array $subjects,
        Section $section,
        string $term,
    ): array {
        $lrnColumn = self::lrnColumn($columns);
        $names = collect($subjects)->keyBy('code');

        $learners = $section->students()->get()->keyBy(fn (Student $s) => self::digits((string) $s->lrn));

        // Which learners are already closed for this cycle, in one query rather
        // than one per row — a submitted card locks its grades, and the import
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
            $lrn = self::digits((string) ($row[$lrnColumn] ?? ''));

            if ($lrn === '' && self::isBlank($row)) {
                continue;
            }

            $out[] = self::row($index, $row, $lrn, $map, $names, $learners, $locked, $seen);
        }

        return $out;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<int, string>  $map
     * @param  Collection<string, array{code: string, name: string, source: string}>  $names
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
        Collection $names,
        Collection $learners,
        Collection $locked,
        array &$seen,
    ): array {
        $line = $index + 1;
        $issues = [];
        $grades = [];

        $student = $lrn === '' ? null : $learners->get($lrn);

        if ($lrn === '') {
            $issues[] = 'No LRN in this row, so there is no way to tell which learner it belongs to.';
        } elseif ($student === null) {
            $issues[] = 'No learner in this class carries LRN '.$lrn.'.';
        } elseif (isset($seen[$lrn])) {
            $issues[] = 'LRN '.$lrn.' appears more than once in this file.';
        } elseif ($locked->has($student->id)) {
            $issues[] = $student->fullName().'\'s entry has already been submitted for review, '
                .'so their grades can no longer be changed.';
        }

        if ($lrn !== '') {
            $seen[$lrn] = true;
        }

        foreach ($map as $column => $code) {
            $value = $row[$column] ?? null;

            if ($value === null || trim((string) $value) === '') {
                continue;
            }

            $name = $names->get($code)['name'] ?? $code;
            $text = trim((string) $value);

            if (! is_numeric($text)) {
                $issues[] = $name.': "'.$text.'" is not a number.';

                continue;
            }

            $number = (float) $text;

            if ($number < Curriculum::minGrade() || $number > Curriculum::maxGrade()) {
                $issues[] = $name.': '.$text.' is outside the '.(int) Curriculum::minGrade()
                    .'–'.(int) Curriculum::maxGrade().' range a final rating may take.';

                continue;
            }

            $grades[] = ['code' => $code, 'name' => $name, 'value' => round($number, 2)];
        }

        if ($issues === [] && $grades === []) {
            $issues[] = 'No ratings were filled in on this row.';
        }

        return [
            'line' => $line,
            'lrn' => $lrn,
            'name' => $student?->fullName() ?? trim((string) ($row[1] ?? '')),
            'student' => $student,
            'student_id' => $student?->id,
            'grades' => $grades,
            'count' => count($grades),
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

    public function gradeCount(): int
    {
        return array_sum(array_map(fn (array $r) => $r['count'], $this->importable()));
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
            'grades' => $this->gradeCount(),

            'subjects' => array_map(fn (array $s) => $s['name'], $this->subjects),

            // Named rather than silently dropped. A heading the parser did not
            // recognise almost always means a column of real grades about to go
            // nowhere, and the adviser is the only one who can say which
            // learning area it was meant to be.
            'unrecognised_columns' => $this->unrecognisedColumns,

            // Not an error: a school may legitimately be importing three
            // subjects this week and the rest next week. Reported so nobody
            // mistakes a partial sheet for a finished one.
            'missing_columns' => $this->missingColumns,

            'rows' => array_map(fn (array $r) => [
                'line' => $r['line'],
                'lrn' => $r['lrn'],
                'name' => $r['name'],
                'count' => $r['count'],
                'issues' => $r['issues'],
                'valid' => $r['valid'],
            ], $this->rows),
        ];
    }

    /* ------------------------------------------------------------------ */

    /** @param  array<int, string>  $columns */
    private static function lrnColumn(array $columns): int
    {
        foreach ($columns as $index => $heading) {
            if (self::key($heading) === 'lrn') {
                return $index;
            }
        }

        return 0;
    }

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

    /** Case, spacing and punctuation removed, so "Araling Panlipunan" matches "ARALING  PANLIPUNAN". */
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
