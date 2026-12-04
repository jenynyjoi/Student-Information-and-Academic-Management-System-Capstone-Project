<?php

namespace App\Support;

use App\Models\DocumentRequest;
use App\Models\DocumentRequestClearance;
use App\Models\SchoolCalendarDate;
use App\Models\StudentClearance;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Working-day target arithmetic for the document request workflow.
 *
 * Targets are estimates, not promises. Every state and day count is derived
 * from the request timestamps and the live school calendar.
 */
final class DocumentTimeline
{
    /** @var array<string, true>|null */
    private static ?array $blackouts = null;

    /** @return array<string, mixed> */
    public static function forOffice(DocumentRequestClearance $row, ?CarbonInterface $now = null): array
    {
        $now ??= now();
        $waited = self::workingDaysBetween($row->created_at, $now);
        $remaining = self::workingDaysBetween($now, $row->due_at);
        $state = self::state($row->due_at, $now);
        $dueLabel = self::dueLabel($row->due_at, $now, $state);
        $late = $state === 'overdue' ? self::workingDaysBetween($row->due_at, $now) : 0;

        return [
            'state' => $state,
            'working_days_waiting' => $waited,
            'working_days_remaining' => $remaining,
            'working_days_late' => $late,
            'due_at' => $row->due_at?->toIso8601String(),
            'due_at_label' => ReportTimezone::format($row->due_at, 'D d M'),
            'due_chip_text' => match ($state) {
                'overdue' => 'Overdue · '.$late.' '.($late === 1 ? 'working day' : 'working days').' late · '.$dueLabel,
                'due_soon' => 'Due soon · '.$dueLabel,
                default => 'On track · '.$dueLabel,
            },
        ];
    }

    /** @return array<string, mixed> */
    public static function forRequest(DocumentRequest $request, ?CarbonInterface $now = null): array
    {
        $now ??= now();
        $request->loadMissing('clearances');
        $offices = $request->clearances
            ->whereNull('closed_at')
            ->map(fn (DocumentRequestClearance $row) => [
                'department' => $row->department,
                'label' => StudentClearance::departments()[$row->department] ?? $row->department,
                'status' => $row->status,
                'timeline' => self::forOffice($row, $now),
            ])
            ->values()
            ->all();

        $prepareDue = $request->prepare_due_at;

        return [
            'offices' => $offices,
            'working_days_waiting' => self::workingDaysBetween($request->created_at, $now),
            'state' => $prepareDue === null ? null : self::state($prepareDue, $now),
            'prepare_due_at' => $prepareDue?->toIso8601String(),
            'prepare_due_at_label' => ReportTimezone::format($prepareDue, 'd M Y'),
            'prepare_due_state' => $prepareDue === null ? null : self::state($prepareDue, $now),
            'typically_working_days_after_clearance' => self::prepareTargetDays($request->document_key),
        ];
    }

    public static function officeTargetDays(string $documentKey): int
    {
        return max(1, (int) config(
            "mmsc.documents.catalog.{$documentKey}.office_target_working_days",
            config('mmsc.documents.default_office_target_working_days', 2)
        ));
    }

    public static function prepareTargetDays(string $documentKey): int
    {
        return max(1, (int) config(
            "mmsc.documents.catalog.{$documentKey}.prepare_target_working_days",
            config('mmsc.documents.default_prepare_target_working_days', 3)
        ));
    }

    public static function dueAt(string $documentKey, ?CarbonInterface $from = null): CarbonImmutable
    {
        return self::addWorkingDays(
            CarbonImmutable::instance($from ?? now()),
            self::officeTargetDays($documentKey)
        );
    }

    public static function prepareDueAt(string $documentKey, ?CarbonInterface $from = null): CarbonImmutable
    {
        return self::addWorkingDays(
            CarbonImmutable::instance($from ?? now()),
            self::prepareTargetDays($documentKey)
        );
    }

    public static function state(CarbonInterface $dueAt, ?CarbonInterface $now = null): string
    {
        $now ??= now();

        if ($now->gt($dueAt->endOfDay()) && self::workingDaysBetween($dueAt, $now) > 0) {
            return 'overdue';
        }

        return self::workingDaysBetween($now, $dueAt) <= 1 ? 'due_soon' : 'on_track';
    }

    public static function workingDaysBetween(?CarbonInterface $from, ?CarbonInterface $to): int
    {
        if ($from === null || $to === null) {
            return 0;
        }

        $start = CarbonImmutable::instance($from)->startOfDay();
        $end = CarbonImmutable::instance($to)->startOfDay();

        if ($end->lessThanOrEqualTo($start)) {
            return 0;
        }

        $count = 0;

        for ($cursor = $start->addDay(); $cursor->lessThanOrEqualTo($end); $cursor = $cursor->addDay()) {
            if (self::isWorkingDay($cursor)) {
                $count++;
            }
        }

        return $count;
    }

    public static function addWorkingDays(CarbonInterface $from, int $days): CarbonImmutable
    {
        $date = CarbonImmutable::instance($from);
        $added = 0;

        while ($added < $days) {
            $date = $date->addDay();

            if (self::isWorkingDay($date)) {
                $added++;
            }
        }

        return $date;
    }

    public static function forgetCalendar(): void
    {
        self::$blackouts = null;
    }

    public static function dueLabel(?CarbonInterface $dueAt, CarbonInterface $now, string $state): string
    {
        if ($dueAt === null) {
            return 'due date unavailable';
        }

        $timezone = (string) config('mmsc.school.timezone', 'Asia/Manila');
        $due = CarbonImmutable::instance($dueAt)->setTimezone($timezone)->startOfDay();
        $today = CarbonImmutable::instance($now)->setTimezone($timezone)->startOfDay();

        if ($state === 'due_soon') {
            return match ($today->diffInDays($due, false)) {
                0 => 'due today',
                1 => 'due tomorrow',
                default => 'due '.$due->format('D d M'),
            };
        }

        return 'due '.$due->format('D d M');
    }

    private static function isWorkingDay(CarbonInterface $date): bool
    {
        $days = OnsiteScheduler::workingDays();
        if ($days === []) {
            $days = [1, 2, 3, 4, 5];
        }

        return in_array($date->dayOfWeekIso, $days, true)
            && ! isset(self::blackouts()[$date->toDateString()]);
    }

    /** @return array<string, true> */
    private static function blackouts(): array
    {
        return self::$blackouts ??= SchoolCalendarDate::query()
            ->whereIn('type', SchoolCalendarDate::BLOCKING_TYPES)
            ->get(['date', 'ends_on'])
            ->flatMap(fn (SchoolCalendarDate $entry) => collect(iterator_to_array($entry->eachDate()))
                ->map(fn (CarbonImmutable $day) => $day->toDateString()))
            ->mapWithKeys(fn (string $date) => [$date => true])
            ->all();
    }
}
