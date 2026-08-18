<?php

namespace App\Support;

use App\Models\DocumentRequest;
use App\Models\GuidanceCase;
use App\Models\GuidanceRequirement;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;

/**
 * Whether the Guidance Office can sign a learner off, and why not if not.
 *
 * THE RULE THIS CLASS EXISTS TO ENFORCE: a learner having a guidance record is
 * not a learner with a problem. Routine counseling — however much of it —
 * never becomes an obligation. Only two things do:
 *
 *   - a {@see GuidanceRequirement} that is still outstanding, or
 *   - a {@see GuidanceCase} that is open *and* whose `clearance_impact` says
 *     it bears on clearance
 *
 * A case defaults to `clearance_impact = none`, so blocking is something a
 * counselor decides and records, never something the system infers from the
 * existence of a file. Getting this wrong would mean a child who asked for
 * help quietly failing to get a certificate because they asked for help.
 *
 * FOUR DISPLAYED STATES, NO EXTRA COLUMN. The `student_clearances` row carries
 * the coarse tri-state the other six offices share; the finer distinction is
 * derived by reading it together with the live obligations:
 *
 *   CLEARED          the row says cleared
 *   REQUIREMENT DUE  obligations outstanding (row kept at `uncleared`)
 *   GUIDANCE HOLD    row is `uncleared` with no obligation behind it — a
 *                    deliberate hold a counselor placed
 *   PENDING REVIEW   no row at all; nobody has looked yet
 *
 * `REQUIREMENT DUE` is stored as `uncleared` rather than `pending` on purpose.
 * {@see DocumentClearance} reads `uncleared` as "this office has an unresolved
 * obligation against the learner" and `pending` as "has not answered yet". An
 * unfinished exit interview is the first of those, and recording it as the
 * second would tell a family nothing is owed when something is.
 *
 * Everything here is recomputed live. Resolving the last requirement opens the
 * way to clearance by itself, with no second copy of the fact to keep in step
 * — the same discipline as {@see Student::sf10ReleaseOnHold()} and
 * {@see DocumentRequest::refreshClearance()}.
 */
final class GuidanceClearance
{
    public const DEPARTMENT = 'guidance';

    /* ---- Readiness: what the obligations say, before any sign-off ---- */

    public const READY = 'ready';

    public const REQUIREMENT_DUE = 'requirement_due';

    public const HOLD = 'hold';

    /* ---- The four states actually shown ---- */

    public const STATE_CLEARED = 'cleared';

    public const STATE_PENDING_REVIEW = 'pending_review';

    public const STATE_REQUIREMENT_DUE = 'requirement_due';

    public const STATE_GUIDANCE_HOLD = 'guidance_hold';

    /** @var array<string, string> */
    public const STATE_LABELS = [
        self::STATE_CLEARED => 'Cleared',
        self::STATE_PENDING_REVIEW => 'Pending Review',
        self::STATE_REQUIREMENT_DUE => 'Requirement Due',
        self::STATE_GUIDANCE_HOLD => 'Guidance Hold',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATE_COLORS = [
        self::STATE_CLEARED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::STATE_PENDING_REVIEW => ['bg' => '#f1f5f9', 'fg' => '#475569'],
        self::STATE_REQUIREMENT_DUE => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::STATE_GUIDANCE_HOLD => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ];

    /**
     * Everything standing between this learner and a Guidance sign-off.
     *
     * Returned as a list rather than a boolean so the counselor is told what to
     * settle, and so the administrative reason shown to other offices can be
     * built from real items rather than a generic phrase.
     *
     * Each entry carries only cross-department-safe wording. Nothing here is
     * ever sourced from a counseling session.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function obligations(Student $student): array
    {
        $student->loadMissing(['guidanceCases', 'guidanceRequirements']);

        $items = [];

        foreach ($student->guidanceRequirements as $requirement) {
            if (! self::requirementCounts($requirement)) {
                continue;
            }

            $items[] = [
                'type' => 'requirement',
                'id' => $requirement->id,
                'kind' => $requirement->kind,
                'label' => $requirement->kindLabel(),
                'reason' => $requirement->administrativeReason(),
                'blocking' => true,
                'hours_owed' => $requirement->hoursOwed(),
            ];
        }

        foreach ($student->guidanceCases as $case) {
            if (! $case->blocksClearance()) {
                continue;
            }

            $items[] = [
                'type' => 'case',
                'id' => $case->id,
                'case_no' => $case->case_no,
                'label' => $case->impactLabel(),
                'reason' => $case->administrativeReason(),
                'blocking' => $case->clearance_impact === GuidanceCase::IMPACT_HOLD,
            ];
        }

        return $items;
    }

    /**
     * Whether a requirement counts against clearance right now.
     *
     * The exit interview is only an obligation while the school actually
     * requires one — `mmsc.guidance.require_exit_interview`. A school that
     * does not interview every leaver should not have its clearances held by
     * a task it never intended to create.
     *
     * Service hours are checked on top of status: a requirement marked
     * complete with hours still owed is a contradiction, and the hours win.
     */
    private static function requirementCounts(GuidanceRequirement $requirement): bool
    {
        if ($requirement->kind === GuidanceRequirement::EXIT_INTERVIEW
            && ! config('mmsc.guidance.require_exit_interview', true)) {
            return false;
        }

        if ($requirement->status === GuidanceRequirement::WAIVED) {
            return false;
        }

        if ($requirement->hasHours() && $requirement->hoursOwed() > 0) {
            return true;
        }

        return $requirement->isOutstanding();
    }

    /**
     * What the obligations alone say — before any counselor decision.
     */
    public static function readiness(Student $student): string
    {
        $obligations = self::obligations($student);

        if ($obligations === []) {
            return self::READY;
        }

        // A case explicitly marked `hold` is a stronger statement than an
        // outstanding task, and the counselor should see which they are facing.
        foreach ($obligations as $item) {
            if ($item['type'] === 'case' && $item['blocking']) {
                return self::HOLD;
            }
        }

        return self::REQUIREMENT_DUE;
    }

    /**
     * Whether a sign-off is permitted right now.
     *
     * `require_no_open_case` off turns outstanding obligations into advice
     * rather than a gate — the counselor still sees them, and the override
     * reason is still demanded if that switch is on.
     */
    public static function canClear(Student $student): bool
    {
        if (! config('mmsc.guidance.require_no_open_case', true)) {
            return true;
        }

        return self::readiness($student) === self::READY;
    }

    /**
     * The full picture for one learner: the state, its label, and an
     * administrative reason safe for any office to read.
     *
     * @return array<string, mixed>
     */
    public static function state(Student $student): array
    {
        $row = $student->clearanceFor(self::DEPARTMENT);
        $obligations = self::obligations($student);

        $state = match (true) {
            $row?->status === StudentClearance::CLEARED => self::STATE_CLEARED,
            $obligations !== [] => self::STATE_REQUIREMENT_DUE,
            $row?->status === StudentClearance::UNCLEARED => self::STATE_GUIDANCE_HOLD,
            default => self::STATE_PENDING_REVIEW,
        };

        return [
            'state' => $state,
            'label' => self::STATE_LABELS[$state],
            'bg' => self::STATE_COLORS[$state]['bg'],
            'fg' => self::STATE_COLORS[$state]['fg'],
            'reason' => self::reasonFor($state, $obligations, $row?->reason),
            'obligations' => $obligations,
            'readiness' => self::readiness($student),
            'can_clear' => self::canClear($student),
            'cleared_at' => $row?->status === StudentClearance::CLEARED
                ? $row->updated_at?->format('M d, Y')
                : null,
            'cleared_by' => $row?->status === StudentClearance::CLEARED
                ? $row->updatedBy?->name
                : null,
        ];
    }

    /**
     * The one line another office is shown.
     *
     * Built from obligation wording or from the counselor's own typed hold
     * reason — never from a counseling session, and never a bare "On Hold"
     * with nothing behind it, which sends a family to an office unable to tell
     * them what to do.
     *
     * @param  array<int, array<string, mixed>>  $obligations
     */
    private static function reasonFor(string $state, array $obligations, ?string $storedReason): ?string
    {
        return match ($state) {
            self::STATE_CLEARED => null,
            self::STATE_REQUIREMENT_DUE => collect($obligations)->pluck('reason')->filter()->implode('; '),
            self::STATE_GUIDANCE_HOLD => $storedReason ?: 'Guidance hold — contact the Guidance Office',
            default => 'Awaiting Guidance review',
        };
    }

    /**
     * Bring the shared `student_clearances` row into line with the live
     * obligations. Called after every guidance mutation.
     *
     * Deliberately conservative in one direction: it will place or lift a
     * *requirement-driven* hold on its own, but it never grants clearance.
     * Signing a learner off stays an explicit act by a person — the whole
     * reason the Guidance Office is a signatory rather than a computed flag.
     */
    public static function sync(Student $student, ?User $actor = null): void
    {
        $student->load(['guidanceCases', 'guidanceRequirements', 'clearances']);

        $row = $student->clearanceFor(self::DEPARTMENT);
        $obligations = self::obligations($student);

        // Already cleared and nothing new outstanding: leave the sign-off be.
        if ($row?->status === StudentClearance::CLEARED && $obligations === []) {
            return;
        }

        if ($obligations !== []) {
            self::write(
                $student,
                StudentClearance::UNCLEARED,
                collect($obligations)->pluck('reason')->filter()->implode('; '),
                $actor,
            );

            return;
        }

        // Obligations all settled. A requirement-driven hold lifts itself; a
        // hold a counselor placed by hand does not — that one is theirs to
        // withdraw, on the record.
        if ($row !== null && $row->status === StudentClearance::UNCLEARED && ! self::isManualHold($row)) {
            self::write($student, StudentClearance::PENDING, null, $actor);
        }
    }

    /**
     * A hold placed by a person carries their own typed reason; one this class
     * wrote carries obligation wording it can recognise.
     */
    private static function isManualHold(StudentClearance $row): bool
    {
        $checklist = $row->checklist ?? [];

        return ($checklist['manual_hold'] ?? false) === true;
    }

    /**
     * Raise the exit-interview task for a learner who has filed to leave.
     *
     * Called by the Registrar when a withdrawal is filed. What it creates is a
     * **task**, and the wording everywhere downstream says so: "Exit interview
     * pending". Leaving a school is an ordinary thing families do, and nothing
     * here may present a departing learner as a disciplinary case.
     *
     * Governed by two config switches so a school that does not interview
     * every leaver is not held by a task it never wanted:
     * `require_exit_interview` turns it off entirely, and
     * `exit_interview_required_for` narrows it to particular exit reasons
     * (empty meaning all of them).
     */
    public static function raiseExitInterview(Student $student, ?string $reason = null): ?GuidanceRequirement
    {
        if (! config('mmsc.guidance.require_exit_interview', true)) {
            return null;
        }

        $only = array_values((array) config('mmsc.guidance.exit_interview_required_for', []));

        if ($only !== [] && ! in_array($reason, $only, true)) {
            return null;
        }

        $existing = $student->guidanceRequirements()
            ->where('kind', GuidanceRequirement::EXIT_INTERVIEW)
            ->whereIn('status', [GuidanceRequirement::PENDING, GuidanceRequirement::SCHEDULED])
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $requirement = $student->guidanceRequirements()->create([
            'kind' => GuidanceRequirement::EXIT_INTERVIEW,
            'title' => 'Exit interview'.($reason ? ' — '.$reason : ''),
            'status' => GuidanceRequirement::PENDING,
        ]);

        self::sync($student->fresh(['guidanceCases', 'guidanceRequirements', 'clearances']));

        return $requirement;
    }

    /**
     * Record a Guidance decision on the shared row.
     *
     * `manual_hold` rides in the `checklist` column — the same generic
     * "evidence behind this sign-off" slot the Class Adviser uses — so that a
     * counselor's deliberate hold can be told apart from one this class
     * derived, without a column that would only ever mean something to
     * Guidance.
     */
    public static function write(
        Student $student,
        string $status,
        ?string $reason,
        ?User $actor = null,
        bool $manualHold = false,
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
            'checklist' => $manualHold ? ['manual_hold' => true] : null,
            'updated_by' => $actor?->id,
        ])->save();

        $student->load('clearances');

        return $row;
    }
}
