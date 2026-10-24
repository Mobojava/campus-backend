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
        RateLimiter::for('captcha', fn (Request $request): Limit => Limit::perMinute(12)->by($request->ip()));
        RateLimiter::for('register', fn (Request $request): Limit => Limit::perHour(5)->by($request->ip()));
        RateLimiter::for('login-ip', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('guest-requests', fn (Request $request): array => [
            Limit::perHour(10)->by($request->ip()),
            Limit::perHour(3)->by($request->ip().'|'.hash('sha256', (string) $request->input('guest_national_id'))),
        ]);
    }
}
