<?php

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

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// AP01：勤怠一覧取得
Route::get(
    '/v1/attendance-records',
    [\App\Http\Controllers\Api\V1\AttendanceRecordController::class, 'index']
);

// AP02：勤怠詳細取得
Route::get(
    '/v1/attendance-records/{attendanceRecord}',
    [\App\Http\Controllers\Api\V1\AttendanceRecordController::class, 'show']
);

// AP03：勤怠新規登録
Route::post(
    '/v1/attendance-records',
    [\App\Http\Controllers\Api\V1\AttendanceRecordController::class, 'store']
)->middleware('auth:sanctum');

// AP04：勤怠情報更新
Route::put(
    '/v1/attendance-records/{attendanceRecord}',
    [\App\Http\Controllers\Api\V1\AttendanceRecordController::class, 'update']
)->middleware('auth:sanctum');

// AP04：勤怠情報更新（PATCH）
Route::patch(
    '/v1/attendance-records/{attendanceRecord}',
    [\App\Http\Controllers\Api\V1\AttendanceRecordController::class, 'update']
)->middleware('auth:sanctum');

// AP05：勤怠情報削除
Route::delete(
    '/v1/attendance-records/{attendanceRecord}',
    [\App\Http\Controllers\Api\V1\AttendanceRecordController::class, 'destroy']
)->middleware('auth:sanctum');