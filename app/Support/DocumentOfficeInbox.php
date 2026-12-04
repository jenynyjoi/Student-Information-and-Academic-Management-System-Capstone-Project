<?php

namespace App\Support;

use App\Models\DocumentRequest;
use App\Models\DocumentRequestClearance;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * One office inbox contract, scoped to the signed-in department.
 */
final class DocumentOfficeInbox
{
    /** @return array<string, mixed> */
    public static function payload(string $department, User $user): array
    {
        $query = self::query($department, $user);
        $rows = $query->get()->map(fn (DocumentRequestClearance $row) => self::present($row, $department))
            ->filter(fn (array $row) => $row['status'] !== DocumentRequestClearance::CLEARED)
            ->sortBy([
                ['severity', 'desc'],
                ['filed_sort', 'asc'],
            ])
            ->values()
            ->all();

        return [
            'department' => $department,
            'rows' => $rows,
            'count' => count($rows),
            'waiting_count' => count(array_filter($rows, fn (array $row) => $row['status'] === DocumentRequestClearance::PENDING)),
            'due_soon_count' => count(array_filter($rows, fn (array $row) => $row['due_state'] === 'due_soon')),
            'overdue_count' => count(array_filter($rows, fn (array $row) => $row['due_state'] === 'overdue')),
            'reason_min_lengths' => self::reasonMinimums(),
        ];
    }

    /** A query-free skeleton with the same keys as the real inbox payload. */
    public static function blank(string $department): array
    {
        return [
            'department' => $department,
            'rows' => [],
            'count' => 0,
            'waiting_count' => 0,
            'due_soon_count' => 0,
            'overdue_count' => 0,
            'reason_min_lengths' => self::reasonMinimums(),
        ];
    }

    /** @return array{hold: int, withdraw: int, override: int} */
    public static function reasonMinimums(): array
    {
        return [
            'hold' => max(1, (int) config('mmsc.documents.reason_min_lengths.hold', 5)),
            'withdraw' => max(1, (int) config('mmsc.documents.reason_min_lengths.withdraw', 10)),
            'override' => max(1, (int) config('mmsc.documents.reason_min_lengths.override', 10)),
        ];
    }

    public static function url(string $department): string
    {
        return url($department === 'school_head' ? '/school-head/document-requests' : "/{$department}/document-requests");
    }

    public static function badgeCount(string $department, User $user): int
    {
        return self::query($department, $user)
            ->whereIn('status', [DocumentRequestClearance::PENDING, DocumentRequestClearance::UNCLEARED])
            ->count();
    }

    /** @return array{count: int, waiting: int, due_soon: int, overdue: int} */
    public static function badgeSummary(string $department, User $user): array
    {
        $rows = self::query($department, $user)
            ->whereIn('status', [DocumentRequestClearance::PENDING, DocumentRequestClearance::UNCLEARED])
            ->get(['id', 'status', 'due_at', 'created_at', 'document_request_id']);
        $waiting = $rows->where('status', DocumentRequestClearance::PENDING)->count();
        $states = $rows->map(fn (DocumentRequestClearance $row) => DocumentTimeline::forOffice($row)['state']);

        return [
            'count' => $rows->count(),
            'waiting' => $waiting,
            'due_soon' => $states->filter(fn (string $state) => $state === 'due_soon')->count(),
            'overdue' => $states->filter(fn (string $state) => $state === 'overdue')->count(),
        ];
    }

    /** @return array<string, mixed> */
    public static function obligations(Student $student, string $department): array
    {
        $items = match ($department) {
            'guidance' => GuidanceClearance::obligations($student),
            'library' => LibraryClearance::obligations($student),
            'canteen' => CanteenClearance::obligations($student),
            'accounting' => AccountingClearance::obligations($student),
            'adviser' => self::adviserObligations($student),
            default => [],
        };

        return [
            'items' => array_map(fn (array $item) => [
                'label' => $item['label'] ?? 'Outstanding requirement',
                'reason' => $item['reason'] ?? null,
                'monetary' => (bool) ($item['monetary'] ?? false),
                'awaiting_accounting' => (bool) ($item['awaiting_accounting'] ?? false)
                    || (bool) ($item['escalated'] ?? false)
                    || (bool) ($item['monetary'] ?? false),
            ], $items),
        ];
    }

    /** @return array<string, mixed> */
    private static function present(DocumentRequestClearance $row, string $department): array
    {
        $request = $row->documentRequest;
        $student = $request->student;
        $timeline = DocumentTimeline::forOffice($row);
        $obligations = self::obligations($student, $department);
        $precedingCleared = $department !== 'school_head' || DocumentClearance::precedingCleared($request);
        $officeProgress = collect(DocumentClearance::offices($request))
            ->filter(fn (array $office) => $office['required'])
            ->map(fn (array $office) => [
                'key' => $office['key'],
                'label' => $office['label'],
                'state' => $office['state'],
                'state_label' => match ($office['state']) {
                    DocumentClearance::CLEARED => 'Cleared',
                    DocumentClearance::ON_HOLD => 'On hold',
                    default => 'Waiting',
                },
                'current' => $office['key'] === $department,
            ])
            ->values()
            ->all();
        $waitingOn = collect($officeProgress)
            ->filter(fn (array $office) => $department !== 'school_head'
                || ($office['key'] !== 'school_head' && $office['state'] !== DocumentClearance::CLEARED))
            ->filter(fn (array $office) => $office['state'] !== DocumentClearance::CLEARED)
            ->pluck('label')
            ->values()
            ->all();
        $precedingHold = collect($officeProgress)->contains(
            fn (array $office) => $office['key'] !== 'school_head' && $office['state'] === DocumentClearance::ON_HOLD
        );
        $severity = match ($timeline['state']) {
            'overdue' => 2,
            'due_soon' => 1,
            default => 0,
        };

        return [
            'id' => $row->id,
            'request_id' => $request->id,
            'reference' => $request->reference,
            'document' => $request->document_label,
            'learner' => $student->fullName(),
            'grade' => $student->grade_level,
            'section' => $student->officialSection()?->displayName(),
            'purpose' => $request->purpose,
            'filed_at' => ReportTimezone::format($request->created_at, 'd M Y'),
            'filed_sort' => $request->created_at?->getTimestamp() ?? 0,
            'status' => $row->status,
            'reason' => $row->reason,
            'due_state' => $timeline['state'],
            'due_state_label' => match ($timeline['state']) {
                'due_soon' => 'Due soon',
                'overdue' => 'Overdue',
                default => 'On track',
            },
            'due_chip_text' => $timeline['due_chip_text'],
            'working_days_waiting' => $timeline['working_days_waiting'],
            'due_at' => $timeline['due_at_label'],
            'obligations' => $obligations['items'],
            'awaiting_accounting' => collect($obligations['items'])->contains(
                fn (array $item) => $item['awaiting_accounting']
            ),
            'preceding_cleared' => $precedingCleared,
            'waiting_on' => $waitingOn,
            'offices' => $officeProgress,
            'can_sign' => $row->status !== DocumentRequestClearance::CLEARED
                && $request->ready_at === null && $precedingCleared,
            'can_hold' => $row->status !== DocumentRequestClearance::CLEARED && $request->ready_at === null
                && ($department !== 'school_head' || $precedingHold),
            'can_withdraw' => $row->status === DocumentRequestClearance::CLEARED && $request->ready_at === null,
            'severity' => $severity,
        ];
    }

    private static function query(string $department, User $user): Builder
    {
        $query = DocumentRequestClearance::query()
            ->with([
                'documentRequest.student.section.adviser',
                'documentRequest.clearances',
            ])
            ->where('department', $department)
            ->whereNull('closed_at')
            ->whereHas('documentRequest', fn (Builder $request) => $request
                ->whereNull('ready_at')
                ->whereNotIn('status', [DocumentRequest::CANCELLED, DocumentRequest::CLAIMED]));

        if ($department === 'adviser') {
            $query->whereHas('documentRequest.student.section', fn (Builder $section) => $section
                ->where('adviser_id', $user->id)
                ->where('academic_year', config('mmsc.academic_year'))
                ->where('is_finalized', true));
        }

        if ($department === 'school_head') {
            $query->whereHas('documentRequest.student', fn (Builder $student) => SchoolHeadScope::constrain($student, $user));
        }

        return $query->oldest('created_at');
    }

    /** @return array<int, array<string, mixed>> */
    private static function adviserObligations(Student $student): array
    {
        $reason = AdviserClearance::ineligibility($student);

        return $reason === null ? [] : [[
            'label' => 'Class record',
            'reason' => $reason['reason'],
        ]];
    }
}
