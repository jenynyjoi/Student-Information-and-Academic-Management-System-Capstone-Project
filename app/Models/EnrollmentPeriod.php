<?php

namespace App\Models;

use App\Support\SchoolCalendar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One enrollment window on a school year.
 *
 * **The state is derived on every read, never stored.** A row saying `OPEN`
 * would be wrong the morning the window closes, and keeping it true would need
 * a scheduled job whose only purpose is to fix a fact the dates already carry.
 * Same rule the whole system follows for balances, clearance counters and
 * overdue library loans.
 *
 * **No money lives here.** The mockup this replaced tied a discount to Early
 * Registration and a surcharge to Late Enrollment. Assessments, discounts and
 * surcharges belong to Accounting; it reads these dates like any other module
 * and decides its own figures. A fee rule configured in Settings would be a
 * peso amount nobody in the office that collects it had agreed.
 */
class EnrollmentPeriod extends Model
{
    public const RESERVATION = 'reservation';

    public const RE_ENROLLMENT = 're_enrollment';

    public const REGULAR = 'regular';

    public const LATE = 'late';

    /** @var array<string, string> */
    public const PERIOD_LABELS = [
        self::RESERVATION => 'Reservation',
        self::RE_ENROLLMENT => 'Re-enrollment',
        self::REGULAR => 'Regular Enrollment',
        self::LATE => 'Late Enrollment',
    ];

    /** @var array<string, string> */
    public const PERIOD_NOTES = [
        self::RESERVATION => 'Continuing families reserve a slot for next year while classes are still running.',
        self::RE_ENROLLMENT => 'Where a family confirms they are returning, and Senior High entrants choose a strand.',
        self::REGULAR => 'The main window for new, transferee and returning applicants.',
        self::LATE => 'After the regular window. Whether anything extra is charged is Accounting\'s decision, not this screen\'s.',
    ];

    public const OPEN = 'open';

    public const SCHEDULED = 'scheduled';

    public const CLOSED = 'closed';

    public const UNSET = 'unset';

    /** @var array<string, array<string, string>> */
    public const STATE_LABELS = [
        self::OPEN => 'OPEN',
        self::SCHEDULED => 'SCHEDULED',
        self::CLOSED => 'CLOSED',
        self::UNSET => 'NOT SET',
    ];

    /** @var array<string, array<string, string>> */
    public const STATE_COLORS = [
        self::OPEN => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::SCHEDULED => ['bg' => '#dbeafe', 'fg' => '#1d4ed8'],
        self::CLOSED => ['bg' => '#f1f5f9', 'fg' => '#64748b'],
        self::UNSET => ['bg' => '#fef3c7', 'fg' => '#a16207'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'opens_on' => 'date',
            'closes_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => SchoolCalendar::forget());
        static::deleted(fn () => SchoolCalendar::forget());
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function label(): string
    {
        return self::PERIOD_LABELS[$this->period_key] ?? $this->period_key;
    }

    /**
     * Where this window stands right now.
     *
     * A window with no dates reads `UNSET` rather than `CLOSED`. The difference
     * matters to the family on the other end: "the school has not opened this
     * yet" and "you have missed it" are different messages, and only one of
     * them is worth telephoning the office about.
     */
    public function state(): string
    {
        if ($this->opens_on === null || $this->closes_on === null) {
            return self::UNSET;
        }

        $today = now()->startOfDay();

        if ($today->lt($this->opens_on->startOfDay())) {
            return self::SCHEDULED;
        }

        return $today->lte($this->closes_on->endOfDay()) ? self::OPEN : self::CLOSED;
    }

    public function isOpen(): bool
    {
        return $this->state() === self::OPEN;
    }

    public function stateLabel(): string
    {
        return self::STATE_LABELS[$this->state()];
    }

    /** @return array<string, string> */
    public function stateColor(): array
    {
        return self::STATE_COLORS[$this->state()];
    }

    /** `Sept 1 – Oct 31, 2027`, or a plain note when the school has set no dates. */
    public function windowLabel(): string
    {
        if ($this->opens_on === null || $this->closes_on === null) {
            return 'No dates set';
        }

        $sameYear = $this->opens_on->year === $this->closes_on->year;

        return $this->opens_on->format($sameYear ? 'M j' : 'M j, Y')
            .' – '.$this->closes_on->format('M j, Y');
    }
}
