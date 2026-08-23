<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SchoolCalendarDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The school calendar. One table, two entrances.
 *
 * This began as the onsite-scheduling blackout list — a "Manage school
 * calendar" panel inside the admission onsite modal — and that entrance is
 * unchanged: it still calls these same endpoints, and `OnsiteScheduler` still
 * reads {@see SchoolCalendarDate::BLOCKING_TYPES} from what they write. This
 * controller is now also the Registrar's own Announcements & School Calendar
 * screen, which is the second entrance to the same table rather than a
 * competing one — the "one implementation, two entrances" shape already used
 * for the walk-in/E-Application admission form and both "Confirm Official
 * Enrollment" buttons.
 *
 * The onsite modal's panel only ever offered `holiday` / `registrar_closure`,
 * and still can — nothing here removes those two options from that entrance.
 * What changed is that a Registrar composing the actual year's calendar now
 * has all six real categories, a date range, and a grade-band scope to work
 * with, none of which the blackout-list version needed.
 */
class SchoolCalendarController extends Controller
{
    /**
     * Full payload for the Registrar's own screen: entries plus the form's
     * own bounds (types, fills, bands) — the config-shaped parts cost no query
     * and are what half the screen's dropdowns are built from.
     */
    public function index(Request $request): JsonResponse
    {
        $year = $request->string('academic_year')->toString() ?: (string) config('mmsc.academic_year');

        $dates = SchoolCalendarDate::query()
            ->forYear($year)
            ->orderBy('date')
            ->get()
            ->map(fn (SchoolCalendarDate $d) => self::row($d));

        return response()->json([
            'academic_year' => $year,
            'dates' => $dates,
            'types' => collect(SchoolCalendarDate::TYPE_LABELS)->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'fill' => SchoolCalendarDate::TYPE_FILLS[$key],
                // Whether an entry of this type closes the Registrar's window,
                // so the onsite modal can say which types it schedules around.
                // An examination day and a graduation are not closures — the
                // office is open, and that distinction is the whole reason
                // SchoolCalendarDate::BLOCKING_TYPES exists.
                'blocks_onsite' => in_array($key, SchoolCalendarDate::BLOCKING_TYPES, true),
            ])->values(),
            'bands' => collect(SchoolCalendarDate::BANDS)->map(fn (string $label, string $key) => [
                'key' => $key, 'label' => $label,
            ])->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validated($request);

        $entry = SchoolCalendarDate::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record(
            'Added school calendar entry: '.$entry->label.' ('.$entry->rangeLabel().')',
            $entry->label,
            'admission',
            'info'
        );

        return $this->fresh($validated['academic_year']);
    }

    public function update(Request $request, SchoolCalendarDate $schoolCalendarDate): JsonResponse
    {
        $validated = $this->validated($request, $schoolCalendarDate->id);

        $schoolCalendarDate->update($validated);

        AuditLog::record(
            'Updated school calendar entry: '.$schoolCalendarDate->label,
            $schoolCalendarDate->label,
            'admission',
            'info'
        );

        return $this->fresh($validated['academic_year']);
    }

    public function destroy(Request $request, SchoolCalendarDate $schoolCalendarDate): JsonResponse
    {
        $year = $schoolCalendarDate->academic_year;

        AuditLog::record(
            'Removed school calendar entry: '.$schoolCalendarDate->label.' ('.$schoolCalendarDate->date->format('M j, Y').')',
            $schoolCalendarDate->label,
            'admission',
            'warning'
        );

        $schoolCalendarDate->delete();

        return $this->fresh($year ?: (string) config('mmsc.academic_year'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:date'],
            'type' => ['required', Rule::in(array_keys(SchoolCalendarDate::TYPE_LABELS))],
            'label' => ['required', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:1000'],
            'grade_band' => ['nullable', Rule::in(array_keys(SchoolCalendarDate::BANDS))],
            'is_public' => ['sometimes', 'boolean'],
            'academic_year' => ['nullable', 'string', 'max:20'],
        ]);

        $data['academic_year'] = $data['academic_year'] ?? (string) config('mmsc.academic_year');

        /*
         * A Registrar closure has no reason to be public — it is an internal
         * scheduling fact about one office, not something a family reads a
         * calendar for. The checkbox is simply not offered for that type on
         * the client, but the server does not trust that alone.
         */
        if ($data['type'] === SchoolCalendarDate::TYPE_CLOSURE) {
            $data['is_public'] = false;
        } else {
            $data['is_public'] = $data['is_public'] ?? true;
        }

        if (SchoolCalendarDate::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('date', $data['date'])
            ->where('label', $data['label'])
            ->exists()) {
            throw ValidationException::withMessages([
                'label' => 'This entry already exists on that date.',
            ]);
        }

        return $data;
    }

    private function fresh(string $year): JsonResponse
    {
        $dates = SchoolCalendarDate::query()
            ->forYear($year)
            ->orderBy('date')
            ->get()
            ->map(fn (SchoolCalendarDate $d) => self::row($d));

        return response()->json(['ok' => true, 'dates' => $dates]);
    }

    /** @return array<string, mixed> */
    private static function row(SchoolCalendarDate $d): array
    {
        return [
            'id' => $d->id,
            'date' => $d->date->toDateString(),
            'ends_on' => $d->ends_on?->toDateString(),
            'date_label' => $d->date->format('l, F j, Y'),
            'range_label' => $d->rangeLabel(),
            'type' => $d->type,
            'type_label' => $d->typeLabel(),
            'fill' => $d->fillColor(),
            'label' => $d->label,
            'note' => $d->note,
            'grade_band' => $d->grade_band,
            'band_label' => $d->bandLabel(),
            'is_public' => (bool) $d->is_public,
            'created_by' => $d->createdBy?->name,
        ];
    }
}
