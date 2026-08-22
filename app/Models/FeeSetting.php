<?php

namespace App\Models;

use App\Support\AdmissionAssessor;
use App\Support\SchoolGovernance;
use App\Support\StudentAssessor;
use Illuminate\Database\Eloquent\Model;

/**
 * What a school year costs — the rates Accounting's assessors read.
 *
 * **CONFIGURATION, NOT ASSESSMENT.** Nothing here bills anybody.
 * {@see AdmissionAssessor} and {@see StudentAssessor}
 * keep every piece of arithmetic and take their numbers from here, which is the
 * same "rates in config, arithmetic in Support" split they already followed —
 * with the rates now editable by the school rather than by a deploy.
 *
 * Admin sets the rate; Accounting decides what any individual learner owes,
 * draws the assessment and takes the money. A fee configured here has quoted
 * nobody anything until a Cashier issues an assessment against it.
 *
 * The three categories mirror the shape `mmsc.fees` already had, so an override
 * slots straight into the existing readers.
 */
class FeeSetting extends Model
{
    public const TUITION = 'tuition';

    public const OTHER_FEES = 'other_fees';

    public const SUBSIDY = 'subsidy';

    /** @var array<string, string> */
    public const CATEGORY_LABELS = [
        self::TUITION => 'Tuition',
        self::OTHER_FEES => 'Other school fees',
        self::SUBSIDY => 'Subsidy / discount',
    ];

    /** @var array<string, string> */
    public const CATEGORY_NOTES = [
        self::TUITION => 'Per grade level, for the whole school year.',
        self::OTHER_FEES => 'Per band — the miscellaneous total a learner in that band pays.',
        self::SUBSIDY => 'What a government subsidy takes off the bill. Not a scholarship the school grants.',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => SchoolGovernance::forget());
        static::deleted(fn () => SchoolGovernance::forget());
    }

    public function categoryLabel(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? $this->category;
    }

    /** `Grade 7`, `Junior High School`, or the subsidy's own name. */
    public function scopeLabel(): string
    {
        if ($this->category === self::OTHER_FEES) {
            return GradeLevelSetting::BAND_LABELS[$this->scope_key] ?? $this->scope_key;
        }

        return $this->scope_key;
    }
}
