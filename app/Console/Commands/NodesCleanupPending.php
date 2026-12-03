<?php

namespace App\Console\Commands;

use App\Models\Node;
use App\Services\WebsiteDeletionService;
use Illuminate\Console\Command;

class NodesCleanupPending extends Command
{
    protected $signature = 'nodes:cleanup-pending {--node= : Specific node ID or slug}';
    protected $description = 'Process and retry pending website deletion tombstones across cluster nodes';

    public function handle(WebsiteDeletionService $deletionService): int
    {
        $nodeIdentifier = $this->option('node');
        $node = null;

        if ($nodeIdentifier) {
            $node = is_numeric($nodeIdentifier)
                ? Node::find($nodeIdentifier)
                : Node::where('slug', $nodeIdentifier)->first();

            if (!$node) {
                $this->error("Node '{$nodeIdentifier}' not found.");
                return 1;
            }

            $this->info("Processing pending cleanup tasks for node: {$node->name} ({$node->base_url})...");
        } else {
            $this->info("Processing all pending cleanup tasks across all cluster nodes...");
        }

        $results = $deletionService->processPendingNodeCleanups($node);

        $this->table(
            ['Total Processed', 'Succeeded', 'Failed / Offline', 'Total Reclaimed Space'],
            [[
                $results['processed'],
                $results['succeeded'],
                $results['failed'],
                round($results['total_freed_bytes'] / (1024 * 1024), 2) . ' MB (' . $results['total_freed_bytes'] . ' bytes)',
            ]]
        );

        return 0;
    }
}
