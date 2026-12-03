<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class NodesMonitor extends Command
{
    protected $signature = 'nodes:monitor';
    protected $description = 'Monitor all nodes and failover if necessary';

    public function handle(\App\Services\FailoverService $failoverService)
    {
        $this->info('Checking node health...');
        $failoverService->checkAndFailover();
        $this->info('Done.');
        return 0;
    }
}
