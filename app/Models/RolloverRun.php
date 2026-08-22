<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What one year-end rollover created, so a bad run can be undone.
 *
 * **THIS RECORDS DATA, NOT DECISIONS.** The candidacy ids a run produced are
 * kept so a corrupted or duplicated run can be reversed precisely. Reversing
 * removes candidacies that run created and that nobody has since acted on — it
 * never re-decides who was promoted, and it never touches a learner record.
 *
 * That distinction is the whole reason this table exists rather than a "force
 * rollback" button: a technical restore of rows and a re-judgement of a child's
 * academic year are different acts, and only the first belongs to the Super
 * Administrator.
 */
class RolloverRun extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'candidate_ids' => 'array',
            'reversed_at' => 'datetime',
        ];
    }

    public function runBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'run_by');
    }

    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function isReversed(): bool
    {
        return $this->reversed_at !== null;
    }

    /**
     * The candidacies from this run that are still safe to remove.
     *
     * A candidacy the family has confirmed or declined, or that has been
     * enrolled into next year, is left alone: somebody acted on it, so it is a
     * decision and not an artefact of a bad run. Read live rather than from the
     * stored list, because what has happened since is exactly the point.
     *
     * @return Collection<int, EnrollmentCandidate>
     */
    public function reversibleCandidates(): Collection
    {
        $ids = (array) ($this->candidate_ids ?? []);

        if ($ids === []) {
            return collect();
        }

        return EnrollmentCandidate::query()
            ->whereIn('id', $ids)
            ->where('status', EnrollmentCandidate::CANDIDATE)
            ->get();
    }

    /** How many of this run's candidacies somebody has already acted on. */
    public function actedOnCount(): int
    {
        $ids = (array) ($this->candidate_ids ?? []);

        if ($ids === []) {
            return 0;
        }

        return EnrollmentCandidate::query()
            ->whereIn('id', $ids)
            ->where('status', '!=', EnrollmentCandidate::CANDIDATE)
            ->count();
    }

    public static function generateReference(): string
    {
        return DB::transaction(function () {
            $prefix = 'RR-'.now()->format('y').'-';

            $last = static::query()
                ->where('reference', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('reference')
                ->value('reference');

            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
