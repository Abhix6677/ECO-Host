<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteHealthProbe;
use App\Services\HealthProbeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HealthProbeServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_probe_website_records_telemetry_and_updates_website_status(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Live Demo Site',
            'slug' => 'live-demo-site',
            'original_filename' => 'demo.zip',
            'storage_path' => 'websites/' . $user->id . '/live-demo-site',
            'status' => 'live',
            'live_url' => 'https://example.com/live/live-demo-site',
        ]);

        Http::fake([
            'https://example.com/live/live-demo-site' => Http::response('OK', 200, ['Server' => 'EcoHost/1.0']),
        ]);

        $service = app(HealthProbeService::class);
        $probe = $service->probeWebsite($website);

        $this->assertTrue($probe->is_healthy);
        $this->assertEquals(200, $probe->status_code);
        $this->assertNotNull($probe->latency_ms);
        $this->assertEquals('https://example.com/live/live-demo-site', $probe->target_url);

        $website->refresh();
        $this->assertEquals('healthy', $website->last_health_status);
        $this->assertNotNull($website->last_latency_ms);
        $this->assertNotNull($website->last_probed_at);
    }

    public function test_probe_website_handles_unhealthy_endpoint(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Broken App',
            'slug' => 'broken-app',
            'original_filename' => 'broken.zip',
            'storage_path' => 'websites/' . $user->id . '/broken-app',
            'status' => 'live',
            'live_url' => 'https://example.com/live/broken-app',
        ]);

        Http::fake([
            'https://example.com/live/broken-app' => Http::response('Internal Server Error', 500),
        ]);

        $service = app(HealthProbeService::class);
        $probe = $service->probeWebsite($website);

        $this->assertFalse($probe->is_healthy);
        $this->assertEquals(500, $probe->status_code);

        $website->refresh();
        $this->assertEquals('unhealthy', $website->last_health_status);
    }

    public function test_probe_endpoint_requires_auth_and_ownership(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $website = Website::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $owner->id,
            'name' => 'Owner App',
            'slug' => 'owner-app',
            'original_filename' => 'owner.zip',
            'storage_path' => 'websites/' . $owner->id . '/owner-app',
            'status' => 'live',
            'live_url' => 'https://example.com/live/owner-app',
        ]);

        Http::fake([
            'https://example.com/live/owner-app' => Http::response('OK', 200),
        ]);

        // Guest
        $res = $this->post(route('websites.probe-health', $website));
        $res->assertRedirect('/login');

        // Stranger
        $res = $this->actingAs($stranger)->post(route('websites.probe-health', $website));
        $res->assertStatus(403);

        // Owner (JSON request)
        $res = $this->actingAs($owner)->postJson(route('websites.probe-health', $website));
        $res->assertStatus(200);
        $res->assertJsonStructure([
            'status',
            'is_healthy',
            'status_code',
            'latency_ms',
        ]);
    }

    public function test_cli_command_probes_healthy_website(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user->id,
            'name' => 'CLI Site',
            'slug' => 'cli-site',
            'original_filename' => 'cli.zip',
            'storage_path' => 'websites/' . $user->id . '/cli-site',
            'status' => 'live',
            'live_url' => 'https://example.com/live/cli-site',
        ]);

        Http::fake([
            'https://example.com/live/cli-site' => Http::response('OK', 200),
        ]);

        $this->artisan('websites:probe-health', ['--slug' => 'cli-site'])
            ->expectsOutputToContain('Healthy')
            ->assertExitCode(0);
    }
}
