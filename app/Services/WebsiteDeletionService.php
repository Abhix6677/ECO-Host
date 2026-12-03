<?php

namespace App\Services;

use App\Models\Node;
use App\Models\NodeCleanupTask;
use App\Models\Website;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class WebsiteDeletionService
{
    public function __construct(
        protected CoCalcReceiverService $cocalcService,
        protected StorageService $storageService,
        protected WebsiteLogService $logService
    ) {}

    /**
     * Delete a website across all cluster nodes and purge all master server artifacts.
     *
     * @param Website $website
     * @return array Summary of cleanup actions across nodes and master server
     */
    public function deleteWebsite(Website $website): array
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);
        @ignore_user_abort(true);

        $siteUuid = $website->uuid;
        $siteSlug = $website->slug;
        $userId   = $website->user_id;
        $siteName = $website->name;

        Log::info("Starting comprehensive distributed deletion for site '{$siteName}' [UUID: {$siteUuid}, Slug: {$siteSlug}]");

        // 1. Discover all candidate nodes where this site could have been deployed, replicated, or routed
        $targetNodes = $this->resolveTargetNodesForWebsite($website);

        // 1b. Resolve all known aliases and folder identifiers for this site
        $aliases = $this->cocalcService->resolveAliasesForWebsite($website);

        // 2. Persist durable cleanup tombstones for each target node BEFORE any DB deletion
        $tasks = $this->createCleanupTombstones($website, $targetNodes, $aliases);

        // 3. Dispatch deletion to each target node
        $nodeResults = [];
        $totalFreedBytes = 0;
        $allStoppedPids = [];
        $nodesCleaned = 0;
        $nodesPending = 0;

        foreach ($targetNodes as $nodeInfo) {
            $nodeUrl  = $nodeInfo['base_url'];
            $nodeId   = $nodeInfo['node_id'];
            $token    = $nodeInfo['auth_token'];
            $nodeName = $nodeInfo['name'] ?? $nodeUrl;
            $task     = $tasks[$nodeUrl] ?? null;

            if ($task) {
                $task->update(['status' => NodeCleanupTask::STATUS_IN_PROGRESS]);
            }

            $res = $this->cocalcService->deleteFromNode(
                $nodeUrl,
                $siteUuid,
                $siteSlug,
                $userId,
                $token,
                $aliases,
                $website->site_key,
                $website->custom_domain
            );

            if ($res['success']) {
                $nodesCleaned++;
                $freed = (int) ($res['freed_bytes'] ?? 0);
                $totalFreedBytes += $freed;
                $pids = $res['stopped_pids'] ?? [];
                $allStoppedPids = array_merge($allStoppedPids, $pids);

                if ($task) {
                    $task->markCompleted([
                        'freed_bytes'   => $freed,
                        'deleted_paths' => $res['deleted_paths'] ?? [],
                        'stopped_pids'  => $pids,
                        'status_code'   => $res['status_code'],
                    ]);
                }

                $nodeResults[$nodeUrl] = [
                    'node_name'     => $nodeName,
                    'status'        => 'cleaned',
                    'freed_bytes'   => $freed,
                    'stopped_pids'  => $pids,
                    'deleted_paths' => count($res['deleted_paths'] ?? []),
                ];
            } else {
                $nodesPending++;
                $errMsg = $res['error'] ?? 'Unknown deletion error';
                if ($task) {
                    $task->markFailed($errMsg);
                }

                $nodeResults[$nodeUrl] = [
                    'node_name'   => $nodeName,
                    'status'      => 'pending_recovery',
                    'error'       => $errMsg,
                    'is_offline'  => $res['is_offline'] ?? false,
                ];

                Log::warning("Node {$nodeName} ({$nodeUrl}) could not be cleaned immediately. Tombstone stored for offline recovery: {$errMsg}");
            }
        }

        // 4. Purge all master server files, logs, fallback dirs, and temp artifacts
        $masterCleaned = $this->cleanMasterServerFiles($website);

        // 5. Delete website database record (safe now that durable tombstones exist)
        $website->delete();

        $summary = [
            'success'           => true,
            'site_uuid'         => $siteUuid,
            'site_slug'         => $siteSlug,
            'nodes_targeted'    => count($targetNodes),
            'nodes_cleaned'     => $nodesCleaned,
            'nodes_pending'     => $nodesPending,
            'total_freed_bytes' => $totalFreedBytes,
            'stopped_pids'      => array_values(array_unique($allStoppedPids)),
            'node_details'      => $nodeResults,
            'master_cleanup'    => $masterCleaned,
        ];

        Log::info("Distributed deletion completed for site '{$siteName}' [UUID: {$siteUuid}]. Cleaned nodes: {$nodesCleaned}, Pending recovery: {$nodesPending}, Freed: {$totalFreedBytes} bytes");

        return $summary;
    }

    /**
     * Process pending cleanup tombstones for a specific node (e.g. upon reconnection)
     * or for all nodes across the cluster.
     */
    public function processPendingNodeCleanups(?Node $node = null): array
    {
        $query = NodeCleanupTask::query()->where('status', NodeCleanupTask::STATUS_PENDING);

        if ($node) {
            $query->where(function ($q) use ($node) {
                $q->where('node_id', $node->id)
                  ->orWhere('node_base_url', $node->base_url);
            });
        }

        $pendingTasks = $query->get();
        $processed = 0;
        $succeeded = 0;
        $failed = 0;
        $totalFreedBytes = 0;

        foreach ($pendingTasks as $task) {
            $processed++;
            $task->update(['status' => NodeCleanupTask::STATUS_IN_PROGRESS]);

            // Determine effective base URL & auth token
            $targetUrl = $task->node_base_url ?: $task->node?->base_url;
            $token     = $task->node?->auth_token;

            if (empty($targetUrl)) {
                $task->markFailed('No valid base URL for node');
                $failed++;
                continue;
            }

            $aliases = $task->cleanup_details['aliases'] ?? [];
            $siteKey = $task->cleanup_details['site_key'] ?? $task->site_uuid;
            $customDomain = $task->cleanup_details['custom_domain'] ?? null;

            if (empty($aliases) && !empty($task->site_uuid)) {
                $clean = str_replace('-', '', $task->site_uuid);
                $short = substr($clean, 0, 8);
                $aliases = array_values(array_unique(array_filter([
                    $task->site_uuid,
                    $task->site_slug,
                    $short,
                    'site-' . $short,
                    $siteKey,
                    $customDomain,
                ])));
            }

            $res = $this->cocalcService->deleteFromNode(
                $targetUrl,
                $task->site_uuid,
                $task->site_slug,
                $task->user_id,
                $token,
                $aliases,
                $siteKey,
                $customDomain
            );

            if ($res['success']) {
                $succeeded++;
                $freed = (int) ($res['freed_bytes'] ?? 0);
                $totalFreedBytes += $freed;

                $task->markCompleted([
                    'freed_bytes'   => $freed,
                    'deleted_paths' => $res['deleted_paths'] ?? [],
                    'stopped_pids'  => $res['stopped_pids'] ?? [],
                    'status_code'   => $res['status_code'],
                ]);

                Log::info("Offline recovery cleanup completed for site {$task->site_uuid} on node {$targetUrl}. Freed {$freed} bytes.");
            } else {
                $failed++;
                $task->markFailed($res['error'] ?? 'Connection failed during recovery cleanup');
            }
        }

        return [
            'processed'         => $processed,
            'succeeded'         => $succeeded,
            'failed'            => $failed,
            'total_freed_bytes' => $totalFreedBytes,
        ];
    }

    /**
     * Resolve all cluster nodes where this website could be located.
     */
    protected function resolveTargetNodesForWebsite(Website $website): array
    {
        $nodesByUrl = [];

        // 1. Inspect all historical deployment_nodes associated with this website
        try {
            $deployments = $website->deployments()->with('nodes')->get();
            foreach ($deployments as $deployment) {
                foreach ($deployment->nodes as $node) {
                    if (!empty($node->base_url)) {
                        $cleanUrl = rtrim($node->base_url, '/');
                        $nodesByUrl[$cleanUrl] = [
                            'node_id'    => $node->id,
                            'name'       => $node->name,
                            'base_url'   => $cleanUrl,
                            'auth_token' => $node->auth_token,
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Could not query deployment nodes for site {$website->uuid}: {$e->getMessage()}");
        }

        // 2. Add all currently registered cluster nodes (active, available, backup, joining)
        try {
            $clusterNodes = Node::all();
            foreach ($clusterNodes as $node) {
                if (!empty($node->base_url)) {
                    $cleanUrl = rtrim($node->base_url, '/');
                    if (!isset($nodesByUrl[$cleanUrl])) {
                        $nodesByUrl[$cleanUrl] = [
                            'node_id'    => $node->id,
                            'name'       => $node->name,
                            'base_url'   => $cleanUrl,
                            'auth_token' => $node->auth_token,
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Could not query cluster nodes: {$e->getMessage()}");
        }

        // 3. Include default configured receiver URL if present
        $defaultReceiverUrl = config('services.cocalc.receiver_url');
        if (!empty($defaultReceiverUrl)) {
            $cleanDefault = rtrim($defaultReceiverUrl, '/');
            if (!isset($nodesByUrl[$cleanDefault])) {
                $nodesByUrl[$cleanDefault] = [
                    'node_id'    => null,
                    'name'       => 'Default Receiver',
                    'base_url'   => $cleanDefault,
                    'auth_token' => config('services.cocalc.secret_key'),
                ];
            }
        }

        return array_values($nodesByUrl);
    }

    /**
     * Create durable tombstones for all target nodes.
     */
    protected function createCleanupTombstones(Website $website, array $targetNodes, array $aliases = []): array
    {
        $tasks = [];

        foreach ($targetNodes as $nodeInfo) {
            $nodeUrl = $nodeInfo['base_url'];
            $nodeId  = $nodeInfo['node_id'];

            $cleanupDetails = array_filter([
                'aliases'       => $aliases,
                'site_key'      => $website->site_key,
                'custom_domain' => $website->custom_domain,
            ]);

            // Find existing pending tombstone or create a new one
            $task = NodeCleanupTask::firstOrCreate(
                [
                    'site_uuid'     => $website->uuid,
                    'node_base_url' => $nodeUrl,
                ],
                [
                    'node_id'         => $nodeId,
                    'website_id'      => $website->id,
                    'site_slug'       => $website->slug,
                    'user_id'         => $website->user_id,
                    'status'          => NodeCleanupTask::STATUS_PENDING,
                    'attempts'        => 0,
                    'cleanup_details' => !empty($cleanupDetails) ? $cleanupDetails : null,
                ]
            );

            $tasks[$nodeUrl] = $task;
        }

        return $tasks;
    }

    /**
     * Completely remove all local master server storage, logs, and temp archives.
     */
    protected function cleanMasterServerFiles(Website $website): array
    {
        $deletedPaths = [];

        // 1. Primary storage path (e.g. storage/app/websites/user_X/UUID)
        if ($website->storage_path) {
            $absStorage = $this->storageService->absolutePath($website->storage_path);
            if (is_dir($absStorage)) {
                $this->safeDeleteDirectory($absStorage);
                $deletedPaths[] = $absStorage;
            }
        }

        // 2. Candidate local and public fallback paths
        $candidatePaths = [
            storage_path('app/websites/user_' . $website->user_id . '/' . $website->uuid),
            storage_path('app/public/sites/' . $website->slug),
            storage_path('app/public/sites/' . $website->uuid),
            public_path('storage/sites/' . $website->slug),
            public_path('storage/sites/' . $website->uuid),
        ];

        foreach ($candidatePaths as $candidate) {
            if (is_dir($candidate) && !in_array($candidate, $deletedPaths)) {
                $this->safeDeleteDirectory($candidate);
                $deletedPaths[] = $candidate;
            }
        }

        // 3. Clear website logs
        $this->logService->clearLogs($website);
        $logPath = storage_path('app/site_logs/' . $website->uuid . '.log');
        if (file_exists($logPath)) {
            @unlink($logPath);
            $deletedPaths[] = $logPath;
        }

        // 4. Clean temporary deploy archives in sys_get_temp_dir()
        try {
            $tempDir = sys_get_temp_dir();
            $patterns = [
                $tempDir . DIRECTORY_SEPARATOR . 'ecohost_deploy_*' . $website->uuid . '*',
                $tempDir . DIRECTORY_SEPARATOR . '*' . $website->uuid . '*.zip',
            ];
            if ($website->slug && $website->slug !== $website->uuid) {
                $patterns[] = $tempDir . DIRECTORY_SEPARATOR . 'ecohost_deploy_*' . $website->slug . '*';
            }

            foreach ($patterns as $pattern) {
                $matches = glob($pattern);
                if (is_array($matches)) {
                    foreach ($matches as $match) {
                        if (is_file($match)) {
                            @unlink($match);
                            $deletedPaths[] = $match;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Error cleaning temp directory for site {$website->uuid}: {$e->getMessage()}");
        }

        return [
            'deleted_paths' => $deletedPaths,
            'count'         => count($deletedPaths),
        ];
    }

    /**
     * Safely delete a directory tree within the application root or storage.
     * Uses high-speed native OS commands (rd /s /q on Windows, rm -rf on Linux)
     * to prevent PHP execution timeouts when deleting tens of thousands of files (e.g. vendor/ or node_modules/).
     */
    protected function safeDeleteDirectory(string $path): bool
    {
        if (!is_dir($path)) {
            return false;
        }

        // Safety check: ensure directory is within base_path() to prevent accidental root deletion
        $realPath = realpath($path);
        $realBase = realpath(base_path());

        if ($realPath === false || $realBase === false) {
            Log::warning("Refusing to delete unresolvable directory: {$path}");
            return false;
        }

        $normPath = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, strtolower($realPath)), DIRECTORY_SEPARATOR);
        $normBase = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, strtolower($realBase)), DIRECTORY_SEPARATOR);

        if ($normPath === $normBase) {
            Log::warning("Refusing to delete root application directory: {$path}");
            return false;
        }

        if (!str_starts_with($normPath, $normBase . DIRECTORY_SEPARATOR)) {
            Log::warning("Refusing to delete unsafe directory outside base_path: {$path}");
            return false;
        }

        // 1. High-speed native OS deletion (executes in < 0.2s even for 30,000 files)
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $cmd = sprintf('cmd.exe /c rd /s /q %s 2>NUL', escapeshellarg($realPath));
            @exec($cmd, $output, $returnVar);
            if (!is_dir($realPath)) {
                return true;
            }
        } else {
            $cmd = sprintf('rm -rf %s 2>/dev/null', escapeshellarg($realPath));
            @exec($cmd, $output, $returnVar);
            if (!is_dir($realPath)) {
                return true;
            }
        }

        // 2. Fallback to PHP iterator if native execution is disabled or denied
        try {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($realPath, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($files as $fileinfo) {
                $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
                @$todo($fileinfo->getRealPath());
            }

            @rmdir($realPath);
            return !is_dir($realPath);
        } catch (\Throwable $e) {
            Log::warning("Could not delete directory {$path}: {$e->getMessage()}");
            return false;
        }
    }
}
