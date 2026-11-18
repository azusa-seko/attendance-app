<?php

use App\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\AdminLoginController;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::post('/admin/logout', [
    AuthenticatedSessionController::class,
    'destroy',
])->middleware('auth')->name('admin.logout');

Route::get('/', function () {
    return view('welcome');
});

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

// 一般ユーザー用ページ
Route::middleware(['auth', 'role:user'])->group(function () {

    // 勤怠一覧
    Route::get('/attendance/list', [AttendanceController::class, 'list'])
        ->name('attendance.list');

    // 勤怠打刻画面
    Route::get('/attendance', [AttendanceController::class, 'index'])
        ->name('attendance.index');

    Route::post('/attendance', [AttendanceController::class, 'store'])
        ->name('attendance.store');

    // 勤怠詳細
    Route::get('/attendance/{id}', [AttendanceController::class, 'show'])
        ->name('attendance.show');

    // 修正申請
    Route::post('/attendance/{id}', [AttendanceController::class, 'requestCorrection'])
        ->name('attendance.correction.store');
});