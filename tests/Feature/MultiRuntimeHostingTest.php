<?php

namespace Tests\Feature;

use App\Models\Deployment;
use App\Models\Node;
use App\Models\User;
use App\Models\Website;
use App\Services\CoCalcReceiverService;
use App\Services\IngressRoutingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class MultiRuntimeHostingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    // -------------------------------------------------------------------------
    // Helper Methods to create sample archives
    // -------------------------------------------------------------------------

    private function createStaticZip(): UploadedFile
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'eco_static_') . '.zip';
        $zip = new ZipArchive();
        $zip->open($tempPath, ZipArchive::CREATE);
        $zip->addFromString('index.html', '<!DOCTYPE html><html><body><h1>Static EcoHost</h1></body></html>');
        $zip->addFromString('assets/style.css', 'body { background: #f0f; }');
        $zip->addFromString('assets/script.js', 'console.log("ready");');
        $zip->close();
        return new UploadedFile($tempPath, 'static-site.zip', 'application/zip', null, true);
    }

    private function createVanillaPhpZip(): UploadedFile
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'eco_php_') . '.zip';
        $zip = new ZipArchive();
        $zip->open($tempPath, ZipArchive::CREATE);
        $zip->addFromString('index.php', '<?php echo "Hello from EcoHost Vanilla PHP! Version: " . PHP_VERSION; ?>');
        $zip->addFromString('info.php', '<?php phpinfo(); ?>');
        $zip->addFromString('style.css', 'body { font-family: sans-serif; }');
        $zip->close();
        return new UploadedFile($tempPath, 'php-app.zip', 'application/zip', null, true);
    }

    private function createLaravelZip(): UploadedFile
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'eco_laravel_') . '.zip';
        $zip = new ZipArchive();
        $zip->open($tempPath, ZipArchive::CREATE);
        $zip->addFromString('artisan', '#!/usr/bin/env php' . PHP_EOL . '<?php define("LARAVEL_START", microtime(true));');
        $zip->addFromString('composer.json', json_encode([
            'name' => 'ecohost/sample-laravel',
            'type' => 'project',
            'require' => ['php' => '^8.2', 'laravel/framework' => '^11.0'],
        ]));
        $zip->addFromString('public/index.php', '<?php echo "Laravel EcoHost Booted"; ?>');
        $zip->addFromString('bootstrap/app.php', '<?php return null;');
        $zip->addFromString('.env.example', 'APP_NAME=Laravel' . PHP_EOL . 'APP_ENV=production');
        $zip->close();
        return new UploadedFile($tempPath, 'laravel-app.zip', 'application/zip', null, true);
    }

    private function createInvalidPhpZip(): UploadedFile
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'eco_invalid_php_') . '.zip';
        $zip = new ZipArchive();
        $zip->open($tempPath, ZipArchive::CREATE);
        $zip->addFromString('helper.php', '<?php function help() {} ?>');
        $zip->addFromString('readme.txt', 'This is missing index.php');
        $zip->close();
        return new UploadedFile($tempPath, 'invalid-php.zip', 'application/zip', null, true);
    }

    // -------------------------------------------------------------------------
    // 1. Static Website Hosting Tests
    // -------------------------------------------------------------------------

    public function test_static_website_upload_and_auto_detection(): void
    {
        $response = $this->actingAs($this->user)->post('/websites', [
            'name'         => 'Pure HTML Website',
            'project_type' => 'auto',
            'zip_file'     => $this->createStaticZip(),
        ]);

        $response->assertRedirect('/websites');
        $this->assertDatabaseHas('websites', [
            'user_id'      => $this->user->id,
            'name'         => 'Pure HTML Website',
            'project_type' => 'static',
            'status'       => 'ready',
        ]);

        $website = Website::where('name', 'Pure HTML Website')->first();
        $this->assertFalse($website->isDynamic());
        $this->assertFalse($website->isLaravel());
        $this->assertFalse($website->isPhp());
    }

    public function test_static_website_rejects_server_side_scripts(): void
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'eco_bad_static_') . '.zip';
        $zip = new ZipArchive();
        $zip->open($tempPath, ZipArchive::CREATE);
        $zip->addFromString('index.html', '<h1>Static Home</h1>');
        $zip->addFromString('backdoor.php', '<?php echo "Malicious"; ?>');
        $zip->close();
        $file = new UploadedFile($tempPath, 'bad-static.zip', 'application/zip', null, true);

        $response = $this->actingAs($this->user)->post('/websites', [
            'name'         => 'Attempted Script in Static',
            'project_type' => 'static',
            'zip_file'     => $file,
        ]);

        $this->assertDatabaseMissing('websites', ['name' => 'Attempted Script in Static']);
        $response->assertSessionHas('error');
    }

    // -------------------------------------------------------------------------
    // 2. Vanilla PHP Application Hosting Tests
    // -------------------------------------------------------------------------

    public function test_vanilla_php_upload_and_auto_detection(): void
    {
        $response = $this->actingAs($this->user)->post('/websites', [
            'name'         => 'My First PHP Script',
            'project_type' => 'auto',
            'zip_file'     => $this->createVanillaPhpZip(),
        ]);

        $response->assertRedirect('/websites');
        $this->assertDatabaseHas('websites', [
            'user_id'      => $this->user->id,
            'name'         => 'My First PHP Script',
            'project_type' => 'php',
            'status'       => 'ready',
        ]);

        $website = Website::where('name', 'My First PHP Script')->first();
        $this->assertTrue($website->isDynamic());
        $this->assertTrue($website->isPhp());
        $this->assertFalse($website->isLaravel());
    }

    public function test_vanilla_php_upload_with_custom_configuration(): void
    {
        $response = $this->actingAs($this->user)->post('/websites', [
            'name'         => 'PHP 8.3 Custom App',
            'project_type' => 'php',
            'php_version'  => '8.3',
            'docroot'      => '',
            'env_vars'     => json_encode(['DB_HOST' => '127.0.0.1', 'DB_NAME' => 'testdb']),
            'zip_file'     => $this->createVanillaPhpZip(),
        ]);

        $response->assertRedirect('/websites');
        $website = Website::where('name', 'PHP 8.3 Custom App')->first();

        $this->assertNotNull($website);
        $this->assertSame('php', $website->project_type);
        $this->assertSame('8.3', $website->php_version);
        $this->assertEquals(['DB_HOST' => '127.0.0.1', 'DB_NAME' => 'testdb'], $website->getEnvArray());
    }

    public function test_php_website_without_entrypoint_is_rejected(): void
    {
        $response = $this->actingAs($this->user)->post('/websites', [
            'name'         => 'Broken PHP App',
            'project_type' => 'php',
            'zip_file'     => $this->createInvalidPhpZip(),
        ]);

        $this->assertDatabaseMissing('websites', ['name' => 'Broken PHP App']);
        $response->assertSessionHas('error');
    }

    // -------------------------------------------------------------------------
    // 3. Laravel Framework Hosting Tests
    // -------------------------------------------------------------------------

    public function test_laravel_application_upload_and_auto_detection(): void
    {
        $response = $this->actingAs($this->user)->post('/websites', [
            'name'         => 'EcoHost Laravel SaaS',
            'project_type' => 'auto',
            'zip_file'     => $this->createLaravelZip(),
        ]);

        $response->assertRedirect('/websites');
        $this->assertDatabaseHas('websites', [
            'user_id'      => $this->user->id,
            'name'         => 'EcoHost Laravel SaaS',
            'project_type' => 'laravel',
            'docroot'      => 'public',
            'status'       => 'ready',
        ]);

        $website = Website::where('name', 'EcoHost Laravel SaaS')->first();
        $this->assertTrue($website->isDynamic());
        $this->assertTrue($website->isLaravel());
        $this->assertTrue($website->isPhp());
    }

    public function test_laravel_application_with_custom_env_and_docroot(): void
    {
        $envData = [
            'APP_NAME'       => 'ProductionSaaS',
            'APP_ENV'        => 'production',
            'APP_KEY'        => 'base64:6kYhKj43u9e52y5jH68kHh61b782y1b2u68kHh61b78=',
            'DB_CONNECTION'  => 'sqlite',
        ];

        $response = $this->actingAs($this->user)->post('/websites', [
            'name'         => 'Custom Config Laravel App',
            'project_type' => 'laravel',
            'php_version'  => '8.4',
            'docroot'      => 'public',
            'env_vars'     => json_encode($envData),
            'zip_file'     => $this->createLaravelZip(),
        ]);

        $response->assertRedirect('/websites');
        $website = Website::where('name', 'Custom Config Laravel App')->first();

        $this->assertNotNull($website);
        $this->assertSame('laravel', $website->project_type);
        $this->assertSame('public', $website->docroot);
        $this->assertSame('8.4', $website->php_version);
        $this->assertEquals($envData, $website->getEnvArray());
    }

    // -------------------------------------------------------------------------
    // 4. Ingress Reverse Proxy Full HTTP Verbs Tests
    // -------------------------------------------------------------------------

    public function test_ingress_proxies_all_http_verbs_and_payloads(): void
    {
        $node = Node::create([
            'name'              => 'Worker Node Alpha',
            'slug'              => 'worker-alpha',
            'base_url'          => 'http://127.0.0.1:9050',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now(),
        ]);

        $website = Website::create([
            'user_id'           => $this->user->id,
            'uuid'              => (string) Str::uuid(),
            'name'              => 'API Proxy Site',
            'slug'              => 'api-site',
            'project_type'      => 'php',
            'docroot'           => '',
            'original_filename' => 'site.zip',
            'storage_path'      => 'websites/fake',
            'status'            => 'live',
        ]);

        // Mock upstream responses on the worker node for various HTTP verbs
        Http::fake([
            'http://127.0.0.1:9050/site/api-site/users' => function (\Illuminate\Http\Client\Request $req) {
                return match (strtoupper($req->method())) {
                    'GET'     => Http::response(['action' => 'list_users', 'data' => []], 200),
                    'POST'    => Http::response(['action' => 'user_created', 'payload' => json_decode($req->body(), true)], 201),
                    'PUT'     => Http::response(['action' => 'user_updated', 'payload' => json_decode($req->body(), true)], 200),
                    'DELETE'  => Http::response(['action' => 'user_deleted'], 204),
                    'PATCH'   => Http::response(['action' => 'user_patched'], 200),
                    'OPTIONS' => Http::response(['methods' => ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS']], 200),
                    default   => Http::response(['error' => 'Method not allowed'], 405),
                };
            },
        ]);

        // 1. GET Request
        $getResp = $this->get('/live/api-site/users');
        $getResp->assertStatus(200);
        $this->assertSame('list_users', $getResp->json('action'));
        $this->assertSame('EcoHost-Node/Worker Node Alpha', $getResp->headers->get('X-Served-By'));

        // 2. POST Request with JSON Body
        $postResp = $this->postJson('/live/api-site/users', ['name' => 'Alice Doe', 'email' => 'alice@test.com']);
        $postResp->assertStatus(201);
        $this->assertSame('user_created', $postResp->json('action'));
        $this->assertSame('Alice Doe', $postResp->json('payload.name'));

        // 3. PUT Request
        $putResp = $this->putJson('/live/api-site/users', ['name' => 'Alice Updated']);
        $putResp->assertStatus(200);
        $this->assertSame('user_updated', $putResp->json('action'));

        // 4. DELETE Request
        $delResp = $this->delete('/live/api-site/users');
        $delResp->assertStatus(204);

        // 5. PATCH Request
        $patchResp = $this->patch('/live/api-site/users');
        $patchResp->assertStatus(200);
        $this->assertSame('user_patched', $patchResp->json('action'));

        // 6. OPTIONS Request
        $optResp = $this->call('OPTIONS', '/live/api-site/users');
        $optResp->assertStatus(200);
        $this->assertContains('POST', $optResp->json('methods'));
    }

    public function test_ingress_forwards_custom_client_headers(): void
    {
        $node = Node::create([
            'name'              => 'Worker Node Beta',
            'slug'              => 'worker-beta',
            'base_url'          => 'http://127.0.0.1:9051',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now(),
        ]);

        $website = Website::create([
            'user_id'           => $this->user->id,
            'uuid'              => (string) Str::uuid(),
            'name'              => 'Header Test Site',
            'slug'              => 'header-site',
            'project_type'      => 'laravel',
            'original_filename' => 'site.zip',
            'storage_path'      => 'websites/fake2',
            'status'            => 'live',
        ]);

        Http::fake([
            'http://127.0.0.1:9051/site/header-site/auth-check' => function (\Illuminate\Http\Client\Request $req) {
                return Http::response([
                    'auth_header' => $req->header('Authorization')[0] ?? null,
                    'accept'      => $req->header('Accept')[0] ?? null,
                    'user_agent'  => $req->header('User-Agent')[0] ?? null,
                ], 200);
            },
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer sample-secret-token-12345',
            'Accept'        => 'application/json',
            'User-Agent'    => 'EcoHostClient/1.0',
        ])->get('/live/header-site/auth-check');

        $response->assertStatus(200);
        $this->assertSame('Bearer sample-secret-token-12345', $response->json('auth_header'));
        $this->assertSame('application/json', $response->json('accept'));
        $this->assertSame('EcoHostClient/1.0', $response->json('user_agent'));
    }

    public function test_hosted_site_is_exempt_from_csrf_verification(): void
    {
        $node = Node::create([
            'name'              => 'Worker Node Gamma',
            'slug'              => 'worker-gamma',
            'base_url'          => 'http://127.0.0.1:9052',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now(),
        ]);

        $website = Website::create([
            'user_id'           => $this->user->id,
            'uuid'              => (string) Str::uuid(),
            'name'              => 'Guest Form Site',
            'slug'              => 'guest-form',
            'project_type'      => 'php',
            'original_filename' => 'site.zip',
            'storage_path'      => 'websites/fake3',
            'status'            => 'live',
        ]);

        Http::fake([
            'http://127.0.0.1:9052/site/guest-form/contact' => Http::response([
                'status'  => 'success',
                'message' => 'Contact form submitted successfully without CSRF block',
            ], 200),
        ]);

        // Standard POST without CSRF token (_token) to hosted guest route
        $response = $this->post('/live/guest-form/contact', [
            'name'    => 'John Doe',
            'message' => 'Hello from contact form',
        ]);

        // Must succeed with 200 (not 419 Page Expired CSRF failure)
        $response->assertStatus(200);
        $this->assertSame('success', $response->json('status'));
    }

    // -------------------------------------------------------------------------
    // 5. Deployment Service Payload & Worker Node Provisioning Tests
    // -------------------------------------------------------------------------

    public function test_deployment_service_transmits_runtime_and_env_payload(): void
    {
        $node = Node::create([
            'name'              => 'Deploy Receiver Node',
            'slug'              => 'deploy-node',
            'base_url'          => 'http://127.0.0.1:9099',
            'status'            => Node::STATUS_ACTIVE,
            'last_heartbeat_at' => now(),
        ]);

        // Create temporary storage directory with index.php
        $dir = 'websites/user_' . $this->user->id . '/' . Str::uuid();
        $absDir = storage_path('app/' . $dir);
        @mkdir($absDir, 0777, true);
        file_put_contents($absDir . '/index.php', '<?php echo "Hello World"; ?>');

        $website = Website::create([
            'user_id'           => $this->user->id,
            'uuid'              => (string) Str::uuid(),
            'name'              => 'Full Deploy Test Site',
            'slug'              => 'deploy-site',
            'project_type'      => 'php',
            'docroot'           => '',
            'php_version'       => '8.3',
            'env_vars'          => json_encode(['APP_SECRET' => 'xyz123']),
            'original_filename' => 'site.zip',
            'storage_path'      => $dir,
            'status'            => 'ready',
        ]);

        $capturedPayload = [];
        Http::fake([
            'http://127.0.0.1:9099/api/deploy' => function (\Illuminate\Http\Client\Request $req) use (&$capturedPayload) {
                if ($req->isMultipart()) {
                    foreach ($req->data() as $part) {
                        if (isset($part['name'])) {
                            $capturedPayload[$part['name']] = $part['contents'] ?? null;
                        }
                    }
                } else {
                    $capturedPayload = $req->data();
                }

                return Http::response([
                    'status'        => 'success',
                    'message'       => 'PHP App deployed and supervisor launched',
                    'assigned_port' => 10005,
                    'supervisor'    => ['pid' => 98765, 'port' => 10005],
                    'live_url'      => 'http://127.0.0.1:9099/site/deploy-site',
                ], 200);
            },
        ]);

        $service = app(CoCalcReceiverService::class);
        $result = $service->deployToNode($website, $node);

        $this->assertSame('success', $result['status']);
        $this->assertSame(10005, $result['assigned_port']);

        // Verify website model updated assigned_port from receiver supervisor
        $website->refresh();
        $this->assertSame(10005, $website->assigned_port);

        // Verify transmitted multipart metadata
        $this->assertSame('php', $capturedPayload['project_type']);
        $this->assertSame('8.3', $capturedPayload['php_version']);
        $this->assertStringContainsString('APP_SECRET', $capturedPayload['env_vars']);
        $this->assertSame((string) $website->uuid, $capturedPayload['site_uuid']);
    }

    // -------------------------------------------------------------------------
    // 6. Multi-File-Type & Comprehensive MIME Resolution Tests
    // -------------------------------------------------------------------------

    public function test_static_website_with_index_htm_upload_and_auto_detection(): void
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'eco_htm_') . '.zip';
        $zip = new ZipArchive();
        $zip->open($tempPath, ZipArchive::CREATE);
        $zip->addFromString('index.htm', '<!DOCTYPE html><html><body><h1>Legacy HTM Home</h1></body></html>');
        $zip->addFromString('style.css', 'body { color: #333; }');
        $zip->close();
        $file = new UploadedFile($tempPath, 'site-with-htm.zip', 'application/zip', null, true);

        $response = $this->actingAs($this->user)->post('/websites', [
            'name'         => 'Site With Index HTM',
            'project_type' => 'auto',
            'zip_file'     => $file,
        ]);

        $response->assertRedirect('/websites');
        $this->assertDatabaseHas('websites', [
            'user_id'      => $this->user->id,
            'name'         => 'Site With Index HTM',
            'project_type' => 'static',
            'entry_point'  => 'index.htm',
            'status'       => 'ready',
        ]);

        $website = Website::where('name', 'Site With Index HTM')->first();
        $this->assertNotNull($website);
        $this->assertSame('index.htm', $website->entry_point);
    }

    public function test_static_website_accepts_diverse_web_assets_and_media(): void
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'eco_diverse_') . '.zip';
        $zip = new ZipArchive();
        $zip->open($tempPath, ZipArchive::CREATE);
        $zip->addFromString('index.html', '<h1>Modern Web App</h1>');
        $zip->addFromString('app.wasm', "\x00\x61\x73\x6d\x01\x00\x00\x00"); // WASM binary header
        $zip->addFromString('images/banner.avif', 'fake-avif-bytes');
        $zip->addFromString('images/photo.webp', 'fake-webp-bytes');
        $zip->addFromString('images/logo.svg', '<svg></svg>');
        $zip->addFromString('media/video.mp4', 'fake-mp4-stream');
        $zip->addFromString('media/audio.mp3', 'fake-mp3-audio');
        $zip->addFromString('docs/manual.pdf', '%PDF-1.4 sample');
        $zip->addFromString('data/records.csv', "id,name\n1,Alpha");
        $zip->addFromString('data/config.yaml', "version: 1\nenv: prod");
        $zip->addFromString('data/notes.md', "# Release Notes");
        $zip->addFromString('app.webmanifest', '{"name": "EcoApp"}');
        $zip->addFromString('fonts/font.woff2', 'fake-woff2-font');
        $zip->addFromString('app.js.map', '{"version": 3}');
        $zip->close();
        $file = new UploadedFile($tempPath, 'diverse-assets.zip', 'application/zip', null, true);

        $response = $this->actingAs($this->user)->post('/websites', [
            'name'         => 'Diverse Web Assets App',
            'project_type' => 'static',
            'zip_file'     => $file,
        ]);

        $response->assertRedirect('/websites');
        $this->assertDatabaseHas('websites', [
            'user_id'      => $this->user->id,
            'name'         => 'Diverse Web Assets App',
            'project_type' => 'static',
            'status'       => 'ready',
        ]);
    }

    public function test_ingress_local_fallback_serves_diverse_file_types_with_correct_mime_headers(): void
    {
        $slug = 'mime-test-' . Str::random(8);
        $website = Website::create([
            'user_id'           => $this->user->id,
            'uuid'              => (string) Str::uuid(),
            'name'              => 'MIME Test Site',
            'slug'              => $slug,
            'project_type'      => 'static',
            'entry_point'       => 'index.html',
            'original_filename' => 'mime.zip',
            'storage_path'      => 'websites/fake_mime',
            'status'            => 'live',
        ]);

        $siteDir = public_path('storage/sites/' . $slug);
        @mkdir($siteDir . '/assets', 0777, true);
        @mkdir($siteDir . '/images', 0777, true);
        @mkdir($siteDir . '/media', 0777, true);
        @mkdir($siteDir . '/docs', 0777, true);
        @mkdir($siteDir . '/data', 0777, true);
        @mkdir($siteDir . '/fonts', 0777, true);

        file_put_contents($siteDir . '/index.html', '<h1>Hello</h1>');
        file_put_contents($siteDir . '/assets/app.wasm', "\x00\x61\x73\x6d\x01\x00\x00\x00");
        file_put_contents($siteDir . '/images/banner.avif', 'avif-bytes');
        file_put_contents($siteDir . '/images/photo.webp', 'webp-bytes');
        file_put_contents($siteDir . '/images/logo.svg', '<svg></svg>');
        file_put_contents($siteDir . '/media/video.mp4', 'mp4-bytes');
        file_put_contents($siteDir . '/media/audio.mp3', 'mp3-bytes');
        file_put_contents($siteDir . '/docs/manual.pdf', '%PDF-1.4');
        file_put_contents($siteDir . '/data/records.csv', "col1,col2\nval1,val2");
        file_put_contents($siteDir . '/data/config.yaml', "server:\n  port: 8080");
        file_put_contents($siteDir . '/data/notes.md', "## Markdown Content");
        file_put_contents($siteDir . '/manifest.webmanifest', '{"theme_color": "#000"}');
        file_put_contents($siteDir . '/fonts/inter.woff2', 'woff2-bytes');
        file_put_contents($siteDir . '/app.js.map', '{"mappings": ""}');

        try {
            // Verify exact MIME headers for modern web formats
            $wasmResp = $this->get("/live/{$slug}/assets/app.wasm");
            $wasmResp->assertStatus(200);
            $this->assertStringContainsString('application/wasm', $wasmResp->headers->get('Content-Type'));

            $avifResp = $this->get("/live/{$slug}/images/banner.avif");
            $avifResp->assertStatus(200);
            $this->assertStringContainsString('image/avif', $avifResp->headers->get('Content-Type'));

            $webpResp = $this->get("/live/{$slug}/images/photo.webp");
            $webpResp->assertStatus(200);
            $this->assertStringContainsString('image/webp', $webpResp->headers->get('Content-Type'));

            $svgResp = $this->get("/live/{$slug}/images/logo.svg");
            $svgResp->assertStatus(200);
            $this->assertStringContainsString('image/svg+xml', $svgResp->headers->get('Content-Type'));

            $mp4Resp = $this->get("/live/{$slug}/media/video.mp4");
            $mp4Resp->assertStatus(200);
            $this->assertStringContainsString('video/mp4', $mp4Resp->headers->get('Content-Type'));

            $mp3Resp = $this->get("/live/{$slug}/media/audio.mp3");
            $mp3Resp->assertStatus(200);
            $this->assertStringContainsString('audio/mpeg', $mp3Resp->headers->get('Content-Type'));

            $pdfResp = $this->get("/live/{$slug}/docs/manual.pdf");
            $pdfResp->assertStatus(200);
            $this->assertStringContainsString('application/pdf', $pdfResp->headers->get('Content-Type'));

            $csvResp = $this->get("/live/{$slug}/data/records.csv");
            $csvResp->assertStatus(200);
            $this->assertStringContainsString('text/csv', $csvResp->headers->get('Content-Type'));

            $yamlResp = $this->get("/live/{$slug}/data/config.yaml");
            $yamlResp->assertStatus(200);
            $this->assertStringContainsString('text/yaml', $yamlResp->headers->get('Content-Type'));

            $mdResp = $this->get("/live/{$slug}/data/notes.md");
            $mdResp->assertStatus(200);
            $this->assertStringContainsString('text/markdown', $mdResp->headers->get('Content-Type'));

            $manifestResp = $this->get("/live/{$slug}/manifest.webmanifest");
            $manifestResp->assertStatus(200);
            $this->assertStringContainsString('application/manifest+json', $manifestResp->headers->get('Content-Type'));

            $woff2Resp = $this->get("/live/{$slug}/fonts/inter.woff2");
            $woff2Resp->assertStatus(200);
            $this->assertStringContainsString('font/woff2', $woff2Resp->headers->get('Content-Type'));

            $mapResp = $this->get("/live/{$slug}/app.js.map");
            $mapResp->assertStatus(200);
            $this->assertStringContainsString('application/json', $mapResp->headers->get('Content-Type'));
        } finally {
            $this->deleteDirectory($siteDir);
        }
    }

    public function test_ingress_local_fallback_resolves_index_htm_and_subdirectories(): void
    {
        $slug = 'fallback-entry-' . Str::random(8);
        $website = Website::create([
            'user_id'           => $this->user->id,
            'uuid'              => (string) Str::uuid(),
            'name'              => 'Fallback Entry Site',
            'slug'              => $slug,
            'project_type'      => 'static',
            'entry_point'       => 'index.htm',
            'original_filename' => 'fallback.zip',
            'storage_path'      => 'websites/fake_fallback',
            'status'            => 'live',
        ]);

        $siteDir = public_path('storage/sites/' . $slug);
        @mkdir($siteDir . '/blog', 0777, true);
        file_put_contents($siteDir . '/index.htm', '<h1>Home via index.htm</h1>');
        file_put_contents($siteDir . '/blog/index.html', '<h2>Blog Index Page</h2>');

        try {
            // Root request resolves index.htm
            $rootResp = $this->get("/live/{$slug}");
            $rootResp->assertStatus(200);
            $this->assertStringContainsString('Home via index.htm', $rootResp->getContent());

            // Subdirectory request resolves blog/index.html
            $blogResp = $this->get("/live/{$slug}/blog");
            $blogResp->assertStatus(200);
            $this->assertStringContainsString('Blog Index Page', $blogResp->getContent());
        } finally {
            $this->deleteDirectory($siteDir);
        }
    }

    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = "$dir/$file";
            is_dir($path) ? $this->deleteDirectory($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}

