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
        RateLimiter::for('birthchart', function (Request $request) {
            if ($request->user()) {
                $key = 'birthchart:user:' . $request->user()->getAuthIdentifier();

                return [
                    Limit::perMinute(10)->by($key),
                    Limit::perHour(60)->by($key),
                ];
            }

            $key = 'birthchart:ip:' . $request->ip();

            return [
                Limit::perMinute(3)->by($key),
                Limit::perHour(15)->by($key),
            ];
        });
    }
}
