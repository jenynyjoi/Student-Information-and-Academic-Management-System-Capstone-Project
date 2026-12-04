<?php

namespace App\Models;

use App\Support\OnsiteScheduler;
use App\Support\PromotionRollover;
use App\Support\SchoolCalendar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A school year, its term boundaries and its end-of-year window.
 *
 * The one row marked {@see ACTIVE} is what the rest of the system means by
 * "this school year" — {@see SchoolCalendar} resolves it and every module reads
 * it from there rather than from here.
 *
 * **Three statuses, not four.** An EOSY_CLOSING state was considered and left
 * out: end-of-year already has a workflow of its own in `enrollment_candidates`
 * and the Year-End & Rollover screen, and a second school-wide mode would be
 * one more thing every screen has to understand in order to render correctly.
 * The EOSY *dates* below say when that work happens; they lock nothing.
 */
class SchoolYear extends Model
{
    public const PLANNING = 'planning';

    public const ACTIVE = 'active';

    public const CLOSED = 'closed';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::PLANNING => 'Planning',
        self::ACTIVE => 'Active',
        self::CLOSED => 'Closed',
    ];

    /** @var array<string, array<string, string>> */
    public const STATUS_COLORS = [
        self::PLANNING => ['bg' => '#dbeafe', 'fg' => '#1d4ed8'],
        self::ACTIVE => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::CLOSED => ['bg' => '#f1f5f9', 'fg' => '#64748b'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'term_1_ends_on' => 'date',
            'term_2_ends_on' => 'date',
            'eosy_starts_on' => 'date',
            'eosy_ends_on' => 'date',
            'onsite_starts_on' => 'date',
            'onsite_ends_on' => 'date',
            'onsite_daily_capacity' => 'integer',
            'onsite_working_days' => 'array',
            'onsite_min_lead_days' => 'integer',
            'onsite_date_choices' => 'integer',
        ];
    }

    /**
     * Any write here changes a rule the whole application reads, so the cached
     * copy has to go with it. Same discipline as the onsite scheduler's
     * calendar cache: the model invalidates it rather than every caller
     * remembering to.
     */
    protected static function booted(): void
    {
        static::saved(function (): void {
            SchoolCalendar::forget();
            OnsiteScheduler::forgetCalendar();
        });
        static::deleted(function (): void {
            SchoolCalendar::forget();
            OnsiteScheduler::forgetCalendar();
        });
    }

    public function periods(): HasMany
    {
        return $this->hasMany(EnrollmentPeriod::class);
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return array<string, string> */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::PLANNING];
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    /**
     * How long the year runs, in school weeks — null unless both ends are set.
     *
     * Counted rather than stored, and shown only when the school has actually
     * given both dates: "41 weeks" against an unset calendar would be a figure
     * the system invented.
     */
    public function weekCount(): ?int
    {
        if ($this->starts_on === null || $this->ends_on === null) {
            return null;
        }

        return max(1, (int) ceil($this->starts_on->diffInDays($this->ends_on) / 7));
    }

    /**
     * The date each term ends. Term 3 ends when the school year does — it is
     * not stored separately, because two copies of one boundary eventually
     * disagree.
     *
     * @return array<string, ?Carbon>
     */
    public function termBoundaries(): array
    {
        return [
            'term1' => $this->term_1_ends_on,
            'term2' => $this->term_2_ends_on,
            'term3' => $this->ends_on,
        ];
    }

    /** Whether the school has given enough dates for the term to be derived. */
    public function hasTermCalendar(): bool
    {
        return $this->term_1_ends_on !== null && $this->term_2_ends_on !== null;
    }

    /**
     * The next school year's label, derived from this one — `2026-2027` becomes
     * `2027-2028`. Same derivation {@see PromotionRollover} uses,
     * so the year Settings offers to create and the year the rollover targets
     * cannot differ.
     */
    public function nextAcademicYear(): string
    {
        return self::nextOf($this->academic_year);
    }

    public static function nextOf(string $academicYear): string
    {
        [$start] = array_pad(explode('-', $academicYear), 2, null);
        $start = (int) $start;

        return $start > 0 ? ($start + 1).'-'.($start + 2) : $academicYear;
    }
}
