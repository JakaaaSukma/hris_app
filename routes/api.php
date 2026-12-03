<?php

use App\Http\Controllers\Api\AttendanceApiController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CalendarApiController;
use App\Http\Controllers\Api\ContractApiController;
use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\LeaveApiController;
use App\Http\Controllers\Api\ProfileDocumentApiController;
use App\Http\Controllers\Api\TaskApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HRIS Mobile REST API Routes (Laravel Sanctum Protected)
|--------------------------------------------------------------------------
*/

// Public Authentication & Self-Service 2FA Password Reset
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:6,1')->name('api.auth.login');
    Route::post('/forgot-password/send-otp', [AuthApiController::class, 'sendForgotPasswordOtp'])->middleware('throttle:6,1')->name('api.auth.forgot.sendOtp');
    Route::post('/forgot-password/reset', [AuthApiController::class, 'resetForgotPassword'])->middleware('throttle:6,1')->name('api.auth.forgot.reset');
});

// Authenticated Routes (Requires Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    // Current User Session, Face Reference & Profile Security
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthApiController::class, 'me'])->name('api.auth.me');
        Route::post('/update-profile', [AuthApiController::class, 'updateProfile'])->name('api.auth.updateProfile');
        Route::post('/face-photo', [AuthApiController::class, 'captureFacePhoto'])->name('api.auth.facePhoto');
        Route::get('/avatar/{employee}', [AuthApiController::class, 'avatar'])->name('api.auth.avatar');
        Route::post('/password/send-otp', [AuthApiController::class, 'sendPasswordOtp'])->name('api.auth.password.sendOtp');
        Route::post('/password/update', [AuthApiController::class, 'updatePasswordWithOtp'])->name('api.auth.password.update');
        Route::post('/fcm-token', [AuthApiController::class, 'updateFcmToken'])->name('api.auth.updateFcmToken');
        Route::post('/logout', [AuthApiController::class, 'logout'])->name('api.auth.logout');
    });

    // Supporting Profile Documents Stored in DB
    Route::prefix('profile/documents')->group(function () {
        Route::get('/', [ProfileDocumentApiController::class, 'index'])->name('api.profile.documents.index');
        Route::post('/', [ProfileDocumentApiController::class, 'store'])->name('api.profile.documents.store');
        Route::get('/{id}/view', [ProfileDocumentApiController::class, 'view'])->name('api.profile.documents.view');
        Route::delete('/{id}', [ProfileDocumentApiController::class, 'destroy'])->name('api.profile.documents.destroy');
    });

    // Attendance & Biometric Face ID + GPS
    Route::prefix('attendance')->group(function () {
        Route::get('/today', [AttendanceApiController::class, 'today'])->name('api.attendance.today');
        Route::post('/face-record', [AttendanceApiController::class, 'faceRecord'])->name('api.attendance.faceRecord');
        Route::get('/history', [AttendanceApiController::class, 'history'])->name('api.attendance.history');
        Route::get('/config', [AttendanceApiController::class, 'config'])->name('api.attendance.config');
        Route::get('/photo/{attendance}/{type?}', [\App\Http\Controllers\AttendanceController::class, 'showPhoto'])->name('api.attendance.photo');
    });

    // Leave & Permission Management (Two-Tier Approval)
    Route::prefix('leave')->group(function () {
        Route::get('/', [LeaveApiController::class, 'index'])->name('api.leave.index');
        Route::post('/', [LeaveApiController::class, 'store'])->name('api.leave.store');
        Route::get('/{id}', [LeaveApiController::class, 'show'])->name('api.leave.show');
        Route::post('/{id}/approve', [LeaveApiController::class, 'approve'])->name('api.leave.approve');
        Route::post('/{id}/reject', [LeaveApiController::class, 'reject'])->name('api.leave.reject');
    });

    // Calendar & Schedules Management
    Route::prefix('calendar')->group(function () {
        Route::get('/schedules', [CalendarApiController::class, 'index'])->name('api.calendar.schedules');
        Route::post('/schedules', [CalendarApiController::class, 'store'])->name('api.calendar.store');
        Route::get('/schedules/{id}', [CalendarApiController::class, 'show'])->name('api.calendar.show');
    });

    // Dashboard Overview & Notifications
    Route::prefix('dashboard')->group(function () {
        Route::get('/summary', [DashboardApiController::class, 'summary'])->name('api.dashboard.summary');
        Route::get('/notifications', [DashboardApiController::class, 'notifications'])->name('api.dashboard.notifications');
        Route::post('/notifications/{id}/read', [DashboardApiController::class, 'markNotificationAsRead'])->name('api.dashboard.notifications.read');
        Route::post('/notifications/mark-all-read', [DashboardApiController::class, 'markAllNotificationsAsRead'])->name('api.dashboard.notifications.markAllRead');
    });

    // Tasks Management (Department, Individual, Daily, Creator-Only Delete)
    Route::prefix('tasks')->group(function () {
        Route::get('/', [TaskApiController::class, 'index'])->name('api.tasks.index');
        Route::post('/', [TaskApiController::class, 'store'])->name('api.tasks.store');
        Route::patch('/{id}/progress', [TaskApiController::class, 'updateProgress'])->name('api.tasks.progress');
        Route::delete('/{id}', [TaskApiController::class, 'destroy'])->name('api.tasks.destroy');
    });

    // Client Contracts & MoU Monitoring (Read-Only Authorized Roles)
    Route::prefix('contracts')->group(function () {
        Route::get('/', [ContractApiController::class, 'index'])->name('api.contracts.index');
    });

    // Default Sanctum User Endpoint
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
