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
        $student->loadMissing(['documentRequests.events', 'documentRequests.clearances']);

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
                    'filed' => ReportTimezone::format($r->created_at, 'd M Y'),
                    'closed' => ReportTimezone::format($r->claimed_at, 'd M Y')
                        ?? ReportTimezone::format($r->cancelled_at, 'd M Y')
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
            ->map(function (array $entry) {
                if ($entry['gate'] !== 'clearance') {
                    return $entry + ['holds' => [], 'outcome' => DocumentClearance::CLEAR];
                }

                return $entry + [
                    'outcome' => DocumentClearance::WAITING,
                    'holds' => [],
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
        $evaluation = DocumentClearance::evaluate($request);
        $timeline = DocumentTimeline::forRequest($request);

        return [
            'id' => $request->id,
            'reference' => $request->reference,
            'doc' => $request->document_label,
            'copies' => $request->school_to_school
                ? 'School-to-school'
                : $request->copies.($request->copies === 1 ? ' copy' : ' copies'),
            'purpose' => $request->purpose,
            'filed' => ReportTimezone::format($request->created_at, 'd M Y'),
            'status' => $request->status,
            'status_label' => $request->statusLabel(),
            'chipBg' => $request->statusColor()['bg'],
            'chipFg' => $request->statusColor()['fg'],
            'ready' => $request->status === DocumentRequest::READY,
            'school_to_school' => $request->school_to_school,
            'receiving_school' => $request->receiving_school,
            'track' => self::track($request),
            'timeline' => $timeline,
            'typically' => 'Typically '.DocumentTimeline::prepareTargetDays($request->document_key)
                .' working days after clearance',
            'blockers' => $evaluation
                ? array_map(fn (array $office) => [
                    'label' => $office['label'],
                    'text' => $office['label'].($office['state'] === DocumentClearance::ON_HOLD
                        ? (DocumentClearance::familyReason($office) ? ' — '.DocumentClearance::familyReason($office) : '')
                        : ' — awaiting sign-off'),
                ], array_merge($evaluation['holds'], $evaluation['waiting']))
                : [],
            // Says what is actually true rather than defaulting to the
            // alarming reading: offices that simply have not answered are
            // described as awaiting sign-off, not as a hold against the family.
            'explanation' => DocumentClearance::explain($evaluation),
            'log' => $request->events
                ->where('visible_to_family', true)
                ->map(fn (DocumentRequestEvent $e) => [
                    'date' => ReportTimezone::format($e->created_at, 'd M'),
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

        $filed = ReportTimezone::format($request->created_at, 'd M');

        $evaluation = DocumentClearance::evaluate($request);
        $waiting = collect($evaluation['waiting'])->pluck('label')->all();
        $clearance = match (true) {
            $evaluation['outcome'] === DocumentClearance::BLOCKED => [
                'label' => 'Clearance',
                'when' => 'On hold',
                'state' => 'block',
            ],
            $evaluation['outcome'] === DocumentClearance::WAITING => [
                'label' => $waiting === [] ? 'Waiting on offices' : 'Waiting on '.implode(', ', $waiting),
                'when' => 'In progress',
                'state' => 'now',
            ],
            default => $done('Clearance', $request->clearance_complete_at
                ? ReportTimezone::format($request->clearance_complete_at, 'd M')
                : 'No offices required'),
        };

        $processing = match (true) {
            in_array($status, [DocumentRequest::READY, DocumentRequest::CLAIMED], true) => $done('Processing', ReportTimezone::format($request->released_at, 'd M')),
            $status === DocumentRequest::PROCESSING && $request->clearance_complete_at !== null => ['label' => 'Being prepared', 'when' => 'In progress', 'state' => 'now'],
            $status === DocumentRequest::PROCESSING => $done('Being prepared', 'No clearance required'),
            default => $todo('Processing', 'Waiting'),
        };

        $ready = match (true) {
            $status === DocumentRequest::CLAIMED => $done('Claimed', ReportTimezone::format($request->claimed_at, 'd M')),
            $status === DocumentRequest::READY => $done('Ready', ReportTimezone::format($request->ready_at ?? $request->released_at, 'd M')),
            $request->ready_at !== null => $done('Ready', ReportTimezone::format($request->ready_at, 'd M')),
            default => $todo('Ready to claim'),
        };

        return [$done('Filed', $filed), $clearance, $processing, $ready];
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
            ->with(['student.section', 'requester', 'clearances'])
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

        $evaluation = DocumentClearance::evaluate($request);
        $timeline = DocumentTimeline::forRequest($request);

        // An override settles the clearance question for good — the exception
        // was authorised and logged, so the row stops reporting holds it is no
        // longer waiting on. A non-gated document has no evaluation at all and
        // is therefore neither blocked nor waiting.
        $overridden = $request->overridden_at !== null;
        $outcome = $overridden ? DocumentClearance::CLEAR : $evaluation['outcome'];

        $blocked = $outcome === DocumentClearance::BLOCKED;
        $waiting = $outcome === DocumentClearance::WAITING;

        $closed = in_array($request->status, [DocumentRequest::CLAIMED, DocumentRequest::CANCELLED], true);

        return [
            'id' => $request->id,
            'reference' => $request->reference,
            'student_id' => $student->id,
            'learner' => $student->fullName(),
            'sub' => trim($student->student_no.' · '.($student->grade_level ?: '—')),
            'grade' => $student->grade_level,
            'section' => $student->officialSection()?->displayName(),
            'doc' => $request->document_label,
            'doc_key' => $request->document_key,
            'copies' => $request->copies,
            'purpose' => $request->purpose,
            'note' => $request->note,
            'date_req' => ReportTimezone::format($request->created_at, 'd M Y'),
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
            'clearance_note' => DocumentClearance::explain($evaluation),
            'due_state' => $timeline['state'],
            'prepare_due_at' => $timeline['prepare_due_at_label'],
            'clearance_complete_at' => ReportTimezone::format($request->clearance_complete_at, 'd M Y'),
            'ready_at' => ReportTimezone::format($request->ready_at, 'd M Y'),

            'released_to' => $request->released_to,
            'released_on' => ReportTimezone::format($request->released_at, 'd M Y'),
            'guardian_email' => $student->parentUser?->email ?? $student->guardian_email,
        ];
    }
}
