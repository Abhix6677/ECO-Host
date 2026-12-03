<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Services\ClusterSchedulerService;
use Illuminate\Support\Facades\Http;

/**
 * Real latency measurements — no random numbers anywhere.
 *
 * Every value in the response is measured during the request:
 * - app_ms: time to compute the live cluster metrics (the same data
 *   the /cluster/status API returns).
 * - up_ms: time for a real HTTP round trip to this app's own /up
 *   health endpoint (null when the app cannot reach itself, e.g. in
 *   tests where no HTTP server is running).
 * - nodes[].probe_ms: time for a real timed HTTP probe of each node's
 *   /api/health endpoint (2s timeout, TLS verification on; null when
 *   the node does not answer).
 */
class LatencyController extends Controller
{
    public function show(ClusterSchedulerService $scheduler)
    {
        // 1. Time the real cluster-metrics computation.
        $started = hrtime(true);
        $metrics = $scheduler->getClusterMetrics();
        $clusterMs = round((hrtime(true) - $started) / 1_000_000, 2);

        // 2. Time a real HTTP round trip to this app's own /up endpoint.
        $upMs = null;
        $upReachable = false;
        try {
            $upStarted = hrtime(true);
            $response = Http::timeout(2)->get(url('/up'));
            $upMs = round((hrtime(true) - $upStarted) / 1_000_000, 2);
            $upReachable = $response->successful();
        } catch (\Throwable $e) {
            $upMs = null;
            $upReachable = false;
        }

        // 3. Time a real probe of each node. A probe that times out or
        //    is refused reports null — never a fabricated number.
        $nodeProbes = Node::orderBy('name')->get()->map(function (Node $node) {
            $probeMs = null;
            $reachable = false;

            try {
                $probeStarted = hrtime(true);
                $baseUrl = rtrim($node->base_url, '/');
                $headers = [
                    'ngrok-skip-browser-warning' => '69420',
                    'User-Agent' => 'EcoHost-Master/1.0',
                    'Accept' => 'application/json',
                ];
                $response = Node::secureHttp()->timeout(2)->withHeaders($headers)->get($baseUrl . '/api/health');
                if (!$response->successful()) {
                    $response = Node::secureHttp()->timeout(2)->withHeaders($headers)->get($baseUrl . '/health');
                }
                $probeMs = round((hrtime(true) - $probeStarted) / 1_000_000, 2);
                $reachable = $response->successful();
            } catch (\Throwable $e) {
                $probeMs = null;
                $reachable = false;
            }

            return [
                'id' => $node->id,
                'name' => $node->name,
                'status' => $node->status,
                'probe_ms' => $probeMs,
                'reachable' => $reachable,
                'heartbeat_fresh' => $node->isHeartbeatFresh(),
                // Last latency the node itself reported (may be null).
                'last_reported_latency_ms' => $node->network_latency_ms !== null
                    ? (float) $node->network_latency_ms
                    : null,
            ];
        })->values()->all();

        return response()->json([
            'measured' => true,
            'measured_at' => now()->toIso8601String(),
            'app_ms' => $clusterMs,
            'cluster_ms' => $clusterMs,
            'up_ms' => $upMs,
            'up_reachable' => $upReachable,
            'active_nodes' => (int) ($metrics['active_nodes'] ?? 0),
            'total_nodes' => (int) ($metrics['total_nodes'] ?? 0),
            'nodes' => $nodeProbes,
        ]);
    }
}
