<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AdminLoginController extends Controller
{
    /**
     * 管理者ログイン処理
     */
    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        // 管理者アカウントのみログインを許可する
        $credentials['is_admin'] = 1;

        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'ログイン情報が登録されていません',
            ]);
        }

        // セッションIDを再生成する
        $request->session()->regenerate();

        // 管理者画面へ移動する
        return redirect()->intended('/admin/attendance/list');
    }
}