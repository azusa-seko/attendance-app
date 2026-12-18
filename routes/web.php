<?php

use App\Http\Controllers\AdminApplicationController;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\AdminLoginController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\RegisterController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

// 管理者ログアウト
Route::post('/admin/logout', [
    AuthenticatedSessionController::class,
    'destroy',
])->middleware('auth')->name('admin.logout');

// トップページ
Route::get('/', function () {
    return view('welcome');
});

// メール認証案内画面
Route::get('/email/verify', function () {
    return view('auth.verify-email');
})->middleware('auth')->name('verification.notice');

// メール認証完了
Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    return redirect()->route('attendance.index');
})->middleware(['auth', 'signed', 'throttle:6,1'])
    ->name('verification.verify');

// 会員登録
Route::post('/register', [RegisterController::class, 'store'])
    ->middleware('guest')
    ->name('register.custom');

// 管理者ログイン
Route::get('/admin/login', function () {
    return view('admin.admin-login');
})->middleware('guest');

Route::post('/admin/login', [AdminLoginController::class, 'store'])
    ->middleware(['guest', 'throttle:login'])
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
    Route::get('/admin/staff/list', [AdminStaffController::class, 'staffList']);

    // スタッフ別月次勤怠一覧
    Route::get('/admin/attendance/staff/{id}', [AdminStaffController::class, 'staffAttendanceList']);

    // 管理者勤怠詳細
    Route::get('/admin/attendance/{id}', [AdminAttendanceController::class, 'show']);

    // 未打刻の勤怠詳細
    Route::get(
        '/admin/attendance/{userId}/{date}',
        [AdminAttendanceController::class, 'showUnstamped']
    )->name('admin.attendance.unstamped');

    // スタッフ別月次勤怠CSV出力
    Route::post('/export', [AdminStaffController::class, 'exportCsv'])
        ->name('admin.attendance.export');

    // 修正申請の詳細・承認
    Route::get(
        '/stamp_correction_request/approve/{attendance_correct_request_id}',
        [AdminApplicationController::class, 'applicationDetail']
    )->name('admin.application.detail');

    Route::post(
        '/stamp_correction_request/approve/{attendance_correct_request_id}',
        [AdminApplicationController::class, 'approveApplication']
    )->name('admin.application.approve');
});

// 一般ユーザー専用ページ
Route::middleware(['auth', 'verified', 'role:user'])->group(function () {

    // マイ勤怠レポート
    Route::get('/attendance/report', [
        AttendanceReportController::class,
        'index',
    ])->name('attendance.report');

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

    // 未打刻の勤怠詳細
    Route::get('/attendance/date/{date}', [AttendanceController::class, 'showUnstamped'])
        ->name('attendance.unstamped');

    // 一般ユーザー勤怠詳細（画面設計書PG05）
    Route::get('/attendance/detail/{id}', [AttendanceController::class, 'show']);

    // 既存の勤怠詳細ルート（Blade変更なし）
    Route::get('/attendance/{id}', [AttendanceController::class, 'show'])
        ->name('attendance.show');

    // 修正申請
    Route::post('/attendance/{id}', [AttendanceController::class, 'requestCorrection'])
        ->name('attendance.correction.store');

    // 修正申請の詳細
    Route::get('/application/{id}', [ApplicationController::class, 'show']);
});