<?php

namespace Tests\Feature;

use App\Models\Node;
use App\Models\User;
use App\Models\TerminalSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TerminalQuickSwitchAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_terminal_view_renders_nodes_and_hotkey_palette_data(): void
    {
        $user = User::factory()->create();
        $node1 = Node::create([
            'name' => 'Edge-Worker-Alpha',
            'slug' => 'edge-worker-alpha',
            'base_url' => 'http://10.0.0.1:8999',
            'auth_token' => 'token-alpha',
            'status' => Node::STATUS_ACTIVE,
            'is_healthy' => true,
            'last_heartbeat_at' => now(),
            'os_type' => 'linux',
            'cpu_cores' => 4,
            'ram_total' => 4096,
            'ram_used' => 1024,
        ]);
        $node2 = Node::create([
            'name' => 'Worker-Beta',
            'slug' => 'worker-beta',
            'base_url' => 'http://10.0.0.2:8999',
            'auth_token' => 'token-beta',
            'status' => Node::STATUS_ACTIVE,
            'is_healthy' => true,
            'last_heartbeat_at' => now(),
            'os_type' => 'linux',
            'cpu_cores' => 2,
            'ram_total' => 2048,
            'ram_used' => 512,
        ]);

        $response = $this->actingAs($user)->get(route('terminal.index'));

        $response->assertStatus(200);
        $response->assertSee('Edge-Worker-Alpha');
        $response->assertSee('Worker-Beta');
        $response->assertSee('Alt+0');
        $response->assertSee('Alt+1');
        $response->assertSee('Alt+L');
        $response->assertSee('Alt+?');
        $response->assertSee('Ctrl+K');
        $response->assertSee('Terminal Hotkeys &amp; Layout Controls', false);
        $response->assertSee('Node Quick Switcher');
    }

    public function test_terminal_view_injects_clean_json_nodelist(): void
    {
        $user = User::factory()->create();
        $node = Node::create([
            'name' => 'Zero-Latency-Node',
            'slug' => 'zero-latency-node',
            'base_url' => 'http://10.0.0.3:8999',
            'auth_token' => 'token-zero',
            'status' => Node::STATUS_ACTIVE,
            'is_healthy' => true,
            'last_heartbeat_at' => now(),
            'os_type' => 'linux',
            'cpu_cores' => 2,
            'ram_total' => 2048,
            'ram_used' => 512,
        ]);

        $response = $this->actingAs($user)->get(route('terminal.index'));

        $response->assertStatus(200);
        $response->assertSee('nodesList: [', false);
        $response->assertSee('Zero-Latency-Node', false);
        $response->assertSee('terminalLayout: \'single\'', false);
    }

    public function test_terminal_view_shows_pencil_icon_and_inline_rename_controls(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('terminal.index'));

        $response->assertStatus(200);
        $response->assertSee('startEditingName()', false);
        $response->assertSee('saveSessionName()', false);
        $response->assertSee('cancelEditingName()', false);
        $response->assertSee('Edit terminal name', false);
    }

    public function test_user_can_rename_terminal_session(): void
    {
        $user = User::factory()->create();
        $session = TerminalSession::create([
            'user_id' => $user->id,
            'name' => 'Initial Session Name',
            'mode' => 'normal',
            'status' => 'active',
            'working_directory' => '~',
        ]);

        $response = $this->actingAs($user)->postJson(route('terminal.sessions.rename', $session), [
            'name' => 'My Renamed Production Terminal',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'name' => 'My Renamed Production Terminal',
        ]);

        $session->refresh();
        $this->assertEquals('My Renamed Production Terminal', $session->name);
    }

    public function test_rename_fails_with_empty_or_invalid_name(): void
    {
        $user = User::factory()->create();
        $session = TerminalSession::create([
            'user_id' => $user->id,
            'name' => 'Valid Name',
            'mode' => 'normal',
            'status' => 'active',
            'working_directory' => '~',
        ]);

        $response = $this->actingAs($user)->postJson(route('terminal.sessions.rename', $session), [
            'name' => '   ',
        ]);

        $response->assertStatus(422);

        $session->refresh();
        $this->assertEquals('Valid Name', $session->name);
    }

    public function test_unauthorized_user_cannot_rename_another_users_session(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $session = TerminalSession::create([
            'user_id' => $owner->id,
            'name' => 'Owner Session',
            'mode' => 'normal',
            'status' => 'active',
            'working_directory' => '~',
        ]);

        $response = $this->actingAs($otherUser)->postJson(route('terminal.sessions.rename', $session), [
            'name' => 'Hacked Name',
        ]);

        $response->assertStatus(403);

        $session->refresh();
        $this->assertEquals('Owner Session', $session->name);
    }
}
