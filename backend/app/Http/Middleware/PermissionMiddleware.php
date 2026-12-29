<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'يجب تسجيل الدخول أولاً.'], 401);
        }
        if (! $user->is_active) {
            return response()->json(['message' => 'الحساب موقوف حاليًا.'], 403);
        }
        if (! $user->isAdmin()) {
            return response()->json(['message' => 'ليس لديك صلاحية للوصول لهذه الصفحة.'], 403);
        }

        // Super admin / legacy admin with no role model but role=admin passes via hasPermission fallback.
        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        return response()->json(['message' => 'ليس لديك صلاحية لتنفيذ هذا الإجراء.'], 403);
    }
}
