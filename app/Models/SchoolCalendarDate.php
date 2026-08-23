<?php

namespace App\Models;

use App\Support\OnsiteScheduler;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The school calendar — one table, several entrances.
 *
 * It began life as the onsite-scheduling blackout list and is still that: the
 * "Manage school calendar" panel inside the admission onsite modal writes here,
 * `OnsiteScheduler` reads here, and neither changed. What it now also holds is
 * the rest of the school's year — examinations, graduation, enrollment periods,
 * the first day of a term — because the alternative was a second calendar
 * table, which is the bug the discarded `$calEvents` fixture already was.
 *
 * **NOT EVERY ENTRY IS A BLACKOUT, AND THAT DISTINCTION IS LOAD-BEARING.**
 * Expanding this table naively would have closed the Registrar's onsite
 * scheduling on every examination day and graduation in the year, because
 * `OnsiteScheduler` read the whole table unfiltered. {@see BLOCKING_TYPES} is
 * what the scheduler reads now: the office is shut on a holiday, and open —
 * taking appointments — on an exam day.
 */
class SchoolCalendarDate extends Model
{
    /*
     * The six categories the school's own Word template prints, taken from its
     * colour key rather than invented here — that document is the deliverable,
     * so its vocabulary is the real one. `registrar_closure` is the seventh and
     * is deliberately internal: it exists to block an appointment slot, and a
     * prospective family reading a public calendar has no use for it.
     */
    public const TYPE_HOLIDAY = 'holiday';

    public const TYPE_SCHOOL_HOLIDAY = 'school_holiday';

    public const TYPE_EXAMINATION = 'examination_day';

    public const TYPE_ENROLLMENT = 'enrollment_period';

    public const TYPE_GRADUATION = 'graduation';

    public const TYPE_FIRST_DAY = 'first_day_of_term';

    public const TYPE_CLOSURE = 'registrar_closure';

    /** @var array<string, string> */
    public const TYPE_LABELS = [
        self::TYPE_HOLIDAY => 'Holiday',
        self::TYPE_SCHOOL_HOLIDAY => 'School Holiday',
        self::TYPE_EXAMINATION => 'Examination Day',
        self::TYPE_ENROLLMENT => 'Enrollment Period',
        self::TYPE_GRADUATION => 'Graduation',
        self::TYPE_FIRST_DAY => 'First Day of Term',
        self::TYPE_CLOSURE => 'Registrar Closure',
    ];

    /**
     * Cell fills, read out of the template's own colour key.
     *
     * Kept beside the labels so the exporter, the portal legend and the
     * document cannot drift into three different greens.
     *
     * @var array<string, string>
     */
    public const TYPE_FILLS = [
        self::TYPE_HOLIDAY => 'FF7D7D',
        self::TYPE_SCHOOL_HOLIDAY => 'A5C9EB',
        self::TYPE_EXAMINATION => '8DD873',
        self::TYPE_ENROLLMENT => 'E59EDC',
        self::TYPE_GRADUATION => 'F1A983',
        self::TYPE_FIRST_DAY => '998FFB',
        self::TYPE_CLOSURE => 'D9D9D9',
    ];

    /**
     * The types that actually close the Registrar's office.
     *
     * The school is shut on a holiday; it is open on an examination day and on
     * a graduation, and enrollment periods are precisely when the office is
     * busiest. Reading the whole table as blackout — which is what happened
     * before this list existed — would have made an admission appointment
     * unschedulable across most of the year.
     *
     * @var array<int, string>
     */
    public const BLOCKING_TYPES = [
        self::TYPE_HOLIDAY,
        self::TYPE_SCHOOL_HOLIDAY,
        self::TYPE_CLOSURE,
    ];

    /** Bands an entry can be scoped to. Null means every band. */
    public const BANDS = [
        'elementary' => 'Elementary',
        'jhs' => 'Junior High School',
        'shs' => 'Senior High School',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'ends_on' => 'date',
            'is_public' => 'boolean',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function label(): string
    {
        return (string) $this->label;
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    public function fillColor(): string
    {
        return self::TYPE_FILLS[$this->type] ?? 'D9D9D9';
    }

    public function bandLabel(): string
    {
        return $this->grade_band ? (self::BANDS[$this->grade_band] ?? $this->grade_band) : 'All grade levels';
    }

    /** The last day this entry covers — itself, unless it is a range. */
    public function endsOn(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->ends_on ?: $this->date);
    }

    /** Every date this entry covers, inclusive. */
    public function eachDate(): \Generator
    {
        $cursor = CarbonImmutable::parse($this->date);
        $end = $this->endsOn();

        while ($cursor->lessThanOrEqualTo($end)) {
            yield $cursor;
            $cursor = $cursor->addDay();
        }
    }

    /** `June 23 – 28`, or `Feb 6` for a single day — the template's own style. */
    public function rangeLabel(): string
    {
        $start = CarbonImmutable::parse($this->date);
        $end = $this->endsOn();

        if ($start->isSameDay($end)) {
            return $start->format('F j');
        }

        return $start->isSameMonth($end)
            ? $start->format('F j').' – '.$end->format('j')
            : $start->format('F j').' – '.$end->format('F j');
    }

    /**
     * Entries that apply to a band.
     *
     * An entry with no band applies to every one of them, so it is always
     * included — the nullable-means-universal rule this column was added under.
     */
    public function scopeForBand(Builder $query, ?string $band): Builder
    {
        if ($band === null) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q->whereNull('grade_band')->orWhere('grade_band', $band));
    }

    public function scopeForYear(Builder $query, ?string $year): Builder
    {
        return $year === null ? $query : $query->where('academic_year', $year);
    }

    /**
     * The scheduler holds this table for the life of a request, so any change
     * to it has to say so — otherwise a Registrar who adds a closure and then
     * schedules against it in the same request is answered from a set taken
     * before their own edit.
     */
    protected static function booted(): void
    {
        static::saved(fn () => OnsiteScheduler::forgetCalendar());
        static::deleted(fn () => OnsiteScheduler::forgetCalendar());
    }
}
