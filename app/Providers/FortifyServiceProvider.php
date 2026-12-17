<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Fortifyの初期設定
     */
    public function boot(): void
    {
        // ユーザー登録処理
        Fortify::createUsersUsing(CreateNewUser::class);

        // 一般ユーザーのログイン画面
        Fortify::loginView(function () {
            return view('user.user-login');
        });

        // ユーザー登録画面
        Fortify::registerView(function () {
            return view('user.register');
        });

        // ログイン試行回数の制限
        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(
                Str::lower($request->input(Fortify::username()))
                . '|' . $request->ip()
            );

            return Limit::perMinute(5)->by($throttleKey);
        });

        // ログイン時の認証処理
        Fortify::authenticateUsing(function (Request $request) {
            $isAdminLogin = $request->is('admin/login');

            $user = User::where('email', $request->email)
                ->where('is_admin', $isAdminLogin ? 1 : 0)
                ->first();

            if ($user && Hash::check($request->password, $user->password)) {
                return $user;
            }

            return null;
        });
    }
}