<?php

namespace App\Models;

use App\Support\OnsiteScheduler;
use Illuminate\Database\Eloquent\Model;

/**
 * A single blackout date for onsite verification scheduling — a school
 * holiday or an ad hoc Registrar closure. {@see App\Support\OnsiteScheduler}
 * is the only thing that reads this table to decide day availability.
 */
class SchoolCalendarDate extends Model
{
    public const TYPE_HOLIDAY = 'holiday';

    public const TYPE_CLOSURE = 'registrar_closure';

    /** @var array<string, string> */
    public const TYPE_LABELS = [
        self::TYPE_HOLIDAY => 'Holiday',
        self::TYPE_CLOSURE => 'Registrar Closure',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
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
