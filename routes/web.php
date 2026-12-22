<?php

use App\Http\Controllers\ActionPlanController;
use App\Http\Controllers\ActionPlanDocumentController;
use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceExportController;
use App\Http\Controllers\AttendanceRecordController;
use App\Http\Controllers\AttendanceReportArchiveController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\CalendarEventController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentLinkController;
use App\Http\Controllers\InfoArticleController;
use App\Http\Controllers\InformationController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RoomBookingController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffProfileController;
use App\Http\Controllers\UserController;
use App\Models\ActionPlan;
use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\AttendanceReport;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\DocumentLink;
use App\Models\InfoArticle;
use App\Models\Invitation;
use App\Models\Notice;
use App\Models\RoomBooking;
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
    Route::get('experts', [StaffController::class, 'experts'])->middleware('can:staff.view')->name('staff.experts');
    Route::get('experts/{staff}', [StaffProfileController::class, 'show'])->whereNumber('staff')->middleware('can:view,staff')->name('staff.profile');
    Route::put('experts/{staff}', [StaffProfileController::class, 'update'])->whereNumber('staff')->middleware(['can:updateProfile,staff', 'throttle:30,1'])->name('staff.profile.update');
    Route::get('facilities', [RoomController::class, 'index'])->middleware('can:dashboard.view')->name('facilities');
    Route::put('facilities/{room}', [RoomController::class, 'update'])->whereNumber('room')->middleware(['can:info.manage', 'throttle:30,1'])->name('facilities.update');
    Route::prefix('bookings')->name('bookings.')->group(function () {
        Route::get('/', [RoomBookingController::class, 'index'])->middleware('can:viewAny,'.RoomBooking::class)->name('index');
        Route::post('/', [RoomBookingController::class, 'store'])->middleware(['can:create,'.RoomBooking::class, 'throttle:30,1'])->name('store');
        Route::put('approvers', [RoomBookingController::class, 'approvers'])->middleware(['can:manage,'.RoomBooking::class, 'throttle:30,1'])->name('approvers');
        Route::put('{booking}', [RoomBookingController::class, 'update'])->whereNumber('booking')->middleware(['can:update,booking', 'throttle:30,1'])->name('update');
        Route::patch('{booking}/approve', [RoomBookingController::class, 'approve'])->whereNumber('booking')->middleware(['can:approve,booking', 'throttle:30,1'])->name('approve');
        Route::delete('{booking}', [RoomBookingController::class, 'destroy'])->whereNumber('booking')->middleware(['can:delete,booking', 'throttle:30,1'])->name('destroy');
    });
    Route::post('staff', [StaffController::class, 'store'])->middleware(['can:create,'.Staff::class, 'throttle:30,1'])->name('staff.store');
    Route::put('staff/{staff}', [StaffController::class, 'update'])->whereNumber('staff')->middleware(['can:update,staff', 'throttle:30,1'])->name('staff.update');
    Route::get('staff/{staff}/photo', [StaffController::class, 'photo'])->whereNumber('staff')->middleware('can:view,staff')->name('staff.photo');
    Route::delete('staff/{staff}', [StaffController::class, 'destroy'])->whereNumber('staff')->middleware(['can:delete,staff', 'throttle:30,1'])->name('staff.destroy');
    Route::get('attendance', AttendanceController::class)->middleware('can:attendance.view')->name('attendance.index');
    Route::get('attendance/report', AttendanceExportController::class)->middleware(['can:reports.export', 'throttle:30,1'])->name('attendance.report');
    Route::post('attendance', [AttendanceRecordController::class, 'store'])->middleware(['can:create,'.AttendanceRecord::class, 'throttle:30,1'])->name('attendance.store');
    Route::put('attendance/{record}', [AttendanceRecordController::class, 'update'])->whereNumber('record')->middleware(['can:update,record', 'throttle:30,1'])->name('attendance.update');
    Route::patch('attendance/{record}/verify', [AttendanceRecordController::class, 'verify'])->whereNumber('record')->middleware(['can:verify,record', 'throttle:30,1'])->name('attendance.verify');
    Route::delete('attendance/{record}', [AttendanceRecordController::class, 'destroy'])->whereNumber('record')->middleware(['can:delete,record', 'throttle:30,1'])->name('attendance.destroy');
    Route::prefix('attendance-reports')->name('attendance-reports.')->group(function () {
        Route::get('/', [AttendanceReportController::class, 'index'])->middleware('can:viewAny,'.AttendanceReport::class)->name('index');
        Route::post('/', [AttendanceReportController::class, 'store'])->middleware(['can:create,'.AttendanceReport::class, 'throttle:30,1'])->name('store');
        Route::get('archive/{kind}', AttendanceReportArchiveController::class)->whereIn('kind', ['uploaded', 'signed'])->middleware(['can:export,'.AttendanceReport::class, 'throttle:10,1'])->name('archive');
        Route::put('{report}', [AttendanceReportController::class, 'update'])->whereNumber('report')->middleware(['can:update,report', 'throttle:30,1'])->name('update');
        Route::delete('{report}', [AttendanceReportController::class, 'destroy'])->whereNumber('report')->middleware(['can:delete,report', 'throttle:30,1'])->name('destroy');
        Route::get('{report}/view', [AttendanceReportController::class, 'view'])->whereNumber('report')->middleware('can:view,report')->name('view');
        Route::get('{report}/download', [AttendanceReportController::class, 'download'])->whereNumber('report')->middleware('can:view,report')->name('download');
        Route::get('{report}/original', [AttendanceReportController::class, 'original'])->whereNumber('report')->middleware('can:view,report')->name('original');
        // The limit also stops somebody who tries passwords.
        Route::post('{report}/sign', [AttendanceReportController::class, 'sign'])->whereNumber('report')->middleware(['can:sign,report', 'throttle:10,1'])->name('sign');
    });
    Route::prefix('action-plans')->name('action-plans.')->group(function () {
        Route::get('/', [ActionPlanController::class, 'index'])->middleware('can:viewAny,'.ActionPlan::class)->name('index');
        Route::get('report', [ActionPlanController::class, 'report'])->middleware(['can:export,'.ActionPlan::class, 'throttle:30,1'])->name('report');
        Route::post('/', [ActionPlanController::class, 'store'])->middleware(['can:create,'.ActionPlan::class, 'throttle:30,1'])->name('store');
        Route::put('{plan}', [ActionPlanController::class, 'update'])->whereNumber('plan')->middleware(['can:update,plan', 'throttle:30,1'])->name('update');
        Route::patch('{plan}/progress', [ActionPlanController::class, 'progress'])->whereNumber('plan')->middleware(['can:respond,plan', 'throttle:30,1'])->name('progress');
        Route::delete('{plan}', [ActionPlanController::class, 'destroy'])->whereNumber('plan')->middleware(['can:delete,plan', 'throttle:30,1'])->name('destroy');
        Route::prefix('{plan}/documents/{kind}')->name('documents.')->whereNumber('plan')->group(function () {
            Route::get('/', [ActionPlanDocumentController::class, 'show'])->middleware('can:view,plan')->name('show');
            Route::post('/', [ActionPlanDocumentController::class, 'store'])->middleware(['can:respond,plan', 'throttle:30,1'])->name('store');
            Route::patch('verify', [ActionPlanDocumentController::class, 'verify'])->middleware(['can:update,plan', 'throttle:60,1'])->name('verify');
            Route::patch('return', [ActionPlanDocumentController::class, 'sendBack'])->middleware(['can:update,plan', 'throttle:60,1'])->name('sendBack');
            Route::patch('hardcopy', [ActionPlanDocumentController::class, 'hardcopy'])->middleware(['can:update,plan', 'throttle:60,1'])->name('hardcopy');
        });
    });
    Route::get('information', [InformationController::class, 'hub'])->middleware('can:info.view')->name('info.index');
    Route::get('information/documents/{document}/view', [DocumentController::class, 'view'])->whereNumber('document')->middleware('can:view,document')->name('info.documents.view');
    Route::get('information/documents/{document}/download', [DocumentController::class, 'download'])->whereNumber('document')->middleware('can:download,document')->name('info.documents.download');
    Route::prefix('information')->name('info.')->middleware('throttle:30,1')->group(function () {
        Route::post('articles', [InfoArticleController::class, 'store'])->middleware('can:create,'.InfoArticle::class)->name('articles.store');
        Route::put('articles/{article}', [InfoArticleController::class, 'update'])->whereNumber('article')->middleware('can:update,article')->name('articles.update');
        Route::delete('articles/{article}', [InfoArticleController::class, 'destroy'])->whereNumber('article')->middleware('can:delete,article')->name('articles.destroy');
        Route::post('documents', [DocumentController::class, 'store'])->middleware('can:create,'.Document::class)->name('documents.store');
        Route::put('documents/{document}', [DocumentController::class, 'update'])->whereNumber('document')->middleware('can:update,document')->name('documents.update');
        Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->whereNumber('document')->middleware('can:delete,document')->name('documents.destroy');
        Route::post('contacts', [ContactController::class, 'store'])->middleware('can:create,'.Contact::class)->name('contacts.store');
        Route::put('contacts/{contact}', [ContactController::class, 'update'])->whereNumber('contact')->middleware('can:update,contact')->name('contacts.update');
        Route::delete('contacts/{contact}', [ContactController::class, 'destroy'])->whereNumber('contact')->middleware('can:delete,contact')->name('contacts.destroy');
    });
    Route::get('links', [DocumentLinkController::class, 'index'])->middleware('can:viewAny,'.DocumentLink::class)->name('links.index');
    Route::post('links', [DocumentLinkController::class, 'store'])->middleware(['can:create,'.DocumentLink::class, 'throttle:30,1'])->name('links.store');
    Route::put('links/{link}', [DocumentLinkController::class, 'update'])->whereNumber('link')->middleware(['can:update,link', 'throttle:30,1'])->name('links.update');
    Route::delete('links/{link}', [DocumentLinkController::class, 'destroy'])->whereNumber('link')->middleware(['can:delete,link', 'throttle:30,1'])->name('links.destroy');
    Route::get('notices', [InformationController::class, 'notices'])->middleware('can:notices.view')->name('notices.index');
    Route::post('notices', [NoticeController::class, 'store'])->middleware(['can:create,'.Notice::class, 'throttle:30,1'])->name('notices.store');
    Route::put('notices/{notice}', [NoticeController::class, 'update'])->whereNumber('notice')->middleware(['can:update,notice', 'throttle:30,1'])->name('notices.update');
    Route::patch('notices/{notice}/publish', [NoticeController::class, 'publish'])->whereNumber('notice')->middleware(['can:publish,notice', 'throttle:30,1'])->name('notices.publish');
    Route::delete('notices/{notice}', [NoticeController::class, 'destroy'])->whereNumber('notice')->middleware(['can:delete,notice', 'throttle:30,1'])->name('notices.destroy');
    Route::get('calendar', [InformationController::class, 'calendar'])->middleware('can:calendar.view')->name('calendar.index');
    Route::post('calendar', [CalendarEventController::class, 'store'])->middleware(['can:create,'.CalendarEvent::class, 'throttle:30,1'])->name('calendar.store');
    Route::put('calendar/{event}', [CalendarEventController::class, 'update'])->whereNumber('event')->middleware(['can:update,event', 'throttle:30,1'])->name('calendar.update');
    Route::delete('calendar/{event}', [CalendarEventController::class, 'destroy'])->whereNumber('event')->middleware(['can:delete,event', 'throttle:30,1'])->name('calendar.destroy');
    Route::get('announcements', [AdministrationController::class, 'announcements'])->middleware('can:announcements.view')->name('announcements.index');
    Route::post('announcements', [AnnouncementController::class, 'store'])->middleware(['can:create,'.Announcement::class, 'throttle:30,1'])->name('announcements.store');
    // Every signed-in user: staff open it from a link in WhatsApp.
    Route::get('announcements/files/{file}', [AnnouncementController::class, 'file'])->name('announcements.file');
    Route::put('announcements/{announcement}', [AnnouncementController::class, 'update'])->whereNumber('announcement')->middleware(['can:update,announcement', 'throttle:30,1'])->name('announcements.update');
    Route::delete('announcements/{announcement}', [AnnouncementController::class, 'destroy'])->whereNumber('announcement')->middleware(['can:delete,announcement', 'throttle:30,1'])->name('announcements.destroy');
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
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/summary', [NotificationController::class, 'summary'])->middleware('throttle:30,1')->name('notifications.summary');
    Route::post('notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');
    Route::post('notifications/{notification}/open', [NotificationController::class, 'open'])->whereNumber('notification')->name('notifications.open');
    Route::inertia('install', 'install')->name('install');
});

require __DIR__.'/settings.php';
