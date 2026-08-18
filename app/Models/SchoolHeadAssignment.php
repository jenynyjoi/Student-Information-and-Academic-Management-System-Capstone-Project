<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One grade-level band a School Head is responsible for.
 *
 * Additive, and the absence of rows means "everything" rather than "nothing".
 * That is the opposite of how `student_clearances` treats absence, and it is
 * deliberate: silence on a sign-off must never read as consent, but silence on
 * a scope assignment in a school with one Principal must not lock them out of
 * their own portal.
 */
class SchoolHeadAssignment extends Model
{
    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function label(): string
    {
        return (string) (config('mmsc.school_head.scopes.'.$this->scope.'.label') ?? $this->scope);
    }

    /** @return array<int, string> */
    public function levels(): array
    {
        return (array) config('mmsc.school_head.scopes.'.$this->scope.'.levels', []);
    }
}
