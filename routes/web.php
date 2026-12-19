<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceController;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\Admin\AdminAttendanceController;
use App\Http\Controllers\AttendanceUpdateController;
use App\Http\Controllers\ReportController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::middleware('auth')->group(function () {
    Route::get('/attendance', [AttendanceController::class, 'index'])
        ->name('attendance.index');

    Route::post('/attendance', [AttendanceController::class, 'store'])
        ->name('/attendance.store');

    Route::get('/attendance/list', [AttendanceController::class, 'list'])
        ->name('attendance.list');

    Route::get('/attendance/detail/{id}', [AttendanceController::class, 'detail'])
        ->name('attendance.detail');

    Route::post('/attendance/{id}', [
        AttendanceUpdateController::class,
        'update'
    ])->name('attendance.update');

    Route::get('/stamp_correction_request/list', function () {
        if (auth()->user()->admin_status) {
            return app(AdminAttendanceController::class)->applicationList();
        }

        return app(AttendanceController::class)->applicationList();
    })->name('stamp_correction_request.list');

    Route::get('/application/{id}', [AttendanceController::class, 'applicationDetail'])
        ->name('application.detail');

    Route::get('/attendance/report', [ReportController::class, 'index'])
        ->name('attendance.report');
});



// 管理者
Route::get('/admin/login', function () {
    return view('admin.admin-login');
})->name('admin.login');

Route::post('admin/login', [
    AuthenticatedSessionController::class,
    'store',
])->name('admin.login.store');

Route::middleware('admin')->prefix('admin')->group(function () {
    Route::get('/attendance/list', [
        AdminAttendanceController::class,
        'index'
    ])->name('admin.attendance.list');

    Route::get('/staff/list', [
        AdminAttendanceController::class,
        'staffList'
    ])->name('admin.staff.list');

    Route::get('/attendance/staff/{id}', [
        AdminAttendanceController::class,
        'staffAttendance'
    ])->name('admin.staff.attendance');

    Route::post('/logout', [
        AuthenticatedSessionController::class,
        'destroy',
    ])->name('admin.logout');
});

Route::post('/export', [
    AdminAttendanceController::class,
    'export'
])->middleware('admin')->name('admin.attendance.export');

Route::get('/attendance/{id}', function ($id) {
    if (auth()->user()->admin_status) {
        return app(AdminAttendanceController::class)->detail($id);
    }

    return app(AttendanceController::class)->detail($id);
})->middleware('auth')->name('admin.attendance.detail');


Route::middleware('admin')->group(function () {
    Route::get(
        '/stamp_correction_request/approve/{attendance_correct_request_id}',
        [AdminAttendanceController::class, 'applicationDetail']
    )->name('admin.application.detail');

    Route::post(
        '/stamp_correction_request/approve/{attendance_correct_request_id}',
        [AdminAttendanceController::class, 'approve']
    )->name('admin.application.approve');
});