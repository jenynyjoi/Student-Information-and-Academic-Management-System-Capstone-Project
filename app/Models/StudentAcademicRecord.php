<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One school year in a learner's academic history.
 *
 * Read-only from Student Records. Years before MMSC come from what the family
 * declared at admission and MMSC verified against the SF10; a year at MMSC is
 * written when an approver accepts that year's report card, whose result comes
 * from the subject grades the adviser encoded. Either way the Registrar does
 * not retype a result into this table from the record screen — an academic
 * record that can be edited from the profile page is not a record.
 */
class StudentAcademicRecord extends Model
{
    public const SOURCE_ADMISSION = 'admission';

    public const SOURCE_MMSC = 'mmsc';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'average' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** The EOSY vocabulary, so history reads the same as the current year. */
    public function resultLabel(): ?string
    {
        if (blank($this->eosy_result)) {
            return null;
        }

        return Student::EOSY_LABELS[$this->eosy_result] ?? $this->eosy_result;
    }

    /** @return array{bg: string, fg: string} */
    public function resultColor(): array
    {
        return Student::EOSY_COLORS[$this->eosy_result] ?? ['bg' => '#f1f5f9', 'fg' => '#475569'];
    }
}
