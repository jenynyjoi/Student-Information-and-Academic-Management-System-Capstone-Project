<?php

namespace App\Models;

use App\Support\Strand;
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

    /**
     * "Grade 11 — A STEM", or "Grade 8 — St. Matthew" below Senior High.
     *
     * The one place this string is built, read by every screen that names a
     * section — the sectioning board, the roster, SF1, the adviser and family
     * portals, document requests, the School Head's reports. A school runs
     * several Senior High strands per grade, so the name alone ("A") does not
     * say which class a learner is actually in; the strand acronym answers
     * that everywhere at once rather than being bolted on screen by screen.
     *
     * Below Senior High every section in a grade shares the same (null)
     * strand, so appending one would say nothing and is left off.
     *
     * `Strand::normalise()` rather than the raw column, so a row written
     * before strand codes existed (holding a lowercase slug) still displays
     * the acronym instead of leaking the slug into a name families read.
     */
    public function displayName(): string
    {
        $name = $this->grade_level.' — '.$this->name;
        $strand = Strand::normalise($this->strand);

        return $strand === null ? $name : $name.' '.$strand;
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
    /**
     * Whether this section may hold this learner at all.
     *
     * Grade and strand only — capacity is a separate question with a separate
     * answer, because "wrong class" and "class is full" are different problems
     * and a Registrar needs to be told which one they have.
     *
     * Strands are compared through {@see Strand::matches()} rather than by
     * column: rows written before strand codes existed still hold lowercase
     * slugs, and comparing raw values would refuse a placement that is correct.
     */
    public function accepts(Student $student): bool
    {
        return $this->grade_level === $student->grade_level
            && Strand::matches($this->strand, $student->strand);
    }

    /** Places left before the section is full. Never negative. */
    public function remainingCapacity(): int
    {
        return max(0, (int) $this->capacity - $this->students()->count());
    }

    public function strandLabel(): ?string
    {
        return Strand::normalise($this->strand);
    }

    /**
     * Why this learner cannot join, in words the Registrar can act on — or null
     * when they can.
     *
     * A boolean refusal is the thing that makes a placement screen infuriating:
     * the button is disabled, or the save fails, and nobody says whether the
     * class is full, the strand is wrong, or the board has already been
     * finalized. Every caller reports this string.
     */
    public function rejectionReason(Student $student): ?string
    {
        if ($this->is_finalized) {
            return $this->displayName().' is finalized. Reopen sectioning, or move the learner '
                .'through a Section Transfer request.';
        }

        if ($this->grade_level !== $student->grade_level) {
            return $student->fullName().' is '.$student->grade_level.' and '.$this->displayName()
                .' is a '.$this->grade_level.' section. A learner can only join a section of their own grade.';
        }

        if (! Strand::matches($this->strand, $student->strand)) {
            $learner = Strand::normalise($student->strand);
            $section = $this->strandLabel();

            return $student->fullName().' is '
                .($learner === null ? 'not on a strand' : 'on '.$learner)
                .' and '.$this->displayName().' is '
                .($section === null ? 'a non-strand section' : 'a '.$section.' section').'.';
        }

        if ($this->isFull()) {
            return $this->displayName().' is full — '.$this->students()->count().' of '.$this->capacity
                .' places taken. Raise its capacity limit, or place the learner in another '
                .$this->grade_level.' section.';
        }

        return null;
    }
}
