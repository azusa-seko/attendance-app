<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class RegisterController extends Controller
{
    public function store(
        RegisterRequest $request,
        CreatesNewUsers $creator
    ) {
        // 入力チェック済みのデータでユーザーを作成
        $user = $creator->create($request->validated());

        // 登録完了イベント
        event(new Registered($user));

        // 登録したユーザーをログイン状態にする
        Auth::login($user);

        // セッションを再生成
        $request->session()->regenerate();

        // 勤怠打刻画面へ移動
        return redirect()->route('attendance.index');
    }
}