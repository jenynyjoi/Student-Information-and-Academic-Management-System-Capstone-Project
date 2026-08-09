<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Support\AdmissionSession;
use App\Support\PdfRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Renders the applicant's data into MMSC's official Application Form layout,
 * which they bring to the Registrar's Office with their original documents.
 *
 * One template serves both routes: {@see download()} prints it to a real PDF
 * through headless Chromium, and {@see show()} serves the same sheet as a
 * printable web page — the fallback wherever Node/Chromium isn't installed.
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
            'fields' => $this->formFields($application),
            'logo' => $this->logoDataUri(),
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
            'fields' => $this->formFields($application),
        ]);
    }

    private function application(): AdmissionApplication
    {
        $application = AdmissionSession::application();

        abort_if($application === null, 404);

        return $application;
    }

    /**
     * Chromium loads the sheet from a temp file, so an asset() URL would point
     * outside its file:// context. Inlining the logo keeps it self-contained —
     * the same reason the password-reset email embeds its copy.
     */
    private function logoDataUri(): string
    {
        $path = public_path('images/messiah-logo.png');

        if (! is_file($path)) {
            return '';
        }

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($path));
    }

    /**
     * Flatten the application into exactly the boxes MMSC's paper form has.
     * Anything the online form never collects (mode of payment, ESC ID, the
     * signature) stays blank for the Registrar to complete by hand.
     *
     * @return array<string, mixed>
     */
    private function formFields(AdmissionApplication $application): array
    {
        $isTransferee = $application->applicant_type === 'transferee';

        return [
            'application_no' => $application->reference_code,
            'grade_level' => AdmissionApplication::GRADE_LEVELS[$application->grade_level] ?? null,
            'grade_level_detail' => $this->strandLine($application),
            'lrn' => $application->lrn,
            'mode_of_payment' => null,
            'esc_id_no' => null,

            'last_name' => $application->last_name,
            'first_name' => $application->first_name,
            'middle_name' => $application->middle_name,
            'suffix' => $application->suffix,

            'address' => $this->address($application),
            'telephone_no' => $application->telephone_no,

            'gender' => $application->gender,
            'birthday' => $application->date_of_birth?->format('F j, Y'),
            'birthplace' => $application->place_of_birth,
            'nationality' => $application->nationality,
            'religion' => $application->religion,

            // The paper form splits prior schooling into a transferee block and
            // a new-student block; only the applicant's own block is filled.
            'school_last_attended' => $isTransferee ? $application->prev_school_name : null,
            'last_grade_completed' => $isTransferee ? $application->last_grade_completed : null,
            'last_school_year_attended' => $isTransferee ? $application->school_year_completed : null,
            'school_graduated' => $isTransferee ? null : $application->prev_school_name,
            'last_school_year_completed' => $isTransferee ? null : $application->school_year_completed,

            'father_name' => $application->father_name,
            'father_occupation' => $application->father_occupation,
            'mother_name' => $application->mother_name,
            'mother_occupation' => $application->mother_occupation,

            'guardian_name' => $application->guardian_name,
            'guardian_relation' => $application->guardian_relation,
            'guardian_mobile' => $this->mobile($application->guardian_mobile),

            'siblings' => $this->siblings($application),
            'school_year' => $this->schoolYear($application),
        ];
    }

    /**
     * Senior High is the only level where the grade alone doesn't identify the
     * program, so the strand is printed under it — e.g. "Academic Strand — STEM".
     * Only the strand's short code is used; its full title would wrap the box
     * several times over.
     */
    private function strandLine(AdmissionApplication $application): ?string
    {
        if ($application->grade_level !== 'shs' || blank($application->shs_track)) {
            return null;
        }

        $track = AdmissionApplication::SHS_TRACKS[$application->shs_track] ?? null;

        $strand = collect(AdmissionApplication::SHS_STRANDS[$application->shs_track] ?? [])
            ->firstWhere('value', $application->shs_strand);

        $code = $strand ? Str::before($strand['label'], ' — ') : null;

        return collect([$track, $code])->filter()->implode(' — ');
    }

    private function address(AdmissionApplication $application): ?string
    {
        $parts = collect([
            $application->address_street,
            $application->address_barangay,
            $application->address_city,
            $application->address_province,
            $application->address_zip,
        ])->filter();

        return $parts->isEmpty() ? null : $parts->implode(', ');
    }

    /** Display 09171234567 as 0917 123 4567, matching the on-screen form. */
    private function mobile(?string $digits): ?string
    {
        if (blank($digits) || strlen($digits) !== 11) {
            return $digits;
        }

        return substr($digits, 0, 4).' '.substr($digits, 4, 3).' '.substr($digits, 7);
    }

    /**
     * Four numbered sibling slots, padded with blanks so the ruled lines on the
     * form always print even when the applicant listed fewer.
     *
     * @return array<int, string>
     */
    private function siblings(AdmissionApplication $application): array
    {
        $rows = collect($application->siblings ?? [])
            ->map(fn (array $sibling) => collect([$sibling['name'] ?? null, $sibling['grade'] ?? null])
                ->filter()
                ->implode(' — '))
            ->filter()
            ->take(4)
            ->values()
            ->all();

        return array_pad($rows, 4, '');
    }

    /**
     * The form prints "SCHOOL YEAR 20 __ - 20 __", so hand the view the two
     * pairs of digits that fill those blanks.
     *
     * @return array{0: string, 1: string}
     */
    private function schoolYear(AdmissionApplication $application): array
    {
        $years = explode('-', (string) $application->academic_year);

        return [
            substr($years[0] ?? '', -2),
            substr($years[1] ?? '', -2),
        ];
    }
}
