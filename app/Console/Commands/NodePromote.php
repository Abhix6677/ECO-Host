<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class NodePromote extends Command
{
    protected $signature = 'node:promote {node_id}';
    protected $description = 'Promote a backup node to active';

    public function handle()
    {
        $node = \App\Models\Node::findOrFail($this->argument('node_id'));

        if (!$node->isHealthy()) {
            $this->error("Node {$node->name} is not healthy! Cannot promote.");
            return 1;
        }

        \App\Models\Node::where('status', 'active')->update(['status' => 'backup']);
        $node->status = 'active';
        $node->save();

        $this->info("Node '{$node->name}' is now ACTIVE.");
        return 0;
    }
}
