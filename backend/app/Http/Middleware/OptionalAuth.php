<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class OptionalAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $user = Auth::guard('sanctum')->user();
        } catch (\Throwable) {
            $user = null;
        }

        if ($user) {
            $request->setUserResolver(fn () => $user);
        }

        return $next($request);
    }
}
