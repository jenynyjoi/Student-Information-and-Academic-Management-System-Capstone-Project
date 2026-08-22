<?php

namespace App\Models;

use App\Support\SchoolGovernance;
use Illuminate\Database\Eloquent\Model;

/**
 * Which grades the school offers, and how large a section of each may be.
 *
 * **Structure only.** Admin says a Grade 7 section may hold up to 40; the
 * Registrar creates the section, names it, attaches the adviser and places the
 * learners. Admin putting individual children into sections is precisely the
 * separation of duties this split exists to preserve.
 *
 * MMSC runs Grade 1 to Grade 12 and has no Kinder — the same range the
 * sectioning form, the import validator and the School Head's Elementary scope
 * already use.
 */
class GradeLevelSetting extends Model
{
    public const ELEM = 'elem';

    public const JHS = 'jhs';

    public const SHS = 'shs';

    /** @var array<string, string> */
    public const BAND_LABELS = [
        self::ELEM => 'Elementary',
        self::JHS => 'Junior High School',
        self::SHS => 'Senior High School',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_offered' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => SchoolGovernance::forget());
        static::deleted(fn () => SchoolGovernance::forget());
    }

    public function bandLabel(): string
    {
        return self::BAND_LABELS[$this->band] ?? $this->band;
    }

    /** Which band a grade belongs to, derived from its number. */
    public static function bandFor(string $gradeLevel): string
    {
        $n = (int) filter_var($gradeLevel, FILTER_SANITIZE_NUMBER_INT);

        return match (true) {
            $n >= 11 => self::SHS,
            $n >= 7 => self::JHS,
            default => self::ELEM,
        };
    }

    /**
     * Grade 1 to Grade 12, in order. The canonical list — no Kinder.
     *
     * @return array<int, string>
     */
    public static function allGrades(): array
    {
        return collect(range(1, 12))->map(fn (int $n) => 'Grade '.$n)->all();
    }
}
