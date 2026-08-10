<?php

use App\Http\Controllers\Admin\AccessRequestController;
use App\Http\Controllers\Admin\AdminPortalController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\UserAccountController;
use App\Http\Controllers\Admission\AdmissionApplicationController;
use App\Http\Controllers\Admission\AdmissionPageController;
use App\Http\Controllers\Admission\EApplicationController;
use App\Http\Controllers\Admission\GoogleAuthController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Registrar\AdmissionReviewController;
use App\Http\Controllers\Registrar\ApplicationFormController;
use App\Http\Controllers\Registrar\RegistrarPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('school-landing');
})->name('school.landing');

Route::get('/apply-now', [AdmissionPageController::class, 'index'])->name('apply.now');

Route::prefix('apply-now')->name('admission.')->group(function () {
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
    Route::post('/auth/logout', [GoogleAuthController::class, 'logout'])->name('logout');

    Route::middleware('admission')->group(function () {
        Route::post('/step', [AdmissionApplicationController::class, 'saveStep'])->name('step');
        Route::post('/documents', [AdmissionApplicationController::class, 'uploadDocument'])->name('documents.upload');
        Route::delete('/documents', [AdmissionApplicationController::class, 'removeDocument'])->name('documents.remove');
        Route::post('/documents/to-follow', [AdmissionApplicationController::class, 'toggleToFollow'])->name('documents.to-follow');
        Route::post('/documents/affidavit', [AdmissionApplicationController::class, 'uploadAffidavit'])->name('documents.affidavit');
        Route::get('/documents/{docKey}', [AdmissionApplicationController::class, 'downloadDocument'])->name('documents.download');
        Route::post('/submit', [AdmissionApplicationController::class, 'submit'])->name('submit');
        Route::get('/e-application', [EApplicationController::class, 'show'])->name('e-application');
        Route::get('/e-application/download', [EApplicationController::class, 'download'])->name('e-application.download');
    });
});

Route::middleware('guest')->group(function () {
    Route::get('/portal-login', function () {
        return view('portal-login');
    })->name('portal.login');

    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminPortalController::class, 'index'])->name('portal');

    Route::post('/accounts', [UserAccountController::class, 'store'])->name('accounts.store');
    Route::patch('/accounts/{user}/status', [UserAccountController::class, 'updateStatus'])->name('accounts.status');
    Route::post('/accounts/{user}/reset-password', [UserAccountController::class, 'resetPassword'])->name('accounts.reset-password');

    Route::patch('/permissions', [RolePermissionController::class, 'update'])->name('permissions.update');

    Route::post('/access-requests/{accessRequest}/approve', [AccessRequestController::class, 'approve'])->name('access-requests.approve');
    Route::post('/access-requests/{accessRequest}/deny', [AccessRequestController::class, 'deny'])->name('access-requests.deny');
});

Route::middleware(['auth', 'role:registrar'])->prefix('registrar')->name('registrar.')->group(function () {
    Route::get('/', [RegistrarPortalController::class, 'index'])->name('portal');

    // The applicant's official Application Form, opened from the review screen.
    Route::get('/applications/{application}/form', [ApplicationFormController::class, 'show'])->name('applications.form');
    Route::get('/applications/{application}/form/download', [ApplicationFormController::class, 'download'])->name('applications.form.download');
    Route::get('/applications/{application}/documents/{docKey}', [AdmissionReviewController::class, 'previewDocument'])->name('applications.documents.preview');

    // Admission Review actions. Every one re-checks the stage it is leaving.
    Route::prefix('applications/{application}')->name('applications.')->group(function () {
        Route::post('/documents/verify', [AdmissionReviewController::class, 'verifyDocument'])->name('documents.verify');
        Route::post('/documents/verify-all', [AdmissionReviewController::class, 'verifyAll'])->name('documents.verify-all');
        Route::post('/documents/flag', [AdmissionReviewController::class, 'flagDocument'])->name('documents.flag');

        Route::post('/to-follow/approve', [AdmissionReviewController::class, 'approveToFollow'])->name('to-follow.approve');
        Route::post('/to-follow/decline', [AdmissionReviewController::class, 'declineToFollow'])->name('to-follow.decline');

        Route::post('/affidavit/verify', [AdmissionReviewController::class, 'verifyAffidavit'])->name('affidavit.verify');
        Route::post('/affidavit/replace', [AdmissionReviewController::class, 'requestAffidavitReplacement'])->name('affidavit.replace');

        Route::post('/approve-onsite', [AdmissionReviewController::class, 'approveOnsite'])->name('approve-onsite');
        Route::post('/confirm-onsite', [AdmissionReviewController::class, 'confirmOnsite'])->name('confirm-onsite');
        Route::post('/confirm-enrollment', [AdmissionReviewController::class, 'confirmEnrollment'])->name('confirm-enrollment');
        Route::post('/reject', [AdmissionReviewController::class, 'reject'])->name('reject');
        Route::post('/reactivate', [AdmissionReviewController::class, 'reactivate'])->name('reactivate');
    });
});

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/student', function () {
        return view('portal.student');
    })->name('student.portal');
});

Route::middleware(['auth', 'role:accounting'])->group(function () {
    Route::get('/accounting', function () {
        return view('portal.accounting');
    })->name('accounting.portal');
});

Route::middleware(['auth', 'role:parent'])->group(function () {
    Route::get('/parent', function () {
        return view('portal.parent');
    })->name('parent.portal');
});

Route::middleware(['auth', 'role:adviser'])->group(function () {
    Route::get('/adviser', function () {
        return view('portal.adviser');
    })->name('adviser.portal');
});

Route::middleware(['auth', 'role:guidance'])->group(function () {
    Route::get('/guidance', function () {
        return view('portal.guidance');
    })->name('guidance.portal');
});

Route::middleware(['auth', 'role:library'])->group(function () {
    Route::get('/library', function () {
        return view('portal.library');
    })->name('library.portal');
});

Route::middleware(['auth', 'role:canteen'])->group(function () {
    Route::get('/canteen', function () {
        return view('portal.canteen');
    })->name('canteen.portal');
});

Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/superadmin', function () {
        return view('portal.superadmin');
    })->name('superadmin.portal');
});

Route::middleware(['auth', 'role:school_head'])->group(function () {
    Route::get('/school-head', function () {
        return view('portal.school-head');
    })->name('schoolhead.portal');
});
