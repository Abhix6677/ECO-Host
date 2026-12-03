<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Services\AppTemplateService;
use App\Services\StorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppTemplateServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_returns_all_four_marketplace_templates(): void
    {
        $service = app(AppTemplateService::class);
        $templates = $service->getAvailableTemplates();

        $this->assertCount(4, $templates);
        $this->assertArrayHasKey('static-tailwind', $templates);
        $this->assertArrayHasKey('nodejs-express', $templates);
        $this->assertArrayHasKey('python-fastapi', $templates);
        $this->assertArrayHasKey('php-micro', $templates);

        $tailwind = $templates['static-tailwind'];
        $this->assertEquals('static', $tailwind['project_type']);
        $this->assertEquals('index.html', $tailwind['entry_point']);

        $express = $templates['nodejs-express'];
        $this->assertEquals('nodejs', $express['project_type']);
        $this->assertEquals('server.js', $express['entry_point']);

        $fastapi = $templates['python-fastapi'];
        $this->assertEquals('python', $fastapi['project_type']);
        $this->assertEquals('app.py', $fastapi['entry_point']);

        $php = $templates['php-micro'];
        $this->assertEquals('php', $php['project_type']);
        $this->assertEquals('index.php', $php['entry_point']);
    }

    public function test_scaffold_template_writes_files_to_directory(): void
    {
        $service = app(AppTemplateService::class);
        $tmpDir = storage_path('app/testing_scaffold_' . uniqid());

        try {
            $meta = $service->scaffoldTemplate('nodejs-express', $tmpDir);

            $this->assertGreaterThanOrEqual(3, $meta['fileCount']);
            $this->assertFileExists($tmpDir . '/server.js');
            $this->assertFileExists($tmpDir . '/package.json');
            $this->assertFileExists($tmpDir . '/README.md');

            $serverContent = file_get_contents($tmpDir . '/server.js');
            $this->assertStringContainsString('/health', $serverContent);
        } finally {
            if (is_dir($tmpDir)) {
                $storage = app(StorageService::class);
                $storage->deleteDirectory($tmpDir);
            }
        }
    }

    public function test_user_can_create_website_from_template_preset(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('websites.store'), [
            'name'         => 'My Tailwind App',
            'subdomain'    => 'tailwind-' . uniqid(),
            'source_type'  => 'template',
            'template_id'  => 'static-tailwind',
            'auto_deploy'  => 0,
        ]);

        $response->assertRedirect(route('websites.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('websites', [
            'user_id'      => $user->id,
            'name'         => 'My Tailwind App',
            'project_type' => 'static',
            'status'       => 'ready',
        ]);

        $website = Website::where('user_id', $user->id)->first();
        $this->assertNotNull($website);
        $this->assertStringStartsWith('template:', $website->original_filename);

        $destDir = storage_path('app/' . $website->storage_path);
        $this->assertFileExists($destDir . '/index.html');
        $this->assertFileExists($destDir . '/README.md');
    }

    public function test_template_creation_rejects_invalid_template_id(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('websites.store'), [
            'name'         => 'Malicious Template Request',
            'source_type'  => 'template',
            'template_id'  => 'non-existent-template-slug',
            'auto_deploy'  => 0,
        ]);

        $response->assertSessionHasErrors(['template_id']);
    }

    public function test_create_view_renders_template_presets(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('websites.create'));

        $response->assertStatus(200);
        $response->assertSee('Marketplace Presets');
        $response->assertSee('Tailwind CSS Modern Dashboard');
        $response->assertSee('Node.js Express Microservice');
        $response->assertSee('Python FastAPI Microservice');
        $response->assertSee('PHP 8 Modern Micro-App');
    }
}
