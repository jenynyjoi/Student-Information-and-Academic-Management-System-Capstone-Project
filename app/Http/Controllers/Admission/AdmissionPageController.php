<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Support\AdmissionSession;
use Illuminate\View\View;

class AdmissionPageController extends Controller
{
    public function index(AdmissionApplicationController $applications): View
    {
        $identity = AdmissionSession::get();
        $application = AdmissionSession::application();

        return view('apply-now', [
            'identity' => $identity,
            'application' => $application ? $applications->present($application) : null,
            'googleConfigured' => filled(config('services.google.client_id')),
            'options' => [
                'gradeLevels' => AdmissionApplication::GRADE_LEVELS,
                'shsTracks' => AdmissionApplication::SHS_TRACKS,
                'shsStrands' => AdmissionApplication::SHS_STRANDS,
                'applicantTypes' => AdmissionApplication::APPLICANT_TYPES,
                'voucherTypes' => array_keys(AdmissionApplication::VOUCHER_TYPES),
                'schoolYears' => collect(range(1, 5))
                    ->map(fn (int $i) => sprintf('SY %d–%d', now()->year - $i - 1, now()->year - $i))
                    ->all(),
            ],
        ]);
    }
}
