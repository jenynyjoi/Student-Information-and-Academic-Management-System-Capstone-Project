<?php

namespace App\Support;

use App\Models\Section;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * DepEd School Form 1 (School Register), written into DepEd's own workbook.
 *
 * The template in `resources/deped/` is the form the Division accepts — its
 * column widths, merged header cells, legend and signature blocks are all part
 * of what makes it acceptable. So this fills that file in rather than drawing a
 * spreadsheet that merely contains the same data: a generated lookalike is a
 * different document, and a school that submits one finds out at the worst
 * possible moment.
 *
 * Everything about where the fields live is in {@see CELLS} and the config, so
 * replacing the template with an updated release is a file swap plus, at most,
 * a few coordinates.
 */
final class Sf1Exporter
{
    /**
     * Header cells in the template. The labels sit to the left of each of
     * these; these are the blanks the form leaves to be filled.
     */
    private const HEADER = [
        'school_id' => 'F4',
        'division' => 'N4',
        'district' => 'U4',
        'school_name' => 'F6',
        'school_year' => 'P6',
        'grade_level' => 'U6',
        'section' => 'X6',
    ];

    /** Column for each learner field, on the row for that learner. */
    private const COLUMNS = [
        'lrn' => 'B',
        'name' => 'C',
        'sex' => 'G',
        'birth_date' => 'H',
        'age' => 'I',
        'birth_place' => 'J',
        'mother_tongue' => 'L',
        'ethnic_group' => 'M',
        'religion' => 'N',
        'street' => 'O',
        'barangay' => 'P',
        'city' => 'Q',
        'province' => 'R',
        'father' => 'T',
        'mother' => 'V',
        'guardian' => 'X',
        'relationship' => 'Y',
        'contact' => 'Z',
    ];

    /** The "REGISTERED" tally block under the legend. */
    private const TALLY = ['male' => 'T61', 'female' => 'T62', 'total' => 'T63'];

    /**
     * Populate the template for one section and return the raw .xls bytes.
     *
     * @throws RuntimeException when the template is missing, or the section has
     *                          more learners than the form has rows — both of which are the caller's
     *                          problem to report, not something to silently truncate.
     */
    public static function render(Section $section): string
    {
        $path = (string) config('mmsc.sectioning.sf1_template');

        if (! is_file($path)) {
            throw new RuntimeException("The DepEd SF1 template is missing from {$path}.");
        }

        $book = IOFactory::load($path);
        $sheet = $book->getActiveSheet();

        $roster = ClassRosterPresenter::payload($section);

        self::writeHeader($sheet, $section, $roster);
        self::writeLearners($sheet, $section);
        self::writeTally($sheet, $roster['counts']);

        return self::toBytes($book);
    }

    public static function filename(Section $section): string
    {
        $slug = preg_replace('/[^A-Za-z0-9]+/', '-', $section->displayName());

        return 'SF1-'.trim((string) $slug, '-').'-'.$section->academic_year.'.xls';
    }

    /** @param  array<string, mixed>  $roster */
    private static function writeHeader(Worksheet $sheet, Section $section, array $roster): void
    {
        $values = [
            'school_id' => SchoolGovernance::school('deped_school_id'),
            'division' => SchoolGovernance::school('division'),
            'district' => SchoolGovernance::school('district'),
            'school_name' => SchoolGovernance::school('name'),
            'school_year' => $section->academic_year,
            'grade_level' => $section->grade_level,
            'section' => $section->name,
        ];

        foreach (self::HEADER as $key => $cell) {
            $sheet->setCellValue($cell, (string) ($values[$key] ?? ''));
        }

        // The strand is part of what identifies a Senior High section, and the
        // form has no column of its own for it.
        if (filled($section->strand)) {
            $sheet->setCellValue(self::HEADER['section'], $section->name.' ('.(Strand::normalise($section->strand) ?? $section->strand).')');
        }
    }

    private static function writeLearners(Worksheet $sheet, Section $section): void
    {
        $first = (int) config('mmsc.sectioning.sf1_first_data_row', 10);
        $last = (int) config('mmsc.sectioning.sf1_last_data_row', 58);
        $capacity = $last - $first + 1;

        $learners = self::ordered($section);

        if ($learners->count() > $capacity) {
            throw new RuntimeException(
                "This section has {$learners->count()} learners but the SF1 template has room for {$capacity}. "
                .'Use a continuation sheet, or update the template.'
            );
        }

        foreach ($learners->values() as $i => $student) {
            self::writeLearner($sheet, $first + $i, $student);
        }
    }

    private static function writeLearner(Worksheet $sheet, int $row, Student $student): void
    {
        // DepEd wants "Last Name, First Name, Middle Name" — not the display
        // form we use elsewhere, which appends the suffix after the middle name.
        $name = collect([
            trim(($student->last_name ?? '').' '.($student->suffix ?? '')),
            $student->first_name,
            $student->middle_name,
        ])->filter()->implode(', ');

        $values = [
            'lrn' => $student->lrn,
            'name' => $name,
            'sex' => $student->gender === 'Female' ? 'F' : 'M',
            'birth_date' => $student->date_of_birth?->format('m/d/Y'),
            'age' => self::ageAtFirstFridayOfJune($student),
            'birth_place' => $student->place_of_birth,
            'mother_tongue' => $student->mother_tongue,
            // Now collected at admission, on the walk-in form and by batch
            // import. Still blank for most learners, which is what the form's
            // own instruction asks for when it does not apply.
            'ethnic_group' => $student->ip_ethnic_group,
            'religion' => $student->religion,
            'street' => $student->address_street,
            'barangay' => $student->address_barangay,
            'city' => $student->address_city,
            'province' => $student->address_province,
            'father' => $student->father_name,
            'mother' => $student->mother_name,
            'guardian' => $student->guardian_name,
            'relationship' => $student->guardian_relation,
            'contact' => $student->guardian_mobile,
        ];

        foreach (self::COLUMNS as $key => $column) {
            $value = $values[$key] ?? null;

            if (blank($value)) {
                continue;
            }

            // Explicitly as text: an LRN and a mobile number are identifiers,
            // and Excel will happily turn "09171234567" into 9171234567.
            $sheet->setCellValueExplicit(
                $column.$row,
                (string) $value,
                DataType::TYPE_STRING
            );
        }
    }

    /** @param  array<string, int>  $counts */
    private static function writeTally(Worksheet $sheet, array $counts): void
    {
        $sheet->setCellValue(self::TALLY['male'], $counts['male']);
        $sheet->setCellValue(self::TALLY['female'], $counts['female']);
        $sheet->setCellValue(self::TALLY['total'], $counts['enrolled']);
    }

    /**
     * Males alphabetically, then females alphabetically — the sequence DepEd
     * requires, and the same one {@see ClassRosterPresenter} shows on screen so
     * a learner's number means the same thing in both places.
     *
     * @return Collection<int, Student>
     */
    private static function ordered(Section $section): Collection
    {
        $sorted = $section->students->sortBy(
            fn (Student $s) => mb_strtolower(($s->last_name ?? '').'|'.($s->first_name ?? ''))
        );

        return $sorted->filter(fn (Student $s) => $s->gender !== 'Female')
            ->concat($sorted->filter(fn (Student $s) => $s->gender === 'Female'))
            ->values();
    }

    /**
     * The form asks for age as of the first Friday of June — the official start
     * of the school year, so every learner on the register is aged on the same
     * day rather than on whichever day the form was printed.
     */
    private static function ageAtFirstFridayOfJune(Student $student): ?int
    {
        if ($student->date_of_birth === null) {
            return null;
        }

        $year = (int) (explode('-', (string) $student->academic_year)[0] ?? now()->year);

        $reference = now()->setDate($year, 6, 1)->startOfDay();

        while ($reference->dayOfWeek !== Carbon::FRIDAY) {
            $reference->addDay();
        }

        // Carbon returns a float; the form wants whole years completed.
        return (int) floor($student->date_of_birth->diffInYears($reference));
    }

    private static function toBytes(Spreadsheet $book): string
    {
        $writer = IOFactory::createWriter($book, 'Xls');

        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }
}
