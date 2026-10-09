<?php

namespace App\Support;

use App\Models\DocumentRequest;
use App\Models\LearnerImport;
use App\Models\NotificationSetting;
use App\Models\SchoolRecordRequest;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\StudentWithdrawal;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Current, actionable Registrar alerts derived from the records that own them.
 * Read state is persisted separately; resolved work naturally leaves the feed.
 */
final class RegistrarNotificationFeed
{
    /** @return array{notifications: array<int, array<string, mixed>>, unread_count: int} */
    public static function payload(User $user): array
    {
        $year = (string) config('mmsc.academic_year');
        $items = [];

        if (NotificationSetting::enabled('registrar_clearance_alerts')) {
            StudentWithdrawal::query()
                ->with(['student.clearances'])
                ->where('status', StudentWithdrawal::PENDING)
                ->whereHas('student', fn ($query) => $query->where('academic_year', $year))
                ->orderByDesc('submitted_at')
                ->limit(5)
                ->get()
                ->each(function (StudentWithdrawal $withdrawal) use (&$items): void {
                    $student = $withdrawal->student;
                    $offices = $withdrawal->outstandingOffices();
                    $office = StudentClearance::departments()[$offices[0] ?? ''] ?? 'Registrar finalization';
                    $submittedAt = $withdrawal->submitted_at ?? $withdrawal->created_at;
                    $days = $submittedAt ? (int) $submittedAt->diffInDays(now()) : 0;

                    $items[] = self::item(
                        'withdrawal:'.$withdrawal->id,
                        'Withdrawal clearance pending',
                        self::titleCase($student->fullName()).' — '.$office.' sign-off pending '.max(1, $days).' '.Str::plural('day', max(1, $days)).'.',
                        $submittedAt,
                        'solar:danger-triangle-bold',
                        '#fef3c7',
                        '#a16207',
                        'records',
                    );
                });
        }

        if (NotificationSetting::enabled('registrar_document_request_alerts')) {
            DocumentRequest::query()
                ->with('student')
                ->whereIn('status', [
                    DocumentRequest::SUBMITTED,
                    DocumentRequest::ON_HOLD,
                    DocumentRequest::PROCESSING,
                    DocumentRequest::READY,
                ])
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->each(function (DocumentRequest $request) use (&$items): void {
                    $items[] = self::item(
                        'document-request:'.$request->id,
                        'New document request logged',
                        self::titleCase($request->student->fullName()).' — '.$request->document_label.' requested.',
                        $request->created_at,
                        'solar:document-add-bold',
                        '#eff6ff',
                        '#0d4c8f',
                        'requests',
                        0,
                    );
                });

            SchoolRecordRequest::query()
                ->where('direction', SchoolRecordRequest::INBOUND)
                ->whereNotIn('status', [SchoolRecordRequest::CLOSED, SchoolRecordRequest::ACKNOWLEDGED])
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->each(function (SchoolRecordRequest $request) use (&$items): void {
                    $items[] = self::item(
                        'record-request:'.$request->id,
                        'Inbound record request',
                        $request->school_name.' requested records for '.$request->learner_name.'.',
                        $request->created_at,
                        'solar:document-add-bold',
                        '#eff6ff',
                        '#0d4c8f',
                        'requests',
                        2,
                    );
                });
        }

        if (NotificationSetting::enabled('registrar_sectioning_alerts')) {
            $unassigned = Student::query()
                ->where('academic_year', $year)
                ->whereNull('section_id')
                ->whereIn('enrollment_status', [Student::TEMPORARILY_ENROLLED, Student::OFFICIALLY_ENROLLED])
                ->where(function ($query): void {
                    $query->whereNull('student_status')
                        ->orWhereNotIn('student_status', [
                            Student::WITHDRAWN,
                            Student::TRANSFERRED_OUT,
                            Student::DROPPED,
                        ]);
                })
                ->count();

            if ($unassigned > 0) {
                $items[] = self::item(
                    'sectioning:unassigned:'.$year.':'.$unassigned,
                    $unassigned.' learner'.($unassigned === 1 ? '' : 's').' awaiting section placement',
                    'Enrolled learners are waiting in the unassigned pool.',
                    now(),
                    'solar:widget-4-bold',
                    '#fff7ed',
                    '#c2410c',
                    'sectioning',
                );
                $items[array_key_last($items)]['time'] = 'Current status';
            }

            Section::query()
                ->where('academic_year', $year)
                ->where('is_finalized', true)
                ->whereNotNull('finalized_at')
                ->where('finalized_at', '>=', now()->subDays(30))
                ->withCount('students')
                ->orderByDesc('finalized_at')
                ->limit(5)
                ->get()
                ->each(function (Section $section) use (&$items): void {
                    $items[] = self::item(
                        'section-finalized:'.$section->id,
                        'Sectioning finalized',
                        $section->displayName().' — '.$section->students_count.' learners.',
                        $section->finalized_at,
                        'solar:medal-ribbons-star-bold',
                        '#f0fdf4',
                        '#15803d',
                        'sectioning',
                    );
                });
        }

        if (NotificationSetting::enabled('registrar_import_alerts')) {
            LearnerImport::query()
                ->where('academic_year', $year)
                ->where('status', LearnerImport::COMMITTED)
                ->whereNotNull('committed_at')
                ->where('committed_at', '>=', now()->subDays(30))
                ->orderByDesc('committed_at')
                ->limit(5)
                ->get()
                ->each(function (LearnerImport $import) use (&$items): void {
                    $items[] = self::item(
                        'learner-import:'.$import->id,
                        'Batch import completed',
                        $import->reference.' — '.$import->rows_imported.' learner'.($import->rows_imported === 1 ? '' : 's').' imported.',
                        $import->committed_at,
                        'solar:import-bold',
                        '#f1f5f9',
                        '#475569',
                        'records',
                    );
                });
        }

        usort($items, fn (array $a, array $b) => $b['_sort'] <=> $a['_sort']);
        $items = array_slice($items, 0, 20);
        $keys = array_column($items, 'id');
        $readKeys = $keys === []
            ? []
            : DB::table('registrar_notification_reads')
                ->where('user_id', $user->id)
                ->whereIn('notification_key', $keys)
                ->pluck('notification_key')
                ->all();
        $read = array_fill_keys($readKeys, true);

        $items = array_map(function (array $item) use ($read): array {
            unset($item['_sort']);
            $item['unread'] = ! isset($read[$item['id']]);

            return $item;
        }, $items);

        return [
            'notifications' => $items,
            'unread_count' => count(array_filter($items, fn (array $item) => $item['unread'])),
        ];
    }

    /** @return array<string, mixed> */
    private static function item(
        string $id,
        string $title,
        string $detail,
        mixed $date,
        string $icon,
        string $tint,
        string $foreground,
        string $target,
        ?int $subtab = null,
    ): array {
        $at = $date ? CarbonImmutable::parse($date) : CarbonImmutable::now();

        return [
            'id' => $id,
            'title' => $title,
            'detail' => $detail,
            'time' => $at->diffForHumans(),
            'icon' => $icon,
            'tint' => $tint,
            'fg' => $foreground,
            'target' => $target,
            'subtab' => $subtab,
            '_sort' => $at->getTimestamp(),
        ];
    }

    private static function titleCase(string $name): string
    {
        return mb_convert_case(mb_strtolower($name), MB_CASE_TITLE, 'UTF-8');
    }
}
