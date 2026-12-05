<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\AdminLoginController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\ApplicationController;

// 管理者ログアウト
Route::post('/admin/logout', [
    AuthenticatedSessionController::class,
    'destroy',
])->middleware('auth')->name('admin.logout');

// トップページ
Route::get('/', function () {
    return view('welcome');
});

// 会員登録
Route::post('/register', [RegisterController::class, 'store'])
    ->middleware('guest')
    ->name('register.custom');

// 管理者ログイン
Route::get('/admin/login', function () {
    return view('admin.admin-login');
})->middleware('guest');

Route::post('/admin/login', [AdminLoginController::class, 'store'])
    ->middleware('guest')
    ->name('admin.login');

// 管理者・一般ユーザー共通の申請一覧
Route::middleware('auth')->group(function () {
    Route::get('/stamp_correction_request/list', [ApplicationController::class, 'index']);
});

// 管理者専用ページ
Route::middleware(['auth', 'role:admin'])->group(function () {

    // 日次勤怠一覧
    Route::get('/admin/attendance/list', [AdminAttendanceController::class, 'attendanceList'])
        ->name('admin.attendance.list');


    // スタッフ一覧
    Route::get('/admin/staff/list', [AdminAttendanceController::class, 'staffList']);

    // スタッフ別月次勤怠一覧
    Route::get('/admin/attendance/staff/{id}', [AdminAttendanceController::class, 'staffAttendanceList']);

    Route::get(
    '/stamp_correction_request/approve/{id}',
    [AdminAttendanceController::class, 'applicationDetail']);

    Route::post(
    '/stamp_correction_request/approve/{id}',
    [AdminAttendanceController::class, 'approveApplication']);
});

// 一般ユーザー専用ページ
Route::middleware(['auth', 'role:user'])->group(function () {

    // 勤怠一覧
    Route::get('/attendance/list', [AttendanceController::class, 'list'])
        ->name('attendance.list');

        // 修正申請一覧
    Route::get('/application', [ApplicationController::class, 'index'])
        ->name('application.index');

    // 勤怠打刻画面
    Route::get('/attendance', [AttendanceController::class, 'index'])
        ->name('attendance.index');

    // 勤怠打刻
    Route::post('/attendance', [AttendanceController::class, 'store'])
        ->name('attendance.store');
});

// 管理者・一般ユーザー共通の勤怠詳細・修正申請
Route::middleware('auth')->group(function () {

    // 勤怠詳細
    Route::get('/attendance/{id}', [AttendanceController::class, 'show'])
        ->name('attendance.show');

    // 修正申請
    Route::post('/attendance/{id}', [AttendanceController::class, 'requestCorrection'])
        ->name('attendance.correction.store');

    // 修正申請の詳細
    Route::get('/application/{id}', [ApplicationController::class, 'show']);
});
