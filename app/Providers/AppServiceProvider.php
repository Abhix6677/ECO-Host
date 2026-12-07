<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
     *
     * Rate limits are config-driven (config/ecohost.php) so tests can
     * set small limits. There is deliberately NO testing-environment
     * bypass: the suite runs with an array cache and per-test state, so
     * the limiters stay testable (see tests/Feature/SecurityHardeningTest).
     */
    public function boot(): void
    {
        // Force https URL generation only when the app URL is https
        // (production behind Cloudflare). Local http dev
        // (APP_URL=http://...) is untouched, and the node agent
        // heartbeat (http://127.0.0.1:8000) is unaffected.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('ingress', function (Request $request) {
            return Limit::perMinute((int) config('ecohost.ingress_rate_limit_per_minute', 300))
                ->by($request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute((int) config('ecohost.api_rate_limit_per_minute', 120))
                ->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute((int) config('ecohost.login_rate_limit_per_minute', 5))
                ->by($request->ip());
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute((int) config('ecohost.register_rate_limit_per_minute', 5))
                ->by($request->ip());
        });

        RateLimiter::for('node-api', function (Request $request) {
            return Limit::perMinute((int) config('ecohost.node_api_rate_limit_per_minute', 60))
                ->by($request->ip());
        });
    }
}
