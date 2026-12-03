<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class NodeAdd extends Command
{
    protected $signature = 'node:add {name} {base_url} {status=backup}';
    protected $description = 'Add a new CoCalc node to the cluster';

    public function handle()
    {
        $name = $this->argument('name');
        $baseUrl = rtrim($this->argument('base_url'), '/');
        $status = $this->argument('status');

        if (!in_array($status, ['active', 'backup', 'available'])) {
            $this->error('Status must be active, backup, or available.');
            return 1;
        }

        $node = \App\Models\Node::create([
            'name' => $name,
            'base_url' => $baseUrl,
            'slug' => \Illuminate\Support\Str::slug($name) . '-' . \Illuminate\Support\Str::random(4),
            'status' => $status,
            'auth_token' => 'node_' . bin2hex(random_bytes(16)),
            'last_online_at' => now(),
        ]);

        $this->info("Node '{$node->name}' added successfully as {$node->status}.");
        return 0;
    }
}
