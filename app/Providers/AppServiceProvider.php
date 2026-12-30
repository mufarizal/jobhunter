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
        RateLimiter::for('discovery-search', fn (Request $request): Limit => Limit::perMinute(4)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
        RateLimiter::for('ai-search-agent', fn (Request $request): Limit => Limit::perMinute(2)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
        RateLimiter::for('job-analysis', fn (Request $request): Limit => Limit::perMinute(3)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
    }
}
