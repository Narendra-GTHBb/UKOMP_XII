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
        // Batas tambahan per IP/endpoint untuk mencegah spam OTP.
        // Batas per email tetap ditangani OtpService (cooldown + kuota per jam).
        RateLimiter::for('otp-request', function (Request $request) {
            $key = 'otp-request:'.$request->ip();

            return [
                Limit::perMinute(5)->by($key),
                Limit::perHour(30)->by($key),
            ];
        });

        RateLimiter::for('otp-verify', function (Request $request) {
            return Limit::perMinute(10)->by('otp-verify:'.$request->ip());
        });

        // Login APK: batasi percobaan per IP agar password tidak bisa ditebak.
        RateLimiter::for('api-login', function (Request $request) {
            return [
                Limit::perMinute(5)->by('api-login:'.$request->ip()),
                Limit::perHour(50)->by('api-login:'.$request->ip()),
            ];
        });
    }
}
