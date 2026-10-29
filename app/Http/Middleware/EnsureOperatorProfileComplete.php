<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOperatorProfileComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->profile_completed_at === null) {
            return to_route('operator.profile.edit');
        }

        return $next($request);
    }
}
