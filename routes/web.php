<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InformationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');
Route::post('locale', LocaleController::class)->middleware('throttle:30,1')->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');
    Route::get('staff', StaffController::class)->middleware('can:staff.view')->name('staff.index');
    Route::get('attendance', AttendanceController::class)->middleware('can:attendance.view')->name('attendance.index');
    Route::get('information', [InformationController::class, 'hub'])->middleware('can:info.view')->name('info.index');
    Route::get('notices', [InformationController::class, 'notices'])->middleware('can:notices.view')->name('notices.index');
    Route::get('calendar', [InformationController::class, 'calendar'])->middleware('can:calendar.view')->name('calendar.index');
    Route::get('announcements', [AdministrationController::class, 'announcements'])->middleware('can:announcements.view')->name('announcements.index');
    Route::get('reports', [AdministrationController::class, 'reports'])->middleware('can:reports.view')->name('reports.index');
    Route::get('users', [AdministrationController::class, 'users'])->middleware('can:users.view')->name('users.index');
    Route::get('system', [AdministrationController::class, 'settings'])->middleware('can:settings.manage')->name('system.index');
    Route::inertia('install', 'install')->name('install');
});

require __DIR__.'/settings.php';
