<?php

namespace App\Support;

use App\Models\DocumentRequest;
use App\Models\DocumentRequestEvent;
use App\Models\Student;

/**
 * Document requests, shaped for whoever is looking at them.
 *
 * Two audiences, one set of facts. The family's card answers "what is
 * happening to my request and what do I have to do?"; the Registrar's row
 * answers "can I release this, and if not, who is holding it?". Both are built
 * here so the two can never disagree about a request's state — the recurring
 * failure mode when each screen assembles its own version.
 *
 * Nothing here writes. Clearance is re-derived live on every call rather than
 * read from the stored snapshot, so a hold lifted a minute ago is reflected
 * immediately; the snapshot on the row exists only to explain a status the
 * Registrar has already acted on.
 */
final class DocumentRequestPresenter
{
    /**
     * Everything the Student/Parent Documents screen needs.
     *
     * @return array<string, mixed>
     */
    public static function family(Student $student): array
    {
        $student->loadMissing(['documentRequests.events', 'clearances']);

        $requests = $student->documentRequests->sortByDesc('created_at');

        return [
            'catalog' => self::catalogFor($student),
            'purposes' => config('mmsc.documents.purposes', []),
            'max_copies' => config('mmsc.documents.max_copies', 10),
            'active' => $requests
                ->filter(fn (DocumentRequest $r) => $r->isOpen())
                ->map(fn (DocumentRequest $r) => self::familyCard($r))
                ->values()
                ->all(),
            'history' => $requests
                ->map(fn (DocumentRequest $r) => [
                    'reference' => $r->reference,
                    'item' => $r->document_label,
                    'filed' => $r->created_at->format('d M Y'),
                    'closed' => $r->claimed_at?->format('d M Y')
                        ?? $r->cancelled_at?->format('d M Y')
                        ?? '—',
                    'outcome' => $r->statusLabel(),
                    'chipBg' => $r->statusColor()['bg'],
                    'chipFg' => $r->statusColor()['fg'],
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * The catalog with this learner's own clearance position folded in, so a
     * family sees which offices gate a document *before* they request it
     * rather than discovering it from a hold afterwards.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function catalogFor(Student $student): array
    {
        return collect(DocumentRequest::catalog())
            ->map(function (array $entry) use ($student) {
                if ($entry['gate'] !== 'clearance') {
                    return $entry + ['holds' => [], 'outcome' => DocumentClearance::CLEAR];
                }

                $evaluation = DocumentClearance::evaluate($student, $entry['key']);

                return $entry + [
                    'outcome' => $evaluation['outcome'],
                    'holds' => array_map(fn (array $o) => $o['label'], $evaluation['holds']),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * One tracked request as the family sees it.
     *
     * @return array<string, mixed>
     */
    public static function familyCard(DocumentRequest $request): array
    {
        $evaluation = $request->isGated()
            ? DocumentClearance::evaluate($request->student, $request->document_key)
            : null;

        return [
            'id' => $request->id,
            'reference' => $request->reference,
            'doc' => $request->document_label,
            'copies' => $request->school_to_school
                ? 'School-to-school'
                : $request->copies.($request->copies === 1 ? ' copy' : ' copies'),
            'purpose' => $request->purpose,
            'filed' => $request->created_at->format('d M Y'),
            'status' => $request->status,
            'status_label' => $request->statusLabel(),
            'chipBg' => $request->statusColor()['bg'],
            'chipFg' => $request->statusColor()['fg'],
            'ready' => $request->status === DocumentRequest::READY,
            'school_to_school' => $request->school_to_school,
            'receiving_school' => $request->receiving_school,
            'track' => self::track($request),
            'blockers' => $evaluation
                ? array_map(fn (array $o) => [
                    'label' => $o['label'],
                    'text' => $o['label'].($o['reason'] ? ' — '.$o['reason'] : ' — on hold'),
                ], $evaluation['holds'])
                : [],
            // Says what is actually true rather than defaulting to the
            // alarming reading: offices that simply have not answered are
            // described as awaiting sign-off, not as a hold against the family.
            'explanation' => $evaluation ? DocumentClearance::explain($evaluation) : null,
            'log' => $request->events
                ->where('visible_to_family', true)
                ->map(fn (DocumentRequestEvent $e) => [
                    'date' => $e->created_at->format('d M'),
                    'text' => $e->description,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * The four-step tracker. Deliberately the same four steps for every
     * document, gated or not — a family comparing two requests should not have
     * to work out why one has an extra stage.
     *
     * @return array<int, array<string, string>>
     */
    private static function track(DocumentRequest $request): array
    {
        $status = $request->status;

        $done = fn (string $label, ?string $when) => ['label' => $label, 'when' => $when ?? '—', 'state' => 'done'];
        $todo = fn (string $label, string $when = '—') => ['label' => $label, 'when' => $when, 'state' => 'todo'];

        $filed = $request->created_at->format('d M');

        // Clearance check: blocked, in progress, satisfied, or never applicable.
        $clearance = match (true) {
            $status === DocumentRequest::ON_HOLD => ['label' => 'Clearance check', 'when' => 'Blocked', 'state' => 'block'],
            $status === DocumentRequest::SUBMITTED => ['label' => 'Clearance check', 'when' => 'In progress', 'state' => 'now'],
            ! $request->isGated() => $done('Clearance check', 'Not required'),
            default => $done('Clearance check', $request->overridden_at ? 'Overridden' : 'Cleared'),
        };

        $processing = match (true) {
            in_array($status, [DocumentRequest::READY, DocumentRequest::CLAIMED], true) => $done('Processing', $request->released_at?->format('d M')),
            $status === DocumentRequest::PROCESSING => ['label' => 'Processing', 'when' => 'In progress', 'state' => 'now'],
            default => $todo('Processing', 'Waiting'),
        };

        $ready = match (true) {
            $status === DocumentRequest::CLAIMED => $done('Claimed', $request->claimed_at?->format('d M')),
            $status === DocumentRequest::READY => $done('Ready to claim', $request->released_at?->format('d M')),
            default => $todo('Ready to claim'),
        };

        return [$done('Submitted', $filed), $clearance, $processing, $ready];
    }

    /**
     * The Registrar's Learner Requests queue.
     *
     * @return array<string, mixed>
     */
    /**
     * {@see registrarQueue()}'s shape with nothing in it — the seed for a
     * Document Requests tab nobody has opened yet. The queue is fetched on
     * first use instead of on every Registrar page load; see
     * {@see SectioningPresenter::blank()} for the reasoning.
     *
     * @return array<string, mixed>
     */
    public static function blank(): array
    {
        return [
            'rows' => [],
            'filters' => [
                ['key' => 'All', 'label' => 'All Requests', 'count' => 0],
                ['key' => 'Ready', 'label' => 'Ready to Process', 'count' => 0],
                ['key' => 'OnHold', 'label' => 'On Hold / Flagged', 'count' => 0],
                ['key' => 'Waiting', 'label' => 'Awaiting Clearance', 'count' => 0],
                ['key' => 'Issued', 'label' => 'Issued', 'count' => 0],
            ],
            'release_targets' => DocumentRequest::RELEASE_TARGETS,
            'count' => 0,
        ];
    }

    public static function registrarQueue(): array
    {
        $requests = DocumentRequest::query()
            ->with(['student.clearances', 'requester'])
            ->orderByDesc('created_at')
            ->get();

        $rows = $requests->map(fn (DocumentRequest $r) => self::registrarRow($r))->values()->all();

        $open = array_values(array_filter($rows, fn (array $r) => ! $r['closed']));

        return [
            'rows' => $rows,
            'filters' => [
                ['key' => 'All', 'label' => 'All Requests', 'count' => count($open)],
                ['key' => 'Ready', 'label' => 'Ready to Process', 'count' => count(array_filter($open, fn ($r) => $r['releasable']))],
                ['key' => 'OnHold', 'label' => 'On Hold / Flagged', 'count' => count(array_filter($open, fn ($r) => $r['blocked']))],
                ['key' => 'Waiting', 'label' => 'Awaiting Clearance', 'count' => count(array_filter($open, fn ($r) => $r['waiting']))],
                ['key' => 'Issued', 'label' => 'Issued', 'count' => count(array_filter($rows, fn ($r) => $r['closed']))],
            ],
            'release_targets' => DocumentRequest::RELEASE_TARGETS,
            'count' => count($open),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function registrarRow(DocumentRequest $request): array
    {
        $student = $request->student;

        $evaluation = $request->isGated()
            ? DocumentClearance::evaluate($student, $request->document_key)
            : null;

        // An override settles the clearance question for good — the exception
        // was authorised and logged, so the row stops reporting holds it is no
        // longer waiting on. A non-gated document has no evaluation at all and
        // is therefore neither blocked nor waiting.
        $overridden = $request->overridden_at !== null;
        $outcome = $overridden ? DocumentClearance::CLEAR : ($evaluation['outcome'] ?? DocumentClearance::CLEAR);

        $blocked = $outcome === DocumentClearance::BLOCKED;
        $waiting = $outcome === DocumentClearance::WAITING;

        $closed = in_array($request->status, [DocumentRequest::CLAIMED, DocumentRequest::CANCELLED], true);

        return [
            'id' => $request->id,
            'reference' => $request->reference,
            'student_id' => $student->id,
            'learner' => $student->fullName(),
            'sub' => trim($student->student_no.' · '.($student->grade_level ?: '—')),
            'doc' => $request->document_label,
            'doc_key' => $request->document_key,
            'copies' => $request->copies,
            'purpose' => $request->purpose,
            'note' => $request->note,
            'date_req' => $request->created_at->format('d M Y'),
            'requester' => $request->requester_name,
            'requester_role' => ucfirst($request->requester_role),
            'status' => $request->status,
            'status_label' => $request->statusLabel(),
            'chipBg' => $request->statusColor()['bg'],
            'chipFg' => $request->statusColor()['fg'],
            'gated' => $request->isGated(),
            'school_to_school' => $request->school_to_school,
            'receiving_school' => $request->receiving_school,
            'receiving_contact' => $request->receiving_contact,
            'receiving_email' => $request->receiving_email,
            'transfer_reason' => $request->transfer_reason,
            'preferred_method' => $request->preferred_method,
            'record_request_id' => $request->record_request_id,

            // What the Registrar acts on. Derived live, never read off the
            // stored status, so a replayed page cannot offer a release the
            // clearance position no longer supports.
            'releasable' => ! $closed && ! $blocked && ! $waiting && ! $request->school_to_school,
            'blocked' => $blocked,
            'waiting' => $waiting,
            'closed' => $closed,
            'overridden' => $overridden,
            'override_reason' => $request->override_reason,

            'offices' => $evaluation['offices'] ?? [],
            'holds' => array_map(fn (array $o) => [
                'key' => $o['key'],
                'label' => $o['label'],
                'detail' => $o['reason'] ?: 'No reason recorded by the office.',
            ], $evaluation['holds'] ?? []),
            'waiting_on' => array_map(fn (array $o) => $o['label'], $evaluation['waiting'] ?? []),
            'clearance_note' => $evaluation ? DocumentClearance::explain($evaluation) : 'No clearance required for this document.',

            'released_to' => $request->released_to,
            'released_on' => $request->released_at?->format('d M Y'),
            'guardian_email' => $student->parentUser?->email ?? $student->guardian_email,
        ];
    }
}
