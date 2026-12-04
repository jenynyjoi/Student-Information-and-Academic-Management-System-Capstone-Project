<?php

namespace App\Support;

use App\Events\SyncBroadcast;
use App\Models\DocumentRequest;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Fires the "something changed, go refetch" signal every real-time-synced
 * mutation ends with. Never carries the record itself — the receiving client
 * always re-requests the authoritative state (see `resources/js/realtime.js`
 * and each portal's `sync*Topics()` refetch map), so a dropped or delayed
 * broadcast can never leave a client trusting stale data it never re-checked.
 *
 * Scoped deliberately to the flows that are actually wired to real data
 * today (admission review, sectioning, enrollment status, the correction and
 * transfer queues, and the family portals that feed them) — broadcasting for
 * the still-fixture portals would have nothing authoritative to refetch.
 */
class RealtimeSync
{
    /*
    | Registrar workspace topics — one shared channel (`registrar.workspace`)
    | for every screen a Registrar has open, since the queues are small and a
    | Registrar watching one tab usually cares about the others too.
    */
    // The five statistic cards, "Needs Attention" and the status donut are
    // all computed from the same submitted-applications query the queue
    // itself uses (see RegistrarPortalController::queuePayload()), so one
    // topic — and one refetch — covers the queue table and every card above
    // it; there is no separate `dashboard-stats` topic to keep in sync with it.
    public const ADMISSION_QUEUE = 'registrar:admission-queue';

    public const REACTIVATIONS = 'registrar:reactivations';

    public const SECTIONING = 'registrar:sectioning';

    public const ENROLLMENT_STATUS = 'registrar:enrollment-status';

    public const CORRECTIONS = 'registrar:corrections';

    public const TRANSFERS = 'registrar:transfers';

    public const STUDENT_RECORDS = 'registrar:student-records';

    // The Learner Requests queue. A family files from their own portal and the
    // Registrar works the queue, so this is the topic most likely to fire
    // while somebody is watching the other side of it.
    public const DOCUMENT_REQUESTS = 'registrar:document-requests';

    // Outbound and Inbound share one topic: they are two tabs of one screen,
    // and a Registrar with the screen open wants both current.
    public const RECORD_TRANSFERS = 'registrar:record-transfers';

    // Report cards submitted by advisers and awaiting an approver's decision.
    // Rides the Registrar workspace channel because that is where the review
    // queue lives today; when the School Head portal is wired it subscribes to
    // its own channel rather than this one.
    public const REPORT_CARDS = 'registrar:report-cards';

    /*
    | A Class Adviser's own topics — broadcast on their own `adviser.{id}`
    | channel. Split three ways because the adviser's screens change for
    | genuinely unrelated reasons: the Registrar finalizing sectioning moves the
    | roster, an office signing off moves the clearance board, and an approver
    | deciding a report card moves the academics screen. One topic would make
    | every one of those refetch all three.
    */
    public const ADVISER_ROSTER = 'adviser:roster';

    public const ADVISER_CLEARANCE = 'adviser:clearance';

    public const ADVISER_ACADEMICS = 'adviser:academics';

    /*
    | The Guidance Office's own topics, on its own `guidance.{id}` channel.
    | Kept off every shared channel deliberately: the payload behind these
    | refetches carries the confidential counseling log, and a topic is only
    | ever as private as the channel it rides on.
    */
    public const GUIDANCE_CASES = 'guidance:cases';

    public const GUIDANCE_CLEARANCE = 'guidance:clearance';

    /*
    | The Library's own topics, on a shared `library.workspace` channel rather
    | than a per-librarian one. Unlike Guidance there is nothing confidential
    | behind these — a circulation record is administrative — and a school
    | typically has one library desk with more than one person at it, who all
    | want the same queue current.
    |
    | Split two ways because the screens move for unrelated reasons: a book
    | going out or coming back moves circulation, and an Accounting receipt
    | moves the clearance board without touching a single loan.
    */
    public const LIBRARY_CIRCULATION = 'library:circulation';

    public const LIBRARY_CLEARANCE = 'library:clearance';

    /*
    | Accounting's non-tuition charge ledger. Fires when the Library posts an
    | assessment into it — the Cashier's queue grows without anyone telling
    | them, which is the entire point of routing the money through Accounting
    | rather than letting the librarian collect it.
    */
    public const ACCOUNTING_CHARGES = 'accounting:charges';

    // Corrections and waivers the Canteen has asked Accounting to decide. Its
    // own topic rather than riding ACCOUNTING_CHARGES: these are not charges,
    // and a Cashier working the receipt queue should not have it refetched
    // every time a canteen ticket is questioned.
    public const ACCOUNTING_ADJUSTMENTS = 'accounting:adjustments';

    /*
    | The enrolled-learner ledger: assessments, receipts and the balances they
    | move. Its own topic rather than riding ACCOUNTING_CHARGES because the two
    | are different halves of the money — a library assessment landing in the
    | queue should not refetch every learner's tuition ledger, and a tuition
    | payment should not refetch the charge queue.
    */
    public const ACCOUNTING_LEDGER = 'accounting:ledger';

    // Accounting's own sign-off board. Fired by anything that moves a balance,
    // from either half of the ledger, since either can open or close a hold.
    public const ACCOUNTING_CLEARANCE = 'accounting:clearance';

    // The cashier's drawer and the day's collection report.
    public const ACCOUNTING_DRAWER = 'accounting:drawer';

    /*
    | The Canteen counter, on a shared `canteen.workspace` channel for the same
    | reason the Library desk is shared: nothing here is confidential, and a
    | school with two people serving wants one current queue between them.
    */
    public const CANTEEN_ACCOUNTS = 'canteen:accounts';

    public const CANTEEN_CLEARANCE = 'canteen:clearance';

    /*
    | The School Head's workspace, on a shared `school-head.workspace` channel.
    |
    | Shared rather than per-holder because a school may run three principals
    | (Elementary, Junior High, Senior High) and each filters the *payload* to
    | their own grade levels — the refetch signal itself carries nothing, so
    | there is nothing to scope at the channel level and three channels would
    | only mean three subscriptions to keep in step.
    |
    | Split two ways because the screens move for unrelated reasons: any of six
    | offices signing a learner off moves the clearance board, and a department
    | raising or a School Head deciding an exception moves the approvals queue.
    */
    public const SCHOOL_HEAD_CLEARANCE = 'school-head:clearance';

    public const SCHOOL_HEAD_ESCALATIONS = 'school-head:escalations';

    /*
    | A family's own topics — broadcast on their own `student.{id}` /
    | `parent.{id}` channel, never the Registrar's.
    */
    public const FAMILY_RECORD = 'family:record';

    public const FAMILY_CORRECTIONS = 'family:corrections';

    public const FAMILY_TRANSFER = 'family:transfer';

    public const ADVISER_DOCUMENT_REQUESTS = 'adviser:document-requests';

    public const GUIDANCE_DOCUMENT_REQUESTS = 'guidance:document-requests';

    public const LIBRARY_DOCUMENT_REQUESTS = 'library:document-requests';

    public const CANTEEN_DOCUMENT_REQUESTS = 'canteen:document-requests';

    public const ACCOUNTING_DOCUMENT_REQUESTS = 'accounting:document-requests';

    public const SCHOOL_HEAD_DOCUMENT_REQUESTS = 'school-head:document-requests';

    /** @param  array<int, string>  $topics */
    public static function registrar(array $topics): void
    {
        self::fire('registrar.workspace', $topics);
    }

    /** @param  array<int, string>  $topics */
    public static function student(?User $user, array $topics): void
    {
        if ($user === null) {
            return;
        }

        self::fire("student.{$user->id}", $topics);
    }

    /** @param  array<int, string>  $topics */
    public static function parent(?User $user, array $topics): void
    {
        if ($user === null) {
            return;
        }

        self::fire("parent.{$user->id}", $topics);
    }

    /** @param  array<int, string>  $topics */
    public static function adviser(?User $user, array $topics): void
    {
        if ($user === null) {
            return;
        }

        self::fire("adviser.{$user->id}", $topics);
    }

    /** @param  array<int, string>  $topics */
    public static function guidance(?User $user, array $topics): void
    {
        if ($user === null) {
            return;
        }

        self::fire("guidance.{$user->id}", $topics);
    }

    /** @param  array<int, string>  $topics */
    public static function library(array $topics): void
    {
        self::fire('library.workspace', $topics);
    }

    /** @param  array<int, string>  $topics */
    public static function accounting(array $topics): void
    {
        self::fire('accounting.workspace', $topics);
    }

    /** @param  array<int, string>  $topics */
    public static function canteen(array $topics): void
    {
        self::fire('canteen.workspace', $topics);
    }

    /** @param  array<int, string>  $topics */
    public static function schoolHead(array $topics): void
    {
        self::fire('school-head.workspace', $topics);
    }

    /**
     * Every adviser holding one of the given sections, each notified once.
     *
     * Used by the Registrar's sectioning and enrollment actions, which can
     * touch many learners at a time. The fan-out is bounded to *sections*, not
     * students: a school has a handful of sections and a few hundred learners,
     * and firing one synchronous broadcast per learner inside a request is
     * exactly the cost the bulk actions elsewhere avoid.
     *
     * @param  iterable<int, Section>  $sections
     * @param  array<int, string>  $topics
     */
    public static function advisersOf(iterable $sections, array $topics): void
    {
        collect($sections)
            ->pluck('adviser')
            ->filter()
            ->unique('id')
            ->each(fn (User $adviser) => self::adviser($adviser, $topics));
    }

    /**
     * The common case: a student/parent-facing mutation whose effect both the
     * learner's own portal and their guardian's need to see, without the
     * caller having to know or care whether the account exists.
     *
     * @param  array<int, string>  $topics
     */
    public static function family(?User $student, ?User $parent, array $topics): void
    {
        self::student($student, $topics);
        self::parent($parent, $topics);
    }

    /**
     * Refetch every affected office inbox plus the Registrar and family.
     * Fan-out follows the request's catalog, so one request reaches no more
     * than the seven offices that can actually act on it.
     */
    public static function documentRequest(DocumentRequest $request): void
    {
        $request->loadMissing(['student.section.adviser', 'clearances']);
        $student = $request->student;

        self::registrar([self::DOCUMENT_REQUESTS]);
        self::family($student->user, $student->parentUser, [self::FAMILY_RECORD]);

        foreach (DocumentClearance::requiredOffices($request->document_key) as $department) {
            self::documentOffice($department, $request);
        }
    }

    public static function documentOffice(string $department, DocumentRequest $request): void
    {
        $request->loadMissing('student.section.adviser');
        $student = $request->student;

        switch ($department) {
            case 'adviser':
                self::adviser($student->officialSection()?->adviser, [self::ADVISER_DOCUMENT_REQUESTS]);
                break;
            case 'guidance':
                User::query()->where('role', 'guidance')->pluck('id')
                    ->each(fn (int $id) => self::fire("guidance.{$id}", [self::GUIDANCE_DOCUMENT_REQUESTS]));
                break;
            case 'library':
                self::library([self::LIBRARY_DOCUMENT_REQUESTS]);
                break;
            case 'canteen':
                self::canteen([self::CANTEEN_DOCUMENT_REQUESTS]);
                break;
            case 'accounting':
                self::accounting([self::ACCOUNTING_DOCUMENT_REQUESTS]);
                break;
            case 'school_head':
                self::schoolHead([self::SCHOOL_HEAD_DOCUMENT_REQUESTS]);
                break;
        }
    }

    /**
     * Best-effort, exactly like the admission and portal mail.
     *
     * `SyncBroadcast` is `ShouldBroadcastNow`, so this is a synchronous HTTP
     * call to the Reverb server from inside the request — and every caller
     * fires it *after* the write has already committed. An unreachable Reverb
     * (not started in dev, restarting in production) would otherwise throw a
     * cURL error out of a mutation that actually succeeded, showing the
     * Registrar a 500 for work the database has already accepted.
     *
     * A missed broadcast costs a client one stale screen until its next
     * refetch or navigation, which the reconnect handler in
     * `resources/js/realtime.js` already sweeps up with `invalidateAll()`.
     * That is strictly better than failing the action, so this logs and
     * carries on.
     *
     * @param  array<int, string>  $topics
     */
    private static function fire(string $channel, array $topics): void
    {
        if ($topics === []) {
            return;
        }

        try {
            broadcast(new SyncBroadcast($channel, $topics));
        } catch (\Throwable $e) {
            Log::warning('Realtime sync broadcast failed', [
                'channel' => $channel,
                'topics' => $topics,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
