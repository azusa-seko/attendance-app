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
            $user = $request->user($guard);

            if ($user) {
                if ($user->is_admin) {
                    return redirect()->route('admin.attendance.list');
                }

                return redirect()->route('attendance.index');
            }
        }

        return $next($request);
    }
}
