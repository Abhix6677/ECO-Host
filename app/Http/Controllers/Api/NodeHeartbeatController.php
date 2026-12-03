<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Node;
use App\Models\NodeCleanupTask;
use App\Models\Website;
use App\Models\Deployment;
use App\Models\FailoverEventLog;
use App\Services\WebsiteDeletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NodeHeartbeatController extends Controller
{
    public function heartbeat(Request $request)
    {
        $token = $request->header('X-Node-Token')
            ?: $request->bearerToken()
            ?: $request->input('token');

        $nodeId = $request->input('node_id');
        $nodeSlug = $request->input('node_slug');

        $query = Node::query();

        if ($token) {
            $query->where(function ($q) use ($token, $nodeId, $nodeSlug) {
                $q->where('auth_token', $token);
                if ($nodeId) {
                    $q->orWhere('id', $nodeId);
                }
                if ($nodeSlug) {
                    $q->orWhere('slug', $nodeSlug);
                }
            });
        } elseif ($nodeId) {
            $query->where('id', $nodeId);
        } elseif ($nodeSlug) {
            $query->where('slug', $nodeSlug);
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Missing node authentication or identifier',
            ], 401);
        }

        $node = $query->first();

        if (!$node) {
            return response()->json([
                'status' => 'error',
                'message' => 'Node not found or authentication failed',
            ], 404);
        }

        // Validate token if node has one set
        if ($node->auth_token) {
            if (!$token || !hash_equals($node->auth_token, (string) $token)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid node authentication token',
                ], 401);
            }
        }

        // If node did not have token yet, assign it
        if (!$node->auth_token && $token) {
            $node->auth_token = $token;
        }

        $previousStatus = $node->status;
        $now = now();

        // Collect metrics and hardware telemetry
        $node->cpu_usage = $request->input('cpu_usage', $node->cpu_usage);
        $node->ram_usage = $request->input('ram_usage', $node->ram_usage);
        $node->ram_total = $request->input('ram_total', $node->ram_total);
        $node->ram_used = $request->input('ram_used', $node->ram_used);
        $node->disk_usage = $request->input('disk_usage', $node->disk_usage);
        $node->disk_total = $request->input('disk_total', $node->disk_total);
        $node->disk_used = $request->input('disk_used', $node->disk_used);
        $node->agent_version = $request->input('agent_version', $node->agent_version ?? '1.0.0');
        $node->agent_mode = $request->input('agent_mode', $node->agent_mode ?? 'hybrid');
        $node->os_type = $request->input('os_type', $node->os_type ?? 'linux');
        $node->architecture = $request->input('architecture', $node->architecture ?? 'x86_64');
        $node->cpu_cores = $request->input('cpu_cores', $node->cpu_cores ?? 1);
        $node->network_latency_ms = $request->input('network_latency_ms', $node->network_latency_ms);
        if ($request->has('supported_runtimes')) {
            $node->supported_runtimes = $request->input('supported_runtimes');
        }
        if ($request->has('max_concurrent_jobs')) {
            $node->max_concurrent_jobs = $request->input('max_concurrent_jobs');
        }
        if ($request->has('active_jobs_count')) {
            $node->active_jobs_count = $request->input('active_jobs_count');
        }
        $node->last_online_at = $now;
        $node->last_heartbeat_at = $now;

        // Lifecycle transition logic
        if (in_array($previousStatus, [Node::STATUS_OFFLINE, Node::STATUS_DOWN])) {
            // Node recovered from offline -> move to JOINING (never directly to ACTIVE)
            $node->status = Node::STATUS_JOINING;
            Log::info("Node {$node->name} [ID: {$node->id}] reconnected. State: OFFLINE -> JOINING");

            FailoverEventLog::create([
                'website_id' => null,
                'from_node_id' => $node->id,
                'to_node_id' => null,
                'event_type' => 'recovery',
                'reason' => "Node agent reconnected via heartbeat after downtime. Entered JOINING state.",
                'status' => 'initiated',
                'metadata' => [
                    'agent_version' => $node->agent_version,
                    'cpu' => $node->cpu_usage,
                    'ram' => $node->ram_usage,
                ],
            ]);
        }

        // Inspect deployed sites reported by node
        $reportedSites = $request->input('deployed_sites', []);
        $reportedHashMap = [];
        foreach ($reportedSites as $site) {
            if (isset($site['website_id'])) {
                $reportedHashMap[$site['website_id']] = $site['artifact_hash'] ?? null;
            } elseif (isset($site['slug'])) {
                $reportedHashMap[$site['slug']] = $site['artifact_hash'] ?? null;
            }
        }

        // Check if node is in JOINING state and can transition to AVAILABLE
        $syncRequired = false;
        $missingOrOutdatedSites = [];

        // Fetch live websites
        $liveWebsites = Website::where('status', 'live')->get();
        foreach ($liveWebsites as $site) {
            $latestDeployment = $site->deployments()->latest()->first();
            $expectedHash = $latestDeployment->artifact_hash ?? null;

            if ($expectedHash) {
                $reportedHash = $reportedHashMap[$site->id] ?? $reportedHashMap[$site->slug] ?? null;
                if (!$reportedHash || $reportedHash !== $expectedHash) {
                    $missingOrOutdatedSites[] = [
                        'website_id' => $site->id,
                        'slug' => $site->slug,
                        'expected_hash' => $expectedHash,
                        'reported_hash' => $reportedHash,
                    ];
                    $syncRequired = true;
                }
            }
        }

        if ($node->status === Node::STATUS_JOINING) {
            // If all sites match or no sync needed, promote to AVAILABLE
            if (!$syncRequired || empty($liveWebsites)) {
                $node->status = Node::STATUS_AVAILABLE;
                Log::info("Node {$node->name} [ID: {$node->id}] verified and promoted: JOINING -> AVAILABLE");
            }
        }

        $node->save();

        // Process any pending deletion tasks for this node (offline node recovery)
        $cleanupSummary = null;
        try {
            $hasPendingCleanups = NodeCleanupTask::where('status', NodeCleanupTask::STATUS_PENDING)
                ->where(function ($q) use ($node) {
                    $q->where('node_id', $node->id)
                      ->orWhere('node_base_url', $node->base_url);
                })
                ->exists();

            if ($hasPendingCleanups) {
                Log::info("Node {$node->name} has pending cleanup tasks. Executing offline recovery cleanup...");
                $cleanupSummary = app(WebsiteDeletionService::class)->processPendingNodeCleanups($node);
            }
        } catch (\Throwable $e) {
            Log::warning("Error executing pending node cleanups on heartbeat for node {$node->id}: {$e->getMessage()}");
        }

        return response()->json([
            'status' => 'ok',
            'node_id' => $node->id,
            'node_status' => $node->status,
            'heartbeat_interval' => (int) config('failover.heartbeat_interval', 5),
            'heartbeat_timeout' => (int) config('failover.heartbeat_timeout', 15),
            'sync_required' => $syncRequired,
            'missing_or_outdated_sites' => $missingOrOutdatedSites,
            'cleanup_summary' => $cleanupSummary,
            'timestamp' => $now->toIso8601String(),
        ]);
    }

    public function generateToken(Node $node)
    {
        $token = 'eco_node_' . bin2hex(random_bytes(24));
        $node->update(['auth_token' => $token]);

        return response()->json([
            'status' => 'success',
            'node_id' => $node->id,
            'auth_token' => $token,
        ]);
    }
}
