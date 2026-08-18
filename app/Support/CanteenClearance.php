<?php

namespace App\Support;

use App\Models\AccountingCharge;
use App\Models\CanteenAccount;
use App\Models\CanteenAdjustmentRequest;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;

/**
 * Whether the Canteen can sign a learner off, and why not if not.
 *
 * Fourth of the seven offices to become real, and modelled on
 * {@see LibraryClearance} and {@see GuidanceClearance} deliberately — three
 * offices answering the same question should not invent three shapes for it.
 *
 * **THIS IS AN MMSC INSTITUTIONAL CLEARANCE, NOT A DepEd ONE.** DepEd's canteen
 * orders govern canteen operations, food safety and financial accountability;
 * whether an unpaid tab holds a learner's exit clearance is the school's own
 * policy. Every user-facing string in this module says so rather than dressing
 * it up as a national requirement — the same care the SF10 release hold takes.
 *
 * TWO RULES THIS CLASS EXISTS TO ENFORCE:
 *
 * **A prepaid credit is never a hold.** A family holding ₱300 of unused credit
 * is owed money by the school, and a clearance screen that read that as a
 * balance would send them to pay a debt that does not exist. `outstanding()`
 * floors at zero, and a test pins it.
 *
 * **The reason is always specific.** The module spec is explicit that a vague
 * "Canteen problem" is not acceptable — a family must know immediately what to
 * settle. So the two holds are named: an outstanding balance quotes the peso
 * figure, and an unresolved transaction names the pending request behind it.
 *
 * FOUR DISPLAYED STATES, NO EXTRA COLUMN — the shared `student_clearances` row
 * carries the tri-state every office shares, read together with the live
 * account:
 *
 *   CLEARED          the row says cleared
 *   BALANCE DUE      money outstanding, or an unresolved request (row at
 *                    `uncleared`)
 *   CANTEEN HOLD     row is `uncleared` with nothing outstanding — a deliberate
 *                    hold somebody placed
 *   PENDING REVIEW   no row at all; nobody has looked
 *
 * `BALANCE DUE` is stored as `uncleared` rather than `pending` for the same
 * reason it is in the other two offices: {@see DocumentClearance} reads
 * `uncleared` as "this office has an unresolved obligation" and `pending` as
 * "has not answered yet", and an unpaid tab is genuinely the first.
 */
final class CanteenClearance
{
    public const DEPARTMENT = 'canteen';

    /* ---- Readiness: what the account alone says ---- */

    public const READY = 'ready';

    public const BALANCE_DUE = 'balance_due';

    /* ---- The four states actually shown ---- */

    public const STATE_CLEARED = 'cleared';

    public const STATE_PENDING_REVIEW = 'pending_review';

    public const STATE_BALANCE_DUE = 'balance_due';

    public const STATE_CANTEEN_HOLD = 'canteen_hold';

    /** @var array<string, string> */
    public const STATE_LABELS = [
        self::STATE_CLEARED => 'Canteen Cleared',
        self::STATE_PENDING_REVIEW => 'Pending Review',
        self::STATE_BALANCE_DUE => 'Balance Due',
        self::STATE_CANTEEN_HOLD => 'Canteen Hold',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATE_COLORS = [
        self::STATE_CLEARED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::STATE_PENDING_REVIEW => ['bg' => '#f1f5f9', 'fg' => '#475569'],
        self::STATE_BALANCE_DUE => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        self::STATE_CANTEEN_HOLD => ['bg' => '#fef3c7', 'fg' => '#a16207'],
    ];

    /**
     * Everything standing between this learner and a Canteen sign-off.
     *
     * A list rather than a boolean so the reason another office reads names the
     * actual thing to settle. Never a bare "Canteen problem".
     *
     * @return array<int, array<string, mixed>>
     */
    public static function obligations(Student $student): array
    {
        $account = self::accountFor($student);

        if ($account === null) {
            return [];
        }

        $items = [];

        $outstanding = $account->outstanding();

        if ($outstanding > 0) {
            $escalated = self::escalatedCharge($student, $account);

            $items[] = [
                'type' => 'balance',
                'id' => $account->id,
                'label' => 'Outstanding canteen balance',
                'reason' => 'Outstanding canteen balance: '.CanteenAccount::peso($outstanding),
                'amount' => $outstanding,
                'escalated' => $escalated !== null,
                'charge_reference' => $escalated?->reference,
                'payment_status' => $escalated?->status(),
                'payment_label' => $escalated?->statusLabel(),
            ];
        }

        /*
         * A request Accounting has not decided is a genuinely unresolved
         * transaction, and the module spec names it as the second hold. Note
         * it stands even at a zero balance: a correction may be about to
         * *raise* one, and clearing over it would sign off a figure nobody has
         * agreed yet.
         */
        foreach ($account->adjustmentRequests as $request) {
            if (! $request->isPending()) {
                continue;
            }

            $items[] = [
                'type' => 'request',
                'id' => $request->id,
                'reference' => $request->reference,
                'label' => 'Unresolved canteen transaction',
                'reason' => 'Unresolved canteen transaction: '.$request->administrativeReason(),
                'amount' => $request->amount,
                'escalated' => false,
                'charge_reference' => null,
                'payment_status' => null,
                'payment_label' => null,
            ];
        }

        return $items;
    }

    public static function readiness(Student $student): string
    {
        return self::obligations($student) === [] ? self::READY : self::BALANCE_DUE;
    }

    /**
     * Whether a sign-off is permitted right now.
     *
     * `require_zero_balance` off turns the balance into advice rather than a
     * gate — the canteen still sees it, and nothing else changes.
     */
    public static function canClear(Student $student): bool
    {
        if (! config('mmsc.canteen.require_zero_balance', true)) {
            return true;
        }

        return self::readiness($student) === self::READY;
    }

    /**
     * The full picture for one learner.
     *
     * @return array<string, mixed>
     */
    public static function state(Student $student): array
    {
        $row = $student->clearanceFor(self::DEPARTMENT);
        $account = self::accountFor($student);
        $obligations = self::obligations($student);

        $state = match (true) {
            $row?->status === StudentClearance::CLEARED => self::STATE_CLEARED,
            $obligations !== [] => self::STATE_BALANCE_DUE,
            $row?->status === StudentClearance::UNCLEARED => self::STATE_CANTEEN_HOLD,
            default => self::STATE_PENDING_REVIEW,
        };

        $outstanding = $account?->outstanding() ?? 0;
        $credit = $account?->credit() ?? 0;

        return [
            'state' => $state,
            'label' => self::STATE_LABELS[$state],
            'bg' => self::STATE_COLORS[$state]['bg'],
            'fg' => self::STATE_COLORS[$state]['fg'],
            'reason' => self::reasonFor($state, $obligations, $row?->reason),
            'obligations' => $obligations,
            'readiness' => self::readiness($student),
            'can_clear' => self::canClear($student),

            'has_account' => $account !== null,
            'balance' => $account?->balance() ?? 0,
            'outstanding' => $outstanding,
            'outstanding_label' => CanteenAccount::peso($outstanding),

            // Surfaced separately and never as a balance. Unused credit is the
            // school's liability to the family, not a debt.
            'credit' => $credit,
            'credit_label' => CanteenAccount::peso($credit),

            'awaiting_accounting' => collect($obligations)->contains(fn (array $o) => ($o['escalated'] ?? false) === true),

            'cleared_at' => $row?->status === StudentClearance::CLEARED
                ? $row->updated_at?->format('M d, Y')
                : null,
            'cleared_by' => $row?->status === StudentClearance::CLEARED
                ? $row->updatedBy?->name
                : null,

            // The clearance reference the sign-off screen records.
            'reference' => $row?->status === StudentClearance::CLEARED
                ? 'CC-'.$row->id
                : null,
        ];
    }

    /**
     * The one line another office is shown. Always specific — never a bare
     * "Canteen problem", which tells a family nothing they can act on.
     *
     * @param  array<int, array<string, mixed>>  $obligations
     */
    private static function reasonFor(string $state, array $obligations, ?string $storedReason): ?string
    {
        return match ($state) {
            self::STATE_CLEARED => null,
            self::STATE_BALANCE_DUE => collect($obligations)->pluck('reason')->filter()->implode('; '),
            self::STATE_CANTEEN_HOLD => $storedReason ?: 'Canteen hold — contact the Canteen Office',
            default => 'Awaiting Canteen review',
        };
    }

    /**
     * The Accounting charge an outstanding balance was escalated into, if the
     * Canteen has escalated it.
     *
     * Matched on `origin`/`origin_id` exactly as a library accountability is,
     * so the shared ledger stays general-purpose rather than growing a column
     * per office that posts into it.
     */
    public static function escalatedCharge(Student $student, ?CanteenAccount $account = null): ?AccountingCharge
    {
        $account ??= self::accountFor($student);

        if ($account === null) {
            return null;
        }

        return AccountingCharge::query()
            ->with('payments')
            ->where('origin', 'canteen')
            ->where('origin_id', $account->id)
            ->whereNull('voided_at')
            ->whereNull('waived_at')
            ->get()
            ->first(fn (AccountingCharge $c) => ! $c->isSettled());
    }

    public static function accountFor(Student $student): ?CanteenAccount
    {
        $student->loadMissing(['canteenAccount.transactions', 'canteenAccount.adjustmentRequests']);

        return $student->canteenAccount;
    }

    /**
     * Bring the shared `student_clearances` row into line with the live
     * account. Called after every canteen mutation — **and after Accounting
     * settles an escalated balance**, which is what makes the spec's
     * "payment recorded → canteen balance updates → clearance opens" loop real
     * rather than something the canteen has to remember to do.
     *
     * Conservative in one direction, exactly as the other two offices are: it
     * places and lifts *balance-driven* holds by itself, and never grants
     * clearance. Signing a learner off stays a person's recorded act — which is
     * why a learner who settles their tab reads Ready for Sign-Off rather than
     * Cleared.
     */
    public static function sync(Student $student, ?User $actor = null): void
    {
        $student->load([
            'canteenAccount.transactions',
            'canteenAccount.adjustmentRequests',
            'clearances',
        ]);

        $row = $student->clearanceFor(self::DEPARTMENT);
        $obligations = self::obligations($student);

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

        if ($row !== null && $row->status === StudentClearance::UNCLEARED && ! self::isManualHold($row)) {
            self::write($student, StudentClearance::PENDING, null, $actor);
        }
    }

    private static function isManualHold(StudentClearance $row): bool
    {
        $checklist = $row->checklist ?? [];

        return ($checklist['manual_hold'] ?? false) === true;
    }

    /**
     * Record a Canteen decision on the shared row.
     *
     * `manual_hold` rides in the generic `checklist` column, the same slot the
     * Class Adviser, Guidance and the Library use, so a deliberate hold is
     * distinguishable from a derived one without a column that would only ever
     * mean something here.
     */
    public static function write(
        Student $student,
        string $status,
        ?string $reason,
        ?User $actor = null,
        bool $manualHold = false,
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

        $checklist = null;

        if ($manualHold) {
            $checklist = ['manual_hold' => true];
        } elseif ($evidence !== null) {
            $checklist = $evidence;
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

    /**
     * Whether this learner still has a pending correction or waiver.
     *
     * Read by the counter as well as the clearance screen: posting more
     * transactions against an account whose figures are under dispute is how
     * the dispute becomes unresolvable.
     */
    public static function pendingRequests(Student $student): int
    {
        $account = self::accountFor($student);

        if ($account === null) {
            return 0;
        }

        return $account->adjustmentRequests
            ->filter(fn (CanteenAdjustmentRequest $r) => $r->isPending())
            ->count();
    }
}
