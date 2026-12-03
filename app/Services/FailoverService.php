<?php

namespace App\Services;

use App\Models\Node;
use App\Models\Website;
use App\Models\Deployment;
use App\Models\FailoverEventLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FailoverService
{
    public function __construct(
        private ?CoCalcReceiverService $cocalcService = null,
    ) {
        $this->cocalcService = $cocalcService ?? new CoCalcReceiverService();
    }

    /**
     * Periodically check all nodes and trigger automatic failover if active node is down.
     * Uses atomic locks to guarantee that concurrent monitors or requests cannot cause race conditions.
     */
    public function checkAndFailover(): array
    {
        $lockTtl = (int) config('failover.lock_ttl', 10);
        $lock = Cache::lock('ecohost:failover:global_lock', $lockTtl);

        if (!$lock->get()) {
            Log::info("FailoverService: Failover check locked by another concurrent process. Skipping.");
            return ['status' => 'locked'];
        }

        $results = [];

        try {
            $heartbeatTimeout = (int) config('failover.heartbeat_timeout', 30);
            $nodes = Node::all();

            foreach ($nodes as $node) {
                // If node is paused for maintenance, do not demote or failover
                if ($node->status === Node::STATUS_PAUSED) {
                    continue;
                }

                $isFresh = $node->isHeartbeatFresh($heartbeatTimeout);
                $isHealthy = $isFresh || $node->isHealthy();

                if ($isHealthy) {
                    $node->last_online_at = now();

                    // If node was marked down/offline and recovered via probe
                    if ($node->isOffline()) {
                        $this->handleNodeRecovery($node);
                    } else {
                        $node->save();
                    }
                } else {
                    $wasActive = ($node->status === Node::STATUS_ACTIVE);

                    if (!$node->isOffline()) {
                        Log::warning("Node {$node->name} [ID: {$node->id}] detected UNHEALTHY/TIMEOUT.");

                        if ($wasActive) {
                            $failoverResult = $this->failoverNode($node, "Heartbeat timeout or probe failed while ACTIVE", null, true);
                            $results[] = $failoverResult;
                        } else {
                            $node->status = Node::STATUS_OFFLINE;
                            $node->save();

                            FailoverEventLog::create([
                                'website_id'   => null,
                                'from_node_id' => $node->id,
                                'to_node_id'   => null,
                                'event_type'   => 'demotion',
                                'reason'       => "Standby node missed heartbeat or failed health probe.",
                                'status'       => 'completed',
                            ]);
                        }
                    }
                }
            }

            // Ensure an active node exists if available nodes exist
            $this->ensureActiveNode();

        } finally {
            $lock->release();
        }

        return ['status' => 'completed', 'results' => $results];
    }

    /**
     * Atomically failover from a failed node to the best healthy available standby node.
     *
     * Acquires the global failover lock itself, unless $alreadyLocked is true
     * (checkAndFailover() already holds the lock — cache locks are not
     * re-entrant, so a second get() would fail and the failover would be
     * skipped). Without the lock, two concurrent failovers could promote
     * two different standbys to ACTIVE.
     */
    public function failoverNode(Node $failedNode, string $reason = 'Node failure detected', ?Website $website = null, bool $alreadyLocked = false): array
    {
        if ($alreadyLocked) {
            return $this->runFailover($failedNode, $reason, $website);
        }

        $lockTtl = (int) config('failover.lock_ttl', 10);
        $lock = Cache::lock('ecohost:failover:global_lock', $lockTtl);

        if (!$lock->get()) {
            Log::info("FailoverService: failover locked by another concurrent process. Skipping.");
            return ['success' => false, 'error' => 'Failover already in progress'];
        }

        try {
            return $this->runFailover($failedNode, $reason, $website);
        } finally {
            $lock->release();
        }
    }

    /**
     * The failover itself (DB transaction). Only call with the global
     * failover lock held — use failoverNode() or checkAndFailover().
     */
    private function runFailover(Node $failedNode, string $reason, ?Website $website): array
    {
        $startTime = microtime(true);

        return DB::transaction(function () use ($failedNode, $reason, $website, $startTime) {
            // Lock the node row for update
            $lockedFailedNode = Node::lockForUpdate()->find($failedNode->id);
            if (!$lockedFailedNode) {
                return ['success' => false, 'error' => 'Failed node not found'];
            }

            $lockedFailedNode->status = Node::STATUS_OFFLINE;
            $lockedFailedNode->save();

            // Select candidate
            $candidate = $this->selectFailoverNode($website);

            $downtimeMs = (int) round((microtime(true) - $startTime) * 1000);

            if ($candidate) {
                $lockedCandidate = Node::lockForUpdate()->find($candidate->id);
                $lockedCandidate->status = Node::STATUS_ACTIVE;
                $lockedCandidate->save();

                Log::info("FAILOVER: Node {$lockedFailedNode->name} failed. Promoted {$lockedCandidate->name} to ACTIVE. Downtime: {$downtimeMs}ms");

                $log = FailoverEventLog::create([
                    'website_id'   => $website ? $website->id : null,
                    'from_node_id' => $lockedFailedNode->id,
                    'to_node_id'   => $lockedCandidate->id,
                    'event_type'   => 'failover',
                    'reason'       => $reason,
                    'status'       => 'completed',
                    'downtime_ms'  => $downtimeMs,
                    'metadata'     => [
                        'from_node' => $lockedFailedNode->name,
                        'to_node'   => $lockedCandidate->name,
                        'cpu'       => $lockedCandidate->cpu_usage,
                        'ram'       => $lockedCandidate->ram_usage,
                    ],
                ]);

                return [
                    'success'       => true,
                    'promoted_node' => $lockedCandidate,
                    'failed_node'   => $lockedFailedNode,
                    'downtime_ms'   => $downtimeMs,
                    'log_id'        => $log->id,
                ];
            } else {
                Log::critical("FAILOVER FAILED: Node {$lockedFailedNode->name} failed but NO AVAILABLE STANDBY NODES exist!");

                $log = FailoverEventLog::create([
                    'website_id'   => $website ? $website->id : null,
                    'from_node_id' => $lockedFailedNode->id,
                    'to_node_id'   => null,
                    'event_type'   => 'failover',
                    'reason'       => $reason . " [FAILED: No standby nodes available]",
                    'status'       => 'failed',
                    'downtime_ms'  => $downtimeMs,
                ]);

                return [
                    'success'     => false,
                    'error'       => 'No standby nodes available for failover',
                    'failed_node' => $lockedFailedNode,
                    'downtime_ms' => $downtimeMs,
                    'log_id'      => $log->id,
                ];
            }
        });
    }

    /**
     * Candidate selection algorithm:
     * 1. Available or Backup nodes only
     * 2. Must be healthy / fresh heartbeat
     * 3. Prioritize nodes with matching artifact hash for given website
     * 4. Tie-break: lowest CPU usage, lowest RAM usage, lowest active site load
     */
    public function selectFailoverNode(?Website $website = null): ?Node
    {
        $candidates = Node::whereIn('status', [Node::STATUS_AVAILABLE, Node::STATUS_BACKUP])->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $healthyCandidates = $candidates->filter(fn (Node $node) => $node->isHealthy());

        if ($healthyCandidates->isEmpty()) {
            return null;
        }

        $expectedHash = null;
        if ($website) {
            $latestDeployment = $website->deployments()->latest()->first();
            $expectedHash = $latestDeployment->artifact_hash ?? null;
        }

        // Sort candidates
        $sorted = $healthyCandidates->sort(function (Node $a, Node $b) use ($website, $expectedHash) {
            // Factor 1: Artifact presence & hash matching
            if ($website && $expectedHash) {
                $aHasHash = $a->deployments()
                    ->where('website_id', $website->id)
                    ->wherePivot('artifact_hash', $expectedHash)
                    ->exists();
                $bHasHash = $b->deployments()
                    ->where('website_id', $website->id)
                    ->wherePivot('artifact_hash', $expectedHash)
                    ->exists();

                if ($aHasHash && !$bHasHash) return -1;
                if (!$aHasHash && $bHasHash) return 1;
            }

            // Factor 2: CPU usage (ascending)
            $cpuA = $a->cpu_usage ?? 0.0;
            $cpuB = $b->cpu_usage ?? 0.0;
            if ($cpuA != $cpuB) {
                return $cpuA <=> $cpuB;
            }

            // Factor 3: RAM usage (ascending)
            $ramA = $a->ram_usage ?? 0.0;
            $ramB = $b->ram_usage ?? 0.0;
            if ($ramA != $ramB) {
                return $ramA <=> $ramB;
            }

            // Factor 4: Primary id stability
            return $a->id <=> $b->id;
        });

        return $sorted->first();
    }

    /**
     * Gracefully drain an active node and transition traffic to an available standby.
     */
    public function drainNode(Node $node): array
    {
        if ($node->status !== Node::STATUS_ACTIVE) {
            $node->status = Node::STATUS_DRAINING;
            $node->save();
            return ['success' => true, 'message' => "Node set to DRAINING"];
        }

        $node->status = Node::STATUS_DRAINING;
        $node->save();

        FailoverEventLog::create([
            'website_id'   => null,
            'from_node_id' => $node->id,
            'to_node_id'   => null,
            'event_type'   => 'drain',
            'reason'       => "Admin initiated graceful node drain.",
            'status'       => 'initiated',
        ]);

        // Promote new active node
        $candidate = $this->selectFailoverNode();
        if ($candidate) {
            $candidate->status = Node::STATUS_ACTIVE;
            $candidate->save();

            Log::info("Drain: Promoted candidate {$candidate->name} to ACTIVE while draining {$node->name}.");
        }

        $node->status = Node::STATUS_OFFLINE;
        $node->save();

        return ['success' => true, 'promoted' => $candidate?->name];
    }

    /**
     * Handle recovery when an offline node comes back online.
     * Transitions OFFLINE -> JOINING -> (sync/verify) -> AVAILABLE (Never directly to ACTIVE!).
     */
    public function handleNodeRecovery(Node $node): void
    {
        $node->status = Node::STATUS_JOINING;
        $node->last_online_at = now();
        $node->save();

        Log::info("RECOVERY: Node {$node->name} reconnected. OFFLINE -> JOINING. Checking sync state...");

        FailoverEventLog::create([
            'website_id'   => null,
            'from_node_id' => $node->id,
            'to_node_id'   => null,
            'event_type'   => 'recovery',
            'reason'       => "Node reconnected and entered JOINING state.",
            'status'       => 'initiated',
        ]);

        // Process any pending deletions for this recovered node
        try {
            app(\App\Services\WebsiteDeletionService::class)->processPendingNodeCleanups($node);
        } catch (\Throwable $e) {
            Log::warning("Error processing pending cleanups during recovery of node {$node->id}: " . $e->getMessage());
        }

        // Verify and re-sync any missing deployments
        $this->syncNodeDeployments($node);

        // Promoted to AVAILABLE
        $node->status = Node::STATUS_AVAILABLE;
        $node->save();

        Log::info("RECOVERY COMPLETE: Node {$node->name} synchronized and promoted: JOINING -> AVAILABLE.");
    }

    /**
     * Synchronize latest website deployment artifacts to the recovered node.
     */
    public function syncNodeDeployments(Node $node): int
    {
        $syncedCount = 0;
        $liveWebsites = Website::where('status', 'live')->get();

        foreach ($liveWebsites as $website) {
            $latestDeployment = $website->deployments()->latest()->first();
            if (!$latestDeployment) {
                continue;
            }

            $alreadyDeployed = $latestDeployment->nodes()
                ->where('node_id', $node->id)
                ->wherePivot('status', 'success')
                ->wherePivot('artifact_hash', $latestDeployment->artifact_hash)
                ->exists();

            if (!$alreadyDeployed) {
                try {
                    Log::info("Syncing deployment for site '{$website->name}' to recovered node '{$node->name}'");
                    $res = $this->cocalcService->deployToNode($website, $node);

                    $latestDeployment->nodes()->syncWithoutDetaching([
                        $node->id => [
                            'status'        => 'success',
                            'live_url'      => $res['live_url'] ?? null,
                            'artifact_hash' => $res['artifact_hash'] ?? $latestDeployment->artifact_hash,
                            'log_output'    => 'Auto-synchronized upon recovery',
                            'deployed_at'   => now(),
                        ]
                    ]);
                    $syncedCount++;
                } catch (\Throwable $e) {
                    Log::warning("Could not sync website {$website->id} to node {$node->name}: " . $e->getMessage());
                }
            }
        }

        return $syncedCount;
    }

    /**
     * Backward compatibility method for existing callers.
     */
    public function promoteBackup(): void
    {
        $backup = $this->selectFailoverNode();

        if ($backup) {
            $backup->status = Node::STATUS_ACTIVE;
            $backup->save();
            Log::info("Node {$backup->name} promoted to ACTIVE.");
        } else {
            Log::critical('No backup/available nodes available! All sites are down.');
        }
    }

    /**
     * Promote the best standby to ACTIVE under the global failover lock.
     * Used by the ingress path when no active node exists at all.
     */
    public function promoteStandby(?Website $website = null): ?Node
    {
        $lockTtl = (int) config('failover.lock_ttl', 10);
        $lock = Cache::lock('ecohost:failover:global_lock', $lockTtl);

        if (!$lock->get()) {
            Log::info("FailoverService: standby promotion locked by another concurrent process. Skipping.");
            return null;
        }

        try {
            $active = Node::where('status', Node::STATUS_ACTIVE)->first();
            if ($active) {
                return $active;
            }

            $candidate = $this->selectFailoverNode($website);
            if (!$candidate) {
                return null;
            }

            $candidate->status = Node::STATUS_ACTIVE;
            $candidate->save();
            Log::info("FailoverService: Promoted standby node {$candidate->name} to ACTIVE (no active node existed).");

            return $candidate;
        } finally {
            $lock->release();
        }
    }

    /**
     * Guarantee that at least one healthy available node is active.
     * If 0 active nodes exist, automatically promotes the best available candidate.
     */
    public function ensureActiveNode(): ?Node
    {
        $active = Node::where('status', Node::STATUS_ACTIVE)->first();
        if ($active) {
            return $active;
        }

        // Select the best available healthy standby candidate
        $candidate = $this->selectFailoverNode();
        if (!$candidate) {
            // Fallback to any available/standby node
            $candidate = Node::whereIn('status', [Node::STATUS_AVAILABLE, Node::STATUS_BACKUP])->first();
        }

        if ($candidate) {
            $candidate->status = Node::STATUS_ACTIVE;
            $candidate->save();
            Log::info("FailoverService: Promoted available node {$candidate->name} to ACTIVE (0 active nodes existed).");
            return $candidate;
        }

        return null;
    }
}
