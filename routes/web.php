<?php

use App\Http\Controllers\Accounting\AccountingPortalController;
use App\Http\Controllers\Accounting\AdmissionPaymentController;
use App\Http\Controllers\Admin\AccessRequestController;
use App\Http\Controllers\Admin\AdminPortalController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\UserAccountController;
use App\Http\Controllers\Admission\AdmissionApplicationController;
use App\Http\Controllers\Admission\AdmissionPageController;
use App\Http\Controllers\Admission\EApplicationController;
use App\Http\Controllers\Admission\GoogleAuthController;
use App\Http\Controllers\Admission\TrackingController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Portal\CorrectionRequestController;
use App\Http\Controllers\Portal\DocumentRequestController;
use App\Http\Controllers\Portal\FamilySyncController;
use App\Http\Controllers\Portal\ParentPortalController;
use App\Http\Controllers\Portal\PortalPreferenceController;
use App\Http\Controllers\Portal\StudentPortalController;
use App\Http\Controllers\Portal\TransferRequestController;
use App\Http\Controllers\Registrar\AdmissionReviewController;
use App\Http\Controllers\Registrar\ApplicationFormController;
use App\Http\Controllers\Registrar\CorrectionReviewController;
use App\Http\Controllers\Registrar\DocumentRequestReviewController;
use App\Http\Controllers\Registrar\EnrollmentStatusController;
use App\Http\Controllers\Registrar\RecordTransferController;
use App\Http\Controllers\Registrar\RegistrarPortalController;
use App\Http\Controllers\Registrar\RegistrarSyncController;
use App\Http\Controllers\Registrar\SchoolCalendarController;
use App\Http\Controllers\Registrar\SectioningController;
use App\Http\Controllers\Registrar\StudentRecordController;
use App\Http\Controllers\Registrar\TransferReviewController;
use App\Http\Controllers\Registrar\WalkInApplicationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('school-landing');
})->name('school.landing');

Route::get('/apply-now', [AdmissionPageController::class, 'index'])->name('apply.now');

Route::prefix('apply-now')->name('admission.')->group(function () {
    // The tracking portal renders its own signed-out state, so it sits outside
    // the `admission` middleware — a parent following a link from an email
    // should meet a Google button, not a 401.
    Route::get('/track', [TrackingController::class, 'show'])->name('track');

    // A blank form, not applicant data — no session or admission middleware
    // needed, so an emailed link works whether or not the recipient is
    // signed in.
    Route::get('/affidavit-template', [AdmissionApplicationController::class, 'downloadAffidavitTemplate'])->name('affidavit-template');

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
        Route::patch('/track/portal-choice', [TrackingController::class, 'updatePortalChoice'])->name('track.portal-choice');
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

// The first-login gate. `EnsurePasswordChanged` redirects every other
// authenticated route here while the account still carries the temporary
// password it was issued with, so these two must stay outside every portal's
// role middleware — the account holder has to be able to reach them before
// they have reached anything else.
Route::middleware('auth')->group(function () {
    Route::get('/set-password', [ChangePasswordController::class, 'show'])->name('password.change');
    Route::post('/set-password', [ChangePasswordController::class, 'store'])->name('password.change.store');
});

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

    // Real-time sync background refetches — one GET per topic, see
    // App\Support\RealtimeSync and resources/js/realtime.js.
    Route::prefix('sync')->name('sync.')->group(function () {
        Route::get('/admission-queue', [RegistrarSyncController::class, 'admissionQueue'])->name('admission-queue');
        Route::get('/sectioning', [RegistrarSyncController::class, 'sectioning'])->name('sectioning');
        Route::get('/enrollment-status', [RegistrarSyncController::class, 'enrollmentStatus'])->name('enrollment-status');
        Route::get('/student-records', [RegistrarSyncController::class, 'studentRecords'])->name('student-records');
        Route::get('/corrections', [RegistrarSyncController::class, 'corrections'])->name('corrections');
        Route::get('/transfers', [RegistrarSyncController::class, 'transfers'])->name('transfers');
        Route::get('/document-requests', [RegistrarSyncController::class, 'documentRequests'])->name('document-requests');
        Route::get('/record-transfers', [RegistrarSyncController::class, 'recordTransfers'])->name('record-transfers');
    });

    // The applicant's official Application Form, opened from the review screen.
    Route::get('/applications/{application}/form', [ApplicationFormController::class, 'show'])->name('applications.form');
    Route::get('/applications/{application}/form/download', [ApplicationFormController::class, 'download'])->name('applications.form.download');
    Route::get('/applications/{application}/documents/{docKey}', [AdmissionReviewController::class, 'previewDocument'])->name('applications.documents.preview');

    // Walk-in intake — a family with no Google account, filled in entirely by
    // the Registrar. Bound to the application id on every request rather than
    // the online flow's session identity, so two walk-ins handled in two
    // browser tabs can never cross-write into each other's application.
    Route::post('/applications/walk-in', [WalkInApplicationController::class, 'store'])->name('applications.walk-in.store');
    Route::prefix('applications/{application}/walk-in')->name('applications.walk-in.')->group(function () {
        Route::post('/step', [WalkInApplicationController::class, 'saveStep'])->name('step');
        Route::post('/documents', [WalkInApplicationController::class, 'toggleDocument'])->name('documents');
        Route::post('/submit', [WalkInApplicationController::class, 'submit'])->name('submit');
        Route::delete('/', [WalkInApplicationController::class, 'destroy'])->name('destroy');
    });

    // Admission Review actions. Every one re-checks the stage it is leaving.
    Route::prefix('applications/{application}')->name('applications.')->group(function () {
        Route::post('/documents/verify', [AdmissionReviewController::class, 'verifyDocument'])->name('documents.verify');
        Route::post('/documents/verify-all', [AdmissionReviewController::class, 'verifyAll'])->name('documents.verify-all');
        Route::post('/documents/flag', [AdmissionReviewController::class, 'flagDocument'])->name('documents.flag');
        Route::post('/revoke-voucher', [AdmissionReviewController::class, 'revokeVoucher'])->name('revoke-voucher');

        Route::post('/to-follow/approve', [AdmissionReviewController::class, 'approveToFollow'])->name('to-follow.approve');
        Route::post('/to-follow/decline', [AdmissionReviewController::class, 'declineToFollow'])->name('to-follow.decline');

        Route::post('/affidavit/verify', [AdmissionReviewController::class, 'verifyAffidavit'])->name('affidavit.verify');
        Route::post('/affidavit/replace', [AdmissionReviewController::class, 'requestAffidavitReplacement'])->name('affidavit.replace');

        Route::get('/onsite-capacity', [AdmissionReviewController::class, 'onsiteCapacity'])->name('onsite-capacity');
        Route::post('/approve-onsite', [AdmissionReviewController::class, 'approveOnsite'])->name('approve-onsite');
        Route::post('/confirm-onsite', [AdmissionReviewController::class, 'confirmOnsite'])->name('confirm-onsite');
        Route::post('/confirm-enrollment', [AdmissionReviewController::class, 'confirmEnrollment'])->name('confirm-enrollment');
        Route::post('/reject', [AdmissionReviewController::class, 'reject'])->name('reject');
        Route::post('/reactivate', [AdmissionReviewController::class, 'reactivate'])->name('reactivate');
    });

    // Blackout dates (holidays, Registrar closures) for onsite verification
    // scheduling — see App\Support\OnsiteScheduler.
    Route::prefix('school-calendar')->name('school-calendar.')->group(function () {
        Route::get('/', [SchoolCalendarController::class, 'index'])->name('index');
        Route::post('/', [SchoolCalendarController::class, 'store'])->name('store');
        Route::delete('/{schoolCalendarDate}', [SchoolCalendarController::class, 'destroy'])->name('destroy');
    });

    // Class sectioning. A learner may only join a section of their own grade
    // and strand, and a published section is closed to further drags.
    Route::prefix('sectioning')->name('sectioning.')->group(function () {
        Route::post('/sections', [SectioningController::class, 'store'])->name('sections.store');
        Route::patch('/sections/{section}', [SectioningController::class, 'update'])->name('sections.update');
        Route::delete('/sections/{section}', [SectioningController::class, 'destroy'])->name('sections.destroy');
        Route::post('/sections/{section}/merge', [SectioningController::class, 'dissolveAndMerge'])->name('sections.merge');
        Route::post('/sections/{section}/assign', [SectioningController::class, 'assign'])->name('sections.assign');
        Route::post('/students/{student}/unassign', [SectioningController::class, 'unassign'])->name('students.unassign');
        Route::post('/rebalance', [SectioningController::class, 'rebalance'])->name('rebalance');

        // DRAFT → FINALIZED is what publishes a section downstream, so it is
        // gated on the capacity rules; reopening withdraws it again.
        Route::post('/finalize', [SectioningController::class, 'finalize'])->name('finalize');
        Route::post('/reopen', [SectioningController::class, 'reopen'])->name('reopen');

        // The one class roster. Student Records opens this same endpoint —
        // there is no second implementation to drift from it.
        Route::get('/sections/{section}/roster', [SectioningController::class, 'roster'])->name('sections.roster');
        Route::get('/sections/{section}/roster/pdf', [SectioningController::class, 'exportRoster'])->name('sections.roster.pdf');
        Route::get('/sections/{section}/roster/sf1', [SectioningController::class, 'exportSf1'])->name('sections.roster.sf1');
    });

    // Student Records — one axis per endpoint, because each answers a
    // different question about the learner.
    Route::prefix('records')->name('records.')->group(function () {
        Route::get('/students/{student}', [StudentRecordController::class, 'show'])->name('show');
        Route::patch('/students/{student}/student-status', [StudentRecordController::class, 'updateStudentStatus'])->name('student-status');
        Route::patch('/students/{student}/eosy-status', [StudentRecordController::class, 'updateEosyStatus'])->name('eosy-status');
        Route::patch('/students/{student}/post-school-status', [StudentRecordController::class, 'updatePostSchoolStatus'])->name('post-school-status');
        Route::patch('/students/{student}/sf10', [StudentRecordController::class, 'updateSf10'])->name('sf10');
        Route::patch('/students/{student}/info', [StudentRecordController::class, 'updateInfo'])->name('info');

        // Withdrawal is a filed request with its own clearance round — the
        // learner's status only changes once every office has signed.
        Route::post('/students/{student}/withdrawal', [StudentRecordController::class, 'initiateWithdrawal'])->name('withdrawal.store');
        Route::post('/students/{student}/withdrawal/complete', [StudentRecordController::class, 'completeWithdrawal'])->name('withdrawal.complete');
        Route::post('/students/{student}/withdrawal/cancel', [StudentRecordController::class, 'cancelWithdrawal'])->name('withdrawal.cancel');
    });

    // Enrollment Status. A learner never becomes Officially Enrolled because a
    // document was uploaded — receiving, verifying and converting are three
    // separate acts, and each endpoint re-checks the state it is leaving.
    Route::prefix('enrollment')->name('enrollment.')->group(function () {
        Route::post('/students/{student}/documents/{document}/receive', [EnrollmentStatusController::class, 'receiveDocument'])->name('documents.receive');
        Route::patch('/students/{student}/documents/{document}/deadline', [EnrollmentStatusController::class, 'updateDeadline'])->name('documents.deadline');
        Route::post('/students/{student}/make-official', [EnrollmentStatusController::class, 'makeOfficial'])->name('make-official');
        Route::post('/reminders', [EnrollmentStatusController::class, 'sendReminders'])->name('reminders');
    });

    // Data Correction Queue — the only route by which a family's input reaches
    // a DepEd-matched column, and it still goes through the Registrar.
    Route::prefix('corrections')->name('corrections.')->group(function () {
        Route::get('/{correction}/document', [CorrectionReviewController::class, 'document'])->name('document');
        Route::post('/{correction}/approve', [CorrectionReviewController::class, 'approve'])->name('approve');
        Route::post('/{correction}/reject', [CorrectionReviewController::class, 'reject'])->name('reject');
    });

    // Section Transfer Queue, shown inside Sectioning once it is finalized —
    // while sectioning is a draft the Registrar moves learners directly and no
    // request exists to decide.
    Route::prefix('transfers')->name('transfers.')->group(function () {
        Route::post('/{transfer}/approve', [TransferReviewController::class, 'approve'])->name('approve');
        Route::post('/{transfer}/reject', [TransferReviewController::class, 'reject'])->name('reject');
    });

    /*
    | Document Requests — three workflows on one screen, and they are not
    | variations of each other:
    |
    |   Learner Requests   a family asks MMSC for a document (below)
    |   Outbound           MMSC asks another school for a record
    |   Inbound            another school asks MMSC for a record
    |
    | Direction is always read from MMSC's position, so Outbound is an
    | outgoing *request* — the records travel back the other way.
    */
    Route::prefix('document-requests')->name('document-requests.')->group(function () {
        Route::post('/{documentRequest}/release', [DocumentRequestReviewController::class, 'release'])->name('release');
        Route::post('/{documentRequest}/claim', [DocumentRequestReviewController::class, 'claim'])->name('claim');
        Route::post('/{documentRequest}/override', [DocumentRequestReviewController::class, 'override'])->name('override');
        Route::post('/{documentRequest}/notify', [DocumentRequestReviewController::class, 'notify'])->name('notify');

        // SF10 came in through the portal as a school-to-school ask; this is
        // where it becomes a tracked Inbound transfer with its own reference.
        Route::post('/{documentRequest}/start-transfer', [DocumentRequestReviewController::class, 'startTransfer'])->name('start-transfer');
    });

    Route::prefix('record-transfers')->name('record-transfers.')->group(function () {
        Route::post('/outbound', [RecordTransferController::class, 'storeOutbound'])->name('outbound.store');
        Route::post('/{transfer}/send', [RecordTransferController::class, 'send'])->name('send');
        Route::post('/{transfer}/follow-up', [RecordTransferController::class, 'followUp'])->name('follow-up');
        Route::post('/{transfer}/received', [RecordTransferController::class, 'markReceived'])->name('received');
        Route::post('/{transfer}/verify', [RecordTransferController::class, 'verify'])->name('verify');

        Route::post('/inbound', [RecordTransferController::class, 'storeInbound'])->name('inbound.store');
        Route::post('/{transfer}/prepare', [RecordTransferController::class, 'prepare'])->name('prepare');
        Route::post('/{transfer}/release', [RecordTransferController::class, 'logRelease'])->name('release');
        Route::post('/{transfer}/acknowledge', [RecordTransferController::class, 'acknowledge'])->name('acknowledge');

        Route::post('/{transfer}/close', [RecordTransferController::class, 'close'])->name('close');
        Route::get('/{transfer}/attachment', [RecordTransferController::class, 'attachment'])->name('attachment');
    });
});

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/student', [StudentPortalController::class, 'index'])->name('student.portal');
});

/*
| Requests a family raises about their own learner record.
|
| Shared by both portals rather than duplicated under each: a student and a
| parent file the identical ticket, and the controllers resolve *which* learner
| from the signed-in account — a student to themselves, a parent to a child
| checked against their own linkage. Splitting these per role would be two
| copies of one set of rules.
*/
Route::middleware(['auth', 'role:student,parent'])->prefix('my')->name('portal.')->group(function () {
    Route::post('/corrections', [CorrectionRequestController::class, 'store'])->name('corrections.store');
    Route::get('/corrections/{correction}/document', [CorrectionRequestController::class, 'download'])->name('corrections.document');
    Route::post('/transfers', [TransferRequestController::class, 'store'])->name('transfers.store');

    // Document requests. The ordinary counter documents and SF10 take separate
    // endpoints because they are separate things: SF10 is the permanent
    // academic record and moves school-to-school, so it collects a receiving
    // school rather than a number of copies.
    Route::post('/document-requests', [DocumentRequestController::class, 'store'])->name('document-requests.store');
    Route::post('/document-requests/school-to-school', [DocumentRequestController::class, 'storeSchoolToSchool'])->name('document-requests.school-to-school');
    Route::post('/document-requests/{documentRequest}/cancel', [DocumentRequestController::class, 'cancel'])->name('document-requests.cancel');
    Route::patch('/parent-access', [PortalPreferenceController::class, 'updateParentAccess'])->name('parent-access');
    Route::get('/sync/record', [FamilySyncController::class, 'record'])->name('sync.record');
});

Route::middleware(['auth', 'role:accounting'])->prefix('accounting')->name('accounting.')->group(function () {
    Route::get('/', [AccountingPortalController::class, 'index'])->name('portal');

    // The Cashier's admission window. Only these endpoints can set
    // `payment_cleared`, which is what the Registrar's final step waits on.
    Route::prefix('admissions/{application}')->name('admissions.')->group(function () {
        Route::post('/assess', [AdmissionPaymentController::class, 'assess'])->name('assess');
        Route::post('/payments', [AdmissionPaymentController::class, 'recordPayment'])->name('payments.store');
        Route::delete('/payments/{payment}', [AdmissionPaymentController::class, 'voidPayment'])->name('payments.void');
        Route::post('/clear', [AdmissionPaymentController::class, 'clear'])->name('clear');
    });
});

Route::middleware(['auth', 'role:parent'])->group(function () {
    Route::get('/parent', [ParentPortalController::class, 'index'])->name('parent.portal');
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
