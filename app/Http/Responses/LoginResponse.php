<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    /**
     * ログイン成功後のリダイレクト先を返す
     */
    public function toResponse($request)
    {
        if ($request->user()->is_admin) {
            return redirect('/admin/attendance/list');
        }

        return redirect('/attendance');
    }
}