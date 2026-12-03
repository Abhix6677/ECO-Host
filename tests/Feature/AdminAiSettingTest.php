<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminAiSettingTest extends TestCase
{
    use RefreshDatabase;

    private User $normalUser;
    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->normalUser = User::factory()->create(['is_admin' => false]);
        $this->adminUser  = User::factory()->create(['is_admin' => true]);
    }

    public function test_non_admin_cannot_view_admin_ai_settings(): void
    {
        $response = $this->actingAs($this->normalUser)->get('/admin/ai-settings');
        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
    }

    public function test_admin_can_view_admin_ai_settings(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/ai-settings');
        $response->assertStatus(200);
        $response->assertSee('AI Multi-Runtime Orchestrator');
        $response->assertSee('OpenAI');
    }

    public function test_admin_can_save_ai_settings(): void
    {
        $response = $this->actingAs($this->adminUser)->post('/admin/ai-settings', [
            'base_url'   => 'https://api.groq.com/openai/v1',
            'api_key'    => 'gsk_samplekey12345',
            'model'      => 'llama-3.3-70b-versatile',
            'is_enabled' => '1',
        ]);

        $response->assertRedirect(route('admin.ai.settings'));
        $response->assertSessionHas('success');

        $setting = AiSetting::current();
        $this->assertSame('https://api.groq.com/openai/v1', $setting->base_url);
        $this->assertSame('gsk_samplekey12345', $setting->api_key);
        $this->assertSame('llama-3.3-70b-versatile', $setting->model);
        $this->assertTrue($setting->is_enabled);
    }

    public function test_admin_can_test_ai_connection_success(): void
    {
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => 'Hello! EcoHost AI is connected and ready.',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->adminUser)->postJson('/admin/ai-settings/test', [
            'base_url' => 'https://api.openai.com/v1',
            'api_key'  => 'sk-valid-key',
            'model'    => 'gpt-4o-mini',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'model'   => 'gpt-4o-mini',
        ]);
    }

    public function test_admin_test_ai_connection_failure(): void
    {
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'error' => [
                    'message' => 'Incorrect API key provided',
                ],
            ], 401),
        ]);

        $response = $this->actingAs($this->adminUser)->postJson('/admin/ai-settings/test', [
            'base_url' => 'https://api.openai.com/v1',
            'api_key'  => 'sk-invalid-key',
            'model'    => 'gpt-4o-mini',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
    }
}
