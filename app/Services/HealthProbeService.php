<?php

namespace App\Services;

use App\Models\Website;
use App\Models\WebsiteHealthProbe;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthProbeService
{
    /**
     * Probe a single website endpoint, record telemetry, and update website health status.
     */
    public function probeWebsite(Website $website, int $timeoutSeconds = 5): WebsiteHealthProbe
    {
        $targetUrl = $this->resolveProbeUrl($website);

        $start = microtime(true);
        $statusCode = null;
        $latencyMs = null;
        $isHealthy = false;
        $sslVerified = true;
        $errorMessage = null;
        $headers = [];

        try {
            $response = Http::timeout($timeoutSeconds)
                ->withHeaders([
                    'User-Agent' => 'EcoHost-HealthProbe/1.0 (+https://ecohost.cluster)',
                    'Accept'     => '*/*',
                ])
                ->withOptions([
                    'verify' => false, // Allow self-signed or internal cluster certs
                    'allow_redirects' => [
                        'max' => 5,
                        'strict' => false,
                        'referer' => true,
                        'protocols' => ['http', 'https'],
                    ],
                ])
                ->get($targetUrl);

            $latencyMs = (int) round((microtime(true) - $start) * 1000);
            $statusCode = $response->status();
            $headers = array_map(fn($v) => is_array($v) ? implode(', ', $v) : $v, $response->headers());

            // 2xx and 3xx responses indicate healthy reachable endpoint
            $isHealthy = ($statusCode >= 200 && $statusCode < 400);

            if (!$isHealthy) {
                $errorMessage = "Endpoint returned HTTP status code {$statusCode}";
            }
        } catch (Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $start) * 1000);
            $isHealthy = false;
            $errorMessage = $e->getMessage();
        }

        // Record health probe observation
        $probe = WebsiteHealthProbe::create([
            'website_id'       => $website->id,
            'target_url'       => $targetUrl,
            'status_code'      => $statusCode,
            'latency_ms'       => $latencyMs,
            'is_healthy'       => $isHealthy,
            'ssl_verified'     => $sslVerified,
            'error_message'    => $errorMessage ? substr($errorMessage, 0, 1000) : null,
            'response_headers' => !empty($headers) ? array_slice($headers, 0, 10) : null,
            'checked_at'       => now(),
        ]);

        // Update cached health state on website record
        $healthState = $isHealthy ? 'healthy' : 'unhealthy';
        $website->update([
            'last_health_status' => $healthState,
            'last_latency_ms'    => $latencyMs,
            'last_probed_at'     => now(),
        ]);

        return $probe;
    }

    /**
     * Probe all active and live websites across the cluster.
     */
    public function probeAllLiveWebsites(int $timeoutSeconds = 5): array
    {
        $websites = Website::whereIn('status', ['live', 'ready', 'deployed'])->get();
        $results = [
            'total'     => $websites->count(),
            'healthy'   => 0,
            'unhealthy' => 0,
            'probes'    => [],
        ];

        foreach ($websites as $website) {
            try {
                $probe = $this->probeWebsite($website, $timeoutSeconds);
                if ($probe->is_healthy) {
                    $results['healthy']++;
                } else {
                    $results['unhealthy']++;
                }
                $results['probes'][] = [
                    'website_id' => $website->id,
                    'name'       => $website->name,
                    'slug'       => $website->slug,
                    'healthy'    => $probe->is_healthy,
                    'code'       => $probe->status_code,
                    'latency_ms' => $probe->latency_ms,
                ];
            } catch (Throwable $e) {
                Log::warning("Failed to probe website {$website->slug}: " . $e->getMessage());
                $results['unhealthy']++;
            }
        }

        return $results;
    }

    /**
     * Prune probe historical rows older than a given number of days to keep database lean.
     */
    public function pruneOldProbes(int $keepDays = 7): int
    {
        return WebsiteHealthProbe::where('checked_at', '<', now()->subDays($keepDays))->delete();
    }

    /**
     * Resolve the optimal HTTP target URL for probing.
     */
    private function resolveProbeUrl(Website $website): string
    {
        if (!empty($website->live_url)) {
            return $website->live_url;
        }

        return url('/live/' . $website->slug);
    }
}
