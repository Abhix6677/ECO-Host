<?php

namespace Tests\Feature;

use App\Models\Deployment;
use App\Models\Node;
use App\Models\NodeCleanupTask;
use App\Models\User;
use App\Models\Website;
use App\Services\WebsiteDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class DistributedWebsiteDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.cocalc.receiver_url' => 'http://127.0.0.1:9000',
            'services.cocalc.secret_key'   => 'test_secret_token_2026',
        ]);
    }

    public function test_multi_node_deletion_targets_all_active_standby_and_deployment_nodes(): void
    {
        $user = User::factory()->create();

        $node1 = Node::create([
            'name'       => 'Node Alpha (Active)',
            'slug'       => 'node-alpha',
            'base_url'   => 'http://node1.ecohost.local:9000',
            'status'     => Node::STATUS_ACTIVE,
            'auth_token' => 'token_alpha',
        ]);

        $node2 = Node::create([
            'name'       => 'Node Beta (Standby)',
            'slug'       => 'node-beta',
            'base_url'   => 'http://node2.ecohost.local:9000',
            'status'     => Node::STATUS_AVAILABLE,
            'auth_token' => 'token_beta',
        ]);

        $node3 = Node::create([
            'name'       => 'Node Gamma (Historical)',
            'slug'       => 'node-gamma',
            'base_url'   => 'http://node3.ecohost.local:9000',
            'status'     => Node::STATUS_BACKUP,
            'auth_token' => 'token_gamma',
        ]);

        $website = Website::create([
            'uuid'              => (string) Str::uuid(),
            'user_id'           => $user->id,
            'name'              => 'Multi-Node Site',
            'slug'              => 'multi-node-site',
            'original_filename' => 'multi_site.zip',
            'storage_path'      => 'websites/user_' . $user->id . '/test-uuid',
            'status'            => 'live',
        ]);

        $deployment = Deployment::create([
            'uuid'          => (string) Str::uuid(),
            'website_id'    => $website->id,
            'user_id'       => $user->id,
            'status'        => 'live',
            'artifact_hash' => 'dummy_hash',
        ]);

        // Attach deployment to nodes
        $deployment->nodes()->attach([
            $node1->id => ['status' => 'success'],
            $node3->id => ['status' => 'success'],
        ]);

        // Create local storage file and log file to verify master cleanup
        $localDir = storage_path('app/' . $website->storage_path);
        @mkdir($localDir, 0755, true);
        file_put_contents($localDir . '/index.html', '<h1>Hello Multi Node</h1>');

        $logDir = storage_path('app/site_logs');
        @mkdir($logDir, 0755, true);
        $logFile = $logDir . '/' . $website->uuid . '.log';
        file_put_contents($logFile, 'Sample log entry');

        Http::fake([
            'http://node1.ecohost.local:9000/api/site/*' => Http::response([
                'status'        => 'success',
                'message'       => 'Deleted site on node 1',
                'freed_bytes'   => 500000,
                'deleted_paths' => ['/home/user/websites/public_sites/' . $website->uuid],
                'stopped_pids'  => [1011],
            ], 200),
            'http://node2.ecohost.local:9000/api/site/*' => Http::response([
                'status'        => 'success',
                'message'       => 'Deleted site on node 2',
                'freed_bytes'   => 500000,
                'deleted_paths' => ['/home/user/websites/public_sites/' . $website->uuid],
                'stopped_pids'  => [],
            ], 200),
            'http://node3.ecohost.local:9000/api/site/*' => Http::response([
                'status'        => 'success',
                'message'       => 'Deleted site on node 3',
                'freed_bytes'   => 500000,
                'deleted_paths' => ['/home/user/websites/public_sites/' . $website->uuid],
                'stopped_pids'  => [],
            ], 200),
            'http://127.0.0.1:9000/api/site/*' => Http::response([
                'status'        => 'success',
                'message'       => 'Deleted site on default receiver',
                'freed_bytes'   => 0,
                'deleted_paths' => [],
                'stopped_pids'  => [],
            ], 200),
        ]);

        // User deletes website
        $response = $this->actingAs($user)->delete("/websites/{$website->id}");
        $response->assertRedirect('/websites');
        $response->assertSessionHas('success');

        // Verify website is deleted from DB
        $this->assertDatabaseMissing('websites', ['id' => $website->id]);

        // Verify all 3 custom nodes + default receiver received HTTP DELETE
        Http::assertSent(fn ($req) => str_starts_with($req->url(), 'http://node1.ecohost.local:9000/api/site/' . $website->uuid) && $req->method() === 'DELETE');
        Http::assertSent(fn ($req) => str_starts_with($req->url(), 'http://node2.ecohost.local:9000/api/site/' . $website->uuid) && $req->method() === 'DELETE');
        Http::assertSent(fn ($req) => str_starts_with($req->url(), 'http://node3.ecohost.local:9000/api/site/' . $website->uuid) && $req->method() === 'DELETE');

        // Verify tombstones were recorded and marked completed
        $tasks = NodeCleanupTask::where('site_uuid', $website->uuid)->get();
        $this->assertGreaterThanOrEqual(3, $tasks->count());
        foreach ($tasks as $task) {
            $this->assertEquals(NodeCleanupTask::STATUS_COMPLETED, $task->status);
        }

        // Verify master files were removed
        $this->assertDirectoryDoesNotExist($localDir);
        $this->assertFileDoesNotExist($logFile);
    }

    public function test_offline_node_retains_pending_tombstone_and_recovers_on_heartbeat(): void
    {
        $user = User::factory()->create();

        // Node that is offline during deletion
        $offlineNode = Node::create([
            'name'       => 'Offline Worker Node',
            'slug'       => 'offline-worker-node',
            'base_url'   => 'http://offline-node.ecohost.local:9000',
            'status'     => Node::STATUS_OFFLINE,
            'auth_token' => 'offline_secret_token',
        ]);

        $website = Website::create([
            'uuid'              => (string) Str::uuid(),
            'user_id'           => $user->id,
            'name'              => 'Offline Recovery Site',
            'slug'              => 'offline-recovery-site',
            'original_filename' => 'offline_site.zip',
            'storage_path'      => 'websites/user_' . $user->id . '/offline-uuid',
            'status'            => 'live',
        ]);

        // Node is unreachable during deletion, then recovers on heartbeat
        Http::fake([
            'http://offline-node.ecohost.local:9000/*' => Http::sequence()
                ->push(['error' => 'Connection timed out'], 504)
                ->push([
                    'status'        => 'success',
                    'message'       => 'Deleted site after node reconnect',
                    'freed_bytes'   => 1048576,
                    'deleted_paths' => ['/home/user/websites/public_sites/' . $website->uuid],
                    'stopped_pids'  => [9999],
                ], 200),
            'http://127.0.0.1:9000/*' => Http::response(['status' => 'success'], 200),
        ]);

        $response = $this->actingAs($user)->delete("/websites/{$website->id}");
        $response->assertRedirect('/websites');

        // Confirm website record is deleted
        $this->assertDatabaseMissing('websites', ['id' => $website->id]);

        // Confirm pending tombstone was created for the offline node
        $pendingTask = NodeCleanupTask::where('site_uuid', $website->uuid)
            ->where('node_id', $offlineNode->id)
            ->first();

        $this->assertNotNull($pendingTask);
        $this->assertEquals(NodeCleanupTask::STATUS_PENDING, $pendingTask->status);
        $this->assertGreaterThanOrEqual(1, $pendingTask->attempts);
        $this->assertNotNull($pendingTask->last_error);

        // Trigger node heartbeat (reconnection)
        $heartbeatResponse = $this->withHeaders([
            'X-Node-Token' => 'offline_secret_token',
        ])->postJson('/api/node/heartbeat', [
            'node_id' => $offlineNode->id,
            'cpu_usage' => 15.0,
            'ram_usage' => 40.0,
        ]);

        $heartbeatResponse->assertStatus(200);

        // Verify that pending tombstone was automatically executed and completed
        $pendingTask->refresh();
        $this->assertEquals(NodeCleanupTask::STATUS_COMPLETED, $pendingTask->status);
        $this->assertNotNull($pendingTask->cleaned_at);
        $this->assertEquals(1048576, $pendingTask->cleanup_details['freed_bytes']);
    }

    public function test_artisan_nodes_cleanup_pending_retries_and_completes_tombstones(): void
    {
        $user = User::factory()->create();

        $node = Node::create([
            'name'       => 'Edge Node 5',
            'slug'       => 'edge-node-5',
            'base_url'   => 'http://edge5.ecohost.local:9000',
            'status'     => Node::STATUS_AVAILABLE,
            'auth_token' => 'edge5_token',
        ]);

        $tombstone = NodeCleanupTask::create([
            'node_id'       => $node->id,
            'node_base_url' => $node->base_url,
            'site_uuid'     => 'test-manual-clean-uuid',
            'site_slug'     => 'test-manual-clean-slug',
            'user_id'       => $user->id,
            'status'        => NodeCleanupTask::STATUS_PENDING,
            'attempts'      => 1,
            'last_error'    => 'Previous connection failure',
        ]);

        Http::fake([
            'http://edge5.ecohost.local:9000/api/site/*' => Http::response([
                'status'        => 'success',
                'message'       => 'Cleaned by artisan',
                'freed_bytes'   => 2097152,
                'deleted_paths' => ['/path/to/site'],
                'stopped_pids'  => [1234],
            ], 200),
        ]);

        $command = new \App\Console\Commands\NodesCleanupPending();
        // Bind input option
        $input = new \Symfony\Component\Console\Input\ArrayInput(['--node' => (string) $node->id], $command->getDefinition());
        $output = new \Symfony\Component\Console\Output\BufferedOutput();
        $command->setInput($input);
        $command->setOutput(new \Illuminate\Console\OutputStyle($input, $output));
        $exitCode = $command->handle(app(\App\Services\WebsiteDeletionService::class));
        $this->assertEquals(0, $exitCode);

        $tombstone->refresh();
        $this->assertEquals(NodeCleanupTask::STATUS_COMPLETED, $tombstone->status);
        $this->assertEquals(2097152, $tombstone->cleanup_details['freed_bytes']);
    }

    public function test_unauthorized_user_cannot_delete_website(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $website = Website::create([
            'uuid'              => (string) Str::uuid(),
            'user_id'           => $owner->id,
            'name'              => 'Owner Site',
            'slug'              => 'owner-site',
            'original_filename' => 'owner_site.zip',
            'storage_path'      => 'websites/user_' . $owner->id . '/test-uuid',
            'status'            => 'live',
        ]);

        $response = $this->actingAs($otherUser)->delete("/websites/{$website->id}");
        $response->assertStatus(403);

        $this->assertDatabaseHas('websites', ['id' => $website->id]);
        $this->assertDatabaseMissing('node_cleanup_tasks', ['site_uuid' => $website->uuid]);
    }

    public function test_deletion_propagates_site_key_and_custom_domain_to_nodes_and_tombstones(): void
    {
        $user = User::factory()->create();

        $node = Node::create([
            'name'       => 'Edge Node Domain Test',
            'slug'       => 'edge-domain-test',
            'base_url'   => 'http://edge-domain.ecohost.local:9000',
            'status'     => Node::STATUS_ACTIVE,
            'auth_token' => 'edge_token_domain',
        ]);

        $siteUuid = (string) Str::uuid();
        $website = Website::create([
            'uuid'              => $siteUuid,
            'user_id'           => $user->id,
            'name'              => 'Custom Domain Website',
            'slug'              => 'custom-domain-site',
            'original_filename' => 'site.zip',
            'storage_path'      => 'websites/user_' . $user->id . '/' . $siteUuid,
            'status'            => 'live',
        ]);

        // Dynamically assign custom_domain to test future-proofing
        $website->custom_domain = 'portfolio.abhix.dev';

        Http::fake([
            'http://edge-domain.ecohost.local:9000/api/site/*' => Http::response([
                'status'        => 'success',
                'freed_bytes'   => 4096,
                'deleted_paths' => ['/home/user/websites/public_sites/portfolio.abhix.dev'],
                'stopped_pids'  => [],
            ], 200),
            'http://127.0.0.1:9000/*' => Http::response(['status' => 'success'], 200),
        ]);

        $service = app(WebsiteDeletionService::class);
        $summary = $service->deleteWebsite($website);

        $this->assertTrue($summary['success']);

        // Assert HTTP DELETE request carried X-Site-Key and X-Custom-Domain
        Http::assertSent(function ($request) use ($siteUuid) {
            if ($request->url() === 'http://edge-domain.ecohost.local:9000/api/site/' . $siteUuid && $request->method() === 'DELETE') {
                return $request->header('X-Site-Key')[0] === $siteUuid
                    && $request->header('X-Custom-Domain')[0] === 'portfolio.abhix.dev';
            }
            return false;
        });

        // Assert tombstone stored site_key and custom_domain
        $tombstone = NodeCleanupTask::where('site_uuid', $siteUuid)
            ->where('node_id', $node->id)
            ->first();

        $this->assertNotNull($tombstone);
        $this->assertEquals($siteUuid, $tombstone->cleanup_details['site_key']);
        $this->assertEquals('portfolio.abhix.dev', $tombstone->cleanup_details['custom_domain']);
    }
}
