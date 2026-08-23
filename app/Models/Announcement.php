<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A notice the school publishes, once, to whichever surfaces it names.
 *
 * Replaces four independent fixtures — the Registrar's tab, the Student and
 * Parent portals' invented notices, and the public site's static card — none of
 * which had anything behind them and all of which could disagree.
 */
class Announcement extends Model
{
    /** Where a notice can be published. A set, not a place. */
    public const AUDIENCE_WEBSITE = 'website';

    public const AUDIENCE_FAMILY = 'family';

    public const AUDIENCE_STAFF = 'staff';

    /** @var array<string, string> */
    public const AUDIENCES = [
        self::AUDIENCE_WEBSITE => 'School website',
        self::AUDIENCE_FAMILY => 'Parent & Student Portal',
        self::AUDIENCE_STAFF => 'Staff Bulletin',
    ];

    public const CATEGORY_ENROLLMENT = 'enrollment';

    public const CATEGORY_DEADLINE = 'deadline';

    public const CATEGORY_EVENT = 'school_event';

    public const CATEGORY_HOLIDAY = 'holiday';

    public const CATEGORY_GENERAL = 'general';

    /**
     * ITS OWN SMALL VOCABULARY, DELIBERATELY SEPARATE FROM THE CALENDAR'S.
     *
     * An earlier pass shared one enum between the two, on the reasoning that
     * "Deadline" on one screen should mean the same thing on the other. Seeing
     * the compose screen next to the resolved calendar taxonomy overturned
     * that: the calendar's six categories are a **day-shading** vocabulary,
     * chosen so a school year's grid has a distinct colour per kind of day.
     * The compose screen's five are a **notice-browsing** vocabulary, and
     * `General` is the case that breaks a shared list — a topic-less reminder
     * with no date at all, which has no sensible cell to shade. Forcing them
     * together means either the calendar gets a meaningless "General" colour,
     * or announcements lose "General" and have nowhere to put something like
     * "Reminder on incomplete records."
     *
     * The two stay connected the way the spec settled on regardless: an
     * announcement MAY optionally point at a `SchoolCalendarDate` via
     * `school_calendar_date_id` — "Deadline: PEAC voucher list submission"
     * wants to be both — but neither vocabulary is derived from the other, and
     * composing a notice never creates or requires a calendar entry.
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            self::CATEGORY_ENROLLMENT => 'Enrollment',
            self::CATEGORY_DEADLINE => 'Deadline',
            self::CATEGORY_EVENT => 'School Event',
            self::CATEGORY_HOLIDAY => 'Holiday',
            self::CATEGORY_GENERAL => 'General',
        ];
    }

    /** @return array<string, string> */
    public static function categoryColors(): array
    {
        return [
            self::CATEGORY_ENROLLMENT => '#0d4c8f',
            self::CATEGORY_DEADLINE => '#dc2626',
            self::CATEGORY_EVENT => '#16a34a',
            self::CATEGORY_HOLIDAY => '#a855f7',
            self::CATEGORY_GENERAL => '#64748b',
        ];
    }

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'visibility' => 'array',
            'attachments' => 'array',
            'publish_on' => 'date',
            'show_until' => 'date',
            'pinned' => 'boolean',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function calendarDate(): BelongsTo
    {
        return $this->belongsTo(SchoolCalendarDate::class, 'school_calendar_date_id');
    }

    /* ---------------- derived status ---------------- */

    /**
     * Draft / Scheduled / Published / Expired — computed, never stored.
     *
     * Same discipline `EnrollmentPeriod` follows: a stored status is wrong the
     * morning a window turns over and needs a job whose only purpose is to fix
     * a fact the dates already carry.
     */
    public function status(): string
    {
        if ($this->publish_on === null) {
            return 'draft';
        }

        $today = CarbonImmutable::today();

        if (CarbonImmutable::parse($this->publish_on)->greaterThan($today)) {
            return 'scheduled';
        }

        if ($this->show_until && CarbonImmutable::parse($this->show_until)->lessThan($today)) {
            return 'expired';
        }

        return 'published';
    }

    public function statusLabel(): string
    {
        return [
            'draft' => 'Draft',
            'scheduled' => 'Scheduled',
            'published' => 'Published',
            'expired' => 'Expired',
        ][$this->status()];
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return [
            'draft' => ['bg' => '#f1f5f9', 'fg' => '#475569'],
            'scheduled' => ['bg' => '#fef3c7', 'fg' => '#a16207'],
            'published' => ['bg' => '#dcfce7', 'fg' => '#15803d'],
            'expired' => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        ][$this->status()];
    }

    public function categoryLabel(): string
    {
        return self::categories()[$this->category] ?? $this->category;
    }

    public function reaches(string $audience): bool
    {
        return in_array($audience, (array) ($this->visibility ?? []), true);
    }

    /**
     * The message as HTML.
     *
     * Markdown through Laravel's own renderer — `league/commonmark` is already
     * a dependency, so the bold/italic/bullet subset the compose screen offers
     * needs nothing new. Escaped by default: a notice is typed by a person and
     * rendered to everybody, so raw HTML in it is not something to trust.
     */
    public function messageHtml(): string
    {
        return Str::markdown((string) $this->message, ['html_input' => 'escape']);
    }

    /** A one-line preview for a dashboard widget. */
    public function excerpt(int $length = 140): string
    {
        return Str::limit(trim(strip_tags($this->messageHtml())), $length);
    }

    /* ---------------- scopes ---------------- */

    /**
     * Live for a given audience right now.
     *
     * A notice with no `publish_on` is a draft and reaches nobody, whatever its
     * visibility says — which is what makes "save without publishing" safe.
     */
    public function scopeLiveFor(Builder $query, string $audience): Builder
    {
        $today = CarbonImmutable::today()->toDateString();

        return $query
            ->whereNotNull('publish_on')
            ->whereDate('publish_on', '<=', $today)
            ->where(fn (Builder $q) => $q->whereNull('show_until')->orWhereDate('show_until', '>=', $today))
            ->whereJsonContains('visibility', $audience)
            ->orderByDesc('pinned')
            ->orderByDesc('publish_on');
    }
}
