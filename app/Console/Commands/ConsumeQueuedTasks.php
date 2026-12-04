<?php

namespace App\Console\Commands;

use App\Services\ClusterSchedulerService;
use Illuminate\Console\Command;

/**
 * R7 — consume QUEUED distributed tasks.
 *
 * planAndScheduleJob()'s user-branch and the failover retry path
 * both leave tasks QUEUED without executing them; without this
 * command those tasks (and their jobs) never finish. Scheduled every
 * minute in routes/console.php.
 */
class ConsumeQueuedTasks extends Command
{
    protected $signature = 'ecohost:consume-queued-tasks {--limit=10 : Max queued tasks to attempt in one run} {--min-age=30 : Only pick tasks queued for at least this many seconds}';
    protected $description = 'Execute queued distributed job tasks on available cluster nodes';

    public function handle(ClusterSchedulerService $scheduler)
    {
        $counts = $scheduler->consumeQueuedTasks(
            (int) $this->option('limit'),
            (int) $this->option('min-age'),
        );

        $this->info(sprintf(
            'Queued tasks: %d processed, %d completed, %d failed, %d re-queued, %d skipped (no usable node).',
            $counts['processed'],
            $counts['executed'],
            $counts['failed'],
            $counts['requeued'],
            $counts['skipped_no_node'],
        ));

        return 0;
    }
}
