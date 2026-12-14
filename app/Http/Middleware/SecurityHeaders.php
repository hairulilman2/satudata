<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Str::random(40);
        View::share('cspNonce', $nonce);

        $response = $next($request);

        // Halaman /ar (kamera + A-Frame/MindAR dari jsDelivr) butuh kebijakan yang lebih longgar daripada halaman lain.
        // Pelonggaran hanya berlaku untuk rute itu; semua halaman lain tetap memakai kebijakan ketat.
        $isAr = $request->routeIs('ar.index');
        $cdn = 'https://cdn.jsdelivr.net';

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            $isAr
                ? "script-src 'self' 'nonce-{$nonce}' {$cdn} 'unsafe-eval'"
                : "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com data:",
            $isAr
                ? "img-src 'self' data: blob:"
                : "img-src 'self' data: https://*.tile.openstreetmap.org",
            $isAr ? "connect-src 'self' {$cdn}" : "connect-src 'self'",
            'frame-src https://www.google.com',
        ];

        if ($isAr) {
            $directives[] = "worker-src 'self' blob:";
            $directives[] = "media-src 'self' blob:";
        }

        $response->headers->set('Content-Security-Policy', implode('; ', $directives));
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Permissions-Policy',
            $isAr ? 'camera=(self), microphone=(), geolocation=()' : 'camera=(), microphone=(), geolocation=()',
        );

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}