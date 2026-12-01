<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Lookup nama di halaman login: cegah penebakan NIK massal (staf satu WiFi berbagi IP, jadi batas cukup longgar).
        RateLimiter::for('login-lookup', fn (Request $r) => [
            Limit::perMinute(15)->by($r->ip()),
            Limit::perHour(120)->by($r->ip()),
        ]);
    }
}
