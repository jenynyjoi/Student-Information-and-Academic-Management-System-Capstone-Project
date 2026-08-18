<?php

namespace App\Support;

use App\Models\LibraryAccountability;
use App\Models\LibraryLoan;
use App\Models\LibraryMaterial;
use App\Models\Student;
use App\Models\StudentClearance;
use Illuminate\Support\Collection;

/**
 * Everything the Library Portal renders, assembled once.
 *
 * Read-only. The only mutable things it describes are loans, accountabilities
 * and the Library's own sign-off — and of those, the money on an accountability
 * is described but never touched: `payment_status` here is Accounting's answer,
 * surfaced so the librarian can see it and pointedly *not* act on it.
 *
 * The Registrar-facing side of all this is a single line on
 * `student_clearances` — see {@see LibraryClearance}. Nothing in this payload
 * reaches the Registrar; a circulation history is the Library's working record,
 * and what another office needs is the clearance result and its reason.
 */
final class LibraryPortalPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(string $academicYear): array
    {
        $students = Student::query()
            ->with([
                'section',
                'libraryLoans.material',
                'libraryAccountabilities.loan.material',
                'libraryAccountabilities.assessment.payments',
                'clearances.updatedBy',
                'withdrawals',
            ])
            ->where('academic_year', $academicYear)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $learners = $students->map(fn (Student $s) => self::learner($s))->values()->all();

        return [
            'academic_year' => $academicYear,
            'learners' => $learners,
            'stats' => self::stats($learners),
            'priority' => self::priority($learners),
            'loans' => self::loans($students),
            'materials' => self::materials(),
            'exit_queue' => self::exitQueue($students),
            'offices' => StudentClearance::departments(),
            'options' => self::options(),
            'policy' => self::policy(),
        ];
    }

    /**
     * One learner, with their standing and everything behind it.
     *
     * @return array<string, mixed>
     */
    public static function learner(Student $student): array
    {
        $clearance = LibraryClearance::state($student);
        $borrowing = LibraryCirculation::borrowingCheck($student);

        $loans = $student->libraryLoans
            ->sortByDesc('borrowed_at')
            ->map(fn (LibraryLoan $l) => self::loanRow($l, $student))
            ->values()
            ->all();

        $items = $student->libraryAccountabilities
            ->sortByDesc('created_at')
            ->map(fn (LibraryAccountability $a) => self::accountabilityRow($a))
            ->values()
            ->all();

        return [
            'id' => $student->id,
            'student_no' => $student->student_no,
            'name' => $student->fullName(),
            'initials' => self::initials($student),
            'lrn' => $student->lrn ?: 'Not yet issued',
            'grade_level' => $student->grade_level,
            'strand' => $student->strand,
            'section' => $student->section?->name,
            'level_label' => trim($student->grade_level.($student->section ? ' — '.$student->section->name : '')),
            'academic_year' => $student->academic_year,
            'student_status' => $student->studentStatusLabel(),

            'clearance' => $clearance,
            'loans' => $loans,
            'accountabilities' => $items,

            'books_out' => count(array_filter($loans, fn (array $l) => $l['outstanding'])),
            'overdue' => count(array_filter($loans, fn (array $l) => $l['state'] === LibraryLoan::STATE_OVERDUE)),
            'open_items' => count(array_filter($items, fn (array $i) => $i['outstanding'])),
            'amount_outstanding' => $clearance['amount_outstanding'],
            'amount_label' => LibraryCirculation::peso($clearance['amount_outstanding'] ?: null),

            'can_borrow' => $borrowing['allowed'],
            'borrow_block_reason' => $borrowing['reason'],
        ];
    }

    /** @return array<string, mixed> */
    private static function loanRow(LibraryLoan $loan, Student $student): array
    {
        $color = $loan->stateColor();

        return [
            'id' => $loan->id,
            'student_id' => $student->id,
            'student_name' => $student->fullName(),
            'student_no' => $student->student_no,
            'level_label' => trim($student->grade_level.($student->section ? ' — '.$student->section->name : '')),
            'accession_no' => $loan->material?->accession_no,
            'title' => $loan->material?->title,
            'author' => $loan->material?->author,
            'borrowed_at' => $loan->borrowed_at?->format('M d, Y'),
            'due_at' => $loan->due_at?->format('M d, Y'),
            'returned_at' => $loan->returned_at?->format('M d, Y'),
            'state' => $loan->state(),
            'state_label' => $loan->stateLabel(),
            'state_bg' => $color['bg'],
            'state_fg' => $color['fg'],
            'days_late' => $loan->daysLate(),
            'outstanding' => $loan->isOutstanding(),
            'remarks' => $loan->remarks,

            // What the desk may still do with it. Derived here so the view
            // never has to re-derive a rule the server also enforces.
            'can_return' => $loan->isOutstanding(),
            'can_declare' => $loan->isOutstanding(),
        ];
    }

    /** @return array<string, mixed> */
    private static function accountabilityRow(LibraryAccountability $item): array
    {
        $charge = $item->accountingCharge();
        $outstanding = $item->isOutstanding();

        return [
            'id' => $item->id,
            'reference' => $item->reference,
            'kind' => $item->kind,
            'kind_label' => $item->kindLabel(),
            'description' => $item->description,
            'details' => $item->details,
            'status' => $item->status,
            'outstanding' => $outstanding,
            'title' => $item->loan?->material?->title,
            'accession_no' => $item->loan?->material?->accession_no,
            'raised_on' => $item->created_at?->format('M d, Y'),
            'resolved_on' => $item->resolved_at?->format('M d, Y'),
            'resolution_reason' => $item->resolution_reason,

            'monetary' => $charge !== null,
            'amount' => $charge?->amount,
            'amount_label' => LibraryCirculation::peso($charge?->amount),
            'paid' => $charge?->amountPaid(),
            'paid_label' => LibraryCirculation::peso($charge?->amountPaid()),
            'balance' => $charge?->balance(),
            'balance_label' => LibraryCirculation::peso($charge?->balance()),
            'payment_status' => $charge?->status(),
            'payment_label' => $charge?->statusLabel(),
            'payment_bg' => $charge?->statusColor()['bg'],
            'payment_fg' => $charge?->statusColor()['fg'],
            'charge_reference' => $charge?->reference,

            /*
             * Whether the *librarian* may close this. False for anything
             * monetary — that answer is Accounting's, and a button here would
             * be the duplicate-ledger mistake the module exists to avoid. The
             * endpoint refuses it too; this only keeps the screen honest.
             */
            'library_may_resolve' => $outstanding && $charge === null,
        ];
    }

    /**
     * The circulation table: every loan on file, newest first.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function loans(Collection $students): array
    {
        return $students
            ->flatMap(fn (Student $s) => $s->libraryLoans->map(fn (LibraryLoan $l) => self::loanRow($l, $s)))
            ->sortByDesc('id')
            ->values()
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private static function materials(): array
    {
        return LibraryMaterial::query()
            ->orderBy('title')
            ->get()
            ->map(fn (LibraryMaterial $m) => [
                'id' => $m->id,
                'accession_no' => $m->accession_no,
                'title' => $m->title,
                'author' => $m->author,
                'category' => $m->category,
                'display' => $m->displayTitle(),
                'replacement_value' => $m->replacement_value,
                'replacement_label' => LibraryCirculation::peso($m->replacement_value),
                'status' => $m->status,
                'status_label' => $m->statusLabel(),
                'status_bg' => $m->statusColor()['bg'],
                'status_fg' => $m->statusColor()['fg'],
                'lendable' => $m->isLendable(),
            ])
            ->values()
            ->all();
    }

    /**
     * Learners on the way out, routed here for a Library sign-off.
     *
     * A withdrawal task is a task. It says nothing about the learner beyond
     * that they are leaving and the Library is one of the offices that has to
     * sign — the same care the exit-interview wording takes in Guidance.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function exitQueue(Collection $students): array
    {
        return $students
            ->filter(fn (Student $s) => $s->pendingWithdrawal() !== null)
            ->map(function (Student $s) {
                $w = $s->pendingWithdrawal();
                $clearance = LibraryClearance::state($s);

                return [
                    'student_id' => $s->id,
                    'name' => $s->fullName(),
                    'student_no' => $s->student_no,
                    'level_label' => trim($s->grade_level.($s->section ? ' — '.$s->section->name : '')),
                    'reason' => $w?->reason,
                    'destination' => $w?->destination_school,
                    'effective' => $w?->effective_date?->format('M d, Y'),
                    'state' => $clearance['state'],
                    'state_label' => $clearance['label'],
                    'state_bg' => $clearance['bg'],
                    'state_fg' => $clearance['fg'],
                    'reason_line' => $clearance['reason'],
                    'signed' => $clearance['state'] === LibraryClearance::STATE_CLEARED,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The six dashboard cards.
     *
     * Counted at request time from the roster, never stored — the same rule
     * every other counter in this system follows, and here it means the "Lost /
     * Damaged" figure cannot drift from the accountabilities behind it.
     *
     * @param  array<int, array<string, mixed>>  $learners
     * @return array<string, int>
     */
    private static function stats(array $learners): array
    {
        $borrowed = 0;
        $overdue = 0;
        $lostDamaged = 0;
        $outstanding = 0;
        $pending = 0;
        $cleared = 0;
        $awaitingAccounting = 0;

        foreach ($learners as $l) {
            $borrowed += $l['books_out'];
            $overdue += $l['overdue'];
            $outstanding += $l['open_items'];

            foreach ($l['accountabilities'] as $a) {
                if ($a['outstanding'] && in_array($a['kind'], [
                    LibraryAccountability::KIND_LOST,
                    LibraryAccountability::KIND_DAMAGED,
                ], true)) {
                    $lostDamaged++;
                }
            }

            if ($l['clearance']['state'] === LibraryClearance::STATE_CLEARED) {
                $cleared++;
            } else {
                $pending++;
            }

            if ($l['clearance']['awaiting_accounting']) {
                $awaitingAccounting++;
            }
        }

        return [
            'currently_borrowed' => $borrowed,
            'overdue' => $overdue,
            'lost_damaged' => $lostDamaged,
            'outstanding_accountabilities' => $outstanding,
            'pending_clearance' => $pending,
            'cleared' => $cleared,
            'awaiting_accounting' => $awaitingAccounting,
        ];
    }

    /**
     * The Priority Action panel. Only real items — an empty list is a common
     * and legitimate answer, and the card says so rather than inventing chores.
     *
     * @param  array<int, array<string, mixed>>  $learners
     * @return array<int, array<string, mixed>>
     */
    private static function priority(array $learners): array
    {
        $stats = self::stats($learners);
        $out = [];

        if ($stats['overdue'] > 0) {
            $out[] = [
                'key' => 'overdue',
                'tone' => 'danger',
                'label' => $stats['overdue'].' overdue '.($stats['overdue'] === 1 ? 'item' : 'items'),
                'note' => 'Past the due date and still out',
                'screen' => 'loans',
                'filter' => 'Overdue',
            ];
        }

        if ($stats['lost_damaged'] > 0) {
            $out[] = [
                'key' => 'lost_damaged',
                'tone' => 'danger',
                'label' => $stats['lost_damaged'].' lost or damaged '.($stats['lost_damaged'] === 1 ? 'item' : 'items'),
                'note' => 'Unresolved material accountabilities',
                'screen' => 'clearance',
                'filter' => 'Requirement Due',
            ];
        }

        if ($stats['awaiting_accounting'] > 0) {
            $out[] = [
                'key' => 'awaiting_accounting',
                'tone' => 'warn',
                'label' => $stats['awaiting_accounting'].' awaiting Accounting',
                // Says plainly that this one is not the librarian's to settle.
                'note' => 'Assessed and posted — the Cashier records the payment',
                'screen' => 'clearance',
                'filter' => 'Requirement Due',
            ];
        }

        if ($stats['pending_clearance'] > 0) {
            $out[] = [
                'key' => 'pending_clearance',
                'tone' => 'warn',
                'label' => $stats['pending_clearance'].' pending library '.($stats['pending_clearance'] === 1 ? 'clearance' : 'clearances'),
                'note' => 'Awaiting the Library sign-off',
                'screen' => 'clearance',
                'filter' => 'Pending',
            ];
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private static function options(): array
    {
        return [
            'categories' => LibraryMaterial::categories(),
            'damage_levels' => (array) config('mmsc.library.damage_levels', []),
            'force_clear_reasons' => (array) config('mmsc.library.force_clear_reasons', []),
            'loan_period_days' => (int) config('mmsc.library.loan_period_days', 7),
            'kinds' => LibraryAccountability::KIND_LABELS,
        ];
    }

    /**
     * The policy switches the screen has to respect, sent to the client so it
     * can render honestly — never so it can decide anything. Every one of these
     * is re-read server-side on the endpoint that acts on it.
     *
     * @return array<string, mixed>
     */
    private static function policy(): array
    {
        $fine = config('mmsc.library.overdue_fine_per_day');

        return [
            'require_no_outstanding_items' => (bool) config('mmsc.library.require_no_outstanding_items', true),
            'require_override_reason' => (bool) config('mmsc.library.require_override_reason', true),
            'block_borrowing_when_outstanding' => (bool) config('mmsc.library.block_borrowing_when_outstanding', true),
            'max_loans_per_learner' => config('mmsc.library.max_loans_per_learner'),
            'loan_period_days' => (int) config('mmsc.library.loan_period_days', 7),

            // Null is a real answer here and the screen says so out loud: the
            // school has adopted no overdue fine, so none is charged.
            'overdue_fine_per_day' => $fine === null ? null : (int) $fine,
            'overdue_fine_label' => $fine === null
                ? 'No overdue fine adopted'
                : LibraryCirculation::peso((int) $fine).' per day',
        ];
    }

    private static function initials(Student $student): string
    {
        return strtoupper(substr($student->first_name ?? '', 0, 1).substr($student->last_name ?? '', 0, 1));
    }
}
