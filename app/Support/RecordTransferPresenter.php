<?php

namespace App\Support;

use App\Models\SchoolRecordEvent;
use App\Models\SchoolRecordRequest;
use App\Models\Student;
use App\Models\StudentClearance;

/**
 * The two school-to-school queues, shaped for the Registrar.
 *
 * Outbound and Inbound are presented separately even though they share a
 * table, because the Registrar is doing genuinely different work in each:
 * outbound is chasing somebody else and needs a follow-up clock; inbound is
 * being chased and needs a clearance answer. A single merged list would bury
 * both jobs.
 */
final class RecordTransferPresenter
{
    /**
     * @return array<string, mixed>
     */
    /**
     * {@see payload()}'s shape with no requests in it — the seed for a
     * Document Requests tab nobody has opened yet. The two directions cost
     * eight round trips together (the learner picker alone walks the roster),
     * and this tab is not the one the Registrar lands on.
     *
     * The config-driven vocabularies are real rather than blanked: they cost
     * no query, and the "New outbound request" modal is reachable from the
     * Student Records drawer before this tab has ever been opened.
     *
     * @return array<string, mixed>
     */
    public static function blank(): array
    {
        return [
            'outbound' => ['rows' => [], 'count' => 0, 'overdue' => 0],
            'inbound' => [
                'rows' => [],
                'count' => 0,
                'blocked' => 0,
                'filters' => [
                    ['key' => 'All', 'label' => 'All', 'count' => 0],
                    ['key' => 'Clear', 'label' => 'Clear to Release', 'count' => 0],
                    ['key' => 'Blocked', 'label' => 'Blocked by Clearance', 'count' => 0],
                    ['key' => 'Closed', 'label' => 'Closed', 'count' => 0],
                ],
            ],
            'documents' => config('mmsc.documents.transfer_documents', []),
            'methods' => config('mmsc.documents.transfer_methods', []),
            'reasons' => config('mmsc.documents.outbound_reasons', []),
            'learners' => [],
        ];
    }

    public static function payload(): array
    {
        return [
            'outbound' => self::outbound(),
            'inbound' => self::inbound(),
            'documents' => config('mmsc.documents.transfer_documents', []),
            'methods' => config('mmsc.documents.transfer_methods', []),
            'reasons' => config('mmsc.documents.outbound_reasons', []),
            'learners' => self::learnerOptions(),
        ];
    }

    /**
     * MMSC chasing a previous school for a joining learner's records.
     *
     * @return array<string, mixed>
     */
    public static function outbound(): array
    {
        $rows = SchoolRecordRequest::query()
            ->outbound()
            ->with(['student', 'events'])
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [SchoolRecordRequest::CLOSED])
            ->orderBy('next_followup_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (SchoolRecordRequest $r) => self::row($r))
            ->values()
            ->all();

        return [
            'rows' => $rows,
            'count' => count(array_filter($rows, fn (array $r) => ! $r['closed'])),
            'overdue' => count(array_filter($rows, fn (array $r) => $r['overdue'])),
        ];
    }

    /**
     * Another school asking MMSC for a departing learner's records.
     *
     * @return array<string, mixed>
     */
    public static function inbound(): array
    {
        $rows = SchoolRecordRequest::query()
            ->inbound()
            ->with(['student.clearances', 'events'])
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [SchoolRecordRequest::CLOSED])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (SchoolRecordRequest $r) => self::row($r))
            ->values()
            ->all();

        return [
            'rows' => $rows,
            'count' => count(array_filter($rows, fn (array $r) => ! $r['closed'])),
            'blocked' => count(array_filter($rows, fn (array $r) => $r['blocked'])),
            'filters' => [
                ['key' => 'All', 'label' => 'All', 'count' => count(array_filter($rows, fn ($r) => ! $r['closed']))],
                ['key' => 'Clear', 'label' => 'Clear to Release', 'count' => count(array_filter($rows, fn ($r) => ! $r['closed'] && ! $r['blocked']))],
                ['key' => 'Blocked', 'label' => 'Blocked by Clearance', 'count' => count(array_filter($rows, fn ($r) => $r['blocked']))],
                ['key' => 'Closed', 'label' => 'Closed', 'count' => count(array_filter($rows, fn ($r) => $r['closed']))],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(SchoolRecordRequest $request): array
    {
        $student = $request->student;

        // Inbound only. Whether MMSC may hand the record over is an MMSC
        // policy question (Art. XIII, Manual of Regulations for Private
        // Schools — a private school may hold transfer credentials for an
        // unpaid financial or property obligation), and is presented as such.
        // DepEd's transfer procedure imposes no such condition, and saying it
        // does would be inventing a rule to justify a hold.
        $releaseHold = ! $request->isOutbound() && $student?->sf10ReleaseOnHold();
        $holdOffices = $releaseHold ? self::holdOffices($student) : [];

        return [
            'id' => $request->id,
            'reference' => $request->reference,
            'direction' => $request->direction,
            'student_id' => $request->student_id,
            'learner' => $request->learner_name,
            'level' => $request->learner_level ?: '—',
            'school' => $request->school_name,
            'contact' => trim(($request->contact_person ?: '').($request->contact_email ? ' · '.$request->contact_email : '')) ?: '—',
            'contact_person' => $request->contact_person,
            'contact_email' => $request->contact_email,
            'contact_phone' => $request->contact_phone,
            'documents' => $request->documentLabels(),
            'doc_line' => implode(', ', $request->documentLabels()) ?: '—',
            'reason' => $request->reason,
            'method' => $request->methodLabel(),
            'notes' => $request->notes,

            'status' => $request->status,
            'status_label' => $request->statusLabel(),
            'chipBg' => $request->statusColor()['bg'],
            'chipFg' => $request->statusColor()['fg'],
            'closed' => $request->isClosed(),

            'sent_on' => $request->sent_at?->format('d M Y'),
            'received_on' => $request->received_at?->format('d M Y'),
            'record_received_on' => $request->record_received_at?->format('d M Y'),
            'next_followup' => $request->next_followup_at?->format('d M Y'),
            'followups' => $request->followup_count,
            'days_elapsed' => $request->daysElapsed(),
            'overdue' => $request->isFollowUpDue(),

            // Only meaningful inbound; false outbound, where MMSC is the one
            // asking and nothing of ours gates the other school's reply.
            'blocked' => (bool) $releaseHold,
            'hold_offices' => $holdOffices,
            'hold_note' => $releaseHold
                ? 'MMSC institutional policy: release is on hold while '
                    .(implode(' and ', $holdOffices) ?: 'an office')
                    .' '.(count($holdOffices) === 1 ? 'has' : 'have').' an unsettled obligation.'
                : null,

            'attachment_name' => $request->attachment_name,
            'has_attachment' => $request->attachment_path !== null,
            'released_to' => $request->released_to,
            'release_method' => $request->release_method,

            'timeline' => $request->events
                ->map(fn (SchoolRecordEvent $e) => [
                    'label' => $e->description,
                    'date' => $e->created_at->format('d M Y'),
                    'channel' => $e->channel,
                    'outcome' => $e->outcome,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Which of the release-hold offices are actually Uncleared for this
     * learner — the specific reason a transfer is being held, rather than the
     * whole configured list.
     *
     * @return array<int, string>
     */
    private static function holdOffices(?Student $student): array
    {
        if ($student === null) {
            return [];
        }

        $rows = $student->clearances->where('academic_year', $student->academic_year);

        return collect(StudentClearance::departments())
            ->only(config('mmsc.sf10.release_hold_departments', []))
            ->filter(fn (string $label, string $key) => $rows->firstWhere('department', $key)?->status === StudentClearance::UNCLEARED)
            ->values()
            ->all();
    }

    /**
     * Learners the Registrar can raise a transfer against.
     *
     * Outbound needs current learners (a transferee whose record we are
     * chasing); inbound often names one who has already left, so both are
     * offered from one list rather than filtered to the currently enrolled.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function learnerOptions(): array
    {
        return Student::query()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $s) => [
                'id' => $s->id,
                'name' => $s->fullName(),
                'student_no' => $s->student_no,
                'level' => $s->grade_level,
                'label' => $s->fullName().' · '.$s->student_no,
            ])
            ->values()
            ->all();
    }
}
