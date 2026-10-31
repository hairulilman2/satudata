<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolvePortalGuard
{
    private const PORTAL_GUARDS = ['admin', 'operator'];

    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse($this->resolve($request));

        return $next($request);
    }

    private function resolve(Request $request): string
    {
        $preferred = match (true) {
            $request->is('admin', 'admin/*') => 'admin',
            $request->is('operator', 'operator/*') => 'operator',
            default => null,
        };

        if ($preferred !== null) {
            if (Auth::guard($preferred)->check()) {
                return $preferred;
            }

            foreach (self::PORTAL_GUARDS as $guard) {
                if (Auth::guard($guard)->check()) {
                    return $guard;
                }
            }

            return $preferred;
        }

        foreach (self::PORTAL_GUARDS as $guard) {
            if (Auth::guard($guard)->check()) {
                return $guard;
            }
        }

        return Auth::getDefaultDriver();
    }
}
