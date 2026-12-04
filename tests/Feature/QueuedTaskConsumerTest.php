<?php

namespace Tests\Feature;

use App\Models\DistributedJob;
use App\Models\JobTask;
use App\Models\Node;
use App\Models\User;
use App\Services\ClusterSchedulerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * R7 — the queued-task consumer. Before it existed, nothing ever
 * re-executed a QUEUED JobTask: the user-branch of planAndScheduleJob
 * and the failover retry path both leave tasks QUEUED and return.
 *
 * Node HTTP traffic is faked — no real node is ever contacted.
 * Nodes carry a fresh heartbeat so isUsableForJobs() passes without
 * a health probe.
 */
class QueuedTaskConsumerTest extends TestCase
{
    use RefreshDatabase;

    protected function makeNode(string $name, string $ip, string $slug): Node
    {
        return Node::create([
            'name' => $name,
            'slug' => $slug,
            'base_url' => 'http://'.$ip.':8999',
            'auth_token' => 'test-node-token',
            'status' => Node::STATUS_ACTIVE,
            'os_type' => 'linux',
            'architecture' => 'x86_64',
            'cpu_cores' => 4,
            'cpu_usage' => 10.0,
            'ram_total' => 4096,
            'ram_usage' => 50.0,
            'network_latency_ms' => 10,
            'supported_runtimes' => ['shell', 'python'],
            'max_concurrent_jobs' => 4,
            'active_jobs_count' => 0,
            'is_cordoned' => false,
            'last_heartbeat_at' => now(),
        ]);
    }

    protected function makeQueuedJob(User $user): DistributedJob
    {
        $scheduler = app(ClusterSchedulerService::class);

        // Two lines = two tasks, both left QUEUED by the user-branch.
        $job = $scheduler->planAndScheduleJob($user, 'Consumer test job', "echo one\necho two", 'fan_out_combine', ['runtime' => 'shell']);

        $this->assertInstanceOf(DistributedJob::class, $job);
        $this->assertSame(DistributedJob::STATUS_QUEUED, $job->status);
        $this->assertSame(2, $job->tasks()->count());
        $this->assertSame(2, $job->tasks()->where('status', JobTask::STATUS_QUEUED)->count());

        return $job;
    }

    public function test_user_branch_job_leaves_tasks_queued_until_consumer_runs(): void
    {
        $user = User::factory()->create();
        $job = $this->makeQueuedJob($user);

        // No nodes at all: the consumer must leave the tasks QUEUED
        // (never fail them — the cluster may gain a node later).
        $counts = app(ClusterSchedulerService::class)->consumeQueuedTasks(10, 0);

        $this->assertSame(2, $counts['processed']);
        $this->assertSame(2, $counts['skipped_no_node']);
        $this->assertSame(0, $counts['executed']);
        $this->assertSame(DistributedJob::STATUS_QUEUED, $job->fresh()->status);
        $this->assertSame(2, $job->fresh()->tasks()->where('status', JobTask::STATUS_QUEUED)->count());
    }

    public function test_consumer_executes_queued_tasks_and_completes_the_job(): void
    {
        $this->makeNode('Node One', '10.0.0.1', 'node-one');

        Http::fake([
            'http://10.0.0.1:8999/*' => Http::response(['exit_code' => 0, 'stdout' => 'hello', 'stderr' => ''], 200),
        ]);

        $user = User::factory()->create();
        $job = $this->makeQueuedJob($user);

        $counts = app(ClusterSchedulerService::class)->consumeQueuedTasks(10, 0);

        $this->assertSame(2, $counts['processed']);
        $this->assertSame(2, $counts['executed']);
        $this->assertSame(0, $counts['skipped_no_node']);
        $this->assertSame(0, $counts['failed']);

        $job = $job->fresh();
        $this->assertSame(DistributedJob::STATUS_COMPLETED, $job->status);
        $this->assertSame(2, $job->completed_tasks);
        $this->assertNotNull($job->completed_at);
        $this->assertSame(2, $job->tasks()->where('status', JobTask::STATUS_COMPLETED)->count());
        $this->assertSame('hello', $job->tasks()->orderBy('task_index')->first()->output_data);
    }

    public function test_failed_task_is_requeued_on_another_node_and_completes_on_a_later_run(): void
    {
        $this->makeNode('Node One', '10.0.0.1', 'node-one');
        $this->makeNode('Node Two', '10.0.0.2', 'node-two');

        Http::fake([
            'http://10.0.0.1:8999/*' => Http::response(['error' => 'node down'], 500),
            'http://10.0.0.2:8999/*' => Http::response(['exit_code' => 0, 'stdout' => 'ok', 'stderr' => ''], 200),
        ]);

        $user = User::factory()->create();
        $job = $this->makeQueuedJob($user);

        $scheduler = app(ClusterSchedulerService::class);

        // First run: the task on Node One fails (500) and is re-queued
        // onto Node Two; the task on Node Two completes.
        $first = $scheduler->consumeQueuedTasks(10, 0);
        $this->assertSame(1, $first['executed']);
        $this->assertSame(1, $first['requeued']);
        $this->assertSame(0, $first['failed']);
        $this->assertSame(DistributedJob::STATUS_RUNNING, $job->fresh()->status);

        $requeued = $job->fresh()->tasks()->where('status', JobTask::STATUS_QUEUED)->first();
        $this->assertNotNull($requeued);
        $this->assertSame(1, $requeued->retry_count);

        // Second run: the re-queued task executes on Node Two.
        $second = $scheduler->consumeQueuedTasks(10, 0);
        $this->assertSame(1, $second['executed']);
        $this->assertSame(DistributedJob::STATUS_COMPLETED, $job->fresh()->status);
        $this->assertSame(2, $job->fresh()->tasks()->where('status', JobTask::STATUS_COMPLETED)->count());
    }

    public function test_consumer_command_runs_and_reports_counts(): void
    {
        $exit = Artisan::call('ecohost:consume-queued-tasks');

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('0 processed', Artisan::output());
    }
}
