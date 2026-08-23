<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SchoolCalendarDate;
use App\Support\SchoolCalendarExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response as ResponseFacade;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * "Download Official Calendar" — a comprehensive document, not a selection.
 *
 * Deliberately the only thing this controller does. The compose screen's own
 * publishing action — ticking "School website" / "Parent & Student Portal" /
 * "Staff Bulletin" on a notice, or a calendar entry's own "Public" flag — is
 * what makes something reach a portal; there is no separate "sync selected
 * items" step; visibility is a property of the row, checked live by whoever
 * reads it, the same way it is everywhere else in this system. A year's
 * official calendar is comprehensive by nature — nobody hands out half a
 * school year's dates — so there is nothing here to select, only a band to
 * choose and a year to confirm.
 */
class CalendarDownloadController extends Controller
{
    public function download(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'academic_year' => ['nullable', 'string', 'max:20'],
            'band' => ['nullable', Rule::in(array_keys(SchoolCalendarDate::BANDS))],
        ]);

        $year = $validated['academic_year'] ?? (string) config('mmsc.academic_year');
        $band = $validated['band'] ?? null;

        $result = SchoolCalendarExporter::render($year, $band);

        if (! $result['ok']) {
            throw ValidationException::withMessages(['academic_year' => $result['error']]);
        }

        AuditLog::record(
            'Downloaded the official school calendar — '.$year.($band ? ' ('.SchoolCalendarDate::BANDS[$band].')' : ''),
            $year,
            'admission',
            'info'
        );

        return ResponseFacade::download($result['path'], $result['filename']);
    }
}
