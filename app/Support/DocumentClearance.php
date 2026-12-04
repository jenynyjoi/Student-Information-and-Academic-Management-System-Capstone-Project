<?php

namespace App\Support;

use App\Models\DocumentRequest;
use App\Models\DocumentRequestClearance;
use App\Models\StudentClearance;

/**
 * Per-request office approvals for a document.
 *
 * This is intentionally separate from year/term clearance in
 * `student_clearances`: each row represents one office's decision about one
 * requested document, and absence is Pending rather than consent.
 */
final class DocumentClearance
{
    public const CLEARED = 'cleared';

    public const PENDING = 'pending';

    public const ON_HOLD = 'uncleared';

    public const NOT_REQUIRED = 'not_required';

    public const CLEAR = 'clear';

    public const WAITING = 'waiting';

    public const BLOCKED = 'blocked';

    /**
     * The per-request state for every office, including offices the catalog
     * does not require for this document.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function offices(DocumentRequest $request): array
    {
        $request->loadMissing('clearances');
        $required = self::requiredOffices($request->document_key);
        $rows = $request->clearances->whereNull('closed_at');

        return collect(StudentClearance::departments())
            ->map(function (string $label, string $key) use ($required, $rows) {
                if (! in_array($key, $required, true)) {
                    return [
                        'key' => $key,
                        'label' => $label,
                        'state' => self::NOT_REQUIRED,
                        'state_label' => 'Not required',
                        'reason' => null,
                        'required' => false,
                    ];
                }

                $row = $rows->firstWhere('department', $key);
                $state = match ($row?->status) {
                    DocumentRequestClearance::CLEARED => self::CLEARED,
                    DocumentRequestClearance::UNCLEARED => self::ON_HOLD,
                    default => self::PENDING,
                };

                return [
                    'key' => $key,
                    'label' => $label,
                    'state' => $state,
                    'state_label' => match ($state) {
                        self::CLEARED => 'Cleared',
                        self::ON_HOLD => 'On hold',
                        default => 'Awaiting sign-off',
                    },
                    'reason' => $row?->reason,
                    'required' => true,
                ];
            })
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    public static function evaluate(DocumentRequest $request): array
    {
        $offices = self::offices($request);
        $holds = array_values(array_filter($offices, fn (array $office) => $office['state'] === self::ON_HOLD));
        $waiting = array_values(array_filter($offices, fn (array $office) => $office['state'] === self::PENDING));

        return [
            'outcome' => match (true) {
                $holds !== [] => self::BLOCKED,
                $waiting !== [] => self::WAITING,
                default => self::CLEAR,
            },
            'offices' => $offices,
            'holds' => $holds,
            'waiting' => $waiting,
            'required' => self::requiredOffices($request->document_key),
        ];
    }

    /** @return array<string, mixed> */
    public static function snapshot(DocumentRequest $request): array
    {
        $evaluation = self::evaluate($request);

        return [
            'outcome' => $evaluation['outcome'],
            'checked_at' => now()->toIso8601String(),
            'holds' => array_map(fn (array $office) => [
                'key' => $office['key'],
                'label' => $office['label'],
                'reason' => $office['reason'],
            ], $evaluation['holds']),
            'waiting' => array_map(fn (array $office) => $office['label'], $evaluation['waiting']),
        ];
    }

    /** @return array<int, string> */
    public static function requiredOffices(string $documentKey): array
    {
        return array_values(array_intersect(
            (array) config("mmsc.documents.catalog.{$documentKey}.clearance", []),
            array_keys(StudentClearance::departments())
        ));
    }

    public static function precedingCleared(DocumentRequest $request): bool
    {
        $required = array_values(array_filter(
            self::requiredOffices($request->document_key),
            fn (string $office) => $office !== 'school_head'
        ));

        if ($required === []) {
            return true;
        }

        $rows = $request->clearances->whereNull('closed_at');

        return collect($required)->every(
            fn (string $office) => $rows->firstWhere('department', $office)?->status === DocumentRequestClearance::CLEARED
        );
    }

    public static function isGated(string $documentKey): bool
    {
        return self::requiredOffices($documentKey) !== [];
    }

    public static function explain(array $evaluation): string
    {
        return match ($evaluation['outcome']) {
            self::BLOCKED => 'This request is on hold with '.self::officeList($evaluation['holds']).'.',
            self::WAITING => 'This request is waiting for '.self::officeList($evaluation['waiting']).' to sign.',
            default => 'All required offices have signed.',
        };
    }

    /**
     * What a family may see about an office hold. Guidance's administrative
     * record remains within the office and never crosses to the family view.
     */
    public static function familyReason(array $office): ?string
    {
        if ($office['key'] === 'guidance') {
            return null;
        }

        return match ($office['key']) {
            'accounting' => 'Outstanding school account balance',
            'library' => 'Library accountability pending',
            'canteen' => 'Canteen account balance due',
            default => $office['reason'] ?: null,
        };
    }

    /** @param  array<int, array<string, mixed>>  $offices */
    private static function officeList(array $offices): string
    {
        $labels = array_map(fn (array $office) => $office['label'], $offices);

        if (count($labels) <= 1) {
            return $labels[0] ?? 'the required office';
        }

        $last = array_pop($labels);

        return implode(', ', $labels).' and '.$last;
    }
}
