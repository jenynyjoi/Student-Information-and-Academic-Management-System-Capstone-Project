<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One physical copy in the library catalog.
 *
 * A row is a *copy*, not a title — that is what an accession number identifies,
 * and it is the distinction the whole module rests on. When a learner loses
 * "the Biology textbook", the school has not lost a title; it has lost
 * accession MMSC-05233, which is the one that can no longer be lent to anybody
 * else and the one whose replacement value is owed.
 */
class LibraryMaterial extends Model
{
    public const AVAILABLE = 'available';

    public const ON_LOAN = 'on_loan';

    public const LOST = 'lost';

    public const DAMAGED = 'damaged';

    public const WITHDRAWN = 'withdrawn';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::AVAILABLE => 'Available',
        self::ON_LOAN => 'On loan',
        self::LOST => 'Lost',
        self::DAMAGED => 'Damaged',
        self::WITHDRAWN => 'Withdrawn from circulation',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::AVAILABLE => ['bg' => '#f0fdf4', 'fg' => '#15803d'],
        self::ON_LOAN => ['bg' => '#eff6ff', 'fg' => '#0d4c8f'],
        self::LOST => ['bg' => '#fef2f2', 'fg' => '#b91c1c'],
        self::DAMAGED => ['bg' => '#fff7ed', 'fg' => '#c2410c'],
        self::WITHDRAWN => ['bg' => '#f1f5f9', 'fg' => '#475569'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'replacement_value' => 'integer',
        ];
    }

    public function loans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Available';
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::AVAILABLE];
    }

    public function isLendable(): bool
    {
        return $this->status === self::AVAILABLE;
    }

    public function displayTitle(): string
    {
        return $this->author ? $this->title.' — '.$this->author : $this->title;
    }

    /** @return array<int, string> */
    public static function categories(): array
    {
        return (array) config('mmsc.library.categories', []);
    }
}
