<?php

namespace App\Models;

use App\Support\OnsiteScheduler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnsiteAvailability extends Model
{
    public const AVAILABLE = 'available';

    public const UNAVAILABLE = 'unavailable';

    public const STATUSES = [
        self::AVAILABLE => 'Available',
        self::UNAVAILABLE => 'Unavailable',
    ];

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => OnsiteScheduler::forgetCalendar());
        static::deleted(fn () => OnsiteScheduler::forgetCalendar());
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'max_capacity' => 'integer',
            'working_day_override' => 'boolean',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
