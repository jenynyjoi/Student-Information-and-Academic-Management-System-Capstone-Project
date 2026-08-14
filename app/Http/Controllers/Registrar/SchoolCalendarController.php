<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SchoolCalendarDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Blackout dates the Registrar maintains for onsite verification scheduling
 * — holidays and ad hoc office closures. {@see App\Support\OnsiteScheduler}
 * is the only thing that reads this list to decide day availability.
 */
class SchoolCalendarController extends Controller
{
    public function index(): JsonResponse
    {
        $dates = SchoolCalendarDate::orderBy('date')->get()->map(fn (SchoolCalendarDate $d) => [
            'id' => $d->id,
            'date' => $d->date->toDateString(),
            'date_label' => $d->date->format('l, F j, Y'),
            'type' => $d->type,
            'type_label' => SchoolCalendarDate::TYPE_LABELS[$d->type] ?? $d->type,
            'label' => $d->label,
        ]);

        return response()->json(['dates' => $dates]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'unique:school_calendar_dates,date'],
            'type' => ['required', Rule::in([SchoolCalendarDate::TYPE_HOLIDAY, SchoolCalendarDate::TYPE_CLOSURE])],
            'label' => ['required', 'string', 'max:120'],
        ]);

        $date = SchoolCalendarDate::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record(
            'Added school calendar date: '.$date->label.' ('.$date->date->format('M j, Y').')',
            $date->label,
            'admission',
            'info'
        );

        return response()->json(['ok' => true, 'id' => $date->id]);
    }

    public function destroy(SchoolCalendarDate $schoolCalendarDate): JsonResponse
    {
        AuditLog::record(
            'Removed school calendar date: '.$schoolCalendarDate->label.' ('.$schoolCalendarDate->date->format('M j, Y').')',
            $schoolCalendarDate->label,
            'admission',
            'warning'
        );

        $schoolCalendarDate->delete();

        return response()->json(['ok' => true]);
    }
}
