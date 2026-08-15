<?php

namespace App\Support;

use App\Models\Student;
use App\Models\StudentClearance;

/**
 * Whether a particular document may be released to a particular learner.
 *
 * The rule this class exists to enforce is that **each document is checked
 * against its own offices, never all seven**. Checking all seven for
 * everything is one line shorter and quietly wrong: it would make a Certificate
 * of Enrollment — which answers nothing more than "is this child enrolled?" —
 * refusable over an unreturned library book. The per-document lists live in
 * `mmsc.documents.catalog.*.clearance` because they are MMSC institutional
 * policy, not DepEd rules, and a school must be able to change them without
 * touching code.
 *
 * Four office states, and the difference between the middle two is the whole
 * point:
 *
 *   cleared       this office has signed off
 *   pending       this office has not answered yet
 *   on_hold       this office has an unresolved obligation against the learner
 *   not_required  this office has no say over this particular document
 *
 * `not_required` is not `cleared`. An office that was never asked has not
 * approved anything, and a screen that renders the two the same way tells the
 * Registrar that seven offices signed a certificate four of them never saw.
 *
 * Three outcomes compose from those states:
 *
 *   clear    every required office has signed — the request may be processed
 *   waiting  no holds, but at least one office has yet to answer
 *   blocked  at least one required office is Uncleared
 *
 * Note `waiting` is deliberately distinct from `blocked`. A request sitting on
 * unanswered offices has not been refused by anybody, and telling a family
 * their request is "On Hold" when nothing is actually wrong invites them to go
 * settle a debt they do not have. Today — with no clearance module built and
 * therefore every office reading Pending — `waiting` is where nearly every
 * gated request will legitimately rest.
 */
final class DocumentClearance
{
    public const CLEARED = 'cleared';

    public const PENDING = 'pending';

    public const ON_HOLD = 'on_hold';

    public const NOT_REQUIRED = 'not_required';

    public const CLEAR = 'clear';

    public const WAITING = 'waiting';

    public const BLOCKED = 'blocked';

    /**
     * Every office's position on one document for one learner.
     *
     * Returns all seven, so the Registrar can see at a glance which ones this
     * document actually depends on and which are simply not its business —
     * rather than a filtered list that hides the distinction.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function offices(Student $student, string $documentKey): array
    {
        $required = self::requiredOffices($documentKey);
        $rows = $student->clearances->where('academic_year', $student->academic_year);

        return collect(StudentClearance::departments())
            ->map(function (string $label, string $key) use ($required, $rows) {
                if (! in_array($key, $required, true)) {
                    return [
                        'key' => $key,
                        'label' => $label,
                        'state' => self::NOT_REQUIRED,
                        'state_label' => 'Not required',
                        'reason' => null,
                        'required' => false,
                    ];
                }

                $row = $rows->firstWhere('department', $key);

                // No row means Pending, never Cleared — the same rule the rest
                // of the system applies. Silence is not a sign-off.
                $state = match ($row?->status) {
                    StudentClearance::CLEARED => self::CLEARED,
                    StudentClearance::UNCLEARED => self::ON_HOLD,
                    default => self::PENDING,
                };

                return [
                    'key' => $key,
                    'label' => $label,
                    'state' => $state,
                    'state_label' => match ($state) {
                        self::CLEARED => 'Cleared',
                        self::ON_HOLD => 'On hold',
                        default => 'Awaiting sign-off',
                    },
                    'reason' => $row?->reason,
                    'required' => true,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The composed answer: may this document be processed right now?
     *
     * @return array{outcome: string, offices: array<int, array<string, mixed>>, holds: array<int, array<string, mixed>>, waiting: array<int, array<string, mixed>>, required: array<int, string>}
     */
    public static function evaluate(Student $student, string $documentKey): array
    {
        $offices = self::offices($student, $documentKey);

        $holds = array_values(array_filter($offices, fn (array $o) => $o['state'] === self::ON_HOLD));
        $waiting = array_values(array_filter($offices, fn (array $o) => $o['state'] === self::PENDING));

        $outcome = match (true) {
            $holds !== [] => self::BLOCKED,
            $waiting !== [] => self::WAITING,
            default => self::CLEAR,
        };

        return [
            'outcome' => $outcome,
            'offices' => $offices,
            'holds' => $holds,
            'waiting' => $waiting,
            'required' => self::requiredOffices($documentKey),
        ];
    }

    /**
     * The compact form stored on the request itself, so a queue of 200 rows
     * does not re-derive seven offices apiece on every render. Never read as
     * truth — `evaluate()` is re-run before any release — only displayed.
     *
     * @return array<string, mixed>
     */
    public static function snapshot(Student $student, string $documentKey): array
    {
        $result = self::evaluate($student, $documentKey);

        return [
            'outcome' => $result['outcome'],
            'checked_at' => now()->toIso8601String(),
            'holds' => array_map(fn (array $o) => [
                'key' => $o['key'],
                'label' => $o['label'],
                'reason' => $o['reason'],
            ], $result['holds']),
            'waiting' => array_map(fn (array $o) => $o['label'], $result['waiting']),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function requiredOffices(string $documentKey): array
    {
        $offices = config("mmsc.documents.catalog.{$documentKey}.clearance", []);

        // Guard against a config typo silently disabling a gate: an office
        // name that is not one of the seven is dropped rather than quietly
        // treated as an eighth department nothing will ever satisfy.
        return array_values(array_intersect(
            $offices,
            array_keys(StudentClearance::departments())
        ));
    }

    public static function isGated(string $documentKey): bool
    {
        return config("mmsc.documents.catalog.{$documentKey}.gate") === 'clearance';
    }

    /**
     * A one-line explanation for the family. Deliberately says nothing about
     * DepEd — a hold on an MMSC certificate is MMSC's own policy, and dressing
     * it up as a national requirement is both untrue and unanswerable.
     */
    public static function explain(array $evaluation): string
    {
        return match ($evaluation['outcome']) {
            // Something is genuinely owed, and the family is the one who has
            // to act. Say so directly and name the office.
            self::BLOCKED => 'This cannot be released yet. Settle the outstanding item with '
                .self::officeList($evaluation['holds']).' first, and the document is released automatically once '
                .(count($evaluation['holds']) === 1 ? 'that office clears' : 'those offices clear').' this learner.',

            // Nobody has refused anything — the offices simply have not signed
            // yet. Still says plainly that it cannot be released, because that
            // is the question the family is asking, but does not tell them to
            // go and settle a debt that does not exist. Sending a parent to
            // the cashier over an unsigned form is exactly the mistake this
            // wording exists to avoid.
            self::WAITING => 'This cannot be released yet — '.self::officeList($evaluation['waiting'])
                .' '.(count($evaluation['waiting']) === 1 ? 'has' : 'have').' still to sign off. '
                .'Nothing is needed from you; the Registrar is completing the clearance round.',

            default => 'All required clearances are signed.',
        };
    }

    /** @param  array<int, array<string, mixed>>  $offices */
    private static function officeList(array $offices): string
    {
        $labels = array_map(fn (array $o) => $o['label'], $offices);

        if (count($labels) <= 1) {
            return $labels[0] ?? 'the Registrar';
        }

        $last = array_pop($labels);

        return implode(', ', $labels).' and '.$last;
    }
}
