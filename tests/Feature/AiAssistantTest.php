<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Models\Deployment;
use App\Models\Node;
use App\Models\TerminalSession;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteHealthProbe;
use App\Services\AiAssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure AI Setting is configured
        AiSetting::current()->update([
            'is_enabled' => true,
            'base_url' => 'https://swimmer-debtless-pushchair.ngrok-free.dev/v1',
            'model' => 'ag/gemini-3.8-flash-high',
            'api_key' => 'dummy-test-key',
        ]);
    }

    public function test_guest_cannot_access_ai_chat_endpoint()
    {
        $response = $this->post(route('admin.ai.chat'), [
            'message' => 'Hello',
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_ai_settings_page_renders_with_chatbox_and_terminal_context()
    {
        $user = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($user)->get(route('admin.ai.settings'));

        $response->assertStatus(200);
        $response->assertSee('EcoHost AI Assistant');
        $response->assertSee('Codebase Inspector &amp; Terminal Runner', false);
        $response->assertSee('/admin/ai-assistant/chat');
        // Ensure "How One-Click AI Hosting Works" was completely replaced
        $response->assertDontSee('How One-Click AI Hosting Works');
    }

    public function test_service_strictly_blocks_env_and_path_traversal()
    {
        $service = new AiAssistantService();

        // Reflection to test toolReadCodebaseFile directly
        $method = new \ReflectionMethod(AiAssistantService::class, 'toolReadCodebaseFile');
        $method->setAccessible(true);

        // Test .env block
        $resultEnv = $method->invoke($service, ['file_path' => '.env']);
        $this->assertArrayHasKey('error', $resultEnv);
        $this->assertStringContainsString('Security restriction', $resultEnv['error']);

        // Test path traversal block
        $resultTraversal = $method->invoke($service, ['file_path' => '../secret.txt']);
        $this->assertArrayHasKey('error', $resultTraversal);
        $this->assertStringContainsString('traversal not allowed', $resultTraversal['error']);

        // Test valid file read
        $resultValid = $method->invoke($service, ['file_path' => 'routes/web.php', 'offset' => 1, 'limit' => 10]);
        $this->assertArrayHasKey('content', $resultValid);
        $this->assertEquals(10, $resultValid['lines_returned']);
    }

    public function test_service_list_codebase_files_and_search()
    {
        $service = new AiAssistantService();

        $listMethod = new \ReflectionMethod(AiAssistantService::class, 'toolListCodebaseFiles');
        $listMethod->setAccessible(true);

        $listResult = $listMethod->invoke($service, ['path' => 'app/Models']);
        $this->assertArrayHasKey('items', $listResult);
        $this->assertGreaterThan(0, $listResult['total_items']);

        $searchMethod = new \ReflectionMethod(AiAssistantService::class, 'toolSearchCodebase');
        $searchMethod->setAccessible(true);

        $searchResult = $searchMethod->invoke($service, ['query' => 'AiAssistantService', 'directory' => 'app']);
        $this->assertArrayHasKey('results', $searchResult);
        $this->assertGreaterThan(0, $searchResult['total_matches']);
    }

    public function test_service_list_terminals_and_nodes()
    {
        $service = new AiAssistantService();

        $terminalMethod = new \ReflectionMethod(AiAssistantService::class, 'toolListTerminals');
        $terminalMethod->setAccessible(true);

        $result = $terminalMethod->invoke($service);
        $this->assertArrayHasKey('terminal_sessions', $result);
        $this->assertArrayHasKey('compute_nodes', $result);
    }

    public function test_chat_endpoint_validates_input_and_calls_service()
    {
        $user = User::factory()->create(['is_admin' => true]);

        // Mock OpenAI HTTP response
        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'I inspected the codebase and everything is running smoothly.',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson(route('admin.ai.chat'), [
            'message' => 'How does the routing work?',
            'history' => [
                ['role' => 'user', 'content' => 'Hi'],
                ['role' => 'assistant', 'content' => 'Hello!'],
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'reply' => 'I inspected the codebase and everything is running smoothly.',
        ]);
    }

    public function test_chat_can_execute_more_than_five_tool_steps_without_limit()
    {
        $user = User::factory()->create(['is_admin' => true]);

        // Mock 7 sequential tool calls followed by a final answer
        $sequence = [];
        for ($i = 1; $i <= 7; $i++) {
            $sequence[] = Http::response([
                'choices' => [
                    [
                        'message' => [
                            'role' => 'assistant',
                            'content' => '',
                            'tool_calls' => [
                                [
                                    'id' => "call_step_{$i}",
                                    'type' => 'function',
                                    'function' => [
                                        'name' => 'list_codebase_files',
                                        'arguments' => json_encode(['path' => 'app/Models']),
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200);
        }

        // Final answer after 7 tool iterations
        $sequence[] = Http::response([
            'choices' => [
                [
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'All 7 multi-step tool investigations completed successfully.',
                    ],
                ],
            ],
        ], 200);

        Http::fake([
            '*/chat/completions' => Http::sequence($sequence),
        ]);

        $response = $this->actingAs($user)->postJson(route('admin.ai.chat'), [
            'message' => 'Perform an in-depth 7-step analysis of the codebase.',
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertEquals('success', $data['status']);
        $this->assertEquals('All 7 multi-step tool investigations completed successfully.', $data['reply']);
        $this->assertCount(7, $data['activity']);
        $this->assertStringNotContainsString('Max tool reasoning steps reached', $data['reply']);
    }

    public function test_service_lists_websites_with_runtime_filter()
    {
        $user = User::factory()->create();

        $pythonSite = Website::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Flask Microservice',
            'slug' => 'flask-microservice',
            'project_type' => 'python',
            'framework' => 'flask',
            'python_version' => '3.11',
            'entry_point' => 'app.py',
            'assigned_port' => 8000,
            'original_filename' => 'flask.zip',
            'storage_path' => 'websites/' . $user->id . '/flask-microservice',
            'status' => 'live',
            'live_url' => 'http://flask-microservice.lvh.me:8000',
        ]);

        $nodeSite = Website::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Express API',
            'slug' => 'express-api',
            'project_type' => 'nodejs',
            'framework' => 'express',
            'assigned_port' => 3000,
            'original_filename' => 'express.zip',
            'storage_path' => 'websites/' . $user->id . '/express-api',
            'status' => 'live',
            'live_url' => 'http://express-api.lvh.me:3000',
        ]);

        $service = new AiAssistantService();
        $method = new \ReflectionMethod(AiAssistantService::class, 'toolListWebsites');
        $method->setAccessible(true);

        // Filter by runtime = python
        $result = $method->invoke($service, ['runtime' => 'python']);

        $this->assertEquals(1, $result['total_found']);
        $this->assertEquals('flask-microservice', $result['websites'][0]['slug']);
        $this->assertEquals('python', $result['websites'][0]['runtime']);
        $this->assertEquals(8000, $result['websites'][0]['assigned_port']);
    }

    public function test_service_gets_website_details_and_hides_sensitive_env()
    {
        $user = User::factory()->create();

        $site = Website::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'name' => 'FastAPI Dashboard',
            'slug' => 'fastapi-dashboard',
            'project_type' => 'python',
            'framework' => 'fastapi',
            'python_version' => '3.10',
            'entry_point' => 'main.py',
            'assigned_port' => 8080,
            'original_filename' => 'fastapi.zip',
            'storage_path' => 'websites/' . $user->id . '/fastapi-dashboard',
            'status' => 'live',
            'live_url' => 'http://fastapi-dashboard.lvh.me:8080',
            'env_vars' => json_encode([
                'DATABASE_URL' => 'postgres://user:secret@localhost/db',
                'API_SECRET_KEY' => 'super-secret-123',
                'DEBUG' => 'False',
            ]),
        ]);

        $service = new AiAssistantService();
        $method = new \ReflectionMethod(AiAssistantService::class, 'toolGetWebsiteDetails');
        $method->setAccessible(true);

        $result = $method->invoke($service, ['identifier' => 'fastapi-dashboard']);

        $this->assertArrayNotHasKey('error', $result);
        $this->assertEquals('FastAPI Dashboard', $result['name']);
        $this->assertEquals('python', $result['runtime']);
        $this->assertEquals('fastapi', $result['framework']);
        $this->assertEquals('main.py', $result['entry_point']);
        $this->assertEquals(8080, $result['assigned_port']);

        // Check that env var keys are listed, but sensitive secret values are NEVER exposed
        $this->assertContains('DATABASE_URL', $result['configured_env_vars']);
        $this->assertContains('API_SECRET_KEY', $result['configured_env_vars']);
        $this->assertContains('DEBUG', $result['configured_env_vars']);
        $this->assertStringNotContainsString('super-secret-123', json_encode($result));
        $this->assertStringNotContainsString('postgres://user:secret', json_encode($result));
    }

    public function test_service_retrieves_deployment_logs()
    {
        $user = User::factory()->create();

        $site = Website::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Django Portal',
            'slug' => 'django-portal',
            'project_type' => 'python',
            'framework' => 'django',
            'original_filename' => 'django.zip',
            'storage_path' => 'websites/' . $user->id . '/django-portal',
            'status' => 'live',
        ]);

        $deploy = Deployment::create([
            'uuid' => (string) Str::uuid(),
            'website_id' => $site->id,
            'user_id' => $user->id,
            'status' => 'live',
            'live_url' => 'http://django-portal.lvh.me:8000',
            'log_output' => "Installing dependencies from requirements.txt...\nCollecting django>=4.2\nSuccessfully installed django-4.2.11\nStarting gunicorn on port 8000\n[INFO] Listening at: http://0.0.0.0:8000 (1)",
            'deployed_at' => now(),
        ]);

        $service = new AiAssistantService();
        $method = new \ReflectionMethod(AiAssistantService::class, 'toolGetDeploymentLogs');
        $method->setAccessible(true);

        $result = $method->invoke($service, ['identifier' => 'django-portal']);

        $this->assertArrayNotHasKey('error', $result);
        $this->assertEquals('Django Portal', $result['website']);
        $this->assertCount(1, $result['deployments']);
        $this->assertEquals('live', $result['deployments'][0]['status']);
        $this->assertStringContainsString('Starting gunicorn on port 8000', $result['deployments'][0]['log_snippet']);
    }

    public function test_service_checks_website_health()
    {
        $user = User::factory()->create();

        $site = Website::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Flask App',
            'slug' => 'flask-app',
            'project_type' => 'python',
            'original_filename' => 'flask.zip',
            'storage_path' => 'websites/' . $user->id . '/flask-app',
            'status' => 'live',
            'last_health_status' => 'healthy',
            'last_latency_ms' => 45,
            'last_probed_at' => now(),
        ]);

        WebsiteHealthProbe::create([
            'website_id' => $site->id,
            'target_url' => 'http://flask-app.lvh.me:8000',
            'status_code' => 200,
            'latency_ms' => 42,
            'is_healthy' => true,
            'checked_at' => now(),
        ]);

        $service = new AiAssistantService();
        $method = new \ReflectionMethod(AiAssistantService::class, 'toolCheckWebsiteHealth');
        $method->setAccessible(true);

        $result = $method->invoke($service, ['identifier' => 'flask-app', 'run_live_probe' => false]);

        $this->assertArrayNotHasKey('error', $result);
        $this->assertEquals('Flask App', $result['website_name']);
        $this->assertEquals('healthy', $result['recorded_health']['status']);
        $this->assertEquals(45, $result['recorded_health']['latency_ms']);
        $this->assertCount(1, $result['recent_history']);
        $this->assertEquals(200, $result['recent_history'][0]['status_code']);
    }

    public function test_chat_diagnoses_python_deployment_via_tools()
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $site = Website::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $admin->id,
            'name' => 'My Python Website',
            'slug' => 'my-python-website',
            'project_type' => 'python',
            'framework' => 'flask',
            'python_version' => '3.11',
            'entry_point' => 'app.py',
            'assigned_port' => 8000,
            'original_filename' => 'mypython.zip',
            'storage_path' => 'websites/' . $admin->id . '/my-python-website',
            'status' => 'live',
            'live_url' => 'http://my-python-website.lvh.me:8000',
            'last_health_status' => 'healthy',
            'last_latency_ms' => 38,
        ]);

        Deployment::create([
            'uuid' => (string) Str::uuid(),
            'website_id' => $site->id,
            'user_id' => $admin->id,
            'status' => 'live',
            'live_url' => 'http://my-python-website.lvh.me:8000',
            'log_output' => "Building Flask app...\nInstalling pip packages...\n[INFO] Application online at port 8000",
            'deployed_at' => now(),
        ]);

        // Mock two-step tool calling:
        // Step 1: AI calls list_websites (runtime: python)
        // Step 2: AI receives site data and returns accurate diagnostic reply
        Http::fake([
            '*/chat/completions' => Http::sequence([
                // Turn 1: LLM decides to list python websites
                Http::response([
                    'choices' => [
                        [
                            'message' => [
                                'role' => 'assistant',
                                'content' => '',
                                'tool_calls' => [
                                    [
                                        'id' => 'call_list_websites_1',
                                        'type' => 'function',
                                        'function' => [
                                            'name' => 'list_websites',
                                            'arguments' => json_encode(['runtime' => 'python']),
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ], 200),
                // Turn 2: LLM answers with diagnosis
                Http::response([
                    'choices' => [
                        [
                            'message' => [
                                'role' => 'assistant',
                                'content' => "Yes, your Python website '**My Python Website**' (Flask on Python 3.11) is deployed properly! Status is live, bound to port 8000, and healthy.",
                            ],
                        ],
                    ],
                ], 200),
            ]),
        ]);

        $response = $this->actingAs($admin)->postJson(route('admin.ai.chat'), [
            'message' => 'my website deploy properly in python ?',
            'history' => [],
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertEquals('success', $data['status']);
        $this->assertStringContainsString('My Python Website', $data['reply']);
        $this->assertStringContainsString('Flask on Python 3.11', $data['reply']);
        $this->assertCount(1, $data['activity']);
        $this->assertEquals('list_websites', $data['activity'][0]['tool']);
    }
}
