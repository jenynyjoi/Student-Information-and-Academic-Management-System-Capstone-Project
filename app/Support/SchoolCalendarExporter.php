<?php

namespace App\Support;

use App\Models\SchoolCalendarDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

/**
 * The school year calendar, as the Word document the school actually hands out.
 *
 * **WHY THIS ONE IS GENERATED RATHER THAN FILLED, UNLIKE EVERY OTHER EXPORTER
 * HERE.** `Sf1Exporter`, `Sf5Exporter` and `MasterListExporter` all load a real
 * workbook and write into its cells, because in those cases the form's exact
 * layout *is* the document — a generated lookalike is a different form, and a
 * school finds that out at the worst possible moment.
 *
 * `resources/report/School Calendar.docx` is a different kind of artifact. It
 * ships with no fill points at all — no placeholders, no named slots — and
 * carries two sample month grids (January and February) as an illustration of
 * the intended shape rather than as the shape itself. A school year spans
 * eleven or twelve months, and a day-of-week grid's cell count and starting
 * weekday change every single month, so those grids cannot be filled: they have
 * to be built. What the shipped file IS authoritative about is its wording and
 * its colour key, and both are taken from it directly — see
 * {@see SchoolCalendarDate::TYPE_FILLS}, whose six hex fills were read out of
 * that document rather than chosen here.
 *
 * **IT DEGRADES BY REFUSING.** Same rule as `PdfRenderer` without Chromium and
 * `BackupService` without pg_dump: if a year has nothing on its calendar, this
 * says so and produces nothing, rather than handing over twelve empty grids
 * that look like a finished document somebody forgot to fill in.
 */
class SchoolCalendarExporter
{
    /** Monday-first, matching the template's own M T W T F S S header. */
    private const WEEKDAYS = ['M', 'T', 'W', 'T', 'F', 'S', 'S'];

    private const INK = '1F2937';

    /**
     * @return array{ok: bool, path: ?string, filename: ?string, error: ?string}
     */
    public static function render(string $academicYear, ?string $band = null): array
    {
        $entries = SchoolCalendarDate::query()
            ->forYear($academicYear)
            ->forBand($band)
            // The office's own closures are an internal scheduling fact, not
            // something that belongs on a calendar handed to families.
            ->where('type', '!=', SchoolCalendarDate::TYPE_CLOSURE)
            ->orderBy('date')
            ->get();

        if ($entries->isEmpty()) {
            $for = $band ? ' for '.(SchoolCalendarDate::BANDS[$band] ?? $band) : '';

            return [
                'ok' => false,
                'path' => null,
                'filename' => null,
                'error' => 'There is nothing on the '.$academicYear.' calendar'.$for.' yet. '
                    .'Add the school year dates first — a calendar of empty months is not a document anybody can use.',
            ];
        }

        [$start, $end] = self::yearBounds($entries);

        $word = new PhpWord;
        $word->setDefaultFontName('Calibri');
        $word->setDefaultFontSize(11);

        $section = $word->addSection([
            'marginTop' => 700, 'marginBottom' => 700,
            'marginLeft' => 700, 'marginRight' => 700,
        ]);

        self::addHeading($section, $band, $academicYear);

        /*
         * Walked calendar-year by calendar-year, because that is how the
         * template groups it: a "2026" heading over its months, then a "2027"
         * heading over the rest. A school year running August to June crosses
         * exactly one such boundary.
         */
        foreach (self::calendarYears($start, $end) as $calendarYear) {
            $section->addTextBreak(1);
            $section->addText((string) $calendarYear, ['bold' => true, 'size' => 16, 'color' => self::INK]);

            $months = self::monthsIn($calendarYear, $start, $end);

            self::addEntryTable($section, $entries, $months);
            $section->addTextBreak(1);
            self::addMonthGrids($section, $entries, $months);
        }

        $section->addTextBreak(1);
        self::addColourKey($section);

        $filename = 'MMSC-'.($band ? ucfirst($band) : 'AllLevels')
            .'-Calendar-SY'.str_replace(['/', ' '], '-', $academicYear).'.docx';

        $path = storage_path('app/private/exports/'.$filename);

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        try {
            IOFactory::createWriter($word, 'Word2007')->save($path);
        } catch (\Throwable $e) {
            return [
                'ok' => false, 'path' => null, 'filename' => null,
                'error' => 'The calendar could not be written: '.$e->getMessage(),
            ];
        }

        return ['ok' => true, 'path' => $path, 'filename' => $filename, 'error' => null];
    }

    /* ------------------------------------------------------------------ */

    private static function addHeading(Section $section, ?string $band, string $academicYear): void
    {
        $centre = ['alignment' => Jc::CENTER];

        $section->addText(
            mb_strtoupper(SchoolGovernance::school('name') ?: 'My Messiah School of Cavite, Inc.'),
            ['bold' => true, 'size' => 14, 'color' => self::INK],
            $centre
        );
        $section->addText(
            '"A Christ-Centered School"',
            ['italic' => true, 'size' => 11, 'color' => self::INK],
            $centre
        );
        $section->addText(
            mb_strtoupper($band ? (SchoolCalendarDate::BANDS[$band] ?? $band) : 'All Grade Levels'),
            ['bold' => true, 'size' => 13, 'color' => self::INK],
            $centre
        );
        $section->addText(
            'SCHOOL CALENDAR FOR SY '.$academicYear,
            ['bold' => true, 'size' => 12, 'color' => self::INK],
            $centre
        );
    }

    /**
     * The month / date-range / description table the template prints first.
     *
     * @param  Collection<int, SchoolCalendarDate>  $entries
     * @param  array<int, CarbonImmutable>  $months
     */
    private static function addEntryTable(Section $section, $entries, array $months): void
    {
        $table = $section->addTable([
            'borderSize' => 6, 'borderColor' => 'BFBFBF', 'cellMargin' => 60,
        ]);

        foreach ($months as $month) {
            $inMonth = $entries->filter(
                fn (SchoolCalendarDate $e) => CarbonImmutable::parse($e->date)->isSameMonth($month)
            );

            $table->addRow();
            $table->addCell(10000, ['gridSpan' => 2, 'bgColor' => 'F2F2F2'])
                ->addText($month->format('F'), ['bold' => true, 'size' => 11, 'color' => self::INK]);

            if ($inMonth->isEmpty()) {
                /*
                 * A month with nothing scheduled still prints, blank. The
                 * template shows empty month blocks, so a complete year is the
                 * expected shape rather than a sparse one — and a missing
                 * month reads as an omission rather than a quiet one.
                 */
                $table->addRow();
                $table->addCell(3500)->addText('');
                $table->addCell(6500)->addText('');

                continue;
            }

            foreach ($inMonth as $entry) {
                $label = $entry->label.($entry->grade_band ? ' ('.$entry->bandLabel().')' : '');

                $table->addRow();
                $table->addCell(3500, ['bgColor' => $entry->fillColor()])
                    ->addText($entry->rangeLabel(), ['size' => 10, 'color' => self::INK]);
                $table->addCell(6500)->addText($label, ['size' => 10, 'color' => self::INK]);
            }
        }
    }

    /**
     * One mini month grid per month, with every covered day shaded.
     *
     * This is the half that cannot be templated. A grid's starting weekday and
     * row count change every month, and a multi-day entry shades every day it
     * covers rather than only the first — an enrollment period running a week
     * is one row in the table above and seven shaded cells here.
     *
     * @param  Collection<int, SchoolCalendarDate>  $entries
     * @param  array<int, CarbonImmutable>  $months
     */
    private static function addMonthGrids(Section $section, $entries, array $months): void
    {
        $shaded = self::shadedDays($entries);

        // Three grids across, so a year is a page or two rather than twelve.
        foreach (array_chunk($months, 3) as $row) {
            $holder = $section->addTable(['cellMargin' => 40]);
            $holder->addRow();

            foreach ($row as $month) {
                $cell = $holder->addCell(3300, ['valign' => 'top']);
                $grid = $cell->addTable(['borderSize' => 4, 'borderColor' => 'D0D0D0', 'cellMargin' => 20]);
                self::addOneGrid($grid, $month, $shaded);
            }

            // Pad a short final row so the columns keep their width.
            for ($i = count($row); $i < 3; $i++) {
                $holder->addCell(3300)->addText('');
            }

            $section->addTextBreak(1);
        }
    }

    /** @param  array<string, string>  $shaded  date string => fill */
    private static function addOneGrid(Table $grid, CarbonImmutable $month, array $shaded): void
    {
        $grid->addRow();
        $grid->addCell(2400, ['gridSpan' => 7, 'bgColor' => 'F2F2F2'])
            ->addText(mb_strtoupper($month->format('M Y')), ['bold' => true, 'size' => 9, 'color' => self::INK], ['alignment' => Jc::CENTER]);

        $grid->addRow();

        foreach (self::WEEKDAYS as $day) {
            $grid->addCell(340)->addText($day, ['bold' => true, 'size' => 8, 'color' => self::INK], ['alignment' => Jc::CENTER]);
        }

        $first = $month->startOfMonth();
        $daysInMonth = (int) $month->format('t');

        // dayOfWeekIso has Monday as 1, so the leading blanks are one fewer.
        $lead = $first->dayOfWeekIso - 1;
        $cursor = 1;
        $cells = 0;

        $grid->addRow();

        for ($i = 0; $i < $lead; $i++) {
            $grid->addCell(340)->addText('');
            $cells++;
        }

        while ($cursor <= $daysInMonth) {
            if ($cells === 7) {
                $grid->addRow();
                $cells = 0;
            }

            $date = $first->addDays($cursor - 1)->toDateString();
            $style = isset($shaded[$date]) ? ['bgColor' => $shaded[$date]] : [];

            $grid->addCell(340, $style)
                ->addText((string) $cursor, ['size' => 8, 'color' => self::INK], ['alignment' => Jc::CENTER]);

            $cursor++;
            $cells++;
        }

        while ($cells > 0 && $cells < 7) {
            $grid->addCell(340)->addText('');
            $cells++;
        }
    }

    /**
     * Every day covered by any entry, mapped to its category's fill.
     *
     * Where two entries land on one day the earlier-ordered one wins the cell —
     * a document can shade it only once. That is a limit of the format rather
     * than a decision, and the text table above still lists both.
     *
     * @param  Collection<int, SchoolCalendarDate>  $entries
     * @return array<string, string>
     */
    private static function shadedDays($entries): array
    {
        $out = [];

        foreach ($entries as $entry) {
            foreach ($entry->eachDate() as $day) {
                $key = $day->toDateString();

                if (! isset($out[$key])) {
                    $out[$key] = $entry->fillColor();
                }
            }
        }

        return $out;
    }

    private static function addColourKey(Section $section): void
    {
        $section->addText('Color Key', ['bold' => true, 'size' => 11, 'color' => self::INK]);

        $table = $section->addTable(['cellMargin' => 60]);

        foreach (SchoolCalendarDate::TYPE_FILLS as $type => $fill) {
            if ($type === SchoolCalendarDate::TYPE_CLOSURE) {
                continue;
            }

            $table->addRow();
            $table->addCell(500, ['bgColor' => $fill, 'borderSize' => 4, 'borderColor' => '999999'])->addText('');
            $table->addCell(4000)->addText(SchoolCalendarDate::TYPE_LABELS[$type], ['size' => 10, 'color' => self::INK]);
        }
    }

    /* ------------------------------------------------------------------ */

    /**
     * @param  Collection<int, SchoolCalendarDate>  $entries
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private static function yearBounds($entries): array
    {
        $configured = SchoolCalendar::activeYear();

        if ($configured && $configured->starts_on && $configured->ends_on) {
            return [
                CarbonImmutable::parse($configured->starts_on)->startOfMonth(),
                CarbonImmutable::parse($configured->ends_on)->endOfMonth(),
            ];
        }

        /*
         * Nothing configured in Settings: bound the document by what is
         * actually on the calendar, rather than guessing at a school year
         * nobody has set. Same discipline as WithdrawalCharge quoting nothing
         * without a first day of classes.
         */
        $last = $entries->map(fn (SchoolCalendarDate $e) => $e->endsOn())->max();

        return [
            CarbonImmutable::parse($entries->min('date'))->startOfMonth(),
            CarbonImmutable::parse($last)->endOfMonth(),
        ];
    }

    /** @return array<int, int> */
    private static function calendarYears(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return range((int) $start->format('Y'), (int) $end->format('Y'));
    }

    /** @return array<int, CarbonImmutable> */
    private static function monthsIn(int $calendarYear, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $months = [];
        $cursor = $start->startOfMonth();

        while ($cursor->lessThanOrEqualTo($end)) {
            if ((int) $cursor->format('Y') === $calendarYear) {
                $months[] = $cursor;
            }

            $cursor = $cursor->addMonth();
        }

        return $months;
    }
}
