<?php

use App\Http\Controllers\Account\AccountSecurityController;
use App\Http\Controllers\Accounting\AccountingClearanceController;
use App\Http\Controllers\Accounting\AccountingPortalController;
use App\Http\Controllers\Accounting\AccountingSyncController;
use App\Http\Controllers\Accounting\AdmissionPaymentController;
use App\Http\Controllers\Accounting\CanteenAdjustmentController;
use App\Http\Controllers\Accounting\CashierDrawerController;
use App\Http\Controllers\Accounting\ChargeController;
use App\Http\Controllers\Accounting\StudentAssessmentController;
use App\Http\Controllers\Accounting\StudentPaymentController;
use App\Http\Controllers\Admin\AdminPortalController;
use App\Http\Controllers\Admin\AdminSyncController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\SchoolConfigController;
use App\Http\Controllers\Admin\UserAccountController;
use App\Http\Controllers\Admission\AdmissionApplicationController;
use App\Http\Controllers\Admission\AdmissionPageController;
use App\Http\Controllers\Admission\EApplicationController;
use App\Http\Controllers\Admission\GoogleAuthController;
use App\Http\Controllers\Admission\ReactivationController;
use App\Http\Controllers\Admission\TrackingController;
use App\Http\Controllers\Adviser\AdviserAcademicController;
use App\Http\Controllers\Adviser\AdviserClearanceController;
use App\Http\Controllers\Adviser\AdviserGradeController;
use App\Http\Controllers\Adviser\AdviserPortalController;
use App\Http\Controllers\Adviser\AdviserSyncController;
use App\Http\Controllers\Adviser\AdviserVerificationController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Canteen\CanteenAccountController;
use App\Http\Controllers\Canteen\CanteenClearanceController;
use App\Http\Controllers\Canteen\CanteenPortalController;
use App\Http\Controllers\Canteen\CanteenSyncController;
use App\Http\Controllers\Canteen\CanteenTransactionController;
use App\Http\Controllers\DocumentOfficeController;
use App\Http\Controllers\Escalations\EscalationRequestController;
use App\Http\Controllers\Guidance\GuidanceCaseController;
use App\Http\Controllers\Guidance\GuidanceClearanceController;
use App\Http\Controllers\Guidance\GuidancePortalController;
use App\Http\Controllers\Guidance\GuidanceRequirementController;
use App\Http\Controllers\Guidance\GuidanceSessionController;
use App\Http\Controllers\Guidance\GuidanceSyncController;
use App\Http\Controllers\Library\LibraryAccountabilityController;
use App\Http\Controllers\Library\LibraryCirculationController;
use App\Http\Controllers\Library\LibraryClearanceController;
use App\Http\Controllers\Library\LibraryMaterialController;
use App\Http\Controllers\Library\LibraryPortalController;
use App\Http\Controllers\Library\LibrarySyncController;
use App\Http\Controllers\Portal\CorrectionRequestController;
use App\Http\Controllers\Portal\DocumentRequestController;
use App\Http\Controllers\Portal\FamilySyncController;
use App\Http\Controllers\Portal\PortalNotificationController;
use App\Http\Controllers\Portal\ParentPortalController;
use App\Http\Controllers\Portal\PortalPreferenceController;
use App\Http\Controllers\Portal\ReenrollmentController;
use App\Http\Controllers\Portal\StaffAnnouncementsController;
use App\Http\Controllers\Portal\StudentPortalController;
use App\Http\Controllers\Portal\TransferRequestController;
use App\Http\Controllers\Registrar\AdmissionReviewController;
use App\Http\Controllers\Registrar\AnnouncementController;
use App\Http\Controllers\Registrar\ApplicationFormController;
use App\Http\Controllers\Registrar\CalendarDownloadController;
use App\Http\Controllers\Registrar\CorrectionReviewController;
use App\Http\Controllers\Registrar\DocumentRequestReviewController;
use App\Http\Controllers\Registrar\EnrollmentStatusController;
use App\Http\Controllers\Registrar\GlobalSearchController;
use App\Http\Controllers\Registrar\LearnerImportController;
use App\Http\Controllers\Registrar\RecordTransferController;
use App\Http\Controllers\Registrar\RegistrarNotificationController;
use App\Http\Controllers\Registrar\RegistrarPortalController;
use App\Http\Controllers\Registrar\RegistrarReportController;
use App\Http\Controllers\Registrar\RegistrarSyncController;
use App\Http\Controllers\Registrar\ReportCardReviewController;
use App\Http\Controllers\Registrar\SchoolCalendarController;
use App\Http\Controllers\Registrar\SectioningController;
use App\Http\Controllers\Registrar\SettingsController;
use App\Http\Controllers\Registrar\StudentRecordController;
use App\Http\Controllers\Registrar\TransferReviewController;
use App\Http\Controllers\Registrar\WalkInApplicationController;
use App\Http\Controllers\Registrar\YearEndController;
use App\Http\Controllers\SchoolHead\SchoolHeadClearanceController;
use App\Http\Controllers\SchoolHead\SchoolHeadEscalationController;
use App\Http\Controllers\SchoolHead\SchoolHeadPortalController;
use App\Http\Controllers\SchoolHead\SchoolHeadReportController;
use App\Http\Controllers\SchoolHead\SchoolHeadSyncController;
use App\Http\Controllers\SchoolLandingController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SuperAdmin\BackupController;
use App\Http\Controllers\SuperAdmin\RolloverRecoveryController;
use App\Http\Controllers\SuperAdmin\SecurityIncidentController;
use App\Http\Controllers\SuperAdmin\SecurityPolicyController;
use App\Http\Controllers\SuperAdmin\SuperAdminPortalController;
use App\Http\Controllers\SuperAdmin\SuperAdminSyncController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SchoolLandingController::class, 'index'])->name('school.landing');

Route::get('/apply-now', [AdmissionPageController::class, 'index'])->name('apply.now');
Route::post('/returning-student/lookup', [ReactivationController::class, 'lookup'])->middleware('throttle:6,1')->name('reactivation.lookup');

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
        Route::get('/track/onsite-dates', [TrackingController::class, 'onsiteDates'])->name('track.onsite-dates');
        Route::post('/track/reschedule', [TrackingController::class, 'rescheduleOnsite'])->name('track.reschedule');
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

// website
Route::controller(SiteController::class)->group(function () {
    Route::get('/admission-process', 'admissions')->name('site.admissions');
    Route::get('/school-calendar', 'calendar')->name('site.calendar');
    Route::get('/contact-us', 'contact')->name('site.contact');
    Route::get('/athletics', 'athletics')->name('site.athletics');
    Route::get('/mmsc-life', 'life')->name('site.life');
    Route::post('/contact-us', 'sendContact')->middleware('throttle:5,10')->name('site.contact.send');
});

/*
 * The second-factor gate, for the roles that hold the school's data.
 *
 * Outside every portal's role middleware for exactly the reason the
 * first-login gate is: `EnsureTwoFactorSatisfied` redirects every other
 * authenticated route here, so these have to be reachable before anything
 * else is. Turning somebody ELSE's second factor off is an account action
 * and lives in the Administrator portal — putting it here would be a
 * self-service path around the control.
 */
/*
 * The signed-in account's own credentials.
 *
 * Outside every portal's role middleware because every portal links to it —
 * one implementation of "change my password" with eleven entrances, rather than
 * eleven screens each doing their own thing (which is what produced a portal
 * whose Change Password button flashed a message and changed nothing).
 */
Route::middleware('auth')->group(function () {
    Route::post('/account/password', [AccountSecurityController::class, 'updatePassword'])->name('account.password');
});

Route::middleware('auth')->group(function () {
    Route::get('/setup-2fa', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/setup-2fa', [TwoFactorController::class, 'confirm'])->name('two-factor.setup.store');
    Route::get('/verify-2fa', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/verify-2fa', [TwoFactorController::class, 'verify'])->name('two-factor.challenge.store');
});

/*
 * ADMIN — system governance.
 *
 * Accounts, roles, school configuration, security and the audit trail. There is
 * deliberately no route here that enrols a learner, posts a grade, takes a
 * payment, signs a clearance or runs the year-end rollover: those belong to the
 * Registrar, Adviser, Accounting and School Head portals, and Admin monitors
 * them rather than doing their work. See App\Support\AdminPortalPresenter.
 */
Route::middleware(['auth', 'role:admin,super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminPortalController::class, 'index'])->name('portal');

    // Tabs, fetched on first open — the page seeds only the Dashboard.
    Route::prefix('sync')->name('sync.')->group(function () {
        Route::get('/dashboard', [AdminSyncController::class, 'dashboard'])->name('dashboard');
        Route::get('/accounts', [AdminSyncController::class, 'accounts'])->name('accounts');
        Route::get('/permissions', [AdminSyncController::class, 'permissions'])->name('permissions');
        Route::get('/configuration', [AdminSyncController::class, 'configuration'])->name('configuration');
        Route::get('/audit', [AdminSyncController::class, 'audit'])->name('audit');
        Route::get('/security', [AdminSyncController::class, 'security'])->name('security');
        Route::get('/health', [AdminSyncController::class, 'health'])->name('health');
    });

    /*
     * Accounts. Note what is absent: nothing creates a student or parent
     * account. A family account follows a learner record — the Registrar enrols
     * or imports the child and provisioning issues the invitation — so Admin's
     * job on one of those is the exception: re-invite, unlock, suspend.
     */
    Route::post('/accounts', [UserAccountController::class, 'store'])->name('accounts.store');

    /*
     * Creating a Super Administrator is its own act, deliberately not a role in
     * the staff form — the highest privilege in the system is never one more
     * option in a dropdown. Super Administrator only; an Administrator probing
     * for it gets a 404.
     */
    Route::post('/accounts/super', [UserAccountController::class, 'storeSuperAdministrator'])->name('accounts.super');
    Route::patch('/accounts/{user}/status', [UserAccountController::class, 'updateStatus'])->name('accounts.status');
    Route::post('/accounts/{user}/reset-password', [UserAccountController::class, 'resetPassword'])->name('accounts.reset-password');
    Route::post('/accounts/{user}/invite', [UserAccountController::class, 'resendInvitation'])->name('accounts.invite');

    Route::patch('/permissions', [RolePermissionController::class, 'update'])->name('permissions.update');

    // School configuration — rules other modules read. Admin sets how large a
    // section may be; the Registrar creates sections and places learners.
    Route::patch('/configuration/profile', [SchoolConfigController::class, 'updateProfile'])->name('configuration.profile');
    Route::patch('/configuration/grade-levels', [SchoolConfigController::class, 'updateGradeLevel'])->name('configuration.grade-levels');
    Route::patch('/configuration/fees', [SchoolConfigController::class, 'updateFee'])->name('configuration.fees');
});

Route::middleware(['auth', 'role:registrar'])->prefix('registrar')->name('registrar.')->group(function () {
    Route::get('/', [RegistrarPortalController::class, 'index'])->name('portal');
    Route::get('/reactivations', [ReactivationController::class, 'index'])->name('reactivations.index');
    Route::get('/reactivations/search', [ReactivationController::class, 'search'])->name('reactivations.search');
    Route::get('/reactivations/{reactivation}', [ReactivationController::class, 'show'])->name('reactivations.show');
    Route::post('/reactivations/{reactivation}/approve', [ReactivationController::class, 'approve'])->name('reactivations.approve');
    Route::post('/reactivations/{reactivation}/decline', [ReactivationController::class, 'decline'])->name('reactivations.decline');
    Route::post('/reactivations/{reactivation}/confirm-enrollment', [ReactivationController::class, 'confirmEnrollment'])->name('reactivations.confirm-enrollment');
    Route::post('/applications/{application}/reactivation-documents/{document}/verify', [ReactivationController::class, 'verifyDocument'])->name('reactivations.documents.verify');
    Route::post('/records/students/{student}/reactivate', [ReactivationController::class, 'beginFromRecord'])->name('records.reactivate');

    // The header search box. Read-only across every record the portal holds —
    // it returns pointers and the portal navigates to the real screen.
    Route::get('/search', GlobalSearchController::class)->name('search');

    Route::get('/notifications', [RegistrarNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [RegistrarNotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [RegistrarNotificationController::class, 'readAll'])->name('notifications.read-all');

    /*
     * Settings — school-wide rules the rest of the system reads.
     *
     * Everything here writes a RULE (dates, windows, requirements, notices) and
     * performs no operation: no enrollment, no assessment, no clearance. See
     * App\Support\SettingsPresenter for the three things deliberately left out.
     */
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');

        Route::post('/years', [SettingsController::class, 'storeYear'])->name('years.store');
        Route::patch('/years/{year}', [SettingsController::class, 'updateYear'])->name('years.update');
        Route::post('/years/{year}/activate', [SettingsController::class, 'activateYear'])->name('years.activate');
        Route::patch('/years/{year}/status', [SettingsController::class, 'updateYearStatus'])->name('years.status');
        Route::post('/years/{year}/periods', [SettingsController::class, 'savePeriod'])->name('periods.save');

        Route::post('/requirements', [SettingsController::class, 'saveRequirement'])->name('requirements.save');
        Route::delete('/requirements/{requirement}', [SettingsController::class, 'deleteRequirement'])->name('requirements.delete');

        Route::post('/notifications', [SettingsController::class, 'saveNotification'])->name('notifications.save');
        Route::post('/onsite', [SettingsController::class, 'saveOnsiteSchedule'])->name('onsite.save');
        Route::post('/onsite/dates', [SettingsController::class, 'addOnsiteDate'])->name('onsite.dates.store');
        Route::patch('/onsite/dates/{availability}', [SettingsController::class, 'updateOnsiteDate'])->name('onsite.dates.update');
        Route::delete('/onsite/dates/{availability}', [SettingsController::class, 'deleteOnsiteDate'])->name('onsite.dates.delete');
        Route::post('/password', [SettingsController::class, 'updatePassword'])->name('password');
    });

    // Real-time sync background refetches — one GET per topic, see
    // App\Support\RealtimeSync and resources/js/realtime.js.
    Route::prefix('sync')->name('sync.')->group(function () {
        Route::get('/reactivations', [ReactivationController::class, 'index'])->name('reactivations');
        Route::get('/admission-queue', [RegistrarSyncController::class, 'admissionQueue'])->name('admission-queue');
        Route::get('/sectioning', [RegistrarSyncController::class, 'sectioning'])->name('sectioning');
        Route::get('/enrollment-status', [RegistrarSyncController::class, 'enrollmentStatus'])->name('enrollment-status');
        Route::get('/student-records', [RegistrarSyncController::class, 'studentRecords'])->name('student-records');
        Route::get('/corrections', [RegistrarSyncController::class, 'corrections'])->name('corrections');
        Route::get('/transfers', [RegistrarSyncController::class, 'transfers'])->name('transfers');
        Route::get('/document-requests', [RegistrarSyncController::class, 'documentRequests'])->name('document-requests');
        Route::get('/record-transfers', [RegistrarSyncController::class, 'recordTransfers'])->name('record-transfers');
        Route::get('/report-cards', [RegistrarSyncController::class, 'reportCards'])->name('report-cards');
        Route::get('/import-options', [RegistrarSyncController::class, 'importOptions'])->name('import-options');
        Route::get('/dashboard', [RegistrarSyncController::class, 'dashboard'])->name('dashboard');

        // The consolidated clearance matrix. Read-only — there is deliberately
        // no Registrar endpoint that writes another office's clearance row.
        Route::get('/clearance', [RegistrarSyncController::class, 'clearance'])->name('clearance');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/metadata', [RegistrarReportController::class, 'metadata'])->name('metadata');
        Route::get('/{report}/data', [RegistrarReportController::class, 'preview'])->name('data');
        Route::get('/{report}/learners', [RegistrarReportController::class, 'learners'])->name('learners');
        Route::get('/{report}/pdf', [RegistrarReportController::class, 'download'])->name('pdf');
        Route::get('/{report}/excel', [RegistrarReportController::class, 'excel'])->name('excel');
        Route::get('/{report}/print', [RegistrarReportController::class, 'print'])->name('print');
    });

    /*
     | End-of-year report cards submitted by Class Advisers.
     |
     | Accepting and publishing are two separate acts: the first says the result
     | is correct and writes the permanent record, the second says the family
     | may read it. See ReportCardReviewController.
     */
    Route::prefix('report-cards/{card}')->name('report-cards.')->group(function () {
        Route::get('/attachment', [ReportCardReviewController::class, 'attachment'])->name('attachment');
        Route::post('/approve', [ReportCardReviewController::class, 'approve'])->name('approve');
        Route::post('/publish', [ReportCardReviewController::class, 'publish'])->name('publish');
        Route::post('/return', [ReportCardReviewController::class, 'returnToAdviser'])->name('return');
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

    /*
     | The school calendar. Two entrances, one table: the onsite-scheduling
     | modal's blackout panel (unchanged) and the Registrar's own Announcements
     | & School Calendar screen — see SchoolCalendarController.
     */
    Route::prefix('school-calendar')->name('school-calendar.')->group(function () {
        Route::get('/', [SchoolCalendarController::class, 'index'])->name('index');
        Route::post('/', [SchoolCalendarController::class, 'store'])->name('store');
        Route::patch('/{schoolCalendarDate}', [SchoolCalendarController::class, 'update'])->name('update');
        Route::delete('/{schoolCalendarDate}', [SchoolCalendarController::class, 'destroy'])->name('destroy');
    });

    // Publishing to the website, the family portals and the staff bulletin —
    // see App\Models\Announcement.
    Route::prefix('announcements')->name('announcements.')->group(function () {
        Route::get('/', [AnnouncementController::class, 'index'])->name('index');
        Route::post('/', [AnnouncementController::class, 'store'])->name('store');
        Route::patch('/{announcement}', [AnnouncementController::class, 'update'])->name('update');
        Route::post('/{announcement}/publish', [AnnouncementController::class, 'publish'])->name('publish');
        Route::post('/{announcement}/unpublish', [AnnouncementController::class, 'unpublish'])->name('unpublish');
        Route::delete('/{announcement}', [AnnouncementController::class, 'destroy'])->name('destroy');
    });

    // The official calendar document — see App\Support\SchoolCalendarExporter.
    Route::get('/calendar/download', [CalendarDownloadController::class, 'download'])->name('calendar.download');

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

        // The one class master list. Student Records opens this same endpoint —
        // there is no second implementation to drift from it. Two documents come
        // off it: MMSC's own letterhead form, and DepEd's SF1 register.
        Route::get('/sections/{section}/roster', [SectioningController::class, 'roster'])->name('sections.roster');
        Route::get('/sections/{section}/roster/master-list', [SectioningController::class, 'exportRoster'])->name('sections.roster.master-list');
        Route::get('/sections/{section}/roster/sf1', [SectioningController::class, 'exportSf1'])->name('sections.roster.sf1');
    });

    /*
     | Learner Batch Import — SF1 / SF1-SHS.
     |
     | Nothing is written until `commit`. Upload stores the file and reports
     | what it found; preview, error export and commit each re-parse it and
     | re-validate against the live database, so a duplicate created while the
     | preview was on screen is caught at the point it matters.
     |
     | What is absent is the point: no endpoint here marks a document
     | submitted, assesses a fee, encodes a grade or clears an office. The
     | import establishes the learner and their enrollment; each module then
     | initialises its own records.
     */
    Route::prefix('import')->name('import.')->group(function () {
        Route::get('/template/{template}', [LearnerImportController::class, 'template'])->name('template');
        Route::get('/template/{template}/csv', [LearnerImportController::class, 'templateCsv'])->name('template.csv');

        Route::post('/', [LearnerImportController::class, 'upload'])->name('upload');
        Route::post('/{import}/revalidate', [LearnerImportController::class, 'revalidate'])->name('revalidate');
        Route::get('/{import}/errors', [LearnerImportController::class, 'errors'])->name('errors');
        Route::post('/{import}/commit', [LearnerImportController::class, 'commit'])->name('commit');
        Route::delete('/{import}', [LearnerImportController::class, 'discard'])->name('discard');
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

        // A batch-imported learner's own requirement — the admission-sourced
        // checklist is verified through Admission Review instead, which is
        // where its scan actually lives.
        Route::post('/students/{student}/documents/verify', [StudentRecordController::class, 'toggleDirectDocument'])->name('documents.verify');

        // Withdrawal is a filed request with its own clearance round — the
        // learner's status only changes once every office has signed.
        Route::post('/students/{student}/withdrawal', [StudentRecordController::class, 'initiateWithdrawal'])->name('withdrawal.store');
        Route::post('/students/{student}/withdrawal/complete', [StudentRecordController::class, 'completeWithdrawal'])->name('withdrawal.complete');
        Route::post('/students/{student}/withdrawal/cancel', [StudentRecordController::class, 'cancelWithdrawal'])->name('withdrawal.cancel');
    });

    /*
     | Year-End & Rollover.
     |
     | The rollover decides progression from ACADEMIC RESULTS ALONE and creates
     | *candidacies*, not enrollments — a promotion says what a learner
     | achieved, not that they are coming back. Clearance is read at `finalize`
     | and nowhere earlier, which is what lets a learner be Promoted and told so
     | while a balance is still outstanding.
     */
    Route::prefix('year-end')->name('year-end.')->group(function () {
        // Fetched when the tab is first opened, not seeded into the page load:
        // the payload walks the roster and runs a full rollover preview, which
        // is several seconds against a remote database for a tab most loads
        // never open. Same reasoning as the batch-import wizard.
        Route::get('/', [YearEndController::class, 'index'])->name('index');
        Route::get('/preview', [YearEndController::class, 'preview'])->name('preview');
        Route::post('/rollover', [YearEndController::class, 'rollover'])->name('rollover');
        // SF5 is the OUTPUT of the promotion review, generated from the report
        // cards already approved — the Registrar never retypes a general
        // average. It lives here rather than in an "SF5 module" so it cannot be
        // produced from results nobody approved.
        Route::get('/sections/{section}/sf5', [YearEndController::class, 'sf5'])->name('sections.sf5');

        Route::post('/candidates/{candidate}/finalize', [YearEndController::class, 'finalize'])->name('candidates.finalize');
        Route::post('/candidates/{candidate}/cancel', [YearEndController::class, 'cancel'])->name('candidates.cancel');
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
        Route::post('/{documentRequest}/ready', [DocumentRequestReviewController::class, 'ready'])->name('ready');
        Route::post('/clearances/{clearance}/remind', [DocumentRequestReviewController::class, 'remindOffice'])->name('remind');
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

    /*
     | Re-enrollment. The family answers two things — are they returning, and
     | (entering Senior High only) which strand. Deliberately NOT gated on
     | clearance: telling the school you are coming back is most useful to them
     | *before* the account is settled, and refusing the answer would tell a
     | family their child cannot return when the truth is an invoice is open.
     */
    Route::post('/reenrollment/confirm', [ReenrollmentController::class, 'confirm'])->name('reenrollment.confirm');
    Route::post('/reenrollment/decline', [ReenrollmentController::class, 'decline'])->name('reenrollment.decline');
    Route::get('/sync/record', [FamilySyncController::class, 'record'])->name('sync.record');
    Route::post('/notifications/{notification}/read', [PortalNotificationController::class, 'read'])->name('notifications.read');
});

Route::middleware(['auth', 'role:accounting'])->prefix('accounting')->name('accounting.')->group(function () {
    Route::get('/', [AccountingPortalController::class, 'index'])->name('portal');
    Route::get('/document-requests/badge', [DocumentOfficeController::class, 'badge'])->name('document-requests.badge');
    Route::get('/document-requests', [DocumentOfficeController::class, 'index'])->name('document-requests');
    Route::post('/document-requests/{clearance}/sign', [DocumentOfficeController::class, 'sign'])->name('document-requests.sign');
    Route::post('/document-requests/{clearance}/hold', [DocumentOfficeController::class, 'hold'])->name('document-requests.hold');
    Route::post('/document-requests/{clearance}/withdraw', [DocumentOfficeController::class, 'withdraw'])->name('document-requests.withdraw');

    // The Cashier's admission window. Only these endpoints can set
    // `payment_cleared`, which is what the Registrar's final step waits on.
    Route::prefix('admissions/{application}')->name('admissions.')->group(function () {
        Route::post('/assess', [AdmissionPaymentController::class, 'assess'])->name('assess');
        Route::post('/payments', [AdmissionPaymentController::class, 'recordPayment'])->name('payments.store');
        Route::delete('/payments/{payment}', [AdmissionPaymentController::class, 'voidPayment'])->name('payments.void');
        Route::post('/clear', [AdmissionPaymentController::class, 'clear'])->name('clear');
    });

    /*
     | The non-tuition charge ledger. Other offices post assessments into it —
     | today only the Library — and this is the ONLY place any of them is
     | settled. There is deliberately no equivalent route under
     | `role:library`: a librarian who could record a payment would be keeping
     | a second financial record of the same debt.
     */
    Route::prefix('charges')->name('charges.')->group(function () {
        Route::get('/sync', [ChargeController::class, 'sync'])->name('sync');

        Route::prefix('{charge}')->group(function () {
            Route::post('/payments', [ChargeController::class, 'recordPayment'])->name('payments.store');
            Route::delete('/payments/{payment}', [ChargeController::class, 'voidPayment'])->name('payments.void');
            Route::post('/waive', [ChargeController::class, 'waive'])->name('waive');
            Route::post('/void', [ChargeController::class, 'void'])->name('void');
        });
    });

    /*
     | Canteen corrections and waivers. These live under `role:accounting`
     | because that is the whole control: a canteen cashier who could write off
     | the balance they are responsible for collecting is not a control, and
     | this is the only place an `adjustment` reaches a canteen tape.
     */
    Route::prefix('canteen-adjustments/{adjustment}')->name('canteen-adjustments.')->group(function () {
        Route::post('/approve', [CanteenAdjustmentController::class, 'approve'])->name('approve');
        Route::post('/decline', [CanteenAdjustmentController::class, 'decline'])->name('decline');
    });

    /*
     | The enrolled-learner ledger.
     |
     | NOTHING CREATES AN ASSESSMENT BUT `assessments.store`, called by a
     | Cashier. Batch import, enrollment and sectioning all deliberately leave
     | this alone: a register of names carries no financial assessment, and a
     | system that billed a family because a learner appeared on a class list
     | would be quoting a figure nobody at the school agreed. An unassessed
     | learner shows in the queue as "Not Yet Assessed", which is true.
     |
     | Draft and finalized are different facts — only `finalize` turns a
     | working copy into money owed, which is what keeps a half-typed bill out
     | of the Registrar's clearance matrix.
     */
    Route::prefix('assessments')->name('assessments.')->group(function () {
        Route::post('/students/{student}', [StudentAssessmentController::class, 'store'])->name('store');

        Route::prefix('{assessment}')->group(function () {
            Route::patch('/', [StudentAssessmentController::class, 'update'])->name('update');
            Route::post('/items', [StudentAssessmentController::class, 'addItem'])->name('items.store');
            Route::patch('/items/{item}', [StudentAssessmentController::class, 'updateItem'])->name('items.update');
            Route::delete('/items/{item}', [StudentAssessmentController::class, 'removeItem'])->name('items.destroy');
            Route::post('/finalize', [StudentAssessmentController::class, 'finalize'])->name('finalize');
            Route::post('/void', [StudentAssessmentController::class, 'void'])->name('void');
        });
    });

    /*
     | Receipts against those assessments. A payment is always ALLOCATED to the
     | liability it settles — a receipt that only carried a total could never be
     | reconciled back to what was owed.
     |
     | Library and canteen charges are deliberately NOT settled here: they have
     | their own path under `charges/` above, on their own receipt series, which
     | the Library and Canteen modules read back live. Two tables paying down
     | one debt is the duplicate ledger that arrangement exists to prevent.
     */
    Route::prefix('ledger/students/{student}')->name('ledger.')->group(function () {
        Route::post('/payments', [StudentPaymentController::class, 'store'])->name('payments.store');
        Route::delete('/payments/{payment}', [StudentPaymentController::class, 'void'])->name('payments.void');
    });

    /*
     | Accounting's own sign-off — one of seven, and only ever its own. There is
     | deliberately NO bulk-clear route: the mockup's "clear all eligible" was
     | driven by a computed no-balance default, which meant most of a roster
     | read cleared with nobody having looked. Guidance set the precedent and
     | every office wired since has followed it.
     */
    Route::prefix('clearance/students/{student}')->name('clearance.')->group(function () {
        Route::post('/clear', [AccountingClearanceController::class, 'clear'])->name('clear');
        Route::post('/hold', [AccountingClearanceController::class, 'hold'])->name('hold');
        Route::post('/revert', [AccountingClearanceController::class, 'revert'])->name('revert');
    });

    // The cashier's drawer. Nothing here can refuse a payment — reconciliation
    // is a control over the day's cash, not over whether a family may pay.
    Route::prefix('drawer')->name('drawer.')->group(function () {
        Route::post('/open', [CashierDrawerController::class, 'open'])->name('open');
        Route::post('/{session}/close', [CashierDrawerController::class, 'close'])->name('close');
        Route::post('/{session}/submit', [CashierDrawerController::class, 'submit'])->name('submit');
    });

    Route::prefix('sync')->name('sync.')->group(function () {
        Route::get('/portal', [AccountingSyncController::class, 'portal'])->name('portal');
        Route::get('/drawer', [AccountingSyncController::class, 'drawer'])->name('drawer');
    });
});

Route::middleware(['auth', 'role:parent'])->group(function () {
    Route::get('/parent', [ParentPortalController::class, 'index'])->name('parent.portal');
});

/*
 | Class Adviser.
 |
 | Every endpoint resolves its subject through the adviser's own *finalized*
 | sections and 404s otherwise — see AdviserPortalController::ownedStudent().
 | There is deliberately nothing here for SF10: it moves school-to-school under
 | DepEd Order No. 54 s. 2016 and belongs to the Registrar start to finish.
 */
Route::middleware(['auth', 'role:adviser'])->prefix('adviser')->name('adviser.')->group(function () {
    Route::get('/', [AdviserPortalController::class, 'index'])->name('portal');
    Route::get('/document-requests/badge', [DocumentOfficeController::class, 'badge'])->name('document-requests.badge');
    Route::get('/document-requests', [DocumentOfficeController::class, 'index'])->name('document-requests');
    Route::post('/document-requests/{clearance}/sign', [DocumentOfficeController::class, 'sign'])->name('document-requests.sign');
    Route::post('/document-requests/{clearance}/hold', [DocumentOfficeController::class, 'hold'])->name('document-requests.hold');
    Route::post('/document-requests/{clearance}/withdraw', [DocumentOfficeController::class, 'withdraw'])->name('document-requests.withdraw');

    Route::get('/sync', [AdviserSyncController::class, 'portal'])->name('sync');

    Route::prefix('sections/{section}')->name('sections.')->group(function () {
        Route::get('/roster', [AdviserPortalController::class, 'roster'])->name('roster');
        Route::get('/roster/master-list', [AdviserPortalController::class, 'exportRoster'])->name('roster.master-list');
        Route::get('/roster/sf1', [AdviserPortalController::class, 'exportSf1'])->name('roster.sf1');

        /*
         | The year-end clearance sweep — "clear eligible", never "clear all".
         |
         | The one batch sign-off in the system. The other five clearance
         | offices deliberately have none, because their clearance rests on
         | per-learner obligations that differ; the adviser's rests on a
         | checklist of their own class-wide responsibilities, which they
         | attest once. Anything needing individual attention is held back and
         | named — see App\Support\AdviserClearance.
         */
        Route::post('/clearance/batch', [AdviserClearanceController::class, 'batchClear'])->name('clearance.batch');

        /*
         | Term results for a whole class — one general average per learner.
         | The template is pre-filled with this section's learners, and preview
         | and import each re-read the uploaded file and re-validate against the
         | live database: the preview is advice, the import is the decision.
         */
        Route::get('/grades/template', [AdviserGradeController::class, 'template'])->name('grades.template');
        Route::post('/grades/preview', [AdviserGradeController::class, 'preview'])->name('grades.preview');
        Route::post('/grades/import', [AdviserGradeController::class, 'commit'])->name('grades.import');
    });

    Route::prefix('learners/{student}')->name('learners.')->group(function () {
        // The adviser's own clearance sign-off — one of the seven offices, and
        // the first thing anywhere in the app that writes student_clearances.
        Route::post('/clearance/checklist', [AdviserClearanceController::class, 'toggleChecklist'])->name('clearance.checklist');
        Route::post('/clearance/clear', [AdviserClearanceController::class, 'clear'])->name('clearance.clear');
        Route::post('/clearance/revert', [AdviserClearanceController::class, 'revert'])->name('clearance.revert');

        /*
         | One learner's term result. MMSC has no Subject Teacher role, so the
         | general average is the figure of record: the subject teachers compute
         | it off-system and the adviser records it here. There is no
         | learning-area layer beneath it to derive it from.
         */
        Route::post('/grades', [AdviserGradeController::class, 'save'])->name('grades.save');

        // End-of-year encoding. Never blocked by Temporary Enrollment.
        Route::post('/academics/draft', [AdviserAcademicController::class, 'saveDraft'])->name('academics.draft');
        Route::post('/academics/submit', [AdviserAcademicController::class, 'submit'])->name('academics.submit');
        Route::post('/academics/sf9', [AdviserAcademicController::class, 'uploadSf9'])->name('academics.sf9');
        Route::delete('/academics/sf9', [AdviserAcademicController::class, 'removeSf9'])->name('academics.sf9.remove');

        // What the adviser saw at orientation — a sighting, never a verification.
        Route::post('/sighting', [AdviserVerificationController::class, 'recordSighting'])->name('sighting');
        Route::delete('/sighting', [AdviserVerificationController::class, 'undoSighting'])->name('sighting.undo');
    });
});

/*
 | Guidance Office.
 |
 | Guidance is school-wide, so there is no per-learner ownership check the way
 | there is for a Class Adviser. The scoping that matters here runs the other
 | way: these endpoints are the only ones that can read or write confidential
 | counseling notes, and `role:guidance` is what keeps them there.
 |
 | There is deliberately no bulk-clear route. For an office holding sensitive
 | cases, "clear everyone eligible" is the button that gets pressed without
 | anything being read.
 */
Route::middleware(['auth', 'role:guidance'])->prefix('guidance')->name('guidance.')->group(function () {
    Route::get('/', [GuidancePortalController::class, 'index'])->name('portal');
    Route::get('/document-requests/badge', [DocumentOfficeController::class, 'badge'])->name('document-requests.badge');
    Route::get('/document-requests', [DocumentOfficeController::class, 'index'])->name('document-requests');
    Route::post('/document-requests/{clearance}/sign', [DocumentOfficeController::class, 'sign'])->name('document-requests.sign');
    Route::post('/document-requests/{clearance}/hold', [DocumentOfficeController::class, 'hold'])->name('document-requests.hold');
    Route::post('/document-requests/{clearance}/withdraw', [DocumentOfficeController::class, 'withdraw'])->name('document-requests.withdraw');
    Route::get('/sync', [GuidanceSyncController::class, 'portal'])->name('sync');

    Route::prefix('learners/{student}')->name('learners.')->group(function () {
        Route::post('/cases', [GuidanceCaseController::class, 'store'])->name('cases.store');
        Route::post('/sessions', [GuidanceSessionController::class, 'store'])->name('sessions.store');
        Route::post('/requirements', [GuidanceRequirementController::class, 'store'])->name('requirements.store');

        // The sign-off — one of the seven offices, never the whole clearance.
        Route::post('/clearance/clear', [GuidanceClearanceController::class, 'clear'])->name('clearance.clear');
        Route::post('/clearance/hold', [GuidanceClearanceController::class, 'hold'])->name('clearance.hold');
        Route::post('/clearance/revert', [GuidanceClearanceController::class, 'revert'])->name('clearance.revert');
    });

    Route::prefix('cases/{case}')->name('cases.')->group(function () {
        Route::patch('/status', [GuidanceCaseController::class, 'updateStatus'])->name('status');
        Route::patch('/impact', [GuidanceCaseController::class, 'updateImpact'])->name('impact');
    });

    Route::prefix('requirements/{requirement}')->name('requirements.')->group(function () {
        Route::post('/complete', [GuidanceRequirementController::class, 'complete'])->name('complete');
        Route::post('/waive', [GuidanceRequirementController::class, 'waive'])->name('waive');
        Route::post('/hours', [GuidanceRequirementController::class, 'recordHours'])->name('hours');
    });
});

/*
 | Library.
 |
 | School-wide like Guidance, so there is no per-learner ownership check — a
 | librarian legitimately lends to every learner. The scoping that matters runs
 | the other way and is visible in what is *absent* here: nothing under this
 | prefix can record a payment, void a receipt or waive a charge. The Library
 | posts an assessment into Accounting's ledger and reads its status back;
 | settling it lives entirely under `role:accounting`.
 |
 | There is deliberately no bulk-clear route either, following the precedent
 | Guidance set — a button that clears everyone eligible is the one pressed
 | without reading anything.
 */
Route::middleware(['auth', 'role:library'])->prefix('library')->name('library.')->group(function () {
    Route::get('/', [LibraryPortalController::class, 'index'])->name('portal');
    Route::get('/document-requests/badge', [DocumentOfficeController::class, 'badge'])->name('document-requests.badge');
    Route::get('/document-requests', [DocumentOfficeController::class, 'index'])->name('document-requests');
    Route::post('/document-requests/{clearance}/sign', [DocumentOfficeController::class, 'sign'])->name('document-requests.sign');
    Route::post('/document-requests/{clearance}/hold', [DocumentOfficeController::class, 'hold'])->name('document-requests.hold');
    Route::post('/document-requests/{clearance}/withdraw', [DocumentOfficeController::class, 'withdraw'])->name('document-requests.withdraw');
    Route::get('/sync', [LibrarySyncController::class, 'portal'])->name('sync');

    Route::prefix('materials')->name('materials.')->group(function () {
        Route::post('/', [LibraryMaterialController::class, 'store'])->name('store');
        Route::patch('/{material}', [LibraryMaterialController::class, 'update'])->name('update');
        Route::patch('/{material}/status', [LibraryMaterialController::class, 'updateStatus'])->name('status');
    });

    Route::prefix('loans')->name('loans.')->group(function () {
        Route::post('/', [LibraryCirculationController::class, 'issue'])->name('issue');
        Route::post('/{loan}/return', [LibraryCirculationController::class, 'markReturned'])->name('return');
        Route::post('/{loan}/lost', [LibraryCirculationController::class, 'declareLost'])->name('lost');
        Route::post('/{loan}/damaged', [LibraryCirculationController::class, 'declareDamaged'])->name('damaged');
    });

    Route::prefix('accountabilities')->name('accountabilities.')->group(function () {
        Route::post('/', [LibraryAccountabilityController::class, 'store'])->name('store');

        // Refused outright for anything carrying an Accounting assessment —
        // that one clears when the Cashier receipts or waives it.
        Route::post('/{accountability}/resolve', [LibraryAccountabilityController::class, 'resolve'])->name('resolve');
    });

    Route::prefix('learners/{student}')->name('learners.')->group(function () {
        Route::post('/clearance/clear', [LibraryClearanceController::class, 'clear'])->name('clearance.clear');
        Route::post('/clearance/force', [LibraryClearanceController::class, 'forceClear'])->name('clearance.force');
        Route::post('/clearance/hold', [LibraryClearanceController::class, 'hold'])->name('clearance.hold');
        Route::post('/clearance/revert', [LibraryClearanceController::class, 'revert'])->name('clearance.revert');
    });
});

/*
 | Canteen.
 |
 | School-wide like the Library and Guidance, so no per-learner ownership check.
 | The scoping that matters is visible in what is absent: nothing here can
 | settle an escalated charge, approve its own correction, or write off a
 | balance. `adjustment` is not a kind the counter may post, and there is no
 | Force Clear on the sign-off — the module spec is explicit that ordinary
 | canteen personnel must not bypass an outstanding balance. Both roads past a
 | balance run through `accounting/canteen-adjustments/*` above.
 */
Route::middleware(['auth', 'role:canteen'])->prefix('canteen')->name('canteen.')->group(function () {
    Route::get('/', [CanteenPortalController::class, 'index'])->name('portal');
    Route::get('/document-requests/badge', [DocumentOfficeController::class, 'badge'])->name('document-requests.badge');
    Route::get('/document-requests', [DocumentOfficeController::class, 'index'])->name('document-requests');
    Route::post('/document-requests/{clearance}/sign', [DocumentOfficeController::class, 'sign'])->name('document-requests.sign');
    Route::post('/document-requests/{clearance}/hold', [DocumentOfficeController::class, 'hold'])->name('document-requests.hold');
    Route::post('/document-requests/{clearance}/withdraw', [DocumentOfficeController::class, 'withdraw'])->name('document-requests.withdraw');
    Route::get('/sync', [CanteenSyncController::class, 'portal'])->name('sync');

    Route::prefix('transactions')->name('transactions.')->group(function () {
        Route::post('/', [CanteenTransactionController::class, 'store'])->name('store');
        Route::post('/{transaction}/void', [CanteenTransactionController::class, 'void'])->name('void');
    });

    // The Canteen may *ask*. Accounting decides.
    Route::post('/adjustments', [CanteenTransactionController::class, 'requestAdjustment'])->name('adjustments.request');

    Route::prefix('accounts')->name('accounts.')->group(function () {
        Route::post('/', [CanteenAccountController::class, 'upsert'])->name('upsert');
        Route::post('/escalate', [CanteenAccountController::class, 'escalate'])->name('escalate');
    });

    Route::prefix('learners/{student}')->name('learners.')->group(function () {
        Route::post('/clearance/clear', [CanteenClearanceController::class, 'clear'])->name('clearance.clear');
        Route::post('/clearance/hold', [CanteenClearanceController::class, 'hold'])->name('clearance.hold');
        Route::post('/clearance/revert', [CanteenClearanceController::class, 'revert'])->name('clearance.revert');
    });
});

/*
 | SUPER ADMINISTRATOR — the IT owner's ground.
 |
 | Four things live here and nowhere else: the database's own safety net, the
 | school's sign-in rules, the security-incident record, and reversing a
 | corrupted year-end run as DATA.
 |
 | What is absent is as deliberate as what is here. There is no route that
 | creates an Administrator (that is `admin.accounts.super`, already built and
 | already audited), none that creates ordinary staff, and none that edits the
 | permission matrix — a Super Administrator reaches all three in the Admin
 | portal, which shows them strictly more than it shows an Administrator. One
 | implementation, two entrances.
 |
 | And nothing here re-decides a promotion: `rollover/{run}/reverse` removes
 | candidacies a recorded run created and that nobody has acted on, and touches
 | no learner record. See RolloverRecoveryController.
 */
Route::middleware(['auth', 'role:super_admin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/', [SuperAdminPortalController::class, 'index'])->name('portal');

    // Screens, fetched on first open — the page seeds only the Overview.
    Route::prefix('sync')->name('sync.')->group(function () {
        Route::get('/overview', [SuperAdminSyncController::class, 'overview'])->name('overview');
        Route::get('/system', [SuperAdminSyncController::class, 'system'])->name('system');
        Route::get('/policy', [SuperAdminSyncController::class, 'policy'])->name('policy');
        Route::get('/backups', [SuperAdminSyncController::class, 'backups'])->name('backups');
        Route::get('/rollover', [SuperAdminSyncController::class, 'rollover'])->name('rollover');
        Route::get('/accounts', [SuperAdminSyncController::class, 'accounts'])->name('accounts');
        Route::get('/log', [SuperAdminSyncController::class, 'log'])->name('log');
        Route::get('/incidents', [SuperAdminSyncController::class, 'incidents'])->name('incidents');
        Route::get('/health', [SuperAdminSyncController::class, 'health'])->name('health');
    });

    Route::patch('/policy', [SecurityPolicyController::class, 'update'])->name('policy.update');

    // Backups. A restore demands a written reason and is audited at warning
    // BEFORE it runs — it can take the database back past its own record.
    Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
    Route::post('/backups/{backup}/verify', [BackupController::class, 'verify'])->name('backups.verify');
    Route::post('/backups/{backup}/restore', [BackupController::class, 'restore'])->name('backups.restore');

    Route::post('/rollover/{run}/reverse', [RolloverRecoveryController::class, 'reverse'])->name('rollover.reverse');

    Route::post('/incidents', [SecurityIncidentController::class, 'store'])->name('incidents.store');
    Route::patch('/incidents/{incident}/status', [SecurityIncidentController::class, 'updateStatus'])->name('incidents.status');
    Route::patch('/incidents/{incident}/action', [SecurityIncidentController::class, 'recordAction'])->name('incidents.action');
    Route::patch('/incidents/{incident}/notifiability', [SecurityIncidentController::class, 'decideNotifiability'])->name('incidents.notifiability');
    Route::patch('/incidents/{incident}/notification', [SecurityIncidentController::class, 'updateNotification'])->name('incidents.notification');
});

/*
 | School Head — the seventh and final signatory.
 |
 | What is *absent* here is the point. There is no route that clears another
 | office's row, no bulk sign-off, and no force-clear: `clearance/sign` refuses
 | while any of the six preceding offices is outstanding, re-derived server-side.
 | The authorised road past a stuck office is an approved escalation, which
 | unblocks that office rather than stepping over it.
 |
 | Every learner-scoped route resolves through
 | SchoolHeadPortalController::ownedStudent(), which 404s outside the holder's
 | assigned grade levels — a school may run separate Elementary, JHS and SHS
 | principals.
 */
Route::middleware(['auth', 'role:school_head'])->prefix('school-head')->name('schoolhead.')->group(function () {
    Route::get('/', [SchoolHeadPortalController::class, 'index'])->name('portal');
    Route::get('/document-requests/badge', [DocumentOfficeController::class, 'badge'])->name('document-requests.badge');
    Route::get('/document-requests', [DocumentOfficeController::class, 'index'])->name('document-requests');
    Route::post('/document-requests/{clearance}/sign', [DocumentOfficeController::class, 'sign'])->name('document-requests.sign');
    Route::post('/document-requests/{clearance}/hold', [DocumentOfficeController::class, 'hold'])->name('document-requests.hold');
    Route::post('/document-requests/{clearance}/withdraw', [DocumentOfficeController::class, 'withdraw'])->name('document-requests.withdraw');
    Route::get('/sync', [SchoolHeadSyncController::class, 'portal'])->name('sync');

    Route::prefix('learners/{student}')->name('learners.')->group(function () {
        Route::post('/clearance/sign', [SchoolHeadClearanceController::class, 'sign'])->name('clearance.sign');
        Route::post('/clearance/revert', [SchoolHeadClearanceController::class, 'revert'])->name('clearance.revert');

        // The only thing the School Head may do *to* another office from the
        // monitoring screen: surface the pending item on that office's queue.
        // It changes no clearance row anywhere.
        Route::post('/clearance/remind', [SchoolHeadClearanceController::class, 'remind'])->name('clearance.remind');

        Route::get('/cycle', [SchoolHeadClearanceController::class, 'cycle'])->name('cycle');
    });

    Route::prefix('escalations/{escalation}')->name('escalations.')->group(function () {
        Route::post('/approve', [SchoolHeadEscalationController::class, 'approve'])->name('approve');
        Route::post('/decline', [SchoolHeadEscalationController::class, 'decline'])->name('decline');
        Route::post('/reopen', [SchoolHeadEscalationController::class, 'reopen'])->name('reopen');
        Route::get('/attachment', [SchoolHeadEscalationController::class, 'attachment'])->name('attachment');
    });

    Route::prefix('reports/{report}')->name('reports.')->group(function () {
        Route::get('/preview', [SchoolHeadReportController::class, 'preview'])->name('preview');
        Route::get('/pdf', [SchoolHeadReportController::class, 'download'])->name('pdf');
        Route::get('/excel', [SchoolHeadReportController::class, 'excel'])->name('excel');
        Route::get('/learners', [SchoolHeadReportController::class, 'learners'])->name('learners');
        Route::get('/print', [SchoolHeadReportController::class, 'print'])->name('print');
    });
    Route::get('/reports/metadata', [SchoolHeadReportController::class, 'metadata'])->name('reports.metadata');
    /*
     * The School Head reports only read live records. Report metadata and
     * previews are GETs; generation does not mutate school records.
     */
    Route::prefix('reports/{report}')->name('reports.')->group(function () {
        Route::get('/data', [SchoolHeadReportController::class, 'preview'])->name('data');
    });

    /*
     | Report card review, reusing the Registrar's controller unchanged.
     |
     | `mmsc.adviser.report_card_approvers` has always listed `school_head`;
     | ReportCardReviewController::assertApprover() reads it, so wiring the
     | routes is all that was ever needed. Deliberately the same controller and
     | not a copy: two implementations of "accept a result and write the
     | permanent record" would eventually disagree about what accepting means.
     |
     | The School Head does NOT encode grades here — only accepts, publishes or
     | returns what a Class Adviser submitted.
     */
    Route::prefix('report-cards/{card}')->name('report-cards.')->group(function () {
        Route::post('/approve', [ReportCardReviewController::class, 'approve'])->name('approve');
        Route::post('/publish', [ReportCardReviewController::class, 'publish'])->name('publish');
        Route::post('/return', [ReportCardReviewController::class, 'returnToAdviser'])->name('return');
        Route::get('/attachment', [ReportCardReviewController::class, 'attachment'])->name('attachment');
    });
});

/*
 | The department side of the escalation channel.
 |
 | Shared by every office that can need School Head authority rather than
 | duplicated into each portal — the request is the same object whoever raises
 | it. An office may only raise its own kinds
 | (mmsc.school_head.escalation_kinds names the department behind each), which
 | is what stops the channel becoming a way round the departmental boundaries
 | the rest of the system enforces.
 */
Route::middleware(['auth', 'role:library,accounting,canteen,guidance'])
    ->prefix('escalations')->name('escalations.')->group(function () {
        Route::get('/learners/{student}/options', [EscalationRequestController::class, 'options'])->name('options');
        Route::post('/learners/{student}', [EscalationRequestController::class, 'store'])->name('store');

        // The raising office confirming it has applied an approved exception.
        // Explicit rather than inferred: "approved" and "applied" are different
        // states, and the gap between them is a learner still held by a
        // decision that would have released them.
        Route::post('/{escalation}/applied', [EscalationRequestController::class, 'markActed'])->name('applied');
        Route::get('/{escalation}/attachment', [EscalationRequestController::class, 'attachment'])->name('attachment');
    });

/*
 | The shared staff dashboard widget's one endpoint — see
 | Portal\StaffAnnouncementsController and <x-staff-announcements-widget>.
 |
 | The Registrar and the Admin/Super Admin portals are deliberately not in this
 | list: the Registrar composes into these two tables and already has its own
 | richer calendar screen, and Admin/Super Admin stay governance-only per the
 | existing "not a twelfth department" boundary.
 */
Route::middleware(['auth', 'role:accounting,adviser,guidance,library,canteen,school_head'])
    ->get('/staff/announcements-widget', StaffAnnouncementsController::class)
    ->name('staff.announcements-widget');
