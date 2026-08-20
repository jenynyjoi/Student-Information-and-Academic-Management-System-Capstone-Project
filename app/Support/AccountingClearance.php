<?php

namespace App\Support;

use App\Models\AccountingCharge;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;

/**
 * Whether Accounting can sign a learner off, and why not if not.
 *
 * The last of the seven offices to be wired for real, and modelled deliberately
 * on {@see LibraryClearance} / {@see CanteenClearance} rather than on the
 * mockup it replaces. That mockup was the final survivor of the original shared
 * pattern — an `isCleared(r)` computed default, a bulk `toggleClearance`, and a
 * prorated Section 66 calculator embedded in the sign-off screen — and CLAUDE.md
 * has warned against copying it into anything new since the Library shipped.
 *
 * **ACCOUNTING PUBLISHES ONLY ITS OWN STATUS.** It never decides whether a
 * learner is cleared by the school. It does not know or care whether Guidance,
 * the Library, the Canteen or the Class Adviser have signed; consolidating the
 * six is the Registrar's screen and the seventh signature is the School Head's.
 * Nothing in this class writes a department other than `accounting`.
 *
 * WHAT COUNTS AS AN ACCOUNTING OBLIGATION — everything with a peso figure the
 * school is still owed, from both halves of {@see StudentLedger}:
 *
 *   - an unpaid balance on the learner's finalized annual assessment; and
 *   - an unsettled {@see AccountingCharge} another office raised.
 *
 * A DRAFT ASSESSMENT IS NOT AN OBLIGATION. Holding a learner's clearance over a
 * bill the Cashier has not finished typing would be asserting a debt the school
 * has not issued.
 *
 * "FINANCIALLY CLEARED" IS NOT "HAS PAID EVERYTHING". A learner on an approved
 * arrangement is financially compliant while still carrying a balance, which is
 * why {@see canClear()} reads config rather than testing the balance directly,
 * and why the override path exists and is recorded rather than being a silent
 * default.
 *
 * FOUR DISPLAYED STATES, NO EXTRA COLUMN — the shared `student_clearances` row
 * carries the coarse tri-state, and the finer distinction derives from reading
 * it together with the live balance:
 *
 *   CLEARED           the row says cleared
 *   BALANCE DUE       money outstanding (row kept at `uncleared`)
 *   ACCOUNTING HOLD   row is `uncleared` with nothing outstanding — a
 *                     deliberate hold somebody placed
 *   PENDING REVIEW    no row at all; nobody has looked yet
 *
 * `BALANCE DUE` stores `uncleared` rather than `pending` for the reason it does
 * in every other office: {@see DocumentClearance} reads `uncleared` as "this
 * office has an unresolved obligation" and `pending` as "has not answered yet",
 * and an unpaid tuition balance is unambiguously the first.
 */
final class AccountingClearance
{
    public const DEPARTMENT = 'accounting';

    /* ---- Readiness: what the money says, before any sign-off ---- */

    public const READY = 'ready';

    public const BALANCE_DUE = 'balance_due';

    /* ---- The four states actually shown ---- */

    public const STATE_CLEARED = 'cleared';

    public const STATE_PENDING_REVIEW = 'pending_review';

    public const STATE_BALANCE_DUE = 'balance_due';

    public const STATE_ACCOUNTING_HOLD = 'accounting_hold';

    /** @var array<string, string> */
    public const STATE_LABELS = [
        self::STATE_CLEARED => 'Financially Cleared',
        self::STATE_PENDING_REVIEW => 'Pending Review',
        self::STATE_BALANCE_DUE => 'Balance Due',
        self::STATE_ACCOUNTING_HOLD => 'Accounting Hold',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATE_COLORS = [
        self::STATE_CLEARED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::STATE_PENDING_REVIEW => ['bg' => '#f1f5f9', 'fg' => '#475569'],
        self::STATE_BALANCE_DUE => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::STATE_ACCOUNTING_HOLD => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ];

    /**
     * Everything standing between this learner and an Accounting sign-off.
     *
     * A list rather than a boolean, so the Cashier is told what to collect and
     * the reason another office reads names the actual figure — the same
     * courtesy the Canteen's hold reason gives ("Outstanding canteen balance:
     * ₱250") rather than a vague "Accounting problem".
     *
     * @return array<int, array<string, mixed>>
     */
    public static function obligations(Student $student): array
    {
        $student->loadMissing([
            'assessments.items.allocations.payment',
            'accountingCharges.payments',
        ]);

        $items = [];

        $assessment = $student->currentAssessment();

        // Only a FINALIZED assessment is money owed. A draft is a bill the
        // school has not issued, and holding a clearance over one would assert
        // a debt nobody has agreed.
        if ($assessment?->isLive() && $assessment->balance() > 0) {
            $outstanding = $assessment->payableItems()
                ->reject(fn ($item) => $item->isSettled())
                ->values();

            $items[] = [
                'type' => 'assessment',
                'id' => $assessment->id,
                'label' => 'Unpaid school fees',
                'reason' => 'Outstanding school fees: '
                    .AdmissionPaymentPresenter::peso($assessment->balance()),
                'amount' => $assessment->total(),
                'balance' => $assessment->balance(),
                'plan_label' => $assessment->planLabel(),
                'breakdown' => $outstanding
                    ->map(fn ($item) => [
                        'label' => $item->label,
                        'balance' => $item->balance(),
                        'balance_label' => AdmissionPaymentPresenter::peso($item->balance()),
                    ])
                    ->all(),
            ];
        }

        foreach ($student->accountingCharges as $charge) {
            if ($charge->isSettled()) {
                continue;
            }

            $origin = AccountingCharge::origins()[$charge->origin] ?? ucfirst((string) $charge->origin);

            $items[] = [
                'type' => 'charge',
                'id' => $charge->id,
                'reference' => $charge->reference,
                'origin' => $charge->origin,
                'label' => $origin.' charge',
                'reason' => $origin.' charge unpaid: '
                    .AdmissionPaymentPresenter::peso($charge->balance())
                    .' ('.$charge->description.')',
                'amount' => $charge->amount,
                'balance' => $charge->balance(),
                'breakdown' => [],
            ];
        }

        return $items;
    }

    /** The total the learner still owes, across both sources. */
    public static function amountOutstanding(Student $student): int
    {
        return StudentLedger::balanceFor($student);
    }

    /**
     * What the money alone says — before any Cashier decision.
     */
    public static function readiness(Student $student): string
    {
        return self::obligations($student) === [] ? self::READY : self::BALANCE_DUE;
    }

    /**
     * Whether a sign-off is permitted right now.
     *
     * `require_zero_balance` off turns an outstanding balance into advice
     * rather than a gate — for a school that clears learners on an agreed
     * instalment plan. The Cashier still sees every figure either way, and the
     * override path still demands its reason.
     */
    public static function canClear(Student $student): bool
    {
        if (! config('mmsc.accounting.clearance.require_zero_balance', true)) {
            return true;
        }

        return self::readiness($student) === self::READY;
    }

    /**
     * The full picture for one learner: state, label, and a reason any office
     * may read.
     *
     * @return array<string, mixed>
     */
    public static function state(Student $student): array
    {
        $row = $student->clearanceFor(self::DEPARTMENT);
        $obligations = self::obligations($student);

        $state = match (true) {
            $row?->status === StudentClearance::CLEARED => self::STATE_CLEARED,
            $obligations !== [] => self::STATE_BALANCE_DUE,
            $row?->status === StudentClearance::UNCLEARED => self::STATE_ACCOUNTING_HOLD,
            default => self::STATE_PENDING_REVIEW,
        };

        $outstanding = array_sum(array_map(fn (array $o) => (int) $o['balance'], $obligations));
        $checklist = $row?->checklist ?? [];

        return [
            'state' => $state,
            'label' => self::STATE_LABELS[$state],
            'bg' => self::STATE_COLORS[$state]['bg'],
            'fg' => self::STATE_COLORS[$state]['fg'],
            'reason' => self::reasonFor($state, $obligations, $row?->reason),
            'obligations' => $obligations,
            'readiness' => self::readiness($student),
            'can_clear' => self::canClear($student),

            'amount_outstanding' => $outstanding,
            'amount_outstanding_label' => AdmissionPaymentPresenter::peso($outstanding),

            // Whether signing off right now would be a decision over money
            // still owed — which is what makes the override reason mandatory.
            'needs_override' => $obligations !== []
                && (bool) config('mmsc.accounting.clearance.require_override_reason', true),
            'override_reasons' => array_values(
                (array) config('mmsc.accounting.clearance.override_reasons', [])
            ),

            'cleared_at' => $row?->status === StudentClearance::CLEARED
                ? $row->updated_at?->format('M d, Y')
                : null,
            'cleared_by' => $row?->status === StudentClearance::CLEARED
                ? $row->updatedBy?->name
                : null,

            // Recorded on the row when a sign-off was given over a balance, so
            // the authorisation travels with the decision it justifies rather
            // than living only in the audit log.
            'override_reason' => $checklist['override_reason'] ?? null,
            'override_amount' => $checklist['override_amount'] ?? null,
        ];
    }

    /**
     * The one line another office is shown.
     *
     * Always names the figure. "Accounting pending" tells a Registrar to go and
     * ask; "Outstanding school fees: ₱2,500" tells them what to say to the
     * family — the same rule the Canteen's reason follows.
     *
     * @param  array<int, array<string, mixed>>  $obligations
     */
    private static function reasonFor(string $state, array $obligations, ?string $storedReason): ?string
    {
        return match ($state) {
            self::STATE_CLEARED => null,
            self::STATE_BALANCE_DUE => collect($obligations)->pluck('reason')->filter()->implode('; '),
            self::STATE_ACCOUNTING_HOLD => $storedReason ?: 'Accounting hold — contact the Accounting Office',
            default => 'Awaiting Accounting review',
        };
    }

    /**
     * Bring the shared `student_clearances` row into line with the live money.
     *
     * Called after every payment, waiver, void, assessment change and canteen
     * or library settlement — which is what makes "payment recorded → clearance
     * updates" real rather than something a Cashier has to remember. Resolving
     * the last balance opens the way by itself.
     *
     * Conservative in exactly one direction, as every other office is: it
     * places and lifts *balance-driven* holds on its own and NEVER grants
     * clearance. Signing a learner off stays a person's recorded act — the
     * mockup's "no outstanding balance therefore cleared" default is precisely
     * what this replaces.
     */
    public static function sync(Student $student, ?User $actor = null): void
    {
        $student->load([
            'assessments.items.allocations.payment',
            'accountingCharges.payments',
            'clearances',
        ]);

        $row = $student->clearanceFor(self::DEPARTMENT);
        $obligations = self::obligations($student);

        // Already signed off and nothing new outstanding: leave it be.
        if ($row?->status === StudentClearance::CLEARED && $obligations === []) {
            return;
        }

        if ($obligations !== []) {
            // A sign-off given over a balance stands until somebody withdraws
            // it — that was an authorised decision about money the school knew
            // about, and quietly reversing it here would overrule the person
            // who made it. A NEW charge after the sign-off is a different
            // matter and does move the learner back.
            if ($row?->status === StudentClearance::CLEARED && self::wasOverridden($row)) {
                return;
            }

            self::write(
                $student,
                StudentClearance::UNCLEARED,
                collect($obligations)->pluck('reason')->filter()->implode('; '),
                $actor,
            );

            return;
        }

        // Everything settled. A balance-driven hold lifts itself; one somebody
        // placed by hand does not — that is theirs to withdraw, on the record.
        if ($row !== null && $row->status === StudentClearance::UNCLEARED && ! self::isManualHold($row)) {
            self::write($student, StudentClearance::PENDING, null, $actor);
        }
    }

    private static function isManualHold(StudentClearance $row): bool
    {
        return (($row->checklist ?? [])['manual_hold'] ?? false) === true;
    }

    private static function wasOverridden(StudentClearance $row): bool
    {
        return filled(($row->checklist ?? [])['override_reason'] ?? null);
    }

    /**
     * Record an Accounting decision on the shared row.
     *
     * `manual_hold` and `override_reason` both ride in the generic `checklist`
     * column — the same slot the Class Adviser's ticked items, Guidance's hold
     * flag, the Library's bypass snapshot and the School Head's term all use —
     * so a deliberate hold and an authorised sign-off can each be told apart
     * from a derived one without a column that would only ever mean something
     * here.
     */
    public static function write(
        Student $student,
        string $status,
        ?string $reason,
        ?User $actor = null,
        bool $manualHold = false,
        ?string $overrideReason = null,
        ?int $overrideAmount = null,
    ): StudentClearance {
        $row = StudentClearance::firstOrCreate(
            [
                'student_id' => $student->id,
                'academic_year' => $student->academic_year,
                'department' => self::DEPARTMENT,
            ],
            ['status' => StudentClearance::PENDING],
        );

        $checklist = null;

        if ($manualHold) {
            $checklist = ['manual_hold' => true];
        } elseif ($overrideReason !== null) {
            // The amount is snapshotted with the authorisation: a balance read
            // back months later will have moved, and the question anybody asks
            // afterwards is what it stood at when the decision was made.
            $checklist = [
                'override_reason' => $overrideReason,
                'override_amount' => $overrideAmount,
            ];
        }

        $row->forceFill([
            'status' => $status,
            'reason' => $reason,
            'checklist' => $checklist,
            'updated_by' => $actor?->id,
        ])->save();

        $student->load('clearances');

        return $row;
    }
}
