<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Support\EApplicationSheet;
use App\Support\PdfRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The applicant's E-Application sheet, as the Registrar sees it.
 *
 * Same template and same field mapping the applicant prints — {@see show()}
 * is loaded into an <iframe> inside the review screen's "View Application
 * Form" modal, so the Registrar reads the exact sheet that will be handed
 * across the counter, not a paraphrase of it.
 */
class ApplicationFormController extends Controller
{
    public function show(Request $request, AdmissionApplication $application): View
    {
        return view('admission.e-application', [
            'application' => $application,
            'fields' => EApplicationSheet::fields($application),
            // Inside the review modal the sheet drops its own toolbar — the
            // modal already has Print and Download PDF above it.
            'embedded' => $request->boolean('embedded'),
        ]);
    }

    /**
     * Falls back to the printable page when Node/Chromium isn't installed, so
     * the button degrades instead of erroring — same contract as the
     * applicant's own download.
     */
    public function download(AdmissionApplication $application, PdfRenderer $renderer): Response|RedirectResponse
    {
        $html = view('admission.e-application', [
            'application' => $application,
            'fields' => EApplicationSheet::fields($application),
            'logo' => EApplicationSheet::logoDataUri(),
        ])->render();

        $pdf = $renderer->render($html);

        if ($pdf === null) {
            return redirect()->route('registrar.applications.form', $application);
        }

        $name = $application->reference_code ?: 'MMSC-Application-Form';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'.pdf"',
        ]);
    }
}
