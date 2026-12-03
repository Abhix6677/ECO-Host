<?php

namespace App\Console\Commands;

use App\Models\Website;
use App\Models\Deployment;
use App\Services\DeploymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class WebsiteDeploy extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'websites:deploy
                            {website : The ID, UUID, or slug of the website to deploy}
                            {--force : Force deployment even if already marked deploying}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deploy a website to the active EcoHost cloud node in a background process';

    /**
     * Execute the console command.
     */
    public function handle(DeploymentService $deploymentService): int
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $websiteArg = $this->argument('website');

        $website = is_numeric($websiteArg)
            ? Website::find($websiteArg)
            : Website::where('uuid', $websiteArg)->orWhere('slug', $websiteArg)->first();

        if (!$website) {
            $this->error("Website not found for identifier: {$websiteArg}");
            Log::error("Artisan websites:deploy failed: Website not found for identifier '{$websiteArg}'.");
            return self::FAILURE;
        }

        $this->info("🚀 Starting background deployment for '{$website->name}' [ID: {$website->id}, UUID: {$website->uuid}]");
        Log::info("Background CLI deployment initiated for website '{$website->name}' ({$website->uuid})");

        try {
            $deployment = $deploymentService->deploy($website);

            $website->refresh();

            if ($website->status === 'live' || $deployment->status === 'live') {
                $liveUrl = $website->getWorldwideLiveUrl();
                $this->info("✅ Deployment completed successfully! Website is LIVE at: {$liveUrl}");
                Log::info("Background deployment for '{$website->name}' completed. LIVE URL: {$liveUrl}");
                return self::SUCCESS;
            }

            if ($deployment->status === 'deployed') {
                $this->warn("📦 Website '{$website->name}' deployed to node, awaiting tunnel activation.");
                return self::SUCCESS;
            }

            $this->warn("⚠️ Deployment finished with status: {$deployment->status}");
            return self::SUCCESS;

        } catch (\Throwable $e) {
            $errorMsg = $e->getMessage();
            $this->error("❌ Deployment failed for '{$website->name}': {$errorMsg}");
            Log::error("Background deployment failed for website '{$website->name}' ({$website->uuid}): {$errorMsg}", [
                'exception' => $e,
            ]);

            // Mark website as failed so it does not stay stuck in deploying state
            $website->update(['status' => 'failed']);

            // Update any in-flight deployment record for this site to failed
            Deployment::where('website_id', $website->id)
                ->where('status', 'deploying')
                ->latest()
                ->first()
                ?->update([
                    'status' => 'failed',
                    'log_output' => "Deployment failed: " . $errorMsg,
                ]);

            return self::FAILURE;
        }
    }
}
