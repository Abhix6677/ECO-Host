<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Models\User;
use App\Services\AiProjectAnalyzerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiProjectAnalyzerTest extends TestCase
{
    use RefreshDatabase;

    private AiProjectAnalyzerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(AiProjectAnalyzerService::class);
    }

    public function test_heuristic_detects_laravel_application(): void
    {
        $manifest = [
            'files' => [
                'artisan',
                'composer.json',
                'public/index.php',
                'bootstrap/app.php',
                '.env.example',
            ],
            'landmarks' => [
                '.env.example' => "APP_NAME=LaravelSaas\nAPP_ENV=local\nDB_CONNECTION=sqlite",
            ],
        ];

        $analysis = $this->service->heuristicAnalysis($manifest, 'auto');

        $this->assertSame('laravel', $analysis['project_type']);
        $this->assertSame('public', $analysis['docroot']);
        $this->assertSame('public/index.php', $analysis['entry_point']);
        $this->assertArrayHasKey('APP_NAME', $analysis['env_vars']);
        $this->assertSame('LaravelSaas', $analysis['env_vars']['APP_NAME']);
        $this->assertFalse($analysis['ai_assisted']);
    }

    public function test_heuristic_detects_nodejs_application(): void
    {
        $manifest = [
            'files' => [
                'package.json',
                'server.js',
                'routes/api.js',
            ],
            'landmarks' => [
                'package.json' => '{"name": "api-service", "main": "server.js"}',
            ],
        ];

        $analysis = $this->service->heuristicAnalysis($manifest, 'auto');

        $this->assertSame('nodejs', $analysis['project_type']);
        $this->assertSame('server.js', $analysis['entry_point']);
        $this->assertSame('node server.js', $analysis['start_command']);
        $this->assertFalse($analysis['ai_assisted']);
    }

    public function test_heuristic_detects_python_application(): void
    {
        $manifest = [
            'files' => [
                'requirements.txt',
                'app.py',
                'templates/index.html',
            ],
            'landmarks' => [
                'requirements.txt' => "flask==3.0.0\ngunicorn==21.2.0",
            ],
        ];

        $analysis = $this->service->heuristicAnalysis($manifest, 'auto');

        $this->assertSame('python', $analysis['project_type']);
        $this->assertSame('app.py', $analysis['entry_point']);
        $this->assertSame('python3 app.py', $analysis['start_command']);
        $this->assertFalse($analysis['ai_assisted']);
    }

    public function test_ai_query_analyzes_complex_project_when_configured(): void
    {
        $setting = AiSetting::current();
        $setting->update([
            'base_url'   => 'https://api.openai.com/v1',
            'api_key'    => 'sk-test-key-12345',
            'model'      => 'gpt-4o-mini',
            'is_enabled' => true,
        ]);

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'project_type'       => 'laravel',
                                'framework'          => 'Laravel 11',
                                'docroot'            => 'public',
                                'entry_point'        => 'public/index.php',
                                'start_command'      => 'php -S 0.0.0.0:$PORT -t public',
                                'php_version'        => '8.4',
                                'node_version'       => '20',
                                'python_version'     => '3.12',
                                'suggested_env_vars' => [
                                    'APP_NAME' => 'AI SaaS',
                                    'APP_ENV'  => 'production',
                                ],
                                'install_commands'   => ['composer install --no-dev'],
                                'confidence'         => 0.99,
                                'summary'            => 'AI verified Laravel 11 enterprise application with public/ docroot.',
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);

        // Create temporary directory with artisan and composer.json
        $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_ai_' . uniqid();
        @mkdir($tmpDir . '/public', 0777, true);
        file_put_contents($tmpDir . '/artisan', '<?php // artisan');
        file_put_contents($tmpDir . '/composer.json', '{"name": "test/app"}');
        file_put_contents($tmpDir . '/public/index.php', '<?php echo "app";');

        try {
            $analysis = $this->service->analyzeDirectory($tmpDir, 'auto');

            $this->assertTrue($analysis['ai_assisted']);
            $this->assertSame('laravel', $analysis['project_type']);
            $this->assertSame('Laravel 11', $analysis['framework']);
            $this->assertSame('public', $analysis['docroot']);
            $this->assertSame('8.4', $analysis['php_version']);
            $this->assertSame('AI SaaS', $analysis['env_vars']['APP_NAME']);
        } finally {
            @unlink($tmpDir . '/public/index.php');
            @rmdir($tmpDir . '/public');
            @unlink($tmpDir . '/artisan');
            @unlink($tmpDir . '/composer.json');
            @rmdir($tmpDir);
        }
    }
}
