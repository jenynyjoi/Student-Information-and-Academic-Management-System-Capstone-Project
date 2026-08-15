<?php

namespace App\Support;

use App\Events\SyncBroadcast;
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

    /*
    | A family's own topics — broadcast on their own `student.{id}` /
    | `parent.{id}` channel, never the Registrar's.
    */
    public const FAMILY_RECORD = 'family:record';

    public const FAMILY_CORRECTIONS = 'family:corrections';

    public const FAMILY_TRANSFER = 'family:transfer';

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
