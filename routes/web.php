<?php

use App\Http\Controllers\Admin\AccessRequestController;
use App\Http\Controllers\Admin\AdminPortalController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\UserAccountController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('school-landing');
})->name('school.landing');

Route::middleware('guest')->group(function () {
    Route::get('/portal-login', function () {
        return view('portal-login');
    })->name('portal.login');

    Route::post('/login', [AuthController::class, 'login'])->name('login');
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

Route::middleware(['auth', 'role:registrar'])->group(function () {
    Route::get('/registrar', function () {
        return view('portal.registrar');
    })->name('registrar.portal');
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
