<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Support\AdmissionSession;
use Illuminate\View\View;

class AdmissionPageController extends Controller
{
    public function index(): View
    {
        $identity = AdmissionSession::get();
        $application = AdmissionSession::application();

        return view('apply-now', [
            'identity' => $identity,
            'application' => $application ? AdmissionApplicationController::present($application) : null,
            'googleConfigured' => filled(config('services.google.client_id')),
            'options' => AdmissionApplication::formOptions(),
        ]);
    }
}
