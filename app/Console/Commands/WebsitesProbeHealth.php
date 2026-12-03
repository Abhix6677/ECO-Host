<?php

namespace App\Console\Commands;

use App\Models\Website;
use App\Services\HealthProbeService;
use Illuminate\Console\Command;

class WebsitesProbeHealth extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'websites:probe-health
                            {--slug= : Specific website slug to probe}
                            {--timeout=5 : Timeout per probe request in seconds}
                            {--prune : Prune records older than 7 days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Periodically probe HTTP endpoints of live websites and record latency telemetry';

    /**
     * Execute the console command.
     */
    public function handle(HealthProbeService $probeService): int
    {
        if ($this->option('prune')) {
            $deleted = $probeService->pruneOldProbes(7);
            $this->info("Pruned {$deleted} health probe records older than 7 days.");
        }

        $slug = $this->option('slug');
        $timeout = (int) $this->option('timeout');

        if ($slug) {
            $website = Website::where('slug', $slug)->first();
            if (!$website) {
                $this->error("Website with slug '{$slug}' not found.");
                return 1;
            }

            $this->info("Probing health for '{$website->name}' ({$website->slug})...");
            $probe = $probeService->probeWebsite($website, $timeout);

            if ($probe->is_healthy) {
                $this->info("✅ Healthy | HTTP {$probe->status_code} | Latency: {$probe->latency_ms}ms | URL: {$probe->target_url}");
            } else {
                $this->warn("❌ Unhealthy | HTTP " . ($probe->status_code ?? 'ERR') . " | Latency: {$probe->latency_ms}ms | Error: {$probe->error_message}");
            }

            return $probe->is_healthy ? 0 : 1;
        }

        $this->info('Starting cluster-wide periodic HTTP health probes...');
        $summary = $probeService->probeAllLiveWebsites($timeout);

        $this->table(
            ['Website', 'Slug', 'Status', 'HTTP Code', 'Latency'],
            array_map(fn($p) => [
                $p['name'],
                $p['slug'],
                $p['healthy'] ? '✅ HEALTHY' : '❌ UNHEALTHY',
                $p['code'] ?? 'ERR',
                $p['latency_ms'] !== null ? "{$p['latency_ms']}ms" : '—',
            ], $summary['probes'])
        );

        $this->info("Summary: {$summary['total']} probed | {$summary['healthy']} healthy | {$summary['unhealthy']} unhealthy");

        return 0;
    }
}
