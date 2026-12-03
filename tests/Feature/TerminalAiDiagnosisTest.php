<?php

namespace Tests\Feature;

use App\Models\Node;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TerminalAiDiagnosisTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Node $node;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'email' => 'sre-engineer@ecohost.local',
        ]);

        $this->node = Node::create([
            'name' => 'node-prod-01',
            'slug' => 'node-prod-01',
            'base_url' => 'http://10.0.2.15:9000',
            'status' => 'active',
            'os_type' => 'Linux',
            'cpu_usage' => 14.2,
            'ram_usage' => 88.4,
        ]);
    }

    public function test_guest_cannot_access_terminal_diagnose_endpoints(): void
    {
        $this->post(route('terminal.simulate-error'))->assertRedirect(route('login'));
        $this->post(route('terminal.diagnose'))->assertRedirect(route('login'));
        $this->post(route('terminal.apply-fix'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_simulate_exact_deployment_error(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('terminal.simulate-error'), [
                'node_id' => $this->node->id,
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'node_id' => $this->node->id,
            'error_type' => 'EADDRINUSE',
            'target_port' => 8080,
            'exit_code' => 1,
        ]);

        $lines = $response->json('lines');
        $this->assertCount(6, $lines);
        $this->assertStringContainsString('High memory pressure detected on host: 88.4% utilized', $lines[0]);
        $this->assertStringContainsString('Binding ports: 0.0.0.0:8080 -> 8080/tcp', $lines[1]);
        $this->assertStringContainsString('Failed to bind to port 8080: Address already in use (EADDRINUSE)', $lines[2]);
        $this->assertStringContainsString('Process exited with code 1. Fatal initialization failure.', $lines[3]);
        $this->assertStringContainsString('Rolling back deployment to previous stable release (v2.4.0)', $lines[4]);
        $this->assertStringContainsString('Rollback completed successfully. Traffic restored to v2.4.0', $lines[5]);
    }

    public function test_authenticated_user_can_diagnose_terminal_error_via_ai_sre(): void
    {
        $errorOutput = implode("\n", [
            "[08:14:21] [WARN] [worker-01] High memory pressure detected: 88.4% physical RAM allocated",
            "[08:14:22] [INFO] [ingress] Binding listening socket on 0.0.0.0:8080 -> 8080/tcp",
            "[08:14:22] [ERROR] [ingress] Failed to bind to port 8080: Address already in use (EADDRINUSE)",
            "[08:14:22] [ERROR] [deploy-runner] Process exited with code 1. Fatal initialization failure.",
            "[08:14:23] [CRIT] [failover-daemon] Automatic failover triggered: Rolling back deployment v2.4.1 to previous stable release (v2.4.0)",
            "[08:14:24] [INFO] [ingress] Rollback completed successfully. Ingress traffic restored to v2.4.0",
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('terminal.diagnose'), [
                'error_output' => $errorOutput,
                'node_id' => $this->node->id,
                'context' => [
                    'target_port' => 8080,
                    'version' => 'v2.4.1',
                ],
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'diagnosis' => [
                'severity' => 'critical',
                'target_port' => 8080,
                'quick_action_label' => 'Apply AI Fix (Kill PID & Redeploy)',
            ],
        ]);

        $diagnosis = $response->json('diagnosis');
        $this->assertStringContainsString('EADDRINUSE', $diagnosis['issue_tag']);
        $this->assertNotEmpty($diagnosis['remediation_steps']);
        $this->assertGreaterThanOrEqual(0.9, $diagnosis['confidence']);
    }

    public function test_authenticated_user_can_apply_ai_fix_to_kill_port_and_redeploy(): void
    {
        // Mock the backend node daemon response
        Http::fake([
            'http://10.0.2.15:9000/api/terminal/execute' => Http::response([
                'status' => 'success',
                'exit_code' => 0,
                'stdout' => "Killed PID 4921 holding port 8080.\nSocket 8080 successfully freed.",
                'stderr' => '',
            ], 200),
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('terminal.apply-fix'), [
                'node_id' => $this->node->id,
                'target_port' => 8080,
                'version' => 'v2.4.1',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'node_id' => $this->node->id,
            'target_port' => 8080,
            'new_status' => 'live',
        ]);

        $log = $response->json('execution_log');
        $this->assertIsArray($log);
        $this->assertTrue(collect($log)->contains(fn($l) => str_contains($l, 'fuser -k 8080/tcp')));
        $this->assertTrue(collect($log)->contains(fn($l) => str_contains($l, 'v2.4.1 is now LIVE')));
    }

    public function test_deployments_index_view_renders_realtime_terminal_console(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('deployments.index'));

        $response->assertOk();
        $response->assertSee('Real-Time Deployment Terminal', false);
        $response->assertSee('AI Diagnostic Analysis', false);
        $response->assertSee('Node Diagnostics', false);
        $response->assertSee('realtimeTerminalConsole()', false);
    }
}
