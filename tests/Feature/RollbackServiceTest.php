<?php

namespace Tests\Feature;

use App\Models\Deployment;
use App\Models\User;
use App\Models\Website;
use App\Services\RollbackService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class RollbackServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_archive_deployment_package_and_verify_checksum_parity(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Rollback App',
            'slug' => 'rollback-app',
            'original_filename' => 'site.zip',
            'storage_path' => 'websites/' . $user->id . '/rollback-app',
            'status' => 'live',
        ]);

        // Create dummy source file
        $siteDir = storage_path('app/' . $website->storage_path);
        if (!is_dir($siteDir)) {
            mkdir($siteDir, 0755, true);
        }
        file_put_contents($siteDir . '/index.html', '<h1>Version 1.0</h1>');

        $deployment = Deployment::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'website_id' => $website->id,
            'user_id' => $user->id,
            'status' => 'live',
            'live_url' => 'http://localhost/sites/rollback-app/index.html',
        ]);

        $rollbackService = app(RollbackService::class);
        $checksum = $rollbackService->archiveDeploymentPackage($website, $deployment);

        $this->assertNotNull($checksum);
        $this->assertEquals(64, strlen($checksum));

        $parity = $rollbackService->verifyChecksumParity($deployment->fresh());
        $this->assertTrue($parity['valid']);
        $this->assertEquals($checksum, $parity['computed_hash']);
        $this->assertEquals($checksum, $parity['expected_hash']);
    }

    public function test_rollback_endpoint_requires_auth_and_ownership(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $website = Website::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $owner->id,
            'name' => 'Secure App',
            'slug' => 'secure-app',
            'original_filename' => 'secure.zip',
            'storage_path' => 'websites/' . $owner->id . '/secure-app',
            'status' => 'live',
        ]);

        $deployment = Deployment::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'website_id' => $website->id,
            'user_id' => $owner->id,
            'status' => 'live',
        ]);

        // Guest cannot rollback
        $response = $this->post(route('websites.deployments.rollback', [$website, $deployment]));
        $response->assertRedirect('/login');

        // Stranger cannot rollback
        $response = $this->actingAs($stranger)->post(route('websites.deployments.rollback', [$website, $deployment]));
        $response->assertStatus(403);
    }

    public function test_owner_can_rollback_to_target_deployment(): void
    {
        $owner = User::factory()->create();

        $website = Website::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $owner->id,
            'name' => 'Versioned App',
            'slug' => 'versioned-app',
            'original_filename' => 'app.zip',
            'storage_path' => 'websites/' . $owner->id . '/versioned-app',
            'status' => 'live',
        ]);

        $siteDir = storage_path('app/' . $website->storage_path);
        if (!is_dir($siteDir)) {
            mkdir($siteDir, 0755, true);
        }
        file_put_contents($siteDir . '/index.html', '<h1>V1</h1>');

        $dep1 = Deployment::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'website_id' => $website->id,
            'user_id' => $owner->id,
            'status' => 'live',
            'live_url' => 'http://localhost/v1',
        ]);

        // Archive V1
        $rollbackService = app(RollbackService::class);
        $checksumV1 = $rollbackService->archiveDeploymentPackage($website, $dep1);

        // Update site files to V2
        file_put_contents($siteDir . '/index.html', '<h1>V2</h1>');
        $dep2 = Deployment::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'website_id' => $website->id,
            'user_id' => $owner->id,
            'status' => 'live',
            'live_url' => 'http://localhost/v2',
        ]);
        $checksumV2 = $rollbackService->archiveDeploymentPackage($website, $dep2);

        $this->assertNotEquals($checksumV1, $checksumV2);

        // Now trigger rollback to V1
        \Illuminate\Support\Facades\Http::fake([
            '*/api/deploy' => \Illuminate\Support\Facades\Http::response([
                'status' => 'success',
                'live_url' => 'http://localhost/rolled-back',
                'cocalc_path' => 'cocalc://websites/' . $website->uuid,
            ], 200),
        ]);

        $response = $this->actingAs($owner)->post(route('websites.deployments.rollback', [$website, $dep1]));
        $response->assertRedirect(route('websites.show', $website));
        $response->assertSessionHas('success');

        // Check index.html on disk was restored to V1
        $this->assertEquals('<h1>V1</h1>', file_get_contents($siteDir . '/index.html'));
    }
}
