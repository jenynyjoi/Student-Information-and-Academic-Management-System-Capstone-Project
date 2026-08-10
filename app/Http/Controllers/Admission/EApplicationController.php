<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Support\AdmissionSession;
use App\Support\EApplicationSheet;
use App\Support\PdfRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * Renders the applicant's data into MMSC's official Application Form layout,
 * which they bring to the Registrar's Office with their original documents.
 *
 * One template serves both routes: {@see download()} prints it to a real PDF
 * through headless Chromium, and {@see show()} serves the same sheet as a
 * printable web page — the fallback wherever Node/Chromium isn't installed.
 *
 * The Registrar opens the identical sheet from the Admission Review queue; the
 * shared field mapping lives in {@see EApplicationSheet}.
 */
class EApplicationController extends Controller
{
    /**
     * The PDF download. Falls back to the printable page rather than erroring,
     * so the applicant always walks away with their form.
     */
    public function download(PdfRenderer $renderer): Response|RedirectResponse
    {
        $application = $this->application();

        $html = view('admission.e-application', [
            'application' => $application,
            'fields' => EApplicationSheet::fields($application),
            'logo' => EApplicationSheet::logoDataUri(),
        ])->render();

        $pdf = $renderer->render($html);

        if ($pdf === null) {
            return redirect()->route('admission.e-application');
        }

        $name = $application->reference_code ?: 'MMSC-Application-Form';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'.pdf"',
        ]);
    }

    public function show(): View
    {
        $application = $this->application();

        return view('admission.e-application', [
            'application' => $application,
            'fields' => EApplicationSheet::fields($application),
        ]);
    }

    private function application(): AdmissionApplication
    {
        $application = AdmissionSession::application();

        abort_if($application === null, 404);

        return $application;
    }
}
