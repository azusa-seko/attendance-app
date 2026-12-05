<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CheckUserRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        Log::info('CheckUserRole確認', [
            'url' => $request->fullUrl(),
            'role' => $role,
            'user_id' => $user?->id,
            'is_admin' => $user?->is_admin,
        ]);

        if ($role === 'admin' && !$user->is_admin) {
            abort(403);
        }

        if ($role === 'user' && $user->is_admin) {
            abort(403);
        }

        return $next($request);
    }
}