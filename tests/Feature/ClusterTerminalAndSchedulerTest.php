<?php

namespace Tests\Feature;

use App\Models\DistributedJob;
use App\Models\JobTask;
use App\Models\Node;
use App\Models\TerminalSession;
use App\Models\User;
use App\Services\ClusterSchedulerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ClusterTerminalAndSchedulerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Node $nodeLinux;
    private Node $nodeWindows;
    private Node $nodeTermux;
    private ClusterSchedulerService $scheduler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Cluster Admin', 'email' => 'admin@ecohost.local']);
        $this->scheduler = app(ClusterSchedulerService::class);

        // Node 1: High-spec Linux server
        $this->nodeLinux = Node::create([
            'name'                 => 'linux-compute-01',
            'slug'                 => 'linux-compute-01',
            'base_url'             => 'http://10.0.0.1:8999',
            'auth_token'           => 'token-linux-111',
            'status'               => Node::STATUS_ACTIVE,
            'is_healthy'           => true,
            'last_heartbeat_at'    => now(),
            'os_type'              => 'linux',
            'architecture'         => 'x86_64',
            'cpu_cores'            => 8,
            'cpu_usage'            => 25.0,
            'ram_total'            => 16384, // 16GB
            'ram_used'             => 4096,  // 4GB used, 12GB free
            'network_latency_ms'   => 15.0,
            'max_concurrent_jobs'  => 8,
            'active_jobs_count'    => 1,
            'supported_runtimes'   => ['python', 'nodejs', 'php', 'bash', 'cocalc'],
            'agent_mode'           => 'hybrid',
        ]);

        // Node 2: Windows workstation
        $this->nodeWindows = Node::create([
            'name'                 => 'windows-worker-02',
            'slug'                 => 'windows-worker-02',
            'base_url'             => 'http://10.0.0.2:8999',
            'auth_token'           => 'token-win-222',
            'status'               => Node::STATUS_ACTIVE,
            'is_healthy'           => true,
            'last_heartbeat_at'    => now(),
            'os_type'              => 'windows',
            'architecture'         => 'x86_64',
            'cpu_cores'            => 12,
            'cpu_usage'            => 45.0,
            'ram_total'            => 32768, // 32GB
            'ram_used'             => 16384, // 16GB free
            'network_latency_ms'   => 28.0,
            'max_concurrent_jobs'  => 6,
            'active_jobs_count'    => 2,
            'supported_runtimes'   => ['python', 'nodejs', 'powershell', 'cmd'],
            'agent_mode'           => 'hybrid',
        ]);

        // Node 3: Android Termux mobile edge node
        $this->nodeTermux = Node::create([
            'name'                 => 'termux-edge-03',
            'slug'                 => 'termux-edge-03',
            'base_url'             => 'http://10.0.0.3:8999',
            'auth_token'           => 'token-termux-333',
            'status'               => Node::STATUS_ACTIVE,
            'is_healthy'           => true,
            'last_heartbeat_at'    => now(),
            'os_type'              => 'android-termux',
            'architecture'         => 'aarch64',
            'cpu_cores'            => 8,
            'cpu_usage'            => 60.0,
            'ram_total'            => 6144, // 6GB
            'ram_used'             => 4096, // 2GB free
            'network_latency_ms'   => 45.0,
            'max_concurrent_jobs'  => 2,
            'active_jobs_count'    => 0,
            'supported_runtimes'   => ['python', 'nodejs', 'bash', 'cocalc'],
            'agent_mode'           => 'compute_worker',
        ]);
    }

    public function test_terminal_dashboard_loads_with_active_session_and_cluster_context(): void
    {
        $response = $this->actingAs($this->user)->get(route('terminal.index'));

        $response->assertStatus(200);
        $response->assertSee('Hybrid Distributed Cluster Terminal');
        $response->assertSee('Normal Shell');
        $response->assertSee('Distributed');
        $response->assertSee('Hybrid Runtime');
        $response->assertSee('linux-compute-01');
        $response->assertSee('Partitioned RAM');
        $response->assertSee('Max Single Task RAM');
        $response->assertSee('Architecture Note: RAM is physically partitioned per node');

        $this->assertDatabaseHas('terminal_sessions', [
            'user_id' => $this->user->id,
            'mode' => 'normal',
        ]);
    }

    public function test_cluster_status_api_accurately_reports_discrete_partitioned_memory(): void
    {
        $response = $this->actingAs($this->user)->getJson(route('cluster.status'));

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertEquals(3, $data['total_nodes']);
        $this->assertEquals(3, $data['active_nodes']);
        $this->assertEquals(28, $data['total_cpu_cores']); // 8 + 12 + 8 = 28 cores

        // Verify discrete memory partitioning model
        $ram = $data['cluster_ram'];
        $this->assertArrayHasKey('total_physical_mb', $ram);
        $this->assertArrayHasKey('free_physical_mb', $ram);
        $this->assertArrayHasKey('largest_single_node_mb', $ram);
        $this->assertArrayHasKey('architecture_model', $ram);

        $this->assertEquals('discrete_partitioned_per_node', $ram['architecture_model']);
        $this->assertStringContainsString('RAM is physically partitioned per node and not a unified single address space', $ram['allocation_notice']);
        $this->assertEquals(32768, $ram['largest_single_node_mb']); // Max single node physical RAM is Windows node (32GB)
        $this->assertEquals(16384, $ram['largest_single_node_free_mb']); // Max single node free RAM is Windows node (16GB)
    }

    public function test_scheduler_scores_candidate_nodes_correctly(): void
    {
        $workload = [
            'required_ram_mb' => 1024,
            'required_cpu_cores' => 2,
            'runtime' => 'python',
            'network_sensitive' => true,
        ];

        $scoreLinux = $this->scheduler->scoreNodeForWorkload($this->nodeLinux, $workload);
        $scoreWindows = $this->scheduler->scoreNodeForWorkload($this->nodeWindows, $workload);
        $scoreTermux = $this->scheduler->scoreNodeForWorkload($this->nodeTermux, $workload);

        $this->assertGreaterThan(0.0, $scoreLinux);
        $this->assertGreaterThan(0.0, $scoreWindows);
        $this->assertGreaterThan(0.0, $scoreTermux);

        // Linux has lower latency (15ms vs 28ms) and lower CPU usage (25% vs 45%)
        $this->assertGreaterThan($scoreTermux, $scoreLinux);
    }

    public function test_scheduler_rejects_node_with_insufficient_ram(): void
    {
        $hugeWorkload = [
            'required_ram_mb' => 20000, // 20GB required (only Windows has 16GB free, Termux has 2GB, Linux has 12GB)
            'required_cpu_cores' => 1,
            'runtime' => 'python'
        ];

        $scoreLinux = $this->scheduler->scoreNodeForWorkload($this->nodeLinux, $hugeWorkload);
        $scoreWindows = $this->scheduler->scoreNodeForWorkload($this->nodeWindows, $hugeWorkload);
        $scoreTermux = $this->scheduler->scoreNodeForWorkload($this->nodeTermux, $hugeWorkload);

        $this->assertEquals(-1.0, $scoreLinux, 'Linux node must be rejected due to insufficient free RAM');
        $this->assertEquals(-1.0, $scoreWindows, 'Windows node must be rejected due to insufficient free RAM');
        $this->assertEquals(-1.0, $scoreTermux, 'Termux node must be rejected due to insufficient free RAM');

        $selected = $this->scheduler->selectOptimalNode($hugeWorkload);
        $this->assertNull($selected, 'Scheduler must not assign node when no single physical node has enough free RAM');
    }

    public function test_scheduler_plans_and_fans_out_distributed_job(): void
    {
        $commands = [
            'python -c "print(10**2)"',
            'python -c "print(20**2)"',
            'python -c "print(30**2)"',
        ];

        $job = $this->scheduler->planAndScheduleJob(
            $this->user,
            'distributed-math-batch',
            $commands,
            'fan_out',
            ['required_ram_mb' => 256, 'runtime' => 'python']
        );

        $this->assertInstanceOf(DistributedJob::class, $job);
        $this->assertEquals('fan_out', $job->batch_strategy);
        $this->assertEquals(3, $job->total_tasks);
        $this->assertEquals(DistributedJob::STATUS_QUEUED, $job->status);

        $tasks = $job->tasks()->get();
        $this->assertCount(3, $tasks);
        foreach ($tasks as $task) {
            $this->assertNotNull($task->node_id, 'Each task must be assigned to a suitable physical node');
            $this->assertEquals(JobTask::STATUS_QUEUED, $task->status);
        }
    }

    public function test_scheduler_fails_over_task_when_primary_node_fails(): void
    {
        $job = DistributedJob::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $this->user->id,
            'name' => 'failover-test-job',
            'raw_command' => 'test task',
            'batch_strategy' => 'fan_out',
            'status' => DistributedJob::STATUS_RUNNING,
            'total_tasks' => 1,
            'completed_tasks' => 0,
            'failed_tasks' => 0,
        ]);

        $task = JobTask::create([
            'distributed_job_id' => $job->id,
            'node_id' => $this->nodeLinux->id,
            'task_index' => 0,
            'command' => 'echo "running on primary"',
            'status' => JobTask::STATUS_RUNNING,
            'max_retries' => 2,
            'retry_count' => 0,
        ]);

        // Trigger failure on Linux node
        $retriedTask = $this->scheduler->handleTaskFailureAndRetry($task, 'Node agent connection timed out (504 Gateway Timeout)');

        $this->assertNotNull($retriedTask);
        $this->assertEquals(JobTask::STATUS_QUEUED, $retriedTask->status);
        $this->assertEquals(1, $retriedTask->retry_count);
        $this->assertNotEquals($this->nodeLinux->id, $retriedTask->node_id, 'Task must be migrated away from failed node');
        $this->assertContains($retriedTask->node_id, [$this->nodeWindows->id, $this->nodeTermux->id]);
    }

    public function test_terminal_session_mode_switch_and_node_selection(): void
    {
        $session = TerminalSession::create([
            'user_id' => $this->user->id,
            'active_node_id' => $this->nodeLinux->id,
            'name' => 'test-session',
            'execution_mode' => 'normal',
            'working_directory' => '/var/www',
            'last_active_at' => now(),
        ]);

        // 1. Switch Mode to Distributed
        $modeResponse = $this->actingAs($this->user)->postJson(route('terminal.sessions.mode', $session), [
            'execution_mode' => 'distributed',
        ]);
        $modeResponse->assertStatus(200);
        $modeResponse->assertJson(['status' => 'success', 'execution_mode' => 'distributed']);
        $this->assertEquals('distributed', $session->fresh()->execution_mode);

        // 2. Switch Target Node to Windows
        $nodeResponse = $this->actingAs($this->user)->postJson(route('terminal.sessions.switch-node', $session), [
            'node_id' => $this->nodeWindows->id,
        ]);
        $nodeResponse->assertStatus(200);
        $nodeResponse->assertJson(['status' => 'success', 'node' => ['name' => 'windows-worker-02']]);
        $this->assertEquals($this->nodeWindows->id, $session->fresh()->active_node_id);
    }

    public function test_terminal_executes_builtin_cluster_commands(): void
    {
        $session = TerminalSession::create([
            'user_id' => $this->user->id,
            'active_node_id' => $this->nodeLinux->id,
            'name' => 'builtin-cmd-session',
            'execution_mode' => 'normal',
            'working_directory' => '~',
            'last_active_at' => now(),
        ]);

        // Test `cluster info`
        $infoResponse = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'cluster info',
        ]);
        $infoResponse->assertStatus(200);
        $infoData = $infoResponse->json();
        $this->assertEquals(0, $infoData['exit_code']);
        $this->assertStringContainsString('ECOHOST CLUSTER RESOURCE METRICS', $infoData['stdout']);
        $this->assertStringContainsString('Cluster Aggregate RAM', $infoData['stdout']);
        $this->assertStringContainsString('Active: 3', $infoData['stdout']);

        // Test `cluster nodes`
        $nodesResponse = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'cluster nodes',
        ]);
        $nodesResponse->assertStatus(200);
        $nodesData = $nodesResponse->json();
        $this->assertEquals(0, $nodesData['exit_code']);
        $this->assertStringContainsString('linux-compute-01', $nodesData['stdout']);
        $this->assertStringContainsString('windows-worker-02', $nodesData['stdout']);
        $this->assertStringContainsString('termux-edge-03', $nodesData['stdout']);

        // Test `help`
        $helpResponse = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'help',
        ]);
        $helpResponse->assertStatus(200);
        $this->assertStringContainsString('EcoHost Distributed Cluster Terminal Commands', $helpResponse->json('stdout'));
    }

    public function test_terminal_normal_execution_dispatches_http_to_target_node_agent(): void
    {
        Http::fake([
            'http://10.0.0.1:8999/api/terminal/execute' => Http::response([
                'status' => 'success',
                'stdout' => "Linux 5.15.0-x86_64-cluster\n",
                'stderr' => '',
                'exit_code' => 0,
                'cwd' => '/home/ecohost',
                'execution_time_ms' => 45.2,
                'telemetry' => [
                    'ram_free_mb' => 12150.0,
                    'cpu_usage' => 22.5
                ]
            ], 200),
        ]);

        $session = TerminalSession::create([
            'user_id' => $this->user->id,
            'active_node_id' => $this->nodeLinux->id,
            'name' => 'normal-exec-session',
            'execution_mode' => 'normal',
            'working_directory' => '~',
            'last_active_at' => now(),
        ]);

        $response = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'uname -a',
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertEquals('success', $data['status']);
        $this->assertEquals('normal', $data['mode']);
        $this->assertEquals("Linux 5.15.0-x86_64-cluster\n", $data['stdout']);
        $this->assertEquals(0, $data['exit_code']);
        $this->assertEquals('/home/ecohost', $data['cwd']);

        Http::assertSent(function ($request) {
            return $request->url() === 'http://10.0.0.1:8999/api/terminal/execute' &&
                   $request['command'] === 'uname -a' &&
                   $request->header('Authorization')[0] === 'Bearer token-linux-111';
        });
    }

    public function test_terminal_distributed_execution_broadcast_across_all_nodes(): void
    {
        Http::fake([
            'http://10.0.0.1:8999/api/jobs/execute-task' => Http::response([
                'status' => 'success',
                'stdout' => "Linux kernel 5.15\n",
                'stderr' => '',
                'exit_code' => 0,
            ], 200),
            'http://10.0.0.2:8999/api/jobs/execute-task' => Http::response([
                'status' => 'success',
                'stdout' => "Microsoft Windows 10.0.22631\n",
                'stderr' => '',
                'exit_code' => 0,
            ], 200),
            'http://10.0.0.3:8999/api/jobs/execute-task' => Http::response([
                'status' => 'success',
                'stdout' => "Linux localhost 5.10-android-aarch64\n",
                'stderr' => '',
                'exit_code' => 0,
            ], 200),
        ]);

        $session = TerminalSession::create([
            'user_id' => $this->user->id,
            'active_node_id' => $this->nodeLinux->id,
            'name' => 'broadcast-session',
            'execution_mode' => 'distributed',
            'working_directory' => '~',
            'last_active_at' => now(),
        ]);

        $response = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'broadcast: uname -a',
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertEquals('success', $data['status']);
        $this->assertEquals('distributed', $data['mode']);
        $this->assertEquals(0, $data['exit_code']);
        $this->assertStringContainsString('linux-compute-01', $data['stdout']);
        $this->assertStringContainsString('windows-worker-02', $data['stdout']);
        $this->assertStringContainsString('termux-edge-03', $data['stdout']);
    }

    public function test_terminal_hybrid_execution_dynamically_schedules_workload(): void
    {
        Http::fake([
            'http://10.0.0.1:8999/api/jobs/execute-task' => Http::response([
                'status' => 'success',
                'stdout' => "Python 3.12.3 processed image batch in 32ms\n",
                'stderr' => '',
                'exit_code' => 0,
            ], 200),
            'http://10.0.0.2:8999/api/jobs/execute-task' => Http::response([
                'status' => 'success',
                'stdout' => "Windows worker processed payload\n",
                'stderr' => '',
                'exit_code' => 0,
            ], 200),
        ]);

        $session = TerminalSession::create([
            'user_id' => $this->user->id,
            'active_node_id' => $this->nodeLinux->id,
            'name' => 'hybrid-session',
            'execution_mode' => 'hybrid',
            'working_directory' => '~',
            'last_active_at' => now(),
        ]);

        $response = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'python process_data.py --batch=100',
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertEquals('success', $data['status']);
        $this->assertEquals('hybrid', $data['mode']);
        $this->assertStringContainsString('Target Placed on Node:', $data['stdout']);
    }

    public function test_cluster_jobs_api_and_job_cancellation(): void
    {
        Http::fake([
            'http://10.0.0.1:8999/*' => Http::response(['status' => 'cancelled'], 200),
        ]);

        $job = DistributedJob::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $this->user->id,
            'name' => 'cancel-test-job',
            'raw_command' => 'long running task',
            'batch_strategy' => 'fan_out',
            'status' => DistributedJob::STATUS_RUNNING,
            'total_tasks' => 2,
            'completed_tasks' => 0,
            'failed_tasks' => 0,
        ]);

        JobTask::create([
            'distributed_job_id' => $job->id,
            'node_id' => $this->nodeLinux->id,
            'task_index' => 0,
            'command' => 'sleep 100',
            'status' => JobTask::STATUS_RUNNING,
        ]);

        // 1. List jobs
        $listResponse = $this->actingAs($this->user)->getJson(route('cluster.jobs.index'));
        $listResponse->assertStatus(200);
        $this->assertCount(1, $listResponse->json('jobs'));

        // 2. Get specific job
        $showResponse = $this->actingAs($this->user)->getJson(route('cluster.jobs.show', $job));
        $showResponse->assertStatus(200);
        $this->assertEquals('cancel-test-job', $showResponse->json('job.name'));

        // 3. Cancel job
        $cancelResponse = $this->actingAs($this->user)->postJson(route('cluster.jobs.cancel', $job));
        $cancelResponse->assertStatus(200);
        $this->assertEquals('cancelled', $cancelResponse->json('job.status'));
        $this->assertEquals(DistributedJob::STATUS_CANCELLED, $job->fresh()->status);
    }

    public function test_terminal_normal_execution_returns_upgrade_diagnostic_on_node_404(): void
    {
        Http::fake([
            'http://10.0.0.1:8999/api/terminal/execute' => Http::response([
                'error' => 'Not Found'
            ], 404),
        ]);

        $session = TerminalSession::create([
            'user_id' => $this->user->id,
            'active_node_id' => $this->nodeLinux->id,
            'name' => 'upgrade-diagnostic-session',
            'execution_mode' => 'normal',
            'working_directory' => '~',
            'last_active_at' => now(),
        ]);

        $response = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'whoami',
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertEquals('error', $data['status']);
        $this->assertEquals('normal', $data['mode']);
        $this->assertTrue($data['needs_agent_upgrade']);
        $this->assertEquals($this->nodeLinux->name, $data['node']);
        $this->assertStringContainsString('NODE AGENT UPGRADE REQUIRED', $data['stderr']);
        $this->assertStringContainsString('5-SECOND UPGRADE COMMAND', $data['stderr']);
        $this->assertStringContainsString('curl -sSL https://raw.githubusercontent.com', $data['stderr']);
    }

    public function test_terminal_intercepts_free_command_with_accurate_aggregate_ram_and_discrete_breakdown(): void
    {
        $session = TerminalSession::create([
            'user_id' => $this->user->id,
            'active_node_id' => $this->nodeLinux->id,
            'name' => 'free-intercept-session',
            'execution_mode' => 'normal',
            'working_directory' => '~',
            'last_active_at' => now(),
        ]);

        // Execute `free -h`
        $response = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'free -h',
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertEquals('success', $data['status']);
        $this->assertEquals('cluster_unified', $data['mode']);
        $this->assertEquals(0, $data['exit_code']);

        // Must display total aggregate cluster memory
        $this->assertStringContainsString('Mem:', $data['stdout']);
        $this->assertStringContainsString('Swap:', $data['stdout']);
        $this->assertStringContainsString('Unified Cluster Fabric Topology', $data['stdout']);
        $this->assertStringContainsString('linux-compute-01', $data['stdout']);
        $this->assertStringContainsString('windows-worker-02', $data['stdout']);
        $this->assertStringContainsString('termux-edge-03', $data['stdout']);
        $this->assertStringContainsString('Architecture Note: Physical RAM is partitioned per node', $data['stdout']);

        // Execute `free -m`
        $responseM = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'free -m',
        ]);
        $responseM->assertStatus(200);
        $this->assertEquals('cluster_unified', $responseM->json('mode'));
    }

    public function test_terminal_intercepts_df_and_lscpu_and_proc_meminfo(): void
    {
        $session = TerminalSession::create([
            'user_id' => $this->user->id,
            'active_node_id' => $this->nodeLinux->id,
            'name' => 'ssi-inspect-session',
            'execution_mode' => 'normal',
            'working_directory' => '~',
            'last_active_at' => now(),
        ]);

        // 1. Test `df -h`
        $dfResp = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'df -h',
        ]);
        $dfResp->assertStatus(200);
        $this->assertEquals('cluster_unified', $dfResp->json('mode'));
        $this->assertStringContainsString('ecohost-cluster', $dfResp->json('stdout'));
        $this->assertStringContainsString('/dev/cluster/shm', $dfResp->json('stdout'));

        // 2. Test `lscpu`
        $cpuResp = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'lscpu',
        ]);
        $cpuResp->assertStatus(200);
        $this->assertEquals('cluster_unified', $cpuResp->json('mode'));
        $this->assertStringContainsString('Hybrid Multi-Node Distributed Processor', $cpuResp->json('stdout'));
        $this->assertStringContainsString('CPU(s):', $cpuResp->json('stdout'));
        $this->assertStringContainsString('Model name:', $cpuResp->json('stdout'));

        // 3. Test `nproc`
        $nprocResp = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'nproc',
        ]);
        $nprocResp->assertStatus(200);
        $this->assertEquals('cluster_unified', $nprocResp->json('mode'));
        $this->assertEquals("28\r\n", $nprocResp->json('stdout'));

        // 4. Test `cat /proc/meminfo`
        $procResp = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'cat /proc/meminfo',
        ]);
        $procResp->assertStatus(200);
        $this->assertEquals('cluster_unified', $procResp->json('mode'));
        $this->assertStringContainsString('MemTotal:', $procResp->json('stdout'));
        $this->assertStringContainsString('ClusterNodeCount:', $procResp->json('stdout'));
        $this->assertStringContainsString('Discrete Memory Partitioning', $procResp->json('stdout'));
    }

    public function test_node_telemetry_unit_scaling_gb_vs_mb(): void
    {
        // 1. Node reporting telemetry in GB (e.g., 8.0 GB total, 2.0 GB used)
        $nodeGb = Node::create([
            'name'       => 'node-gb-telemetry',
            'slug'       => 'node-gb-telemetry',
            'base_url'   => 'http://10.0.0.99:8999',
            'status'     => Node::STATUS_ACTIVE,
            'is_healthy' => true,
            'ram_total'  => 8.0, // 8 GB
            'ram_used'   => 2.0, // 2 GB
            'disk_total' => 100.0, // 100 GB
            'disk_used'  => 25.0,  // 25 GB
        ]);

        $this->assertEquals(8192.0, $nodeGb->getTotalRamMb());
        $this->assertEquals(2048.0, $nodeGb->getUsedRamMb());
        $this->assertEquals(6144.0, $nodeGb->getEstimatedFreeRamMb());
        $this->assertEquals(102400.0, $nodeGb->getTotalDiskMb());
        $this->assertEquals(25600.0, $nodeGb->getUsedDiskMb());

        // 2. Node reporting telemetry in MB (e.g., 16384 MB total, 4096 MB used)
        $nodeMb = Node::create([
            'name'       => 'node-mb-telemetry',
            'slug'       => 'node-mb-telemetry',
            'base_url'   => 'http://10.0.0.98:8999',
            'status'     => Node::STATUS_ACTIVE,
            'is_healthy' => true,
            'ram_total'  => 16384.0, // 16384 MB
            'ram_used'   => 4096.0,  // 4096 MB
            'disk_total' => 51200.0, // 51200 MB
            'disk_used'  => 10240.0, // 10240 MB
        ]);

        $this->assertEquals(16384.0, $nodeMb->getTotalRamMb());
        $this->assertEquals(4096.0, $nodeMb->getUsedRamMb());
        $this->assertEquals(12288.0, $nodeMb->getEstimatedFreeRamMb());
        $this->assertEquals(51200.0, $nodeMb->getTotalDiskMb());
        $this->assertEquals(102400.0 > $nodeMb->getTotalDiskMb(), true);

        // 3. Node reporting telemetry in raw bytes (> 1,000,000)
        $nodeBytes = Node::create([
            'name'       => 'node-bytes-telemetry',
            'slug'       => 'node-bytes-telemetry',
            'base_url'   => 'http://10.0.0.97:8999',
            'status'     => Node::STATUS_ACTIVE,
            'is_healthy' => true,
            'ram_total'  => 4294967296.0, // 4 GB in bytes (4 * 1024 * 1024 * 1024)
            'ram_used'   => 1073741824.0, // 1 GB in bytes
        ]);

        $this->assertEquals(4096.0, $nodeBytes->getTotalRamMb());
        $this->assertEquals(1024.0, $nodeBytes->getUsedRamMb());
        $this->assertEquals(3072.0, $nodeBytes->getEstimatedFreeRamMb());
    }

    public function test_terminal_executes_sharded_big_workload_across_nodes_without_oom(): void
    {
        // Setup 4 discrete 1GB nodes to directly mirror the user's scenario
        Node::query()->delete();

        $nodes = [];
        for ($i = 1; $i <= 4; $i++) {
            $nodes[] = Node::create([
                'name'               => "worker-node-0{$i}",
                'slug'               => "worker-node-0{$i}",
                'base_url'           => "http://10.0.0.1{$i}:8999",
                'auth_token'         => "token-node-{$i}",
                'status'             => Node::STATUS_ACTIVE,
                'is_healthy'         => true,
                'last_heartbeat_at'  => now(),
                'os_type'            => 'linux',
                'architecture'       => 'x86_64',
                'cpu_cores'          => 2,
                'cpu_usage'          => 15.0,
                'ram_total'          => 1024, // 1GB physical RAM per node
                'ram_used'           => 256,  // 768MB free
                'network_latency_ms' => 12.0,
                'max_concurrent_jobs'=> 4,
                'active_jobs_count'  => 0,
                'supported_runtimes' => ['python', 'bash'],
            ]);
        }

        Http::fake([
            'http://10.0.0.*:8999/api/terminal/execute' => Http::response([
                'status' => 'success',
                'stdout' => 'Shard processed safely',
                'stderr' => '',
                'exit_code' => 0,
            ], 200),
        ]);

        $session = TerminalSession::create([
            'user_id' => $this->user->id,
            'active_node_id' => $nodes[0]->id,
            'name' => 'sharded-workload-session',
            'execution_mode' => 'normal',
            'working_directory' => '~',
            'last_active_at' => now(),
        ]);

        // User runs a 4GB workload: "sharded: python run_dataset.py --size 4gb"
        $response = $this->actingAs($this->user)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'sharded: python run_dataset.py --size 4gb',
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertEquals('success', $data['status']);
        $this->assertEquals('sharded_distributed', $data['mode']);
        $this->assertEquals(0, $data['exit_code']);

        // Verify output highlights
        $stdout = $data['stdout'];
        $this->assertStringContainsString('ECOHOST DISTRIBUTED SHARDED WORKLOAD RUNNER', $stdout);
        $this->assertStringContainsString('4 GB', $stdout);
        $this->assertStringContainsString('4 active nodes', $stdout);
        $this->assertStringContainsString('1 GB', $stdout); // 1GB shard size per node
        $this->assertStringContainsString('Zero OOM / 100% Success', $stdout);

        // Verify database records
        $job = DistributedJob::where('batch_strategy', 'sharded_chunk_pipeline')->latest()->first();
        $this->assertNotNull($job);
        $this->assertEquals(4, $job->total_tasks);
        $this->assertEquals(4, $job->completed_tasks);
        $this->assertEquals(DistributedJob::STATUS_COMPLETED, $job->status);

        $tasks = $job->tasks()->get();
        $this->assertCount(4, $tasks);
        foreach ($tasks as $task) {
            $this->assertEquals(JobTask::STATUS_COMPLETED, $task->status);
            $this->assertStringContainsString('--shard=', $task->command);
        }
    }

    public function test_terminal_can_switch_to_unified_cluster_fabric(): void
    {
        $session = TerminalSession::create([
            'user_id' => $this->user->id,
            'active_node_id' => $this->nodeLinux->id,
            'name' => 'switch-cluster-session',
            'execution_mode' => 'normal',
            'working_directory' => '~',
            'last_active_at' => now(),
        ]);

        $response = $this->actingAs($this->user)->postJson(route('terminal.sessions.switch-node', $session), [
            'node_id' => 'cluster',
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertEquals('success', $data['status']);
        $this->assertEquals('cluster', $data['node']['id']);
        $this->assertStringContainsString('Unified Cluster Fabric', $data['node']['name']);
        $this->assertNull($session->fresh()->active_node_id);
    }
}
