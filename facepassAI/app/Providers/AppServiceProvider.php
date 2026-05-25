<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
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
        // 125 = limite max pour un index unique sur (name, guard_name)
        // en utf8mb4 sur MySQL avec ROW_FORMAT=COMPACT (125 * 4 * 2 = 1000 octets).
        Schema::defaultStringLength(125);

        $this->configureRateLimiting();
    }

    /**
     * Configure les rate limiters nommés de l'application.
     *
     * kiosque-pointage : 30 requêtes/minute par IP sur POST /pointages.
     * Protège contre les attaques par force brute sur le kiosque public.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('kiosque-pointage', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('kiosque-pointage-strict', function (Request $request) {
            return [
                Limit::perMinute(30)->by($request->ip()),
                Limit::perHour(200)->by($request->ip()),
            ];
        });
    }
}
