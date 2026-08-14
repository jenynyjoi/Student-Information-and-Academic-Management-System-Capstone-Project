<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * A family asking to move their child into a different section of the same grade.
 *
 * Only reachable once sectioning is FINALIZED, and that is the whole point of
 * the feature: while sectioning is a draft the Registrar moves learners freely
 * and no request is needed, but publishing the roster is what makes a placement
 * something a family has seen and can object to. From then on a move is a
 * decision with a reason attached, not a silent edit.
 *
 * The grade boundary is not negotiable — {@see Section::accepts()} governs the
 * target the same way it governs a Registrar's own assignment, so a Grade 3
 * learner can never be transferred into a Grade 4 room by this route either.
 */
class SectionTransferRequest extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const STATUS_LABELS = [
        self::PENDING => 'Pending Review',
        self::APPROVED => 'Approved',
        self::REJECTED => 'Rejected',
    ];

    /** A reason short enough to be meaningless helps nobody decide. */
    public const MIN_REASON_LENGTH = 10;

    protected $fillable = [
        'student_id',
        'requested_by',
        'requester_role',
        'requester_name',
        'from_section_id',
        'to_section_id',
        'from_section_label',
        'to_section_label',
        'reason',
        'status',
        'decided_by',
        'decided_at',
        'decision_note',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function fromSection(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'from_section_id');
    }

    public function toSection(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'to_section_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /**
     * Whether this learner may raise a transfer request at all.
     *
     * Four conditions, and the portal shows the failing one rather than simply
     * hiding the button — "your section isn't published yet" and "you already
     * have a request pending" are different answers to the family.
     *
     * @return array{allowed: bool, reason: string|null}
     */
    public static function eligibility(Student $student): array
    {
        if (! in_array($student->enrollment_status, [Student::TEMPORARILY_ENROLLED, Student::OFFICIALLY_ENROLLED], true)) {
            return ['allowed' => false, 'reason' => 'Only an enrolled learner can request a section transfer.'];
        }

        // officialSection() is null while sectioning is a draft, which is the
        // honest answer here: there is no published placement to move from yet.
        if ($student->officialSection() === null) {
            return ['allowed' => false, 'reason' => 'Section assignments for this school year have not been published yet.'];
        }

        if (self::openFor($student) !== null) {
            return ['allowed' => false, 'reason' => 'You already have a section transfer request awaiting review.'];
        }

        if (self::targetsFor($student) === []) {
            return ['allowed' => false, 'reason' => 'There is no other published section at this grade level to transfer into.'];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public static function openFor(Student $student): ?self
    {
        return self::query()
            ->where('student_id', $student->id)
            ->where('status', self::PENDING)
            ->latest('id')
            ->first();
    }

    /**
     * The sections this learner could move to.
     *
     * Same grade and strand, finalized, and not the one they are already in.
     * Capacity is reported but does not filter the list — a full section is
     * still a legitimate ask, and refusing it is the Registrar's call to make
     * with the reason on the record rather than the portal's to make silently.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function targetsFor(Student $student): array
    {
        $current = $student->officialSection();

        return Section::query()
            ->finalized()
            ->withCount('students')
            ->where('academic_year', $student->academic_year)
            ->where('grade_level', $student->grade_level)
            ->where('strand', $student->strand)
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->orderBy('name')
            ->get()
            ->map(fn (Section $s) => [
                'id' => $s->id,
                'label' => $s->displayName(),
                'count' => $s->students_count,
                'capacity' => $s->capacity,
                'full' => $s->students_count >= $s->capacity,
                // "Grade 3 — Jasmin (32/35)", the live badge the Registrar's
                // queue shows so a decision is made against real occupancy.
                'capacity_label' => $s->students_count.'/'.$s->capacity,
            ])
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, self>
     */
    public static function queue(): Collection
    {
        return self::query()
            ->with(['student.section', 'fromSection', 'toSection', 'requester'])
            ->where('status', self::PENDING)
            ->orderBy('created_at')
            ->get();
    }
}
