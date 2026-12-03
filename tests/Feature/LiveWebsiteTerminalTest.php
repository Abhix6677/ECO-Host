<?php

namespace Tests\Feature;

use App\Models\Node;
use App\Models\User;
use App\Models\Website;
use App\Services\IngressRoutingService;
use App\Services\WebsiteLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LiveWebsiteTerminalTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Website $website;
    private Node $node;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->node = Node::create([
            'name'                  => 'test-node-alpha',
            'slug'                  => 'test-node-alpha',
            'base_url'              => 'http://127.0.0.1:8999',
            'auth_token'            => 'token-123456',
            'status'                => Node::STATUS_ACTIVE,
            'is_healthy'            => true,
            'last_heartbeat_at'     => now(),
            'consecutive_failures'  => 0,
        ]);

        $this->website = Website::create([
            'uuid'              => '11112222-3333-4444-5555-666677778888',
            'user_id'           => $this->user->id,
            'name'              => 'Alpha Live Portal',
            'slug'              => 'alpha-live-portal',
            'project_type'      => 'static',
            'framework'         => 'HTML5 / Tailwind',
            'size_kb'           => 128,
            'storage_path'      => 'sites/' . $this->user->id . '/11112222-3333-4444-5555-666677778888',
            'status'            => 'live',
            'live_url'          => 'http://127.0.0.1:8999/site/alpha-live-portal/',
            'assigned_port'     => null,
            'original_filename' => 'alpha.zip',
        ]);

        app(WebsiteLogService::class)->clearLogs($this->website);
    }

    protected function tearDown(): void
    {
        if (isset($this->website)) {
            app(WebsiteLogService::class)->clearLogs($this->website);
        }

        parent::tearDown();
    }

    public function test_website_show_page_does_not_render_unwanted_metadata_cards(): void
    {
        $response = $this->actingAs($this->user)->get(route('websites.show', $this->website));

        $response->assertStatus(200);

        // Verify unwanted cards were removed
        $response->assertDontSee('Entry / Docroot');
        $response->assertDontSee('Supervisor Port');
        $response->assertDontSee('Static Server');

        // Verify redundant local-only access endpoints were removed
        $response->assertDontSee('Local Gateway Proxy');
        $response->assertDontSee('Wildcard Subdomain');
        $response->assertDontSee('lvh.me');

        // Verify single Worldwide Live URL is present
        $response->assertSee('Worldwide Live URL');
        $response->assertSee('Accessible globally on any phone, laptop, or browser');
        $response->assertSee('http://127.0.0.1:8999/site/alpha-live-portal/');

        // Verify retained 3 overview cards are present
        $response->assertSee('Runtime &amp; Stack', false);
        $response->assertSee('Storage Size');
        $response->assertSee('Uploaded');

        // Verify live terminal is present
        $response->assertSee('ecohost ~ alpha-live-portal.log');
        $response->assertSee('EcoHost Live Stream &amp; Ingress Gateway', false);
    }

    public function test_live_logs_endpoint_returns_json_report(): void
    {
        Http::fake([
            'http://127.0.0.1:8999/*' => Http::response('<h1>Live Home</h1>', 200),
        ]);

        $response = $this->actingAs($this->user)->getJson(route('websites.logs', $this->website));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'website',
            'log_output',
            'hit_count',
            'health' => [
                'checked',
                'online',
                'status_code',
                'latency_ms',
            ],
            'updated_at',
        ]);

        $this->assertEquals('success', $response->json('status'));
        $logOutput = $response->json('log_output');
        $this->assertStringContainsString('ECOHOST CLOUD REALTIME CONSOLE', $logOutput);
        $this->assertStringContainsString('ALPHA LIVE PORTAL', $logOutput);
        $this->assertStringContainsString('Worldwide URL', $logOutput);
        $this->assertStringContainsString('http://127.0.0.1:8999/site/alpha-live-portal/', $logOutput);

        // Ensure unwanted deployment build logs and internal subdomains are not in live visitor console
        $this->assertStringNotContainsString('LATEST DEPLOYMENT BUILD', $logOutput);
        $this->assertStringNotContainsString('Deployment started at', $logOutput);
        $this->assertStringNotContainsString('Deploying to active node', $logOutput);
        $this->assertStringNotContainsString('lvh.me', $logOutput);
    }

    public function test_clear_logs_endpoint_clears_terminal_visitor_stream(): void
    {
        Http::fake([
            'http://127.0.0.1:8999/*' => Http::response(['logs' => []], 200),
        ]);

        $logService = app(WebsiteLogService::class);
        $fakeRequest = Request::create('/live/alpha-live-portal/', 'GET');
        $logService->recordAccess($this->website, $fakeRequest, 200, 45, 'Test Gateway');

        $this->assertCount(1, $logService->getVisitorLogs($this->website));

        $response = $this->actingAs($this->user)->deleteJson(route('websites.logs.clear', $this->website));

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
        ]);

        $this->assertCount(0, $logService->getVisitorLogs($this->website));
    }

    public function test_ingress_proxy_request_records_live_visitor_access_in_terminal(): void
    {
        Http::fake([
            'http://127.0.0.1:8999/*' => Http::response('<html>Mock Website Body</html>', 200, [
                'Content-Type' => 'text/html',
            ]),
        ]);

        $ingress = app(IngressRoutingService::class);
        $request = Request::create('/live/alpha-live-portal/about.html', 'GET', [], [], [], [
            'REMOTE_ADDR' => '192.168.1.100',
        ]);

        $response = $ingress->proxyRequest($this->website, '/about.html', $request);

        $this->assertEquals(200, $response->getStatusCode());

        $logService = app(WebsiteLogService::class);
        $visitorLogs = $logService->getVisitorLogs($this->website);

        $this->assertNotEmpty($visitorLogs);
        $lastLog = end($visitorLogs);
        $this->assertStringContainsString('HTTP GET /live/alpha-live-portal/about.html -> 200 OK', $lastLog);
        $this->assertStringContainsString('IP: 192.168.1.100', $lastLog);
        $this->assertStringContainsString('via Node (test-node-alpha)', $lastLog);

        $consoleReport = $logService->getLiveConsoleReport($this->website);
        $this->assertStringContainsString('HTTP GET /live/alpha-live-portal/about.html -> 200 OK', $consoleReport);
        $this->assertStringNotContainsString('LATEST DEPLOYMENT BUILD', $consoleReport);
        $this->assertStringNotContainsString('lvh.me', $consoleReport);
    }
}
