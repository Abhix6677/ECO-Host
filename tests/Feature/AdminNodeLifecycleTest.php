<?php

namespace Tests\Feature;

use App\Models\Deployment;
use App\Models\DistributedJob;
use App\Models\FailoverEventLog;
use App\Models\JobTask;
use App\Models\Node;
use App\Models\TerminalSession;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminNodeLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'is_admin' => true,
        ]);
    }

    public function test_admin_can_safely_delete_node_with_all_cascading_relations()
    {
        $node = Node::create([
            'name' => 'Remote Worker Node',
            'base_url' => 'https://remote-worker.example.com',
            'slug' => 'remote-worker-1',
            'status' => Node::STATUS_ACTIVE,
            'auth_token' => 'token_123',
        ]);

        $website = Website::create([
            'user_id' => $this->admin->id,
            'uuid' => (string) Str::uuid(),
            'name' => 'Demo Site',
            'slug' => 'demo-site',
            'storage_path' => 'websites/demo',
            'original_filename' => 'site.zip',
            'status' => 'live',
        ]);

        $deployment = Deployment::create([
            'uuid' => (string) Str::uuid(),
            'website_id' => $website->id,
            'user_id' => $this->admin->id,
            'status' => 'live',
        ]);

        // Attach pivot relation
        $deployment->nodes()->attach($node->id, [
            'status' => 'success',
            'live_url' => 'https://remote-worker.example.com/site/demo',
        ]);

        // Attach terminal session
        $session = TerminalSession::create([
            'user_id' => $this->admin->id,
            'session_uuid' => (string) Str::uuid(),
            'active_node_id' => $node->id,
            'execution_mode' => 'normal',
            'working_directory' => '~',
            'status' => 'active',
        ]);

        // Attach distributed job task
        $job = DistributedJob::create([
            'job_uuid' => (string) Str::uuid(),
            'user_id' => $this->admin->id,
            'title' => 'Test Job',
            'raw_command' => 'echo "hello"',
            'status' => 'completed',
        ]);

        $task = JobTask::create([
            'task_uuid' => (string) Str::uuid(),
            'distributed_job_id' => $job->id,
            'node_id' => $node->id,
            'command' => 'echo "hello"',
            'status' => 'completed',
        ]);

        // Attach failover event logs
        $log = FailoverEventLog::create([
            'from_node_id' => $node->id,
            'to_node_id' => null,
            'event_type' => 'manual',
            'reason' => 'Test manual failover reason',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.nodes.destroy', $node));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionMissing('error');

        $this->assertDatabaseMissing('nodes', ['id' => $node->id]);
        $this->assertDatabaseHas('terminal_sessions', ['id' => $session->id, 'active_node_id' => null]);
        $this->assertDatabaseHas('job_tasks', ['id' => $task->id, 'node_id' => null]);
        $this->assertDatabaseHas('failover_event_logs', ['id' => $log->id, 'from_node_id' => null]);
    }

    public function test_admin_can_delete_active_node_when_no_standby_nodes_exist_without_exception()
    {
        $node = Node::create([
            'name' => 'Lone Active Node',
            'base_url' => 'https://lone-node.example.com',
            'slug' => 'lone-node',
            'status' => Node::STATUS_ACTIVE,
        ]);

        $this->assertEquals(1, Node::count());

        $response = $this->actingAs($this->admin)->delete(route('admin.nodes.destroy', $node));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionMissing('error');

        $this->assertEquals(0, Node::count());
    }

    public function test_admin_delete_promotes_standby_node_when_available()
    {
        $activeNode = Node::create([
            'name' => 'Active Primary Node',
            'base_url' => 'https://active.example.com',
            'slug' => 'active-node',
            'status' => Node::STATUS_ACTIVE,
        ]);

        $standbyNode = Node::create([
            'name' => 'Standby Backup Node',
            'base_url' => 'https://standby.example.com',
            'slug' => 'standby-node',
            'status' => Node::STATUS_AVAILABLE,
            'last_online_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.nodes.destroy', $activeNode));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('nodes', ['id' => $activeNode->id]);
        $this->assertDatabaseHas('nodes', [
            'id' => $standbyNode->id,
            'status' => Node::STATUS_ACTIVE,
        ]);
    }

    public function test_terminal_session_fails_gracefully_when_all_nodes_deleted_without_running_locally()
    {
        $session = TerminalSession::create([
            'user_id' => $this->admin->id,
            'session_uuid' => (string) Str::uuid(),
            'active_node_id' => null,
            'execution_mode' => 'normal',
            'working_directory' => '~',
            'status' => 'active',
        ]);

        $this->assertEquals(0, Node::count());

        $response = $this->actingAs($this->admin)->postJson(route('terminal.sessions.execute', $session), [
            'command' => 'whoami',
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertEquals('error', $data['status']);
        $this->assertStringContainsString('No active online node available in the cluster', $data['stderr']);
        // Verify no local node was automatically spawned
        $this->assertEquals(0, Node::count());
    }

    public function test_admin_nodes_view_renders_pencil_icon_and_inline_rename_controls(): void
    {
        $node = Node::create([
            'name' => 'Vyuhstack-Alpha',
            'base_url' => 'https://vyuhstack.example.com',
            'slug' => 'vyuhstack-alpha',
            'status' => Node::STATUS_ACTIVE,
            'last_online_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.nodes'));

        $response->assertStatus(200);
        $response->assertSee('Vyuhstack-Alpha');
        $response->assertSee('Edit node name', false);
        $response->assertSee('startEdit()', false);
        $response->assertSee('saveName()', false);
        $response->assertSee('cancelEdit()', false);
        $response->assertSee(route('admin.nodes.rename', $node), false);
    }

    public function test_admin_can_rename_node_successfully(): void
    {
        $node = Node::create([
            'name' => 'Original-Vyuhstack-9',
            'base_url' => 'https://node-9.example.com',
            'slug' => 'original-vyuhstack-9',
            'status' => Node::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.nodes.rename', $node), [
            'name' => 'Production-Cluster-Primary',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'name' => 'Production-Cluster-Primary',
        ]);

        $node->refresh();
        $this->assertEquals('Production-Cluster-Primary', $node->name);
    }

    public function test_admin_rename_node_fails_with_empty_name(): void
    {
        $node = Node::create([
            'name' => 'Unchanged-Name',
            'base_url' => 'https://unchanged.example.com',
            'slug' => 'unchanged-name',
            'status' => Node::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.nodes.rename', $node), [
            'name' => '   ',
        ]);

        $response->assertStatus(422);

        $node->refresh();
        $this->assertEquals('Unchanged-Name', $node->name);
    }

    public function test_non_admin_cannot_rename_node(): void
    {
        $regularUser = User::factory()->create([
            'is_admin' => false,
        ]);

        $node = Node::create([
            'name' => 'Secure-Node',
            'base_url' => 'https://secure.example.com',
            'slug' => 'secure-node',
            'status' => Node::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($regularUser)->postJson(route('admin.nodes.rename', $node), [
            'name' => 'Hacked-Node-Name',
        ]);

        $response->assertStatus(403);

        $node->refresh();
        $this->assertEquals('Secure-Node', $node->name);
    }

    public function test_admin_nodes_view_renders_pencil_icon_and_inline_endpoint_controls(): void
    {
        $node = Node::create([
            'name' => 'Vyuhstack-Beta',
            'base_url' => 'https://tunnel-123.trycloudflare.com',
            'slug' => 'vyuhstack-beta',
            'status' => Node::STATUS_ACTIVE,
            'last_online_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.nodes'));

        $response->assertStatus(200);
        $response->assertSee('tunnel-123.trycloudflare.com');
        $response->assertSee('Edit endpoint / tunnel URL', false);
        $response->assertSee('startEditEndpoint()', false);
        $response->assertSee('saveEndpoint()', false);
        $response->assertSee('cancelEditEndpoint()', false);
        $response->assertSee(route('admin.nodes.update-endpoint', $node), false);
    }

    public function test_admin_can_update_node_endpoint_successfully(): void
    {
        $node = Node::create([
            'name' => 'Vyuhstack-Tunnel-Node',
            'base_url' => 'https://old-expired-tunnel.trycloudflare.com',
            'slug' => 'vyuhstack-tunnel-node',
            'status' => Node::STATUS_ACTIVE,
        ]);

        $newTunnelUrl = 'https://fresh-active-worker.trycloudflare.com';

        $response = $this->actingAs($this->admin)->postJson(route('admin.nodes.update-endpoint', $node), [
            'base_url' => $newTunnelUrl,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status'   => 'success',
            'base_url' => $newTunnelUrl,
            'old_url'  => 'https://old-expired-tunnel.trycloudflare.com',
        ]);

        $node->refresh();
        $this->assertEquals($newTunnelUrl, $node->base_url);
    }

    public function test_admin_update_node_endpoint_normalizes_url_without_scheme(): void
    {
        $node = Node::create([
            'name' => 'Vyuhstack-Ngrok-Node',
            'base_url' => 'https://old.ngrok-free.app',
            'slug' => 'vyuhstack-ngrok-node',
            'status' => Node::STATUS_ACTIVE,
        ]);

        // User enters raw domain without https://
        $response = $this->actingAs($this->admin)->postJson(route('admin.nodes.update-endpoint', $node), [
            'base_url' => 'new-subdomain.ngrok-free.app/',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status'   => 'success',
            'base_url' => 'https://new-subdomain.ngrok-free.app',
        ]);

        $node->refresh();
        $this->assertEquals('https://new-subdomain.ngrok-free.app', $node->base_url);
    }

    public function test_admin_update_node_endpoint_fails_with_invalid_or_empty_url(): void
    {
        $node = Node::create([
            'name' => 'Vyuhstack-Edge-Node',
            'base_url' => 'https://valid-edge.example.com',
            'slug' => 'vyuhstack-edge-node',
            'status' => Node::STATUS_ACTIVE,
        ]);

        // Test empty URL
        $emptyResponse = $this->actingAs($this->admin)->postJson(route('admin.nodes.update-endpoint', $node), [
            'base_url' => '   ',
        ]);
        $emptyResponse->assertStatus(422);

        // Test invalid URL format
        $invalidResponse = $this->actingAs($this->admin)->postJson(route('admin.nodes.update-endpoint', $node), [
            'base_url' => 'invalid-url::://not a url',
        ]);
        $invalidResponse->assertStatus(422);

        $node->refresh();
        $this->assertEquals('https://valid-edge.example.com', $node->base_url);
    }

    public function test_non_admin_cannot_update_node_endpoint(): void
    {
        $regularUser = User::factory()->create([
            'is_admin' => false,
        ]);

        $node = Node::create([
            'name' => 'Protected-Node',
            'base_url' => 'https://protected.example.com',
            'slug' => 'protected-node',
            'status' => Node::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($regularUser)->postJson(route('admin.nodes.update-endpoint', $node), [
            'base_url' => 'https://malicious-hijack.example.com',
        ]);

        $response->assertStatus(403);

        $node->refresh();
        $this->assertEquals('https://protected.example.com', $node->base_url);
    }
}
