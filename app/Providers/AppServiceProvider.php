<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Di belakang proxy/tunnel (Cloudflare Tunnel, ngrok) Laravel melihat permintaan sebagai http dan menghasilkan
        // alamat http:// yang diblokir browser (mixed content). Paksa skema https bila proxy melaporkan permintaan asli
        // berskema https (header X-Forwarded-Proto), atau bila APP_URL berawalan https://.
        $behindHttpsProxy = strtolower((string) request()->header('X-Forwarded-Proto')) === 'https';

        if ($behindHttpsProxy || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('pagination.admin');
        Paginator::defaultSimpleView('pagination.admin');
    }
}
