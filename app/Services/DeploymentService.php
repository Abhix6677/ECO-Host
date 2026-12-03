<?php

namespace App\Services;

use App\Models\Deployment;
use App\Models\Website;
use App\Models\Node;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use Illuminate\Support\Facades\Log;

class DeploymentService
{
    private FailoverService $failoverService;

    public function __construct(
        private StorageService $storageService,
        private CoCalcReceiverService $cocalcService,
        ?FailoverService $failoverService = null,
    ) {
        $this->failoverService = $failoverService ?? app(FailoverService::class);
    }

    public function deploy(Website $website): Deployment
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $deployment = Deployment::create([
            'uuid'       => (string) Str::uuid(),
            'website_id' => $website->id,
            'user_id'    => $website->user_id,
            'status'     => 'deploying',
            'log_output' => 'Deployment started at ' . now()->toDateTimeString(),
        ]);

        $website->update(['status' => 'deploying']);

        try {
            $nodes = Node::whereIn('status', [Node::STATUS_ACTIVE, Node::STATUS_AVAILABLE, Node::STATUS_BACKUP])->get();

            if ($nodes->isEmpty()) {
                // Check if any existing node can be promoted or activated
                $candidate = $this->failoverService->ensureActiveNode();
                if ($candidate) {
                    $nodes = collect([$candidate]);
                } elseif (app()->environment('testing') && Node::count() === 0 && !empty(config('services.cocalc.receiver_url'))) {
                    // Only auto-seed a default node in automated testing environments where 0 nodes exist in DB
                    $defaultReceiver = config('services.cocalc.receiver_url');
                    $defaultNode = Node::firstOrCreate(
                        ['base_url' => $defaultReceiver],
                        [
                            'name'   => 'Primary Node',
                            'slug'   => 'primary-node-' . substr(md5($defaultReceiver), 0, 6),
                            'status' => Node::STATUS_ACTIVE,
                        ]
                    );
                    $nodes = collect([$defaultNode]);
                } else {
                    throw new \Exception('No healthy CoCalc nodes available to deploy to. Please check /admin/nodes.');
                }
            }

            // Ensure at least one active node exists
            $activeNode = $nodes->firstWhere('status', Node::STATUS_ACTIVE);
            if (!$activeNode) {
                $activeNode = $this->failoverService->ensureActiveNode() ?: $nodes->first();
                if ($activeNode->status !== Node::STATUS_ACTIVE) {
                    $activeNode->update(['status' => Node::STATUS_ACTIVE]);
                }
            }

            $successCount = 0;
            $overallLogs = ['Deployment started at ' . now()->toDateTimeString()];
            $primaryLiveUrl = null;
            $primaryCocalcPath = null;
            $artifactHash = null;

            $replicateOnDeploy = config('failover.replicate_on_deploy', true);
            $maxRetries = (int) config('failover.max_retries', 3);
            $attemptedNodeIds = [];

            // Step 1: Deploy to ACTIVE node with automatic failover to standby nodes on failure
            $targetActiveNode = $activeNode;
            $activeDeploymentSuccessful = false;
            $failoverAttempts = 0;

            while ($targetActiveNode && !$activeDeploymentSuccessful && $failoverAttempts <= $maxRetries) {
                @set_time_limit(0);
                $attemptedNodeIds[] = $targetActiveNode->id;

                try {
                    $overallLogs[] = '[' . now()->format('H:i:s') . '] Deploying to active node: ' . $targetActiveNode->name . ' (' . $targetActiveNode->base_url . ')';
                    $cocalcResult = $this->cocalcService->deployToNode($website, $targetActiveNode);

                    $nodeLiveUrl = $cocalcResult['live_url'] ?? null;
                    if ($nodeLiveUrl && str_starts_with($nodeLiveUrl, '/')) {
                        $nodeLiveUrl = rtrim($targetActiveNode->base_url, '/') . $nodeLiveUrl;
                    }
                    $rawCocalcPath = $cocalcResult['cocalc_path'] ?? ('/home/user/websites/public_sites/' . ($cocalcResult['site_uuid'] ?? $website->uuid));
                    $nodeCocalcPath = str_starts_with($rawCocalcPath, 'cocalc://') ? $rawCocalcPath : ('cocalc://' . ltrim($rawCocalcPath, '/'));
                    $artifactHash = $cocalcResult['artifact_hash'] ?? $artifactHash;

                    $primaryLiveUrl = $nodeLiveUrl ?? url('/live/' . $website->slug);
                    $primaryCocalcPath = $nodeCocalcPath;

                    $msg = $cocalcResult['message'] ?? ('Deployed successfully to ' . $targetActiveNode->name);

                    $deployment->nodes()->syncWithoutDetaching([
                        $targetActiveNode->id => [
                            'status'        => 'success',
                            'live_url'      => $nodeLiveUrl,
                            'artifact_hash' => $artifactHash,
                            'log_output'    => $msg,
                            'deployed_at'   => now(),
                        ]
                    ]);

                    $overallLogs[] = '[' . now()->format('H:i:s') . '] ✅ Success on active node: ' . $targetActiveNode->name . ' - ' . $msg;
                    $successCount++;
                    $activeDeploymentSuccessful = true;
                    $activeNode = $targetActiveNode;

                } catch (\Throwable $e) {
                    Log::error("Deployment failed on node {$targetActiveNode->name}: " . $e->getMessage());
                    $deployment->nodes()->syncWithoutDetaching([
                        $targetActiveNode->id => [
                            'status'        => 'failed',
                            'artifact_hash' => null,
                            'log_output'    => $e->getMessage(),
                        ]
                    ]);
                    $overallLogs[] = '[' . now()->format('H:i:s') . '] ❌ Failed on node: ' . $targetActiveNode->name . ' - ' . $e->getMessage();

                    $failoverAttempts++;

                    // High Architectural Failover: Active node failed, automatically failover to standby node
                    $overallLogs[] = '[' . now()->format('H:i:s') . '] ⚡ High Architectural Failover: Active node ' . $targetActiveNode->name . ' failed. Searching for standby node...';

                    $failoverResult = $this->failoverService->failoverNode(
                        $targetActiveNode,
                        'Deployment failed on node ' . $targetActiveNode->name . ': ' . $e->getMessage(),
                        $website
                    );

                    if ($failoverResult['success'] && !empty($failoverResult['promoted_node'])) {
                        $promotedNode = $failoverResult['promoted_node'];
                        $overallLogs[] = '[' . now()->format('H:i:s') . '] 🛡️ Automatic Failover executed! Standby node ' . $promotedNode->name . ' promoted to ACTIVE. Retrying deployment immediately...';
                        $targetActiveNode = $promotedNode;
                    } else {
                        $overallLogs[] = '[' . now()->format('H:i:s') . '] ⚠️ No healthy standby nodes available for failover.';
                        $targetActiveNode = null;
                    }
                }
            }

            // Step 2: If replication is enabled, replicate artifact to remaining standby / backup nodes
            if ($replicateOnDeploy) {
                $standbyNodes = Node::whereIn('status', [Node::STATUS_AVAILABLE, Node::STATUS_BACKUP])
                    ->whereNotIn('id', $attemptedNodeIds)
                    ->get();

                foreach ($standbyNodes as $standbyNode) {
                    @set_time_limit(0);
                    try {
                        $overallLogs[] = '[' . now()->format('H:i:s') . '] Replicating artifact to standby node: ' . $standbyNode->name . ' (' . $standbyNode->base_url . ')';
                        $cocalcResult = $this->cocalcService->deployToNode($website, $standbyNode);

                        $nodeLiveUrl = $cocalcResult['live_url'] ?? null;
                        if ($nodeLiveUrl && str_starts_with($nodeLiveUrl, '/')) {
                            $nodeLiveUrl = rtrim($standbyNode->base_url, '/') . $nodeLiveUrl;
                        }
                        $repHash = $cocalcResult['artifact_hash'] ?? $artifactHash;
                        $msg = $cocalcResult['message'] ?? ('Replicated successfully to standby node ' . $standbyNode->name);

                        $deployment->nodes()->syncWithoutDetaching([
                            $standbyNode->id => [
                                'status'        => 'success',
                                'live_url'      => $nodeLiveUrl,
                                'artifact_hash' => $repHash,
                                'log_output'    => $msg,
                                'deployed_at'   => now(),
                            ]
                        ]);

                        $overallLogs[] = '[' . now()->format('H:i:s') . '] ✅ Standby replica updated: ' . $standbyNode->name;
                        $successCount++;
                    } catch (\Throwable $e) {
                        Log::warning("Replication failed on standby node {$standbyNode->name}: " . $e->getMessage());
                        $deployment->nodes()->syncWithoutDetaching([
                            $standbyNode->id => [
                                'status'        => 'failed',
                                'artifact_hash' => null,
                                'log_output'    => $e->getMessage(),
                            ]
                        ]);
                        $overallLogs[] = '[' . now()->format('H:i:s') . '] ⚠️ Standby replication skipped for ' . $standbyNode->name . ': ' . $e->getMessage();
                    }
                }
            }

            if ($successCount > 0) {
                $overallLogs[] = '[' . now()->format('H:i:s') . '] Deployment successful on ' . $successCount . ' node(s).';

                $liveUrlToRecord = $primaryLiveUrl ?: url('/live/' . $website->slug);
                $cocalcPathToRecord = $primaryCocalcPath ?: ('cocalc://websites/' . $website->uuid);

                $deployment->update([
                    'status'        => 'live',
                    'live_url'      => $liveUrlToRecord,
                    'artifact_hash' => $artifactHash,
                    'cocalc_path'   => $cocalcPathToRecord,
                    'log_output'    => implode("\n", $overallLogs),
                    'deployed_at'   => now(),
                ]);

                $website->update([
                    'status'      => 'live',
                    'live_url'    => $liveUrlToRecord,
                    'public_path' => $cocalcPathToRecord,
                ]);

                // Automated Rollback: Archive deployment package with SHA-256 checksum parity
                try {
                    $existingZip = storage_path('app/' . rtrim($website->storage_path, '/') . '.zip');
                    $archiveChecksum = app(\App\Services\RollbackService::class)->archiveDeploymentPackage(
                        $website,
                        $deployment,
                        file_exists($existingZip) ? $existingZip : null
                    );
                    if ($archiveChecksum) {
                        foreach ($deployment->nodes as $attachedNode) {
                            $deployment->nodes()->updateExistingPivot($attachedNode->id, [
                                'artifact_hash' => $archiveChecksum,
                            ]);
                        }
                    }
                } catch (\Throwable $archiveErr) {
                    \Illuminate\Support\Facades\Log::warning("Failed to archive release {$deployment->uuid} for rollback: " . $archiveErr->getMessage());
                }
            } else {
                // High Architectural Resilience: Zero-Downtime Local Host Fallback
                $overallLogs[] = '[' . now()->format('H:i:s') . '] All remote nodes failed or offline. Engaging zero-downtime local host fallback...';
                try {
                    $srcPath = storage_path('app/' . $website->storage_path);
                    $localPublicDir = public_path('storage/sites/' . $website->slug);
                    $this->cocalcService->extractToDirectory($srcPath, $localPublicDir);

                    $entryFile = $website->entry_point ?: 'index.html';
                    $localLiveUrl = url('/storage/sites/' . $website->slug . '/' . $entryFile);
                    $localCocalcPath = 'local://storage/sites/' . $website->slug;

                    $overallLogs[] = '[' . now()->format('H:i:s') . '] ✅ Zero-downtime local host fallback live at: ' . $localLiveUrl;

                    $deployment->update([
                        'status'        => 'live',
                        'live_url'      => $localLiveUrl,
                        'artifact_hash' => $artifactHash,
                        'cocalc_path'   => $localCocalcPath,
                        'log_output'    => implode("\n", $overallLogs),
                        'deployed_at'   => now(),
                    ]);

                    $website->update([
                        'status'      => 'live',
                        'live_url'    => $localLiveUrl,
                        'public_path' => $localCocalcPath,
                    ]);

                    // Automated Rollback: Archive deployment package with SHA-256 checksum parity
                    try {
                        $existingZip = storage_path('app/' . rtrim($website->storage_path, '/') . '.zip');
                        app(\App\Services\RollbackService::class)->archiveDeploymentPackage(
                            $website,
                            $deployment,
                            file_exists($existingZip) ? $existingZip : null
                        );
                    } catch (\Throwable $archiveErr) {
                        \Illuminate\Support\Facades\Log::warning("Failed to archive fallback release {$deployment->uuid} for rollback: " . $archiveErr->getMessage());
                    }
                } catch (\Throwable $localErr) {
                    $overallLogs[] = '[' . now()->format('H:i:s') . '] ❌ Local fallback failed: ' . $localErr->getMessage();
                    $overallLogs[] = '[' . now()->format('H:i:s') . '] Deployment failed on all nodes.';

                    $deployment->update([
                        'status'     => 'failed',
                        'log_output' => implode("\n", $overallLogs)
                    ]);

                    $website->update([
                        'status' => 'failed'
                    ]);
                }
            }

        } catch (Throwable $e) {
            $deployment->update([
                'status'     => 'failed',
                'log_output' => $e->getMessage(),
            ]);

            $website->update(['status' => 'failed']);
        }

        return $deployment->fresh();
    }

    /**
     * Dispatch website deployment to run asynchronously in a detached background process.
     * Marks the website as 'deploying' immediately and frees the HTTP request to return to the browser.
     *
     * @param Website $website
     * @return bool True if background deployment was dispatched
     */
    public function dispatchAsyncDeploy(Website $website): bool
    {
        // Mark status as deploying immediately so the UI reflects this right away
        $website->update(['status' => 'deploying']);

        // In test environments, run synchronously to ensure test assertions pass deterministically
        if (app()->environment('testing')) {
            $this->deploy($website);
            return true;
        }

        $phpBinary = escapeshellarg(PHP_BINARY);
        $artisanPath = escapeshellarg(base_path('artisan'));
        $websiteId = (int) $website->id;

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $cmd = "cmd.exe /c start /B \"\" {$phpBinary} {$artisanPath} websites:deploy {$websiteId} > NUL 2>&1";
            $handle = @popen($cmd, 'r');
            if ($handle !== false) {
                @pclose($handle);
            }
        } else {
            $cmd = "nohup {$phpBinary} {$artisanPath} websites:deploy {$websiteId} > /dev/null 2>&1 &";
            @exec($cmd);
        }

        Log::info("Dispatched background deployment for website '{$website->name}' (#{$websiteId}) via: {$cmd}");

        return true;
    }
}
