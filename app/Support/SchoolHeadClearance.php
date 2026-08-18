<?php

namespace App\Support;

use App\Models\ClearanceEscalation;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;

/**
 * The seventh and final signature.
 *
 * Every other office answers "does this learner owe *us* anything?" — the
 * Library reads its loans, the Canteen its balance, Guidance its cases. The
 * School Head asks a different question entirely: **have the other six
 * answered yes?** So this class holds no obligations of its own, and the whole
 * of its readiness is derived from the six preceding rows.
 *
 * SIX PRECEDING OFFICES, ALWAYS. Accounting, Registrar, Canteen, Guidance,
 * Library, Class Adviser. The count is derived from
 * `mmsc.clearance.departments` minus the final signatory rather than written
 * down a second time, because the module spec's §13 is entirely about screens
 * disagreeing on how many offices there are — a page reading "4 of 4 cleared"
 * when there are six is worse than no counter at all.
 *
 * FOUR DISPLAYED STATES, NO EXTRA COLUMN — the same shape the Library, Guidance
 * and Canteen use, so a fifth office does not invent a fifth vocabulary:
 *
 *   CLEARED           the row says cleared, for the cycle currently applicable
 *   READY FOR SIGN-OFF  all six preceding offices cleared; nobody has signed yet
 *   OFFICES PENDING   at least one of the six is not cleared
 *   PENDING REVIEW    six clear, a decision exists, but it belongs to a cycle
 *                     that has passed — a Senior High learner cleared for the
 *                     Term 1 still needs a Term 2 and a Term 3 sign-off
 *
 * **THE SCHOOL HEAD CANNOT CLEAR ANOTHER OFFICE.** There is no method here that
 * writes any department but `school_head`, and no route anywhere that would let
 * one. When a department is stuck, the road forward is that department's own
 * sign-off — helped, where genuinely needed, by an approved
 * {@see ClearanceEscalation}. Approving an exception authorises the department;
 * it never signs on the department's behalf.
 */
final class SchoolHeadClearance
{
    public const DEPARTMENT = 'school_head';

    /* ---- The four states actually shown ---- */

    public const STATE_CLEARED = 'cleared';

    public const STATE_READY = 'ready';

    public const STATE_OFFICES_PENDING = 'offices_pending';

    public const STATE_PENDING_REVIEW = 'pending_review';

    /** @var array<string, string> */
    public const STATE_LABELS = [
        self::STATE_CLEARED => 'Cleared',
        self::STATE_READY => 'Ready for Sign-Off',
        self::STATE_OFFICES_PENDING => 'Offices Pending',
        self::STATE_PENDING_REVIEW => 'Pending Review',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATE_COLORS = [
        self::STATE_CLEARED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::STATE_READY => ['bg' => '#eff6ff', 'fg' => '#0d4c8f'],
        self::STATE_OFFICES_PENDING => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        self::STATE_PENDING_REVIEW => ['bg' => '#f1f5f9', 'fg' => '#475569'],
    ];

    /* ------------------------------------------------------------------
     | The six
     |----------------------------------------------------------------- */

    /**
     * The offices that must sign before this one, in the order the module spec
     * routes them. Derived, never listed twice.
     *
     * @return array<string, string>
     */
    public static function precedingOffices(): array
    {
        $final = (string) config('mmsc.clearance.final_signatory', self::DEPARTMENT);

        return collect(config('mmsc.clearance.departments', []))
            ->reject(fn (string $label, string $key) => $key === $final)
            ->all();
    }

    public static function precedingCount(): int
    {
        return count(self::precedingOffices());
    }

    /**
     * Each preceding office's position on this learner.
     *
     * A missing row is Pending, never Cleared — the rule every office in this
     * system follows, and the reason the School Head's counter can be trusted.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function officeStates(Student $student): array
    {
        return collect(self::precedingOffices())
            ->map(function (string $label, string $key) use ($student) {
                $row = $student->clearanceFor($key);
                $status = $row?->status ?? StudentClearance::PENDING;

                return [
                    'key' => $key,
                    'label' => $label,
                    'status' => $status,
                    'status_label' => StudentClearance::STATUS_LABELS[$status] ?? 'Pending',
                    'cleared' => $status === StudentClearance::CLEARED,

                    // The department's own words for why it is holding. Passed
                    // through untouched: the School Head reading "Outstanding
                    // canteen balance: ₱250" can act on it, where "Canteen
                    // pending" tells them only to go and ask.
                    'reason' => $status === StudentClearance::CLEARED ? null : $row?->reason,
                    'bg' => (StudentClearance::STATUS_COLORS[$status] ?? StudentClearance::STATUS_COLORS[StudentClearance::PENDING])['bg'],
                    'fg' => (StudentClearance::STATUS_COLORS[$status] ?? StudentClearance::STATUS_COLORS[StudentClearance::PENDING])['fg'],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The offices still holding this learner up.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function pendingOffices(Student $student): array
    {
        return array_values(array_filter(
            self::officeStates($student),
            fn (array $o) => ! $o['cleared'],
        ));
    }

    public static function clearedCount(Student $student): int
    {
        return self::precedingCount() - count(self::pendingOffices($student));
    }

    /**
     * Whether the School Head may sign right now.
     *
     * Re-derived server-side on every call. The module spec is explicit that a
     * normal sign-off must not be possible while any required clearance is
     * outstanding, and there is deliberately no override parameter here — the
     * authorised road past a stuck office is an approved escalation, which
     * unblocks the *office*, not this signature.
     */
    public static function canSign(Student $student): bool
    {
        return self::pendingOffices($student) === [];
    }

    /* ------------------------------------------------------------------
     | State
     |----------------------------------------------------------------- */

    /**
     * The full picture for one learner.
     *
     * @return array<string, mixed>
     */
    public static function state(Student $student): array
    {
        $row = $student->clearanceFor(self::DEPARTMENT);
        $offices = self::officeStates($student);
        $pending = array_values(array_filter($offices, fn (array $o) => ! $o['cleared']));
        $cycle = AcademicTerm::cycleFor($student);

        // Which cycle the existing signature was issued for. Recorded in the
        // shared `checklist` slot rather than a column of its own, the same way
        // every other office rides that slot — see write().
        $signedCycle = $row?->checklist['cycle'] ?? null;
        $signedForCurrent = $row?->status === StudentClearance::CLEARED
            && ($signedCycle === null || $signedCycle === $cycle['term']);

        $state = match (true) {
            $signedForCurrent => self::STATE_CLEARED,
            $pending !== [] => self::STATE_OFFICES_PENDING,

            // Six clear but the existing signature belongs to a cycle that has
            // passed. Only reachable for Senior High, where a second term
            // genuinely needs its own sign-off.
            $row?->status === StudentClearance::CLEARED => self::STATE_PENDING_REVIEW,
            default => self::STATE_READY,
        };

        return [
            'state' => $state,
            'label' => self::STATE_LABELS[$state],
            'bg' => self::STATE_COLORS[$state]['bg'],
            'fg' => self::STATE_COLORS[$state]['fg'],

            'offices' => $offices,
            'pending' => $pending,
            'pending_labels' => collect($pending)->pluck('label')->all(),

            // "Held Up At: Accounting, Library" — or "No holds", which the spec
            // asks for by name rather than an empty cell.
            'held_up_at' => $pending === []
                ? 'No holds'
                : collect($pending)->pluck('label')->implode(', '),

            'cleared_count' => self::precedingCount() - count($pending),
            'preceding_count' => self::precedingCount(),

            // The one string §13 is about. Always out of the real number of
            // preceding offices.
            'progress_label' => (self::precedingCount() - count($pending)).' / '.self::precedingCount().' Cleared',

            'can_sign' => $pending === [],
            'reason' => self::reasonFor($state, $pending, $signedCycle, $cycle),

            'cycle' => $cycle,
            'signed_cycle' => $signedCycle,
            'signed_cycle_label' => $signedCycle ? AcademicTerm::label($signedCycle) : null,

            'signed_at' => $row?->status === StudentClearance::CLEARED
                ? $row->updated_at?->format('M d, Y')
                : null,
            'signed_by' => $row?->status === StudentClearance::CLEARED
                ? $row->updatedBy?->name
                : null,
            'reference' => $row?->status === StudentClearance::CLEARED ? 'SH-'.$row->id : null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $pending
     * @param  array<string, mixed>  $cycle
     */
    private static function reasonFor(string $state, array $pending, ?string $signedCycle, array $cycle): ?string
    {
        return match ($state) {
            self::STATE_CLEARED => null,
            self::STATE_OFFICES_PENDING => count($pending).' of '.self::precedingCount()
                .' preceding '.(count($pending) === 1 ? 'office has' : 'offices have')
                .' not cleared: '.collect($pending)->pluck('label')->implode(', '),
            self::STATE_PENDING_REVIEW => 'Signed off for the '.AcademicTerm::label($signedCycle)
                .'. The '.$cycle['label'].' needs its own sign-off.',
            default => 'All '.self::precedingCount().' preceding offices have cleared — awaiting the School Head signature.',
        };
    }

    /* ------------------------------------------------------------------
     | Writing
     |----------------------------------------------------------------- */

    /**
     * Record the School Head's decision on the shared row.
     *
     * Writes exactly one department: `school_head`. The cycle rides in the
     * generic `checklist` column — the same slot the Class Adviser's tickboxes,
     * Guidance's manual-hold flag and the Library's bypass snapshot use — rather
     * than a column that would only ever mean something to this office. That is
     * what makes a Senior High second-term sign-off possible without adding
     * a term dimension to a table six other offices write.
     */
    public static function write(
        Student $student,
        string $status,
        ?string $reason,
        ?User $actor = null,
        ?array $evidence = null,
    ): StudentClearance {
        $row = StudentClearance::firstOrCreate(
            [
                'student_id' => $student->id,
                'academic_year' => $student->academic_year,
                'department' => self::DEPARTMENT,
            ],
            ['status' => StudentClearance::PENDING],
        );

        $row->forceFill([
            'status' => $status,
            'reason' => $reason,
            'checklist' => $evidence,
            'updated_by' => $actor?->id,
        ])->save();

        $student->load('clearances');

        return $row;
    }

    /**
     * Exceptions on this learner that a department has raised and nobody has
     * decided. Shown beside the sign-off, because signing a learner off while an
     * office is still asking about them is how a waiver ends up granted after
     * the clearance it was needed for.
     *
     * @return array<int, ClearanceEscalation>
     */
    public static function openEscalations(Student $student): array
    {
        return $student->escalations
            ->filter(fn (ClearanceEscalation $e) => $e->isPending())
            ->values()
            ->all();
    }
}
