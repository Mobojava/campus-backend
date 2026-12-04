<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    private const ALLOWED_PATHS = [
        'api/me',
        'api/auth/change-password',
        'api/logout',
        'api/auth/logout-all',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->must_change_password) {
            return $next($request);
        }

        if ($request->is(...self::ALLOWED_PATHS)) {
            return $next($request);
        }

        return response()->json([
            'message' => 'برای ادامه باید گذرواژهٔ اولیه را تغییر دهید.',
            'code' => 'password_change_required',
        ], 403);
    }
}
