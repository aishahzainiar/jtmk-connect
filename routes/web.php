<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InformationController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\UserController;
use App\Models\Invitation;
use App\Models\Staff;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');
Route::post('locale', LocaleController::class)->middleware('throttle:30,1')->name('locale.update');

// The link in an invitation email. The controller checks its signature, token and expiry.
Route::middleware(['guest', 'throttle:20,1'])->group(function () {
    Route::get('invitation/{token}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('invitation/{token}', [InvitationController::class, 'accept'])->name('invitation.accept');
});

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');
    Route::get('staff', [StaffController::class, 'index'])->middleware('can:staff.view')->name('staff.index');
    Route::post('staff', [StaffController::class, 'store'])->middleware(['can:create,'.Staff::class, 'throttle:30,1'])->name('staff.store');
    Route::put('staff/{staff}', [StaffController::class, 'update'])->whereNumber('staff')->middleware(['can:update,staff', 'throttle:30,1'])->name('staff.update');
    Route::delete('staff/{staff}', [StaffController::class, 'destroy'])->whereNumber('staff')->middleware(['can:delete,staff', 'throttle:30,1'])->name('staff.destroy');
    Route::get('attendance', AttendanceController::class)->middleware('can:attendance.view')->name('attendance.index');
    Route::get('information', [InformationController::class, 'hub'])->middleware('can:info.view')->name('info.index');
    Route::get('notices', [InformationController::class, 'notices'])->middleware('can:notices.view')->name('notices.index');
    Route::get('calendar', [InformationController::class, 'calendar'])->middleware('can:calendar.view')->name('calendar.index');
    Route::get('announcements', [AdministrationController::class, 'announcements'])->middleware('can:announcements.view')->name('announcements.index');
    Route::get('reports', [AdministrationController::class, 'reports'])->middleware('can:reports.view')->name('reports.index');
    Route::get('users', [UserController::class, 'index'])->middleware('can:users.view')->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->whereNumber('user')->middleware('can:view,user')->name('users.show');

    Route::middleware('throttle:30,1')->group(function () {
        Route::post('users', [UserController::class, 'store'])->middleware('can:create,'.Invitation::class)->name('users.store');
        Route::put('users/{user}', [UserController::class, 'update'])->whereNumber('user')->middleware('can:update,user')->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->whereNumber('user')->middleware('can:delete,user')->name('users.destroy');
        Route::patch('users/{user}/role', [UserController::class, 'updateRole'])->middleware('can:changeRole,user')->name('users.role');
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->middleware('can:changeStatus,user')->name('users.status');
        Route::patch('users/{user}/staff', [UserController::class, 'updateStaff'])->middleware('can:linkStaff,user')->name('users.staff');
        Route::post('users/{user}/password-reset', [UserController::class, 'sendPasswordReset'])->middleware('can:sendPasswordReset,user')->name('users.password-reset');
        Route::delete('users/{user}/two-factor', [UserController::class, 'resetTwoFactor'])->middleware('can:resetTwoFactor,user')->name('users.two-factor');
        Route::post('users/invitations', [InvitationController::class, 'store'])->middleware('can:create,'.Invitation::class)->name('users.invitations.store');
        Route::post('users/invitations/{invitation}/resend', [InvitationController::class, 'resend'])->middleware('can:update,invitation')->name('users.invitations.resend');
        Route::delete('users/invitations/{invitation}', [InvitationController::class, 'destroy'])->middleware('can:delete,invitation')->name('users.invitations.destroy');
    });

    Route::get('system', [SettingController::class, 'edit'])->middleware('can:settings.manage')->name('system.index');
    Route::put('system', [SettingController::class, 'update'])->middleware('can:settings.manage')->name('system.update');
    Route::get('audit', AuditController::class)->middleware('can:audit.view')->name('audit.index');
    Route::inertia('install', 'install')->name('install');
});

require __DIR__.'/settings.php';
