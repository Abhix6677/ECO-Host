<?php

namespace App\Http\Middleware;

use App\Models\Website;
use App\Services\IngressRoutingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomDomainIngressMiddleware
{
    /**
     * Handle an incoming request for custom domain routing.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());

        // Skip internal/platform hostnames
        if ($this->isInternalHost($host)) {
            return $next($request);
        }

        // Never intercept SSL validation or node heartbeat API requests
        if ($request->is('api/domains/validate-ssl') || $request->is('api/nodes/*') || $request->is('api/cocalc/*')) {
            return $next($request);
        }

        // Look up website by custom domain
        $website = Website::where('custom_domain', $host)->first();

        if (!$website) {
            return $next($request);
        }

        // If domain is connected but not yet verified
        if (!$website->isDomainVerified()) {
            abort(403, "Domain '{$host}' is connected to an EcoHost website, but its DNS records have not been verified yet.");
        }

        // If website has not been deployed yet
        if (!$website->live_url && $website->status !== 'live') {
            abort(404, "Website '{$website->name}' ({$host}) is verified but has not been deployed yet. Please deploy the website from the EcoHost dashboard.");
        }

        // Proxy the request through EcoHost Ingress routing engine
        $cleanPath = '/' . ltrim($request->getPathInfo(), '/');
        if ($cleanPath === '//') {
            $cleanPath = '/';
        }

        $ingressService = app(IngressRoutingService::class);
        return $ingressService->proxyRequest($website, $cleanPath, $request);
    }

    /**
     * Determine if the given host is an internal or platform host.
     */
    protected function isInternalHost(string $host): bool
    {
        if (in_array($host, ['localhost', '127.0.0.1', '::1', 'ecohost.local', 'lvh.me'], true)) {
            return true;
        }

        if (str_ends_with($host, '.lvh.me') || str_ends_with($host, '.ecohost.local')) {
            return true;
        }

        $appUrl = config('app.url', 'http://localhost');
        $appHost = parse_url($appUrl, PHP_URL_HOST);
        if ($appHost && $host === strtolower($appHost)) {
            return true;
        }

        return false;
    }
}
