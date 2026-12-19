<?php

use App\Http\Controllers\Api\V1\AttendanceRecordController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/
// 一覧取得
Route::get('/v1/attendance-records', [
    AttendanceRecordController::class,
    'index',
]);
// 詳細取得
Route::get('/v1/attendance-records/{attendanceRecord}', [
    AttendanceRecordController::class,
    'show',
]);


// 認証が必要
Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    Route::post('/attendance-records', [
        AttendanceRecordController::class,
        'store',
    ]);

    Route::put('/attendance-records/{attendanceRecord}', [
        AttendanceRecordController::class,
        'update',
    ]);

    Route::patch('/attendance-records/{attendanceRecord}', [
        AttendanceRecordController::class,
        'update',
    ]);

    Route::delete('/attendance-records/{attendanceRecord}', [
        AttendanceRecordController::class,
        'destroy',
    ]);
});


