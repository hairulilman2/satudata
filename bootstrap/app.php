<?php

use App\Http\Middleware\EnsureOperatorProfileComplete;
use App\Http\Middleware\EnsureUserCanAccessPortal;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ResolvePortalGuard;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [
            ResolvePortalGuard::class,
        ]);
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            ResolvePortalGuard::class,
        );
        $middleware->alias([
            'portal.access' => EnsureUserCanAccessPortal::class,
            'role' => EnsureUserHasRole::class,
            'operator.profile.complete' => EnsureOperatorProfileComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
