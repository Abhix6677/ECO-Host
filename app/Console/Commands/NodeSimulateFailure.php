<?php

namespace App\Console\Commands;

use App\Models\Node;
use App\Services\FailoverService;
use Illuminate\Console\Command;

class NodeSimulateFailure extends Command
{
    protected $signature = 'node:simulate-failure {node : The ID or slug of the node} {--type=heartbeat : Type of failure: heartbeat, crash, network}';
    protected $description = 'Simulate failure of a cluster node for chaos engineering and failover verification';

    public function handle(FailoverService $failoverService): int
    {
        $identifier = $this->argument('node');
        $type = $this->option('type') ?? 'heartbeat';

        $node = is_numeric($identifier)
            ? Node::find($identifier)
            : Node::where('slug', $identifier)->first();

        if (!$node) {
            $this->error("Node '{$identifier}' not found.");
            return 1;
        }

        $this->warn("Simulating '{$type}' failure on node: {$node->name} [ID: {$node->id}, Status: {$node->status}]");

        switch ($type) {
            case 'crash':
                $failoverResult = $failoverService->failoverNode($node, "Chaos simulated crash failure");
                if ($failoverResult['success']) {
                    $this->info("Node {$node->name} marked OFFLINE. Successfully promoted {$failoverResult['promoted_node']->name} to ACTIVE.");
                    $this->info("Failover downtime: {$failoverResult['downtime_ms']}ms");
                } else {
                    $this->error("Failover failed: " . ($failoverResult['error'] ?? 'Unknown error'));
                }
                break;

            case 'network':
                $node->base_url = 'http://127.0.0.1:59999';
                $node->last_heartbeat_at = now()->subMinutes(10);
                $node->save();
                $this->info("Network corrupted on {$node->name}. Running monitor check...");
                $failoverService->checkAndFailover();
                break;

            case 'heartbeat':
            default:
                $node->last_heartbeat_at = now()->subMinutes(5);
                $node->save();
                $this->info("Heartbeat timestamp expired for {$node->name}. Running monitor check...");
                $failoverService->checkAndFailover();
                break;
        }

        $node->refresh();
        $this->info("New status for {$node->name}: {$node->status}");

        $active = Node::where('status', Node::STATUS_ACTIVE)->first();
        if ($active) {
            $this->info("Current cluster ACTIVE node: {$active->name} [ID: {$active->id}]");
        } else {
            $this->warn("No active node in cluster!");
        }

        return 0;
    }
}
