<?php

namespace App\Support;

use App\Models\CanteenAccount;
use App\Models\CanteenAdjustmentRequest;
use App\Models\CanteenTransaction;
use App\Models\Student;
use App\Models\StudentClearance;
use Illuminate\Support\Collection;

/**
 * Everything the Canteen Portal renders, assembled once.
 *
 * **One payload feeds both the dashboard and the clearance screen**, which is
 * the module spec's synchronisation rule made structural rather than
 * remembered: the two cannot disagree about whether somebody is signed off,
 * because there is only one derivation and both read it. The dashboard's
 * pending count is `count(learners where state !== cleared)` from the same
 * array the clearance table renders.
 *
 * Read-only. Money on an escalated balance is described but never touched —
 * `payment_status` here is Accounting's answer, surfaced so the counter can see
 * it and pointedly not act on it.
 */
final class CanteenPortalPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(string $academicYear): array
    {
        $students = Student::query()
            ->with([
                'section',
                'canteenAccount.transactions.postedBy',
                'canteenAccount.adjustmentRequests.requestedBy',
                'canteenAccount.adjustmentRequests.transaction',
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
            'transactions' => self::transactions($students),
            'requests' => self::requests($students),
            'exit_queue' => self::exitQueue($students),
            'offices' => StudentClearance::departments(),
            'options' => self::options(),
            'policy' => self::policy(),
        ];
    }

    /**
     * One learner, their account and their standing.
     *
     * @return array<string, mixed>
     */
    public static function learner(Student $student): array
    {
        $clearance = CanteenClearance::state($student);
        $account = $student->canteenAccount;

        return [
            'id' => $student->id,
            'student_no' => $student->student_no,
            'name' => $student->fullName(),
            'initials' => self::initials($student),
            'lrn' => $student->lrn ?: 'Not yet issued',
            'grade_level' => $student->grade_level,
            'section' => $student->section?->name,
            'level_label' => trim($student->grade_level.($student->section ? ' — '.$student->section->name : '')),
            'academic_year' => $student->academic_year,

            'has_account' => $account !== null,
            'account_id' => $account?->id,
            'account_type' => $account?->type,
            'account_type_label' => $account?->typeLabel() ?? 'No account yet',
            'account_status' => $account?->status,

            'total_charges' => $account?->totalCharges() ?? 0,
            'total_charges_label' => CanteenAccount::peso($account?->totalCharges() ?? 0),
            'total_settled' => $account?->totalSettled() ?? 0,
            'total_settled_label' => CanteenAccount::peso($account?->totalSettled() ?? 0),

            'balance' => $clearance['balance'],
            'outstanding' => $clearance['outstanding'],
            'outstanding_label' => $clearance['outstanding_label'],

            // Kept separate from the balance everywhere. Unused prepaid credit
            // is the school holding the family's money — never a debt, and
            // never a reason a learner cannot be cleared.
            'credit' => $clearance['credit'],
            'credit_label' => $clearance['credit_label'],

            'credit_limit' => $account?->creditLimit(),
            'clearance' => $clearance,
            'pending_requests' => CanteenClearance::pendingRequests($student),

            'transactions' => $account
                ? $account->transactions
                    ->sortByDesc('transacted_at')
                    ->map(fn (CanteenTransaction $t) => self::transaction($t, $student))
                    ->values()
                    ->all()
                : [],
        ];
    }

    /** @return array<string, mixed> */
    private static function transaction(CanteenTransaction $t, Student $student): array
    {
        $color = $t->kindColor();

        return [
            'id' => $t->id,
            'ticket_no' => $t->ticket_no,
            'student_id' => $student->id,
            'student_name' => $student->fullName(),
            'student_no' => $student->student_no,
            'level_label' => trim($student->grade_level.($student->section ? ' — '.$student->section->name : '')),

            'kind' => $t->kind,
            'kind_label' => $t->kindLabel(),
            'kind_bg' => $color['bg'],
            'kind_fg' => $color['fg'],
            'particular' => $t->particular,

            'amount' => $t->amount,
            'amount_label' => CanteenAccount::peso($t->amount),

            /*
             * How the amount is *shown*. A payment or top-up is money coming
             * in and reads `+₱500`; a charge is a meal served and reads as a
             * charge rather than a negative collection, per the module spec —
             * showing it as `-₱500` in a collections column would report the
             * canteen as having lost cash it never held.
             */
            'display_amount' => ($t->direction() < 0 ? '+' : '').CanteenAccount::peso($t->amount),
            'is_collection' => $t->isCollection(),

            'payment_mode' => $t->payment_mode,
            'payment_mode_label' => $t->payment_mode
                ? (CanteenTransaction::paymentModes()[$t->payment_mode] ?? $t->payment_mode)
                : null,

            'transacted_at' => $t->transacted_at?->format('M d, Y g:i A'),
            'transacted_date' => $t->transacted_at?->format('M d, Y'),

            // Raw ISO alongside the display string, so "today's collections"
            // is a date comparison rather than a string match on a formatted
            // label that changes the moment somebody edits the format.
            'transacted_on' => $t->transacted_at?->toDateString(),
            'posted_by' => $t->postedBy?->name,

            'accounting_reference' => $t->accounting_reference,

            'voided' => $t->isVoided(),
            'void_reason' => $t->void_reason,

            // Same-day only, and never for an adjustment Accounting approved.
            'voidable' => $t->isVoidable(),
        ];
    }

    /**
     * The counter tape: every transaction, newest first.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function transactions(Collection $students): array
    {
        return $students
            ->flatMap(fn (Student $s) => $s->canteenAccount
                ? $s->canteenAccount->transactions->map(fn (CanteenTransaction $t) => self::transaction($t, $s))
                : [])
            ->sortByDesc('id')
            ->values()
            ->all();
    }

    /**
     * Corrections and waivers waiting on Accounting, plus the decided ones.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function requests(Collection $students): array
    {
        return $students
            ->flatMap(fn (Student $s) => $s->canteenAccount
                ? $s->canteenAccount->adjustmentRequests->map(fn (CanteenAdjustmentRequest $r) => [
                    'id' => $r->id,
                    'reference' => $r->reference,
                    'student_id' => $s->id,
                    'student_name' => $s->fullName(),
                    'student_no' => $s->student_no,
                    'level_label' => trim($s->grade_level.($s->section ? ' — '.$s->section->name : '')),
                    'kind' => $r->kind,
                    'kind_label' => $r->kindLabel(),
                    'amount' => $r->amount,
                    'amount_label' => CanteenAccount::peso($r->amount),
                    'reason' => $r->reason,
                    'ticket_no' => $r->transaction?->ticket_no,
                    'status' => $r->status,
                    'status_label' => $r->statusLabel(),
                    'status_bg' => $r->statusColor()['bg'],
                    'status_fg' => $r->statusColor()['fg'],
                    'pending' => $r->isPending(),
                    'requested_by' => $r->requestedBy?->name,
                    'requested_on' => $r->created_at?->format('M d, Y'),
                    'decided_by' => $r->decidedBy?->name,
                    'decided_on' => $r->decided_at?->format('M d, Y'),
                    'decision_note' => $r->decision_note,
                    'authority' => $r->authority,
                    'authority_reference' => $r->authority_reference,
                ])
                : [])
            ->sortByDesc('id')
            ->values()
            ->all();
    }

    /**
     * Learners on the way out, routed here for a Canteen sign-off.
     *
     * A task is a task. It says nothing about the learner beyond that they are
     * leaving and the Canteen is one of the offices that has to sign.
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
                $clearance = CanteenClearance::state($s);

                return [
                    'student_id' => $s->id,
                    'name' => $s->fullName(),
                    'student_no' => $s->student_no,
                    'level_label' => trim($s->grade_level.($s->section ? ' — '.$s->section->name : '')),
                    'exit_type' => in_array($w?->reason, (array) config('mmsc.withdrawal.transfer_reasons', []), true)
                        ? 'Transfer-Out'
                        : 'Withdrawal',
                    'reason' => $w?->reason,
                    'effective' => $w?->effective_date?->format('M d, Y'),
                    'balance_label' => $clearance['outstanding_label'],
                    'outstanding' => $clearance['outstanding'],
                    'state' => $clearance['state'],
                    'state_label' => $clearance['label'],
                    'state_bg' => $clearance['bg'],
                    'state_fg' => $clearance['fg'],
                    'reason_line' => $clearance['reason'],
                    'signed' => $clearance['state'] === CanteenClearance::STATE_CLEARED,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The four dashboard cards.
     *
     * Counted at request time from the same `learners` array the clearance
     * table renders — which is exactly why the dashboard's Pending count and
     * the clearance page can never disagree.
     *
     * @param  array<int, array<string, mixed>>  $learners
     * @return array<string, int|string>
     */
    private static function stats(array $learners): array
    {
        $today = now()->toDateString();
        $collections = 0;
        $outstanding = 0;
        $withBalance = 0;
        $pending = 0;
        $cleared = 0;
        $awaitingAccounting = 0;
        $pendingRequests = 0;

        foreach ($learners as $l) {
            $outstanding += $l['outstanding'];

            if ($l['outstanding'] > 0) {
                $withBalance++;
            }

            if ($l['clearance']['state'] === CanteenClearance::STATE_CLEARED) {
                $cleared++;
            } else {
                $pending++;
            }

            if ($l['clearance']['awaiting_accounting']) {
                $awaitingAccounting++;
            }

            $pendingRequests += $l['pending_requests'];

            foreach ($l['transactions'] as $t) {
                if ($t['is_collection'] && $t['transacted_on'] === $today) {
                    $collections += $t['amount'];
                }
            }
        }

        return [
            'collections_today' => $collections,
            'collections_today_label' => CanteenAccount::peso($collections),
            'outstanding' => $outstanding,
            'outstanding_label' => CanteenAccount::peso($outstanding),
            'accounts_with_balance' => $withBalance,
            'pending_clearance' => $pending,
            'cleared' => $cleared,
            'awaiting_accounting' => $awaitingAccounting,
            'pending_requests' => $pendingRequests,
        ];
    }

    /** @return array<string, mixed> */
    private static function options(): array
    {
        return [
            'account_types' => CanteenAccount::types(),

            // `adjustment` is deliberately absent: it is written only when
            // Accounting approves a request, never posted at the counter.
            'kinds' => collect(CanteenTransaction::COUNTER_KINDS)
                ->mapWithKeys(fn (string $k) => [$k => CanteenTransaction::KIND_LABELS[$k]])
                ->all(),

            'payment_modes' => CanteenTransaction::paymentModes(),
            'adjustment_reasons' => (array) config('mmsc.canteen.adjustment_reasons', []),
            'waiver_reasons' => (array) config('mmsc.canteen.waiver_reasons', []),
        ];
    }

    /** @return array<string, mixed> */
    private static function policy(): array
    {
        $limit = config('mmsc.canteen.credit_limit');

        return [
            'require_zero_balance' => (bool) config('mmsc.canteen.require_zero_balance', true),
            'credit_limit' => $limit === null ? null : (int) $limit,
            'credit_limit_label' => $limit === null
                ? 'No credit limit set'
                : CanteenAccount::peso((int) $limit),
            'default_account_type' => (string) config('mmsc.canteen.default_account_type', 'charge'),
        ];
    }

    private static function initials(Student $student): string
    {
        return strtoupper(substr($student->first_name ?? '', 0, 1).substr($student->last_name ?? '', 0, 1));
    }
}
