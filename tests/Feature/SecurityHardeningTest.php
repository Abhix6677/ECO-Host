<?php

namespace Tests\Feature;

use App\Models\Deployment;
use App\Models\Node;
use App\Models\User;
use App\Models\Website;
use App\Services\RollbackService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Regression tests for the F1-F20 security hardening (2026-12-03).
 *
 * F3 register-node / settings node-url, F4 heartbeat auth,
 * F5 throttling, F11 custom-domain ingress throttling,
 * F16 rollback checksum parity.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    // F5: throttling

    public function test_login_is_throttled_at_the_default_limit_of_five_per_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'nobody@ecohost.com', 'password' => 'wrong-password']);
        }

        $response = $this->post('/login', ['email' => 'nobody@ecohost.com', 'password' => 'wrong-password']);
        $response->assertStatus(429);
    }

    public function test_register_is_throttled(): void
    {
        config(['ecohost.register_rate_limit_per_minute' => 2]);

        for ($i = 0; $i < 2; $i++) {
            $this->post('/register', [
                'name' => "User {$i}",
                'email' => "user{$i}@ecohost.com",
                'password' => 'password1234',
                'password_confirmation' => 'password1234',
            ]);
            $this->post('/logout');
        }

        $response = $this->post('/register', [
            'name' => 'User 3',
            'email' => 'user3@ecohost.com',
            'password' => 'password1234',
            'password_confirmation' => 'password1234',
        ]);
        $response->assertStatus(429);
    }

    public function test_heartbeat_is_throttled(): void
    {
        config(['ecohost.node_api_rate_limit_per_minute' => 2]);

        $node = Node::create([
            'name' => 'Throttle Node',
            'slug' => 'throttle-node',
            'base_url' => 'http://127.0.0.1:9013',
            'auth_token' => 'throttle-token',
            'status' => Node::STATUS_AVAILABLE,
        ]);

        for ($i = 0; $i < 2; $i++) {
            $resp = $this->withHeaders(['X-Node-Token' => 'throttle-token'])
                ->postJson('/api/nodes/heartbeat', ['node_id' => $node->id]);
            $resp->assertStatus(200);
        }

        $resp = $this->withHeaders(['X-Node-Token' => 'throttle-token'])
            ->postJson('/api/nodes/heartbeat', ['node_id' => $node->id]);
        $resp->assertStatus(429);
    }

    public function test_register_node_is_throttled(): void
    {
        config(['ecohost.node_api_rate_limit_per_minute' => 2]);

        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/api/cocalc/register-node', ['secret' => 'wrong', 'url' => 'http://x.example:9000']);
        }

        $response = $this->postJson('/api/cocalc/register-node', ['secret' => 'wrong', 'url' => 'http://x.example:9000']);
        $response->assertStatus(429);
    }

    // F3: register-node no longer rewrites .env

    public function test_register_node_with_wrong_secret_is_unauthorized_and_does_not_touch_env(): void
    {
        config(['ecohost.cluster_token' => 'test-cluster-secret']);

        $envPath = base_path('.env');
        $envBefore = file_exists($envPath) ? md5_file($envPath) : null;

        $response = $this->postJson('/api/cocalc/register-node', [
            'secret' => 'wrong-secret',
            'url' => 'http://evil.example:9000',
        ]);

        $response->assertStatus(401);
        $this->assertSame($envBefore, file_exists($envPath) ? md5_file($envPath) : null);
    }

    public function test_register_node_with_valid_secret_updates_the_node_record_in_db(): void
    {
        config(['ecohost.cluster_token' => 'test-cluster-secret']);

        $node = Node::create([
            'name' => 'Registered Node',
            'slug' => 'registered-node',
            'base_url' => 'http://old.example:9000',
            'auth_token' => 'node-token-abc',
            'status' => Node::STATUS_AVAILABLE,
        ]);

        $envPath = base_path('.env');
        $envBefore = file_exists($envPath) ? md5_file($envPath) : null;

        $response = $this->postJson('/api/cocalc/register-node', [
            'secret' => 'test-cluster-secret',
            'node_token' => 'node-token-abc',
            'url' => 'https://new-node.example:9000',
        ]);

        $response->assertStatus(200);
        $this->assertSame('https://new-node.example:9000', $node->fresh()->base_url);
        $this->assertSame($envBefore, file_exists($envPath) ? md5_file($envPath) : null);
    }

    public function test_register_node_for_unknown_node_returns_404(): void
    {
        config(['ecohost.cluster_token' => 'test-cluster-secret']);

        $response = $this->postJson('/api/cocalc/register-node', [
            'secret' => 'test-cluster-secret',
            'node_token' => 'no-such-token',
            'url' => 'https://new-node.example:9000',
        ]);

        $response->assertStatus(404);
    }

    // F4: heartbeat token-only auth

    public function test_heartbeat_rejects_missing_and_wrong_tokens(): void
    {
        $node = Node::create([
            'name' => 'Heartbeat Node',
            'slug' => 'heartbeat-node',
            'base_url' => 'http://127.0.0.1:9014',
            'auth_token' => 'heartbeat-token',
            'status' => Node::STATUS_AVAILABLE,
        ]);

        $this->postJson('/api/nodes/heartbeat', ['node_id' => $node->id])->assertStatus(401);
        $this->postJson('/api/nodes/heartbeat', ['node_id' => $node->id, 'token' => 'wrong'])->assertStatus(401);
    }

    public function test_heartbeat_does_not_authenticate_by_node_id_or_slug_alone(): void
    {
        $node = Node::create([
            'name' => 'Heartbeat Node',
            'slug' => 'heartbeat-node',
            'base_url' => 'http://127.0.0.1:9014',
            'auth_token' => 'heartbeat-token',
            'status' => Node::STATUS_AVAILABLE,
        ]);

        // The old code looked a node up by id/slug when no token was given.
        $this->postJson('/api/nodes/heartbeat', ['node_id' => $node->id])->assertStatus(401);
        $this->postJson('/api/nodes/heartbeat', ['node_slug' => $node->slug])->assertStatus(401);
    }

    public function test_heartbeat_never_assigns_a_token_to_a_tokenless_node(): void
    {
        $node = Node::create([
            'name' => 'Tokenless Node',
            'slug' => 'tokenless-node',
            'base_url' => 'http://127.0.0.1:9015',
            'auth_token' => null,
            'status' => Node::STATUS_AVAILABLE,
        ]);

        $this->postJson('/api/nodes/heartbeat', [
            'node_id' => $node->id,
            'token' => 'attacker-chosen-token',
        ])->assertStatus(401);

        $this->assertNull($node->fresh()->auth_token);
    }

    // F3: settings node-url is admin-only

    public function test_settings_node_url_is_admin_only(): void
    {
        $node = Node::create([
            'name' => 'Admin Node',
            'slug' => 'admin-node',
            'base_url' => 'http://old.example:9000',
            'status' => Node::STATUS_ACTIVE,
        ]);
        $user = User::factory()->create(); // not an admin

        $response = $this->actingAs($user)->put('/settings/node-url', [
            'receiver_url' => 'https://evil.example:9000',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertSame('http://old.example:9000', $node->fresh()->base_url);
    }

    public function test_admin_can_update_node_url_in_db(): void
    {
        $node = Node::create([
            'name' => 'Admin Node',
            'slug' => 'admin-node',
            'base_url' => 'http://old.example:9000',
            'status' => Node::STATUS_ACTIVE,
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->put('/settings/node-url', [
            'receiver_url' => 'https://new-node.example:9000',
        ]);

        $response->assertStatus(302);
        $this->assertSame('https://new-node.example:9000', $node->fresh()->base_url);
    }

    // F11: custom-domain ingress throttling

    public function test_custom_domain_ingress_is_throttled(): void
    {
        config(['ecohost.ingress_rate_limit_per_minute' => 2]);

        $user = User::factory()->create();
        Website::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Custom Domain Site',
            'slug' => 'custom-domain-site',
            'original_filename' => 'site.zip',
            'storage_path' => 'websites/user_' . $user->id . '/custom-domain-site',
            'status' => 'live',
            'live_url' => 'http://127.0.0.1:9000/site/custom-domain-site',
            'custom_domain' => 'shop.example.com',
            'custom_domain_status' => Website::DOMAIN_STATUS_VERIFIED,
        ]);

        $first = $this->get('http://shop.example.com/');
        $first->assertStatus(503); // no node and no local files: local fallback 503
        $this->get('http://shop.example.com/');
        $this->get('http://shop.example.com/')->assertStatus(429);
    }

    // F16: rollback rejects empty expected hashes

    public function test_rollback_checksum_parity_rejects_empty_expected_hash(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Hashless App',
            'slug' => 'hashless-app',
            'original_filename' => 'site.zip',
            'storage_path' => 'websites/' . $user->id . '/hashless-app',
            'status' => 'live',
        ]);
        $deployment = Deployment::create([
            'uuid' => (string) Str::uuid(),
            'website_id' => $website->id,
            'user_id' => $user->id,
            'status' => 'live',
            'artifact_hash' => null,
        ]);

        $archiveDir = storage_path("app/archives/{$website->uuid}");
        if (!is_dir($archiveDir)) {
            mkdir($archiveDir, 0755, true);
        }
        $archiveFile = $archiveDir . "/{$deployment->uuid}.zip";
        file_put_contents($archiveFile, 'fake-archive-content');

        $parity = app(RollbackService::class)->verifyChecksumParity($deployment->fresh());

        $this->assertFalse($parity['valid']);
        // The old code auto-trusted the archive and saved the computed hash.
        $this->assertNull($deployment->fresh()->artifact_hash);

        @unlink($archiveFile);
    }
}
