<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * ログイン済みユーザーを適切な画面へ移動する
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$guards
    ): Response {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if ($request->user($guard)) {
                if ($request->user($guard)->is_admin) {
                    return redirect('/admin/attendance/list');
                }

                return redirect('/attendance');
            }
        }

        return $next($request);
    }
}
