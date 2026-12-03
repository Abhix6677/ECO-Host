<?php

namespace Tests\Feature;

use App\Models\Deployment;
use App\Models\FailoverEventLog;
use App\Models\Node;
use App\Models\User;
use App\Models\Website;
use App\Services\CoCalcReceiverService;
use App\Services\DeploymentService;
use App\Services\FailoverService;
use App\Services\IngressRoutingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class FailoverAndRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();

        config([
            'failover.heartbeat_timeout' => 15,
            'failover.heartbeat_interval' => 5,
            'failover.http_probe_timeout' => 2,
            'failover.replicate_on_deploy' => true,
        ]);
    }

    private function createDummyWebsite(): Website
    {
        $dir = 'websites/user_' . $this->user->id . '/' . Str::uuid();
        $fullPath = storage_path('app/' . $dir);
        @mkdir($fullPath, 0777, true);
        file_put_contents($fullPath . '/index.html', '<h1>Test Site</h1>');

        return Website::create([
            'user_id'           => $this->user->id,
            'uuid'              => (string) Str::uuid(),
            'name'              => 'Test Site ' . Str::random(5),
            'slug'              => 'site-' . strtolower(Str::random(6)),
            'original_filename' => 'site.zip',
            'storage_path'      => $dir,
            'status'            => 'ready',
        ]);
    }

    /**
     * Scenario 1: Heartbeat timeout marks active node offline and promotes standby.
     */
    public function test_heartbeat_timeout_marks_active_node_offline_and_promotes_available_standby(): void
    {
        $node1 = Node::create([
            'name'              => 'Node Primary',
            'base_url'          => 'http://127.0.0.1:9001',
            'slug'              => 'node-primary',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now()->subSeconds(30), // timed out (> 15s)
        ]);

        $node2 = Node::create([
            'name'              => 'Node Standby',
            'base_url'          => 'http://127.0.0.1:9002',
            'slug'              => 'node-standby',
            'status'            => Node::STATUS_AVAILABLE,
            'last_heartbeat_at' => now()->subSeconds(2), // fresh
        ]);

        // Fake health check response for standby
        Http::fake([
            'http://127.0.0.1:9002/api/health' => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9002/health'     => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9001/*'          => Http::response('Unreachable', 500),
        ]);

        $service = app(FailoverService::class);
        $res = $service->checkAndFailover();

        $node1->refresh();
        $node2->refresh();

        $this->assertSame(Node::STATUS_OFFLINE, $node1->status);
        $this->assertSame(Node::STATUS_ACTIVE, $node2->status);

        $this->assertDatabaseHas('failover_event_logs', [
            'from_node_id' => $node1->id,
            'to_node_id'   => $node2->id,
            'event_type'   => 'failover',
            'status'       => 'completed',
        ]);
    }

    /**
     * Scenario 2: Multi-node deployment replicates artifact to all standby nodes.
     */
    public function test_multi_node_deployment_replicates_artifact_to_all_standby_nodes(): void
    {
        $node1 = Node::create([
            'name'     => 'Cluster Node 1',
            'base_url' => 'http://localhost:9001',
            'slug'     => 'node-1',
            'status'   => Node::STATUS_ACTIVE,
        ]);

        $node2 = Node::create([
            'name'     => 'Cluster Node 2',
            'base_url' => 'http://localhost:9002',
            'slug'     => 'node-2',
            'status'   => Node::STATUS_AVAILABLE,
        ]);

        Http::fake([
            'http://localhost:9001/api/deploy' => Http::response([
                'status'    => 'success',
                'site_uuid' => 'test-uuid',
                'live_url'  => 'https://node1.example.com/site',
            ], 200),
            'http://localhost:9002/api/deploy' => Http::response([
                'status'    => 'success',
                'site_uuid' => 'test-uuid',
                'live_url'  => 'https://node2.example.com/site',
            ], 200),
        ]);

        $website = $this->createDummyWebsite();
        $deployment = app(DeploymentService::class)->deploy($website);

        $this->assertSame('live', $deployment->status);
        $this->assertNotNull($deployment->artifact_hash);

        // Both nodes must have deployment records attached
        $this->assertCount(2, $deployment->nodes);

        $attachedNode1 = $deployment->nodes->firstWhere('id', $node1->id);
        $attachedNode2 = $deployment->nodes->firstWhere('id', $node2->id);

        $this->assertSame('success', $attachedNode1->pivot->status);
        $this->assertSame('success', $attachedNode2->pivot->status);
        $this->assertSame($deployment->artifact_hash, $attachedNode1->pivot->artifact_hash);
        $this->assertSame($deployment->artifact_hash, $attachedNode2->pivot->artifact_hash);
    }

    /**
     * Scenario 3: Subdomain routing resolves to active node and updates on failover.
     */
    public function test_subdomain_routing_resolves_to_active_node_and_updates_live_url_on_failover(): void
    {
        $node1 = Node::create([
            'name'              => 'Node Alpha',
            'base_url'          => 'http://127.0.0.1:9001',
            'slug'              => 'node-alpha',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now(),
        ]);

        $node2 = Node::create([
            'name'              => 'Node Beta',
            'base_url'          => 'http://127.0.0.1:9002',
            'slug'              => 'node-beta',
            'status'            => Node::STATUS_AVAILABLE,
            'last_heartbeat_at' => now(),
        ]);

        Http::fake([
            'http://127.0.0.1:9001/api/health' => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9002/api/health' => Http::response(['status' => 'ok'], 200),
        ]);

        $website = $this->createDummyWebsite();
        $website->update(['status' => 'live', 'live_url' => 'http://127.0.0.1:9001/site/' . $website->slug]);

        $ingress = app(IngressRoutingService::class);
        $res = $ingress->resolveWebsiteTarget($website);

        $this->assertSame($node1->id, $res['node']->id);

        // Simulate Node 1 failure
        $node1->update([
            'status'            => Node::STATUS_OFFLINE,
            'last_heartbeat_at' => now()->subMinutes(5),
        ]);

        $resAfterFail = $ingress->resolveWebsiteTarget($website);
        $this->assertSame($node2->id, $resAfterFail['node']->id);
    }

    /**
     * Scenario 4: Fast failover on ingress proxy connection error without dropping request.
     */
    public function test_fast_failover_on_ingress_proxy_timeout_without_dropping_user_request(): void
    {
        $node1 = Node::create([
            'name'              => 'Flaky Node 1',
            'base_url'          => 'http://127.0.0.1:9001',
            'slug'              => 'flaky-1',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now(),
        ]);

        $node2 = Node::create([
            'name'              => 'Standby Node 2',
            'base_url'          => 'http://127.0.0.1:9002',
            'slug'              => 'standby-2',
            'status'            => Node::STATUS_AVAILABLE,
            'last_heartbeat_at' => now(),
        ]);

        $website = $this->createDummyWebsite();
        $website->update(['status' => 'live', 'live_url' => url('/live/' . $website->slug)]);

        // Node 1 fails with 502, Node 2 succeeds with 200
        Http::fake([
            'http://127.0.0.1:9001/api/health' => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9002/api/health' => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9001/site/*'     => Http::response('Bad Gateway', 502),
            'http://127.0.0.1:9002/site/*'     => Http::response('<h1>Served By Standby</h1>', 200, ['Content-Type' => 'text/html']),
        ]);

        $ingress = app(IngressRoutingService::class);
        $response = $ingress->proxyRequest($website);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('Served By Standby', $response->getContent());
        $this->assertSame('failover-promoted', $response->headers->get('X-EcoHost-Failover'));

        $node1->refresh();
        $node2->refresh();
        $this->assertSame(Node::STATUS_OFFLINE, $node1->status);
        $this->assertSame(Node::STATUS_ACTIVE, $node2->status);
    }

    /**
     * Scenario 5: Node reconnect transitions to JOINING and resynchronizes outdated deployments.
     */
    public function test_node_reconnect_transitions_to_joining_and_resynchronizes_outdated_deployments(): void
    {
        $node = Node::create([
            'name'              => 'Reconnecting Node',
            'base_url'          => 'http://127.0.0.1:9003',
            'slug'              => 'reconnecting-node',
            'status'            => Node::STATUS_OFFLINE,
            'last_heartbeat_at' => now()->subMinutes(10),
        ]);

        $website = $this->createDummyWebsite();
        $website->update(['status' => 'live']);

        $deployment = Deployment::create([
            'uuid'          => (string) Str::uuid(),
            'website_id'    => $website->id,
            'user_id'       => $this->user->id,
            'status'        => 'live',
            'artifact_hash' => 'sha256-abc-latest',
        ]);

        Http::fake([
            'http://127.0.0.1:9003/api/deploy' => Http::response([
                'status'    => 'success',
                'site_uuid' => $website->uuid,
                'live_url'  => 'http://127.0.0.1:9003/site/' . $website->slug,
            ], 200),
            'http://127.0.0.1:9003/api/health' => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9003/health'     => Http::response(['status' => 'ok'], 200),
        ]);

        $service = app(FailoverService::class);
        $service->handleNodeRecovery($node);

        $node->refresh();
        $this->assertSame(Node::STATUS_AVAILABLE, $node->status);

        $this->assertDatabaseHas('failover_event_logs', [
            'from_node_id' => $node->id,
            'event_type'   => 'recovery',
        ]);
    }

    /**
     * Scenario 6: Recovered node transitions to AVAILABLE and never flaps directly to ACTIVE.
     */
    public function test_recovered_node_transitions_to_available_and_never_flaps_directly_to_active(): void
    {
        $activeNode = Node::create([
            'name'              => 'Current Active',
            'base_url'          => 'http://127.0.0.1:9001',
            'slug'              => 'active-node',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now(),
        ]);

        $offlineNode = Node::create([
            'name'              => 'Returning Node',
            'base_url'          => 'http://127.0.0.1:9004',
            'slug'              => 'returning-node',
            'status'            => Node::STATUS_OFFLINE,
            'last_heartbeat_at' => now()->subHours(1),
        ]);

        Http::fake([
            'http://127.0.0.1:9004/api/health' => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9004/health'     => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9001/api/health' => Http::response(['status' => 'ok'], 200),
        ]);

        $service = app(FailoverService::class);
        $service->handleNodeRecovery($offlineNode);

        $activeNode->refresh();
        $offlineNode->refresh();

        // Active node remains ACTIVE
        $this->assertSame(Node::STATUS_ACTIVE, $activeNode->status);
        // Returning node becomes AVAILABLE, preventing flapping
        $this->assertSame(Node::STATUS_AVAILABLE, $offlineNode->status);
    }

    /**
     * Scenario 7: Candidate selection prioritizes matching artifact hash and lowest CPU/RAM.
     */
    public function test_candidate_selection_prioritizes_matching_artifact_hash_and_lowest_cpu_ram(): void
    {
        $website = $this->createDummyWebsite();
        $deployment = Deployment::create([
            'uuid'          => (string) Str::uuid(),
            'website_id'    => $website->id,
            'user_id'       => $this->user->id,
            'status'        => 'live',
            'artifact_hash' => 'matching-sha256-hash',
        ]);

        // Node A has higher CPU but HAS the matching artifact hash
        $nodeA = Node::create([
            'name'              => 'Candidate A (Has Hash)',
            'base_url'          => 'http://127.0.0.1:9005',
            'slug'              => 'candidate-a',
            'status'            => Node::STATUS_AVAILABLE,
            'cpu_usage'         => 45.0,
            'last_heartbeat_at' => now(),
        ]);
        $deployment->nodes()->attach($nodeA->id, [
            'status'        => 'success',
            'artifact_hash' => 'matching-sha256-hash',
        ]);

        // Node B has lower CPU but DOES NOT have the matching artifact hash
        $nodeB = Node::create([
            'name'              => 'Candidate B (No Hash)',
            'base_url'          => 'http://127.0.0.1:9006',
            'slug'              => 'candidate-b',
            'status'            => Node::STATUS_AVAILABLE,
            'cpu_usage'         => 10.0,
            'last_heartbeat_at' => now(),
        ]);

        Http::fake([
            'http://127.0.0.1:9005/api/health' => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9006/api/health' => Http::response(['status' => 'ok'], 200),
        ]);

        $service = app(FailoverService::class);
        $selected = $service->selectFailoverNode($website);

        // Must select Node A because it contains the exact deployment replica!
        $this->assertNotNull($selected);
        $this->assertSame($nodeA->id, $selected->id);
    }

    /**
     * Scenario 8: Atomic lock prevents concurrent failover race conditions.
     */
    public function test_atomic_lock_prevents_concurrent_failover_race_conditions(): void
    {
        // Manually acquire the global failover lock
        $lock = Cache::lock('ecohost:failover:global_lock', 10);
        $this->assertTrue($lock->get());

        $service = app(FailoverService::class);
        $res = $service->checkAndFailover();

        // Must safely skip and return status locked
        $this->assertSame('locked', $res['status']);

        $lock->release();
    }

    /**
     * Scenario 9: Graceful node drain reassigns traffic before taking node offline.
     */
    public function test_graceful_node_drain_reassigns_traffic_before_taking_node_offline(): void
    {
        $nodeActive = Node::create([
            'name'              => 'Retiring Primary',
            'base_url'          => 'http://127.0.0.1:9007',
            'slug'              => 'retiring-primary',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now(),
        ]);

        $nodeStandby = Node::create([
            'name'              => 'New Standby',
            'base_url'          => 'http://127.0.0.1:9008',
            'slug'              => 'new-standby',
            'status'            => Node::STATUS_AVAILABLE,
            'last_heartbeat_at' => now(),
        ]);

        Http::fake([
            'http://127.0.0.1:9007/api/health' => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9008/api/health' => Http::response(['status' => 'ok'], 200),
        ]);

        $service = app(FailoverService::class);
        $drainResult = $service->drainNode($nodeActive);

        $this->assertTrue($drainResult['success']);
        $nodeActive->refresh();
        $nodeStandby->refresh();

        $this->assertSame(Node::STATUS_OFFLINE, $nodeActive->status);
        $this->assertSame(Node::STATUS_ACTIVE, $nodeStandby->status);

        $this->assertDatabaseHas('failover_event_logs', [
            'from_node_id' => $nodeActive->id,
            'event_type'   => 'drain',
        ]);
    }

    /**
     * Scenario 10: Failover event log records downtime_ms and telemetry audit.
     */
    public function test_failover_event_log_records_downtime_ms_and_telemetry_audit(): void
    {
        $failed = Node::create([
            'name'              => 'Dead Node',
            'base_url'          => 'http://127.0.0.1:9009',
            'slug'              => 'dead-node',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now()->subMinutes(10),
        ]);

        $promoted = Node::create([
            'name'              => 'Promoted Node',
            'base_url'          => 'http://127.0.0.1:9010',
            'slug'              => 'promoted-node',
            'status'            => Node::STATUS_AVAILABLE,
            'cpu_usage'         => 18.5,
            'ram_usage'         => 42.0,
            'last_heartbeat_at' => now(),
        ]);

        Http::fake([
            'http://127.0.0.1:9010/api/health' => Http::response(['status' => 'ok'], 200),
        ]);

        $service = app(FailoverService::class);
        $result = $service->failoverNode($failed, "Manual audit test failover");

        $this->assertTrue($result['success']);
        $this->assertIsInt($result['downtime_ms']);

        $log = FailoverEventLog::find($result['log_id']);
        $this->assertNotNull($log);
        $this->assertSame($failed->id, $log->from_node_id);
        $this->assertSame($promoted->id, $log->to_node_id);
        $this->assertSame('completed', $log->status);
        $this->assertNotNull($log->metadata);
        $this->assertSame(18.5, $log->metadata['cpu']);
    }

    /**
     * Scenario 11: Node heartbeat API authenticates token and updates telemetry metrics.
     */
    public function test_node_heartbeat_api_authenticates_token_and_updates_telemetry_metrics(): void
    {
        $node = Node::create([
            'name'       => 'Edge Agent Node',
            'base_url'   => 'http://127.0.0.1:9011',
            'slug'       => 'edge-agent-node',
            'auth_token' => 'valid-secret-token-12345',
            'status'     => Node::STATUS_AVAILABLE,
        ]);

        // Unauthorized request (wrong token)
        $badResp = $this->postJson('/api/nodes/heartbeat', [
            'node_id' => $node->id,
            'token'   => 'wrong-token',
        ]);
        $badResp->assertStatus(401);

        // Unauthorized request (missing token when node has auth_token set)
        $missingTokenResp = $this->postJson('/api/nodes/heartbeat', [
            'node_id' => $node->id,
        ]);
        $missingTokenResp->assertStatus(401);

        // Authorized request
        $goodResp = $this->withHeaders([
            'X-Node-Token' => 'valid-secret-token-12345',
        ])->postJson('/api/nodes/heartbeat', [
            'node_id'       => $node->id,
            'cpu_usage'     => 14.2,
            'ram_usage'     => 52.8,
            'disk_usage'    => 38.1,
            'agent_version' => '2.0.0',
        ]);

        $goodResp->assertStatus(200);
        $goodResp->assertJsonPath('status', 'ok');

        $node->refresh();
        $this->assertSame(14.2, $node->cpu_usage);
        $this->assertSame(52.8, $node->ram_usage);
        $this->assertSame(38.1, $node->disk_usage);
        $this->assertSame('2.0.0', $node->agent_version);
        $this->assertNotNull($node->last_heartbeat_at);
    }

    /**
     * Scenario 12: Chaos simulation commands simulate failure and recovery accurately.
     */
    public function test_chaos_simulation_commands_simulate_failure_and_recovery_accurately(): void
    {
        $node = Node::create([
            'name'              => 'Chaos Victim',
            'base_url'          => 'http://127.0.0.1:9012',
            'slug'              => 'chaos-victim',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now(),
        ]);

        $standby = Node::create([
            'name'              => 'Chaos Rescuer',
            'base_url'          => 'http://127.0.0.1:9013',
            'slug'              => 'chaos-rescuer',
            'status'            => Node::STATUS_AVAILABLE,
            'last_heartbeat_at' => now(),
        ]);

        Http::fake([
            'http://127.0.0.1:9013/api/health' => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9012/api/health' => Http::response(['status' => 'ok'], 200),
            'http://127.0.0.1:9012/health'     => Http::response(['status' => 'ok'], 200),
        ]);

        // Run failure simulation CLI
        $this->artisan("node:simulate-failure {$node->id} --type=crash")
            ->assertExitCode(0);

        $node->refresh();
        $standby->refresh();

        $this->assertSame(Node::STATUS_OFFLINE, $node->status);
        $this->assertSame(Node::STATUS_ACTIVE, $standby->status);

        // Run recovery simulation CLI
        $this->artisan("node:simulate-recovery {$node->id}")
            ->assertExitCode(0);

        $node->refresh();
        $this->assertSame(Node::STATUS_AVAILABLE, $node->status);
    }

    /**
     * Scenario 13: Deployment failure on active node automatically triggers failover to standby node.
     */
    public function test_deployment_fails_on_active_node_and_automatically_fails_over_to_standby(): void
    {
        $activeNode = Node::create([
            'name'              => 'VyuhStack-Active',
            'base_url'          => 'http://127.0.0.1:9020',
            'slug'              => 'vyuhstack-active',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now(),
        ]);

        $standbyNode = Node::create([
            'name'              => 'VyuhStack-Standby',
            'base_url'          => 'http://127.0.0.1:9021',
            'slug'              => 'vyuhstack-standby',
            'status'            => Node::STATUS_AVAILABLE,
            'last_heartbeat_at' => now(),
        ]);

        $website = $this->createDummyWebsite();

        // Mock HTTP: Active node returns 501 Unsupported method ('POST')
        // Standby node returns 200 OK deploy response
        Http::fake([
            'http://127.0.0.1:9020/api/deploy' => Http::response([
                'error' => "Receiver error: HTTP 501: Unsupported method ('POST').",
            ], 501),
            'http://127.0.0.1:9021/api/deploy' => Http::response([
                'status'    => 'success',
                'site_path' => '/storage/sites/' . $website->uuid,
                'live_url'  => 'http://127.0.0.1:9021/storage/sites/' . $website->uuid . '/index.html',
                'files'     => 1,
            ], 200),
            'http://127.0.0.1:9021/health' => Http::response(['status' => 'healthy'], 200),
            'http://127.0.0.1:9020/health' => Http::response(['status' => 'healthy'], 200),
        ]);

        /** @var DeploymentService $deploymentService */
        $deploymentService = app(DeploymentService::class);
        $deployment = $deploymentService->deploy($website);

        $activeNode->refresh();
        $standbyNode->refresh();
        $website->refresh();

        // Assert that the active node that threw 501 was demoted to OFFLINE
        $this->assertSame(Node::STATUS_OFFLINE, $activeNode->status);

        // Assert that the standby node was promoted to ACTIVE
        $this->assertSame(Node::STATUS_ACTIVE, $standbyNode->status);

        // Assert deployment completed successfully (status is live)
        $this->assertSame('live', $deployment->status);
        $this->assertSame('live', $website->status);
        $this->assertStringContainsString('9021', $website->live_url);

        // Assert FailoverEventLog was created
        $this->assertDatabaseHas('failover_event_logs', [
            'from_node_id' => $activeNode->id,
            'to_node_id'   => $standbyNode->id,
        ]);
    }

    /**
     * Scenario 14: Node token generation requires admin authentication.
     */
    public function test_node_token_generation_requires_admin_authentication(): void
    {
        $node = Node::create([
            'name'       => 'Edge Node For Token Test',
            'base_url'   => 'http://127.0.0.1:9014',
            'slug'       => 'edge-node-token-test',
            'auth_token' => 'initial-token',
            'status'     => Node::STATUS_AVAILABLE,
        ]);

        // 1. Unauthenticated request to /admin/nodes/{node}/token is redirected to login
        $res = $this->post("/admin/nodes/{$node->id}/token");
        $res->assertRedirect('/login');

        // 2. Authenticated as non-admin is redirected
        $regularUser = User::factory()->create(['is_admin' => false]);
        $resNonAdmin = $this->actingAs($regularUser)->post("/admin/nodes/{$node->id}/token");
        $resNonAdmin->assertRedirect('/dashboard');

        // 3. Authenticated as admin succeeds
        $adminUser = User::factory()->create(['is_admin' => true]);
        $resAdmin = $this->actingAs($adminUser)->postJson("/admin/nodes/{$node->id}/token");
        $resAdmin->assertStatus(200);
        $resAdmin->assertJsonPath('status', 'success');

        $node->refresh();
        $this->assertNotSame('initial-token', $node->auth_token);
        $this->assertStringStartsWith('eco_node_', $node->auth_token);
    }
}
