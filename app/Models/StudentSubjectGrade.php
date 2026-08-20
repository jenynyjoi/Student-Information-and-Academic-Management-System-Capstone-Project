<?php

namespace App\Models;

use App\Support\Curriculum;
use App\Support\GradeSheet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One learning area's final rating for one learner in one academic cycle.
 *
 * The row a general average is computed from. Deliberately thin: the arithmetic
 * that reads a whole cycle's worth of these lives in {@see GradeSheet},
 * and the passing mark it is judged against lives in `mmsc.curriculum` — this
 * model holds the fact and nothing else.
 */
class StudentSubjectGrade extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_IMPORT = 'import';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'final_grade' => 'decimal:2',
            'encoded_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function encodedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'encoded_by');
    }

    public function isEncoded(): bool
    {
        return $this->final_grade !== null;
    }

    /**
     * Whether this rating passes.
     *
     * Derived, never stored: the passing mark is school policy and a stored
     * flag would keep answering with the mark that applied the day it was
     * written. Null for a subject with no rating yet — "not passed" and "not
     * marked" are different facts and only one of them is a deficiency.
     */
    public function isPassing(): ?bool
    {
        return $this->final_grade === null
            ? null
            : (float) $this->final_grade >= Curriculum::passingGrade();
    }
}
