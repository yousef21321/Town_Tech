<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'يجب تسجيل الدخول أولاً.'], 401);
        }
        if (! $user->is_active) {
            return response()->json(['message' => 'الحساب موقوف حاليًا.'], 403);
        }
        if ($user->isAdmin()) {
            return $next($request);
        }
        if (! in_array($user->role, $roles, true)) {
            return response()->json(['message' => 'ليس لديك صلاحية للوصول لهذه الصفحة.'], 403);
        }

        return $next($request);
    }
}
