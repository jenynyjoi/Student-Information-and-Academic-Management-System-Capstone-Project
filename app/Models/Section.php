<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A class section, in one of two states.
 *
 * DRAFT     — the Registrar is still building it. Students move, capacity
 *             changes, advisers change. Nobody outside the Registrar's office
 *             may see it: a placement that is still going to change must not
 *             reach a teacher's class list or a family's portal, because they
 *             will act on it.
 *
 * FINALIZED — the Registrar has said it is official. Only now does it publish
 *             downstream. Changing it afterwards means reopening it, on the
 *             record.
 */
class Section extends Model
{
    public const DRAFT = 'draft';

    public const FINALIZED = 'finalized';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'min_students' => 'integer',
            'is_finalized' => 'boolean',
            'finalized_at' => 'datetime',
        ];
    }

    public function adviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adviser_id');
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Sections that downstream portals are allowed to know about.
     *
     * Every query serving a Teacher, Student or Parent view must go through
     * this scope. It is the single enforcement point for the draft rule —
     * see {@see Student::officialSection()} for the per-learner equivalent.
     */
    public function scopeFinalized(Builder $query): Builder
    {
        return $query->where('is_finalized', true);
    }

    /** "Grade 11 — STEM A", matching the display convention across the Registrar screens. */
    public function displayName(): string
    {
        return $this->grade_level.' — '.$this->name;
    }

    public function statusKey(): string
    {
        return $this->is_finalized ? self::FINALIZED : self::DRAFT;
    }

    public function statusLabel(): string
    {
        return $this->is_finalized ? 'Finalized' : 'Draft';
    }

    public function isFull(): bool
    {
        return $this->students()->count() >= $this->capacity;
    }

    /**
     * The floor this section has to reach before sectioning can be finalized.
     * Per-section when set, otherwise the school-wide figure — one unusual
     * section (a small SHS strand) can carry its own without moving everyone's.
     */
    public function minimumStudents(): int
    {
        return $this->min_students ?? (int) config('mmsc.sectioning.min_students', 20);
    }

    /**
     * Why this section cannot be finalized, or null if it can.
     *
     * Returns the whole picture rather than a boolean, because the Registrar
     * has to decide between auto-balancing, merging and fixing by hand — and
     * "1 / 40, needs 19 more" is what makes that decision possible.
     *
     * @return array<string, mixed>|null
     */
    public function finalizationIssue(): ?array
    {
        $count = $this->students->count();
        $minimum = $this->minimumStudents();

        if ($count >= $minimum) {
            return null;
        }

        return [
            'id' => $this->id,
            'name' => $this->displayName(),
            'count' => $count,
            'capacity' => $this->capacity,
            'minimum' => $minimum,
            'needed' => $minimum - $count,
            'level' => $this->grade_level,
            'strand' => $this->strand,
        ];
    }

    /**
     * Whether a given student belongs in this section at all. Sectioning only
     * ever offers a match within the same grade and strand — a Grade 11 STEM
     * learner cannot be dropped into a Grade 8 section, or an ABM one.
     */
    public function accepts(Student $student): bool
    {
        return $this->grade_level === $student->grade_level
            && $this->strand === $student->strand;
    }
}
