<?php

namespace App\Support;

use App\Models\LibraryAccountability;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;

/**
 * Whether the Library can sign a learner off, and why not if not.
 *
 * Modelled on {@see GuidanceClearance} deliberately — the second and third of
 * the seven offices should not invent two different shapes for the same
 * question — but the obligations it reads are entirely different, and one of
 * them belongs to another office.
 *
 * WHAT COUNTS AS A LIBRARY OBLIGATION:
 *
 *   - a material still in the learner's hands (`library_loans` on `borrowed`),
 *     whether or not it is yet overdue; and
 *   - an outstanding {@see LibraryAccountability} — a lost or damaged copy, or
 *     an overdue charge where the school actually has a fine policy.
 *
 * **A monetary accountability is not the Library's to close.** Its
 * `isOutstanding()` reads the Accounting charge live, so a librarian looking at
 * this screen sees "₱500 unpaid" until the Cashier receipts it and "₱500 paid"
 * the moment they do — with nothing for the librarian to tick and no second
 * copy of the payment status to fall out of step. That is the whole
 * Library → Accounting → Library loop, and it is one method rather than a
 * synchronisation job.
 *
 * FOUR DISPLAYED STATES, NO EXTRA COLUMN — the shared `student_clearances` row
 * carries the coarse tri-state every office shares, and the finer distinction
 * is derived by reading it together with the live obligations:
 *
 *   CLEARED          the row says cleared
 *   REQUIREMENT DUE  obligations outstanding (row kept at `uncleared`)
 *   LIBRARY HOLD     row is `uncleared` with no obligation behind it — a
 *                    deliberate hold a librarian placed
 *   PENDING REVIEW   no row at all; nobody has looked yet
 *
 * `REQUIREMENT DUE` is stored as `uncleared` rather than `pending` for the same
 * reason it is in Guidance: {@see DocumentClearance} reads `uncleared` as "this
 * office has an unresolved obligation" and `pending` as "has not answered yet",
 * and an unreturned textbook is genuinely the first.
 *
 * This is also the office that finally makes {@see Student::sf10ReleaseOnHold()}
 * fire. `mmsc.sf10.release_hold_departments` is Accounting plus Library, and
 * until now neither had a writer — so a private school's Art. XIII right to
 * withhold transfer credentials over an unreturned book existed in the code and
 * could never actually trigger.
 */
final class LibraryClearance
{
    public const DEPARTMENT = 'library';

    /* ---- Readiness: what the obligations say, before any sign-off ---- */

    public const READY = 'ready';

    public const REQUIREMENT_DUE = 'requirement_due';

    /* ---- The four states actually shown ---- */

    public const STATE_CLEARED = 'cleared';

    public const STATE_PENDING_REVIEW = 'pending_review';

    public const STATE_REQUIREMENT_DUE = 'requirement_due';

    public const STATE_LIBRARY_HOLD = 'library_hold';

    /** @var array<string, string> */
    public const STATE_LABELS = [
        self::STATE_CLEARED => 'Cleared',
        self::STATE_PENDING_REVIEW => 'Pending Review',
        self::STATE_REQUIREMENT_DUE => 'Requirement Due',
        self::STATE_LIBRARY_HOLD => 'Library Hold',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATE_COLORS = [
        self::STATE_CLEARED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::STATE_PENDING_REVIEW => ['bg' => '#f1f5f9', 'fg' => '#475569'],
        self::STATE_REQUIREMENT_DUE => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::STATE_LIBRARY_HOLD => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ];

    /**
     * Everything standing between this learner and a Library sign-off.
     *
     * A list rather than a boolean, so the librarian is told what to settle and
     * the reason another office reads is built from real items rather than a
     * generic phrase.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function obligations(Student $student): array
    {
        $student->loadMissing([
            'libraryLoans.material',
            'libraryAccountabilities.assessment.payments',
        ]);

        $items = [];

        foreach ($student->libraryLoans as $loan) {
            if (! $loan->isOutstanding()) {
                continue;
            }

            $overdue = $loan->isOverdue();

            $items[] = [
                'type' => 'loan',
                'id' => $loan->id,
                'kind' => $overdue ? 'overdue' : 'on_loan',
                'label' => $overdue ? 'Overdue item' : 'Material on loan',
                'reason' => ($overdue ? 'Overdue: ' : 'Not yet returned: ')
                    .($loan->material?->title ?? 'library material'),
                'title' => $loan->material?->title,
                'accession_no' => $loan->material?->accession_no,
                'due_at' => $loan->due_at?->format('M d, Y'),
                'days_late' => $loan->daysLate(),
                'monetary' => false,
                'amount' => null,
                'payment_status' => null,
            ];
        }

        foreach ($student->libraryAccountabilities as $item) {
            if (! $item->isOutstanding()) {
                continue;
            }

            $charge = $item->accountingCharge();

            $items[] = [
                'type' => 'accountability',
                'id' => $item->id,
                'reference' => $item->reference,
                'kind' => $item->kind,
                'label' => $item->kindLabel(),
                'reason' => $item->administrativeReason(),
                'title' => $item->loan?->material?->title,
                'monetary' => $charge !== null,
                'amount' => $charge?->amount,
                'balance' => $charge?->balance(),
                'payment_status' => $charge?->status(),
                'payment_label' => $charge?->statusLabel(),
                'charge_reference' => $charge?->reference,
            ];
        }

        return $items;
    }

    /**
     * What the obligations alone say — before any librarian decision.
     */
    public static function readiness(Student $student): string
    {
        return self::obligations($student) === [] ? self::READY : self::REQUIREMENT_DUE;
    }

    /**
     * Whether a sign-off is permitted right now.
     *
     * `require_no_outstanding_items` off turns outstanding items into advice
     * rather than a gate — the librarian still sees every one of them, and
     * Force Clear still demands its reason.
     */
    public static function canClear(Student $student): bool
    {
        if (! config('mmsc.library.require_no_outstanding_items', true)) {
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
            $obligations !== [] => self::STATE_REQUIREMENT_DUE,
            $row?->status === StudentClearance::UNCLEARED => self::STATE_LIBRARY_HOLD,
            default => self::STATE_PENDING_REVIEW,
        };

        $monetary = array_values(array_filter($obligations, fn (array $o) => $o['monetary'] === true));

        return [
            'state' => $state,
            'label' => self::STATE_LABELS[$state],
            'bg' => self::STATE_COLORS[$state]['bg'],
            'fg' => self::STATE_COLORS[$state]['fg'],
            'reason' => self::reasonFor($state, $obligations, $row?->reason),
            'obligations' => $obligations,
            'readiness' => self::readiness($student),
            'can_clear' => self::canClear($student),

            // What the librarian is waiting on somebody else for. Surfaced
            // separately because it is the one part of their own clearance
            // they cannot act on, and a screen that does not say so invites
            // them to go looking for a button that should not exist.
            'awaiting_accounting' => $monetary !== [],
            'amount_outstanding' => array_sum(array_map(
                fn (array $o) => (int) ($o['balance'] ?? 0),
                $monetary,
            )),

            'cleared_at' => $row?->status === StudentClearance::CLEARED
                ? $row->updated_at?->format('M d, Y')
                : null,
            'cleared_by' => $row?->status === StudentClearance::CLEARED
                ? $row->updatedBy?->name
                : null,
            'checklist' => self::checklist($obligations),
        ];
    }

    /**
     * The three ticks the confirm dialog shows.
     *
     * Derived, never stored and never editable — unlike the Class Adviser's
     * checklist, which records a judgement the adviser makes. Here each line is
     * a fact the system can check for itself, and letting a librarian tick
     * "all materials returned" over an outstanding loan would be recording
     * something untrue.
     *
     * @param  array<int, array<string, mixed>>  $obligations
     * @return array<int, array<string, mixed>>
     */
    private static function checklist(array $obligations): array
    {
        $loans = array_filter($obligations, fn (array $o) => $o['type'] === 'loan');
        $items = array_filter(
            $obligations,
            fn (array $o) => $o['type'] === 'accountability'
                && in_array($o['kind'], [LibraryAccountability::KIND_LOST, LibraryAccountability::KIND_DAMAGED], true),
        );
        $money = array_filter($obligations, fn (array $o) => $o['monetary'] === true);

        return [
            [
                'key' => 'materials_returned',
                'label' => 'All library materials returned',
                'done' => $loans === [],
                'owner' => 'library',
            ],
            [
                'key' => 'lost_damaged_resolved',
                'label' => 'Lost or damaged materials resolved',
                'done' => $items === [],
                'owner' => 'library',
            ],
            [
                'key' => 'accountabilities_settled',
                'label' => 'Library accountabilities settled',
                'done' => $money === [],
                // Named so the screen can say who the librarian is waiting on.
                'owner' => 'accounting',
            ],
        ];
    }

    /**
     * The one line another office is shown.
     *
     * @param  array<int, array<string, mixed>>  $obligations
     */
    private static function reasonFor(string $state, array $obligations, ?string $storedReason): ?string
    {
        return match ($state) {
            self::STATE_CLEARED => null,
            self::STATE_REQUIREMENT_DUE => collect($obligations)->pluck('reason')->filter()->implode('; '),
            self::STATE_LIBRARY_HOLD => $storedReason ?: 'Library hold — contact the Library',
            default => 'Awaiting Library review',
        };
    }

    /**
     * Bring the shared `student_clearances` row into line with the live
     * obligations. Called after every library mutation — **and after every
     * Accounting payment against a library charge**, which is what makes the
     * spec's "payment recorded → clearance updates" loop real rather than a
     * thing the librarian has to remember to do.
     *
     * Conservative in one direction, exactly as Guidance is: it places and
     * lifts *obligation-driven* holds by itself, and never grants clearance.
     * Signing a learner off stays a person's recorded act.
     */
    public static function sync(Student $student, ?User $actor = null): void
    {
        $student->load([
            'libraryLoans.material',
            'libraryAccountabilities.assessment.payments',
            'clearances',
        ]);

        $row = $student->clearanceFor(self::DEPARTMENT);
        $obligations = self::obligations($student);

        // Already signed off and nothing new outstanding: leave it be.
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

        // Everything settled. An obligation-driven hold lifts itself; one a
        // librarian placed by hand does not — that is theirs to withdraw, on
        // the record.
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
     * Record a Library decision on the shared row.
     *
     * `manual_hold` rides in the generic `checklist` column — the same slot the
     * Class Adviser stores their ticked items in and Guidance stores its own
     * flag in — so a deliberate hold can be told apart from a derived one
     * without a column that would only ever mean something here.
     */
    public static function write(
        Student $student,
        string $status,
        ?string $reason,
        ?User $actor = null,
        bool $manualHold = false,
        ?string $forceReason = null,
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
        } elseif ($forceReason !== null) {
            // The bypass is kept with the sign-off it justifies, for the same
            // reason the adviser's checklist is: it means nothing detached
            // from the decision it explains.
            $checklist = ['force_cleared' => true, 'force_reason' => $forceReason];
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
