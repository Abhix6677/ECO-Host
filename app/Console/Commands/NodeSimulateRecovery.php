<?php

namespace App\Console\Commands;

use App\Models\Node;
use App\Services\FailoverService;
use Illuminate\Console\Command;

class NodeSimulateRecovery extends Command
{
    protected $signature = 'node:simulate-recovery {node : The ID or slug of the node}';
    protected $description = 'Simulate recovery and re-synchronization of a previously offline node';

    public function handle(FailoverService $failoverService): int
    {
        $identifier = $this->argument('node');

        $node = is_numeric($identifier)
            ? Node::find($identifier)
            : Node::where('slug', $identifier)->first();

        if (!$node) {
            $this->error("Node '{$identifier}' not found.");
            return 1;
        }

        $this->info("Simulating recovery for node: {$node->name} [Current Status: {$node->status}]");

        $node->last_heartbeat_at = now();
        $node->last_online_at = now();
        $node->save();

        $failoverService->handleNodeRecovery($node);

        $node->refresh();
        $this->info("Recovery complete. Node {$node->name} state transitioned to: {$node->status}");

        return 0;
    }
}
