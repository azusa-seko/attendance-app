<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminLoginRequest;
use Illuminate\Routing\Pipeline;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\LoginResponse;

class AdminLoginController extends Controller
{
    /**
     * 管理者ログイン処理
     */
    public function store(
        AdminLoginRequest $request
    ) {
        return $this->loginPipeline($request)->then(function () {
            return app(LoginResponse::class);
        });
    }

    /**
     * Fortifyのログインパイプライン
     */
    protected function loginPipeline(AdminLoginRequest $request)
    {
        return (new Pipeline(app()))
            ->send($request)
            ->through(array_filter([
                config('fortify.lowercase_usernames')
                    ? CanonicalizeUsername::class
                    : null,
                AttemptToAuthenticate::class,
                PrepareAuthenticatedSession::class,
            ]));
    }
}
