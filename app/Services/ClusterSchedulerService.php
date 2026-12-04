<?php

namespace App\Services;

use App\Models\Node;
use App\Models\DistributedJob;
use App\Models\JobTask;
use App\Models\FailoverEventLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ClusterSchedulerService
{
    /**
     * Compute authentic cluster metrics and resource telemetry.
     * Note: Memory is physically partitioned across independent hardware nodes
     * and is never falsely represented as a single shared memory address space.
     */
    public function getClusterMetrics(): array
    {
        $nodes = Node::all();
        $activeNodes = $nodes->filter(fn(Node $n) => $n->isUsableForJobs());

        $totalCores = 0;
        $totalClusterRamMb = 0.0;
        $totalClusterFreeRamMb = 0.0;
        $totalClusterDiskMb = 0.0;
        $totalClusterFreeDiskMb = 0.0;
        $maxSingleNodeRamMb = 0.0;
        $maxSingleNodeFreeRamMb = 0.0;
        $totalAvailableJobSlots = 0;
        $totalActiveJobs = 0;
        $sumCpuUsage = 0.0;
        $activeCount = $activeNodes->count();

        $runtimesSet = [];
        $osDistribution = [];
        $archDistribution = [];
        $nodeCapacities = [];

        foreach ($nodes as $node) {
            $os = $node->os_type ?: 'linux';
            $arch = $node->architecture ?: 'x86_64';
            $osDistribution[$os] = ($osDistribution[$os] ?? 0) + 1;
            $archDistribution[$arch] = ($archDistribution[$arch] ?? 0) + 1;

            $nodeRuntimes = is_array($node->supported_runtimes) ? $node->supported_runtimes : ['shell'];
            foreach ($nodeRuntimes as $r) {
                if (!in_array($r, $runtimesSet)) {
                    $runtimesSet[] = $r;
                }
            }

            $freeRam = $node->getEstimatedFreeRamMb();
            $totalRam = $node->getTotalRamMb();
            $usedRam = $node->getUsedRamMb();
            $totalDisk = $node->getTotalDiskMb();
            $freeDisk = $node->getFreeDiskMb();
            $usedDisk = $node->getUsedDiskMb();

            $nodeCapacities[] = [
                'id' => $node->id,
                'name' => $node->name,
                'slug' => $node->slug,
                'status' => $node->status,
                'is_usable' => $node->isUsableForJobs(),
                'os_type' => $os,
                'architecture' => $arch,
                'cpu_cores' => $node->cpu_cores ?: 1,
                'cpu_usage' => $node->cpu_usage ?: 0.0,
                'ram_total_mb' => round($totalRam, 1),
                'ram_free_mb' => round($freeRam, 1),
                'ram_used_mb' => round($usedRam, 1),
                'ram_usage_pct' => $node->ram_usage ?: round(($usedRam / max($totalRam, 1)) * 100, 1),
                'disk_total_mb' => round($totalDisk, 1),
                'disk_free_mb' => round($freeDisk, 1),
                'disk_used_mb' => round($usedDisk, 1),
                'network_latency_ms' => $node->network_latency_ms,
                'available_slots' => $node->getAvailableJobSlots(),
                'active_jobs' => (int) ($node->active_jobs_count ?: 0),
                'supported_runtimes' => $nodeRuntimes,
            ];

            if ($node->isUsableForJobs()) {
                $totalCores += ($node->cpu_cores ?: 1);
                $totalClusterRamMb += $totalRam;
                $totalClusterFreeRamMb += $freeRam;
                $totalClusterDiskMb += $totalDisk;
                $totalClusterFreeDiskMb += $freeDisk;
                if ($totalRam > $maxSingleNodeRamMb) {
                    $maxSingleNodeRamMb = $totalRam;
                }
                if ($freeRam > $maxSingleNodeFreeRamMb) {
                    $maxSingleNodeFreeRamMb = $freeRam;
                }
                $totalAvailableJobSlots += $node->getAvailableJobSlots();
                $totalActiveJobs += (int) ($node->active_jobs_count ?: 0);
                $sumCpuUsage += (float) ($node->cpu_usage ?: 0.0);
            }
        }

        $avgCpuUsage = $activeCount > 0 ? round($sumCpuUsage / $activeCount, 1) : 0.0;

        return [
            'total_nodes' => $nodes->count(),
            'active_nodes' => $activeCount,
            'offline_nodes' => $nodes->where('status', Node::STATUS_OFFLINE)->count() + $nodes->where('status', Node::STATUS_DOWN)->count(),
            'total_cpu_cores' => $totalCores,
            'average_cpu_usage' => $avgCpuUsage,
            'cluster_ram' => [
                'total_physical_mb' => round($totalClusterRamMb, 1),
                'free_physical_mb' => round($totalClusterFreeRamMb, 1),
                'used_physical_mb' => round(max(0, $totalClusterRamMb - $totalClusterFreeRamMb), 1),
                'total_physical_gb' => round($totalClusterRamMb / 1024, 2),
                'free_physical_gb' => round($totalClusterFreeRamMb / 1024, 2),
                'total_physical_formatted' => $totalClusterRamMb >= 1024 ? round($totalClusterRamMb / 1024, 1) . ' GB' : round($totalClusterRamMb, 0) . ' MB',
                'free_physical_formatted' => $totalClusterFreeRamMb >= 1024 ? round($totalClusterFreeRamMb / 1024, 1) . ' GB' : round($totalClusterFreeRamMb, 0) . ' MB',
                'largest_single_node_mb' => round($maxSingleNodeRamMb, 1),
                'largest_single_node_free_mb' => round($maxSingleNodeFreeRamMb, 1),
                'largest_single_node_formatted' => $maxSingleNodeRamMb >= 1024 ? round($maxSingleNodeRamMb / 1024, 1) . ' GB' : round($maxSingleNodeRamMb, 0) . ' MB',
                'memory_model' => 'discrete_partitioned',
                'architecture_model' => 'discrete_partitioned_per_node',
                'explanation' => 'RAM is physically partitioned per node and not a unified single address space.',
                'allocation_notice' => 'RAM is physically partitioned per node and not a unified single address space.',
            ],
            'cluster_disk' => [
                'total_disk_mb' => round($totalClusterDiskMb, 1),
                'free_disk_mb' => round($totalClusterFreeDiskMb, 1),
                'used_disk_mb' => round(max(0, $totalClusterDiskMb - $totalClusterFreeDiskMb), 1),
                'total_disk_formatted' => $totalClusterDiskMb >= 1024 ? round($totalClusterDiskMb / 1024, 1) . ' GB' : round($totalClusterDiskMb, 0) . ' MB',
                'free_disk_formatted' => $totalClusterFreeDiskMb >= 1024 ? round($totalClusterFreeDiskMb / 1024, 1) . ' GB' : round($totalClusterFreeDiskMb, 0) . ' MB',
            ],
            'available_job_slots' => $totalAvailableJobSlots,
            'active_jobs_count' => $totalActiveJobs,
            'supported_runtimes' => $runtimesSet,
            'os_distribution' => $osDistribution,
            'architecture_distribution' => $archDistribution,
            'nodes' => $nodeCapacities,
        ];
    }

    /**
     * Scores a node for an incoming workload (0.0 to 100.0).
     * Returns -1.0 if the node is strictly ineligible.
     */
    public function scoreNodeForWorkload(Node $node, array $workload): float
    {
        // 1. Usability filter
        if (!$node->isUsableForJobs()) {
            return -1.0;
        }

        // 2. Resource capability filters
        $requiredRamMb = (float) ($workload['required_ram_mb'] ?? 128);
        $freeRamMb = $node->getEstimatedFreeRamMb();
        if ($freeRamMb < $requiredRamMb) {
            return -1.0; // Ineligible: cannot physically fit in local RAM
        }

        if ($node->getAvailableJobSlots() <= 0) {
            return -1.0; // Ineligible: no concurrent job slots available
        }

        if (!empty($workload['target_os']) && strtolower($node->os_type) !== strtolower($workload['target_os'])) {
            return -1.0; // Ineligible: OS mismatch
        }

        if (!empty($workload['required_runtime'])) {
            $reqRuntime = strtolower($workload['required_runtime']);
            $supported = array_map('strtolower', (array) ($node->supported_runtimes ?: ['shell']));
            if (!in_array($reqRuntime, $supported) && $reqRuntime !== 'shell') {
                return -1.0; // Ineligible: missing runtime environment
            }
        }

        // 3. Multi-Factor Scoring (0.0 - 100.0)
        // A. RAM Headroom Score (30%)
        $ramRatio = min(1.0, $freeRamMb / max($requiredRamMb * 2.0, 512.0));
        $ramScore = $ramRatio * 30.0;

        // B. CPU Available Score (25%)
        $cpuUsage = (float) ($node->cpu_usage ?? 50.0);
        $cpuHeadroom = max(0.0, 100.0 - $cpuUsage) / 100.0;
        $coreBonus = min(1.2, 1.0 + (($node->cpu_cores ?: 1) - 1) * 0.05);
        $cpuScore = min(25.0, ($cpuHeadroom * 25.0) * $coreBonus);

        // C. Network Latency Score (20%)
        // 0-20ms = full 20pts, 100ms = 10pts, 500ms+ = 2pts
        $latency = (float) ($node->network_latency_ms ?? 50.0);
        $latencyScore = max(2.0, min(20.0, 20.0 - ($latency / 25.0)));

        // D. Queue & Concurrency Slot Score (15%)
        $slots = $node->getAvailableJobSlots();
        $maxSlots = max(1, $node->max_concurrent_jobs ?: 4);
        $slotRatio = min(1.0, $slots / $maxSlots);
        $slotScore = $slotRatio * 15.0;

        // E. Tag & Architecture Affinity (10%)
        $affinityScore = 7.0;
        if (!empty($workload['target_tags']) && is_array($workload['target_tags'])) {
            $nodeTags = (array) ($node->supported_runtimes ?: []);
            $matchedTags = array_intersect($workload['target_tags'], $nodeTags);
            if (!empty($matchedTags)) {
                $affinityScore = 10.0;
            }
        }

        return round($ramScore + $cpuScore + $latencyScore + $slotScore + $affinityScore, 2);
    }

    /**
     * Select the single most optimal node for a workload.
     */
    public function selectOptimalNode(array $workload): ?Node
    {
        $bestNode = null;
        $bestScore = -1.0;

        $nodes = Node::whereIn('status', [Node::STATUS_ACTIVE, Node::STATUS_AVAILABLE])
            ->where('is_cordoned', false)
            ->get();

        foreach ($nodes as $node) {
            $score = $this->scoreNodeForWorkload($node, $workload);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestNode = $node;
            }
        }

        return $bestNode;
    }

    /**
     * Select up to $neededCount ranked nodes for distributed execution.
     */
    public function selectNodesForDistribution(array $workload, int $neededCount = 1): Collection
    {
        $scored = collect();

        $nodes = Node::whereIn('status', [Node::STATUS_ACTIVE, Node::STATUS_AVAILABLE])
            ->where('is_cordoned', false)
            ->get();

        foreach ($nodes as $node) {
            $score = $this->scoreNodeForWorkload($node, $workload);
            if ($score > 0.0) {
                $scored->push(['node' => $node, 'score' => $score]);
            }
        }

        return $scored->sortByDesc('score')->take($neededCount)->pluck('node');
    }

    /**
     * Dispatches a DistributedJob across selected nodes and manages execution.
     */
    public function planAndScheduleJob($job, $name = null, $commands = null, $batchStrategy = 'fan_out_combine', array $options = []): DistributedJob|array
    {
        if (!$job instanceof DistributedJob) {
            $user = $job;
            $rawCommand = is_array($commands) ? implode("\n", $commands) : (string)$commands;
            $createdJob = DistributedJob::create([
                'user_id' => $user ? $user->id : null,
                'name' => $name ?? 'Distributed Job',
                'raw_command' => $rawCommand,
                'batch_strategy' => $batchStrategy,
                'payload_type' => ($options['runtime'] ?? 'shell') === 'python' ? 'python' : 'shell',
                'required_ram_mb' => $options['required_ram_mb'] ?? 256,
                'status' => DistributedJob::STATUS_QUEUED,
            ]);

            $taskItems = $this->partitionPayload($createdJob->raw_command, $createdJob->payload_type);
            $totalItems = count($taskItems);
            $workload = [
                'required_ram_mb' => $createdJob->required_ram_mb ?: 256,
                'required_cpu' => 1.0,
                'required_runtime' => $createdJob->payload_type === 'python' ? 'python' : 'shell',
            ];
            $selectedNodes = $this->selectNodesForDistribution($workload, max(1, min($totalItems, 8)));
            $nodeCount = max(1, $selectedNodes->count());

            $createdJob->update([
                'total_tasks' => $totalItems,
            ]);

            $taskIndex = 0;
            foreach ($taskItems as $item) {
                $assignedNode = $selectedNodes->isNotEmpty() ? $selectedNodes[$taskIndex % $nodeCount] : null;
                JobTask::create([
                    'distributed_job_id' => $createdJob->id,
                    'node_id' => $assignedNode ? $assignedNode->id : null,
                    'task_index' => $taskIndex++,
                    'command' => is_string($item) ? $item : ($item['command'] ?? $createdJob->raw_command),
                    'input_data' => is_array($item) ? json_encode($item) : null,
                    'status' => JobTask::STATUS_QUEUED,
                ]);
            }

            return $createdJob->fresh();
        }

        $job->update(['status' => DistributedJob::STATUS_SCHEDULING]);

        $workload = [
            'required_ram_mb' => $job->required_ram_mb ?: 256,
            'required_cpu' => $job->required_cpu ?: 1.0,
            'target_os' => $job->target_os,
            'target_tags' => $job->target_tags,
            'required_runtime' => $job->payload_type === 'python' ? 'python' : 'shell',
        ];

        $strategy = $job->batch_strategy ?: 'fan_out_combine';
        if ($strategy === 'fan_out') {
            $strategy = 'fan_out_combine';
        }

        if ($strategy === 'parallel_broadcast') {
            // Broadcast command to all available nodes
            $nodes = Node::whereIn('status', [Node::STATUS_ACTIVE, Node::STATUS_AVAILABLE])
                ->where('is_cordoned', false)
                ->get()
                ->filter(fn(Node $n) => $n->isUsableForJobs());

            if ($nodes->isEmpty()) {
                $job->update([
                    'status' => DistributedJob::STATUS_FAILED,
                    'error_message' => 'No active, usable nodes available in cluster for broadcast.',
                ]);
                return ['status' => 'failed', 'message' => 'No usable nodes.'];
            }

            $job->update(['total_tasks' => $nodes->count(), 'status' => DistributedJob::STATUS_RUNNING, 'started_at' => now()]);

            $taskIndex = 0;
            foreach ($nodes as $node) {
                $task = JobTask::create([
                    'distributed_job_id' => $job->id,
                    'node_id' => $node->id,
                    'task_index' => $taskIndex++,
                    'command' => $job->raw_command,
                    'status' => JobTask::STATUS_QUEUED,
                ]);

                $this->executeTaskOnNodeAsync($task, $node);
            }

            return ['status' => 'dispatched', 'tasks_count' => $nodes->count()];
        }

        // Fan-Out / Map-Reduce Strategy:
        // Parse raw command or payload for task items
        $taskItems = $this->partitionPayload($job->raw_command, $job->payload_type);
        $totalItems = count($taskItems);

        $selectedNodes = $this->selectNodesForDistribution($workload, max(1, min($totalItems, 8)));
        if ($selectedNodes->isEmpty()) {
            $job->update([
                'status' => DistributedJob::STATUS_FAILED,
                'error_message' => 'Cluster lacks sufficient resources or matching runtimes for this workload.',
            ]);
            return ['status' => 'failed', 'message' => 'Insufficient cluster resources.'];
        }

        $nodeCount = $selectedNodes->count();
        $job->update([
            'total_tasks' => $totalItems,
            'status' => DistributedJob::STATUS_RUNNING,
            'started_at' => now(),
        ]);

        $taskIndex = 0;
        foreach ($taskItems as $item) {
            $assignedNode = $selectedNodes[$taskIndex % $nodeCount];
            $task = JobTask::create([
                'distributed_job_id' => $job->id,
                'node_id' => $assignedNode->id,
                'task_index' => $taskIndex++,
                'command' => is_string($item) ? $item : ($item['command'] ?? $job->raw_command),
                'input_data' => is_array($item) ? json_encode($item) : null,
                'status' => JobTask::STATUS_QUEUED,
            ]);

            $this->executeTaskOnNodeAsync($task, $assignedNode);
        }

        return ['status' => 'dispatched', 'tasks_count' => $totalItems, 'nodes_used' => $nodeCount];
    }

    /**
     * Executes a single task on a selected node via HTTP API.
     *
     * Returns an array on success; on failure it returns the JobTask
     * from handleTaskFailureAndRetry() (re-queued on an alternate node
     * or marked failed) — the union return type is deliberate. A
     * previous version declared only `array` here, so EVERY task
     * failure crashed with a TypeError instead of failing over.
     */
    public function executeTaskOnNode(JobTask $task, Node $node): array|JobTask
    {
        $task->update([
            'status' => JobTask::STATUS_RUNNING,
            'started_at' => now(),
        ]);

        $node->increment('active_jobs_count');

        $baseUrl = rtrim($node->base_url, '/');
        $endpoint = $baseUrl . '/api/jobs/execute-task';
        $token = $node->clusterToken();

        $payload = [
            'task_uuid' => $task->task_uuid,
            'job_uuid' => $task->job ? $task->job->job_uuid : 'direct',
            'command' => $task->command,
            'runtime' => $task->job ? $task->job->payload_type : 'shell',
            'input_data' => $task->input_data ? json_decode($task->input_data, true) : null,
            'timeout' => 120,
        ];

        $t0 = microtime(true);
        try {
            $response = Node::secureHttp()->timeout(130)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'X-EcoHost-Token' => $token,
                    'X-Node-Token' => $token,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post($endpoint, $payload);

            $elapsedMs = round((microtime(true) - $t0) * 1000, 2);
            $node->decrement('active_jobs_count');

            if ($response->successful()) {
                $resData = $response->json();
                $exitCode = (int) ($resData['exit_code'] ?? 0);
                $stdout = $resData['stdout'] ?? '';
                $stderr = $resData['stderr'] ?? '';
                $outputData = $resData['output_data'] ?? null;

                $taskStatus = ($exitCode === 0) ? JobTask::STATUS_COMPLETED : JobTask::STATUS_FAILED;

                $task->update([
                    'status' => $taskStatus,
                    'exit_code' => $exitCode,
                    'output_data' => $stdout . ($outputData ? "\n" . json_encode($outputData) : ''),
                    'error_data' => $stderr,
                    'execution_time_ms' => $elapsedMs,
                    'completed_at' => now(),
                ]);

                $this->checkAndAggregateJobCompletion($task->job);

                return ['status' => 'success', 'exit_code' => $exitCode, 'stdout' => $stdout];
            } else {
                throw new \Exception("Node returned HTTP " . $response->status() . ": " . $response->body());
            }

        } catch (\Throwable $e) {
            $node->decrement('active_jobs_count');
            Log::warning("Task execution failed on Node {$node->id} ({$node->name}): {$e->getMessage()}");

            // Attempt automatic failover recovery
            return $this->handleTaskFailureAndRetry($task, $node, $e->getMessage());
        }
    }

    /**
     * Executes task asynchronously or triggers immediate dispatch.
     */
    protected function executeTaskOnNodeAsync(JobTask $task, Node $node): void
    {
        // Execute synchronously in current thread or dispatch to queue
        try {
            $this->executeTaskOnNode($task, $node);
        } catch (\Throwable $e) {
            Log::error("Async task trigger error: " . $e->getMessage());
        }
    }

    /**
     * Handles task failure with automatic failover to the next healthy node.
     */
    public function handleTaskFailureAndRetry(JobTask $task, $failedNode = null, string $error = ''): JobTask|array
    {
        if (is_string($failedNode) && empty($error)) {
            $error = $failedNode;
            $failedNode = $task->node ?? Node::find($task->node_id);
        }
        if (!$failedNode instanceof Node) {
            $failedNode = $task->node ?? Node::find($task->node_id);
        }
        $failedNodeName = $failedNode ? $failedNode->name : 'Node';
        $failedNodeId = $failedNode ? $failedNode->id : 0;

        $maxRetries = 2;
        $currentRetries = $task->retry_count ?: 0;

        if ($currentRetries < $maxRetries) {
            $task->increment('retry_count');
            $task->update([
                'status' => JobTask::STATUS_RETRYING,
                'error_data' => "Failed on {$failedNodeName}: {$error}. Retrying...",
            ]);

            // Select an alternate healthy node
            $workload = [
                'required_ram_mb' => $task->job ? $task->job->required_ram_mb : 128,
                'required_cpu' => $task->job ? $task->job->required_cpu : 1.0,
            ];

            $altNode = Node::where('id', '!=', $failedNodeId)
                ->whereIn('status', [Node::STATUS_ACTIVE, Node::STATUS_AVAILABLE])
                ->where('is_cordoned', false)
                ->get()
                ->filter(fn(Node $n) => $n->isUsableForJobs())
                ->first();

            if ($altNode) {
                Log::info("Recovering task {$task->task_uuid}: Failing over from Node {$failedNodeId} to Node {$altNode->id}");
                $task->update([
                    'node_id' => $altNode->id,
                    'status' => JobTask::STATUS_QUEUED,
                ]);
                return $task->fresh();
            }
        }

        $task->update([
            'status' => JobTask::STATUS_FAILED,
            'error_data' => "Failed after {$currentRetries} retries: {$error}",
            'completed_at' => now(),
        ]);

        if ($task->job) {
            $this->checkAndAggregateJobCompletion($task->job);
        }

        return $task->fresh();
    }

    /**
     * Checks if all tasks for a DistributedJob are complete and aggregates results.
     */
    public function checkAndAggregateJobCompletion(?DistributedJob $job): void
    {
        if (!$job) {
            return;
        }

        $job->refresh();
        $tasks = $job->tasks;
        $total = $tasks->count();
        $completed = $tasks->where('status', JobTask::STATUS_COMPLETED)->count();
        $failed = $tasks->where('status', JobTask::STATUS_FAILED)->count();

        $job->update([
            'completed_tasks' => $completed,
            'failed_tasks' => $failed,
        ]);

        if (($completed + $failed) >= $total && $total > 0) {
            $results = [];
            foreach ($tasks->sortBy('task_index') as $t) {
                $results[] = [
                    'task_index' => $t->task_index,
                    'node' => $t->node ? $t->node->name : 'unassigned',
                    'status' => $t->status,
                    'exit_code' => $t->exit_code,
                    'execution_time_ms' => $t->execution_time_ms,
                    'output' => $t->output_data,
                    'error' => $t->error_data,
                ];
            }

            $overallStatus = ($failed === 0) ? DistributedJob::STATUS_COMPLETED : ($completed > 0 ? 'partially_completed' : DistributedJob::STATUS_FAILED);

            $job->update([
                'status' => $overallStatus,
                'aggregated_result' => $results,
                'completed_at' => now(),
            ]);

            Log::info("DistributedJob {$job->job_uuid} finished with status: {$overallStatus} ({$completed}/{$total} successful)");
        }
    }

    /**
     * R7 — the queued-task consumer.
     *
     * Before this existed, NOTHING re-executed a QUEUED JobTask:
     * planAndScheduleJob()'s user-branch creates the job and its tasks
     * as QUEUED and returns, and handleTaskFailureAndRetry() re-queues
     * a failed task onto an alternate node and returns. Those tasks
     * sat QUEUED forever and checkAndAggregateJobCompletion() never
     * finished their jobs (it only counts completed/failed tasks).
     *
     * This consumer closes that loop. Run it every minute from the
     * scheduler (ecohost:consume-queued-tasks): it picks the oldest
     * QUEUED tasks, (re-)assigns a usable node when the task has none
     * or its node went unusable, executes via executeTaskOnNode(), and
     * marks the parent job RUNNING when its first task starts. Tasks
     * with no usable node anywhere are left QUEUED and counted, never
     * failed — the cluster may gain a node later.
     *
     * $minAgeSeconds keeps the consumer from racing a dispatch that
     * has only just created its tasks. $limit bounds one run.
     *
     * @return array{processed: int, executed: int, failed: int, requeued: int, skipped_no_node: int}
     */
    public function consumeQueuedTasks(int $limit = 10, int $minAgeSeconds = 30): array
    {
        $counts = [
            'processed' => 0,
            'executed' => 0,
            'failed' => 0,
            'requeued' => 0,
            'skipped_no_node' => 0,
        ];

        $tasks = JobTask::where('status', JobTask::STATUS_QUEUED)
            ->where('created_at', '<=', now()->subSeconds($minAgeSeconds))
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        foreach ($tasks as $task) {
            $counts['processed']++;

            // Another consumer run (or a dispatch) may have picked
            // this task up since the query ran — re-check first.
            $task->refresh();
            if ($task->status !== JobTask::STATUS_QUEUED) {
                continue;
            }

            $job = $task->job;

            $node = $task->node_id ? Node::find($task->node_id) : null;
            if (! $node || ! $node->isUsableForJobs()) {
                $workload = [
                    'required_ram_mb' => $job?->required_ram_mb ?: 256,
                    'required_cpu' => $job?->required_cpu ?: 1.0,
                    'target_os' => $job?->target_os,
                    'target_tags' => $job?->target_tags,
                    'required_runtime' => ($job?->payload_type === 'python') ? 'python' : 'shell',
                ];
                $node = $this->selectOptimalNode($workload);
                if ($node) {
                    $task->update(['node_id' => $node->id]);
                }
            }

            if (! $node || ! $node->isUsableForJobs()) {
                $counts['skipped_no_node']++;
                continue;
            }

            if ($job && $job->status === DistributedJob::STATUS_QUEUED) {
                $job->update([
                    'status' => DistributedJob::STATUS_RUNNING,
                    'started_at' => now(),
                ]);
            }

            $this->executeTaskOnNode($task, $node);

            $task->refresh();
            match ($task->status) {
                JobTask::STATUS_COMPLETED => $counts['executed']++,
                JobTask::STATUS_FAILED => $counts['failed']++,
                default => $counts['requeued']++,
            };
        }

        return $counts;
    }

    /**
     * Partitions a command or payload into distributed tasks.
     */
    protected function partitionPayload(string $rawCommand, string $payloadType): array
    {
        // If raw command has multiple lines, each line is an independent task
        $lines = array_filter(array_map('trim', explode("\n", $rawCommand)));
        if (count($lines) > 1) {
            return array_values($lines);
        }

        // Check if rawCommand is a JSON array of items
        if (str_starts_with(trim($rawCommand), '[') && str_ends_with(trim($rawCommand), ']')) {
            $decoded = json_decode($rawCommand, true);
            if (is_array($decoded) && !empty($decoded)) {
                return $decoded;
            }
        }

        // Single command default
        return [$rawCommand];
    }
}
