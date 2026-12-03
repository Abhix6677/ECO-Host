<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Services\ClusterSchedulerService;

class StatusController extends Controller
{
    /**
     * Public status page. Reads the same live sources the admin nodes
     * page and the cluster status API use: the Node records, heartbeat
     * freshness, and ClusterSchedulerService metrics.
     *
     * Honest states only: a node whose heartbeat is stale or whose
     * status is not active/available is shown as degraded or
     * unreachable — the page never claims "all systems operational"
     * when the data says otherwise.
     */
    public function index(ClusterSchedulerService $scheduler)
    {
        $nodes = Node::orderBy('name')->get();

        $metrics = $scheduler->getClusterMetrics();

        $nodeStates = $nodes->map(function (Node $node) {
            $heartbeatFresh = $node->isHeartbeatFresh();
            $usable = in_array($node->status, [Node::STATUS_ACTIVE, Node::STATUS_AVAILABLE])
                && !$node->is_cordoned
                && $heartbeatFresh;

            if ($node->is_cordoned) {
                $state = 'paused';
                $stateLabel = 'Paused — not taking new work';
            } elseif ($usable) {
                $state = 'operational';
                $stateLabel = 'Operational';
            } elseif ($node->last_heartbeat_at === null) {
                $state = 'unreachable';
                $stateLabel = 'Unreachable — no heartbeat received yet';
            } elseif (!$heartbeatFresh) {
                $state = 'degraded';
                $stateLabel = 'Degraded — heartbeat is stale';
            } else {
                $state = 'degraded';
                $stateLabel = 'Degraded — status: ' . $node->status;
            }

            return [
                'id' => $node->id,
                'name' => $node->name,
                'status' => $node->status,
                'state' => $state,
                'state_label' => $stateLabel,
                'usable' => $usable,
                'heartbeat_fresh' => $heartbeatFresh,
                'last_heartbeat_at' => $node->last_heartbeat_at,
                'last_online_at' => $node->last_online_at,
                'os_type' => $node->os_type,
                'cpu_cores' => $node->cpu_cores,
                'free_ram_mb' => round($node->getEstimatedFreeRamMb()),
                'total_ram_mb' => round($node->getTotalRamMb()),
                'network_latency_ms' => $node->network_latency_ms,
            ];
        });

        $totalNodes = $nodes->count();
        $operationalNodes = $nodeStates->where('state', 'operational')->count();

        if ($totalNodes === 0) {
            $overallState = 'no-nodes';
            $overallLabel = 'No nodes registered yet';
        } elseif ($operationalNodes > 0 && $operationalNodes === $totalNodes) {
            $overallState = 'operational';
            $overallLabel = 'All systems operational';
        } elseif ($operationalNodes > 0) {
            $overallState = 'degraded';
            $overallLabel = 'Partial outage — some nodes are degraded or unreachable';
        } else {
            $overallState = 'degraded';
            $overallLabel = 'Service degraded — no node is currently operational';
        }

        return view('status', [
            'nodes' => $nodeStates,
            'totalNodes' => $totalNodes,
            'operationalNodes' => $operationalNodes,
            'overallState' => $overallState,
            'overallLabel' => $overallLabel,
            'activeNodes' => (int) ($metrics['active_nodes'] ?? 0),
            'checkedAt' => now(),
        ]);
    }
}
