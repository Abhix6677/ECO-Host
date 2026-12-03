<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Services\DomainVerificationService;
use App\Services\IngressRoutingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class CustomDomainManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        // Reset DNS resolver mock to default
        DomainVerificationService::setDnsResolver(null);
        parent::tearDown();
    }

    public function test_user_can_attach_custom_domain_and_generate_challenge_token(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid'              => (string) \Illuminate\Support\Str::uuid(),
            'user_id'           => $user->id,
            'name'              => 'Brand Portfolio',
            'slug'              => 'brand-portfolio',
            'original_filename' => 'site.zip',
            'storage_path'      => 'websites/' . $user->id . '/brand-portfolio',
            'status'            => 'ready',
        ]);

        $response = $this->actingAs($user)->post(route('websites.custom-domain.attach', $website), [
            'custom_domain' => '  https://MyBrand.com/  ',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $website->refresh();
        $this->assertEquals('mybrand.com', $website->custom_domain);
        $this->assertEquals(Website::DOMAIN_STATUS_PENDING, $website->custom_domain_status);
        $this->assertNotEmpty($website->domain_verification_token);
        $this->assertEquals(32, strlen($website->domain_verification_token));
        $this->assertEquals('_ecohost-challenge.mybrand.com', $website->challenge_host);
        $this->assertEquals("ecohost-verify={$website->domain_verification_token}", $website->challenge_record);
        $this->assertEquals('https://mybrand.com', $website->custom_domain_url);
    }

    public function test_domain_validation_rejects_reserved_and_duplicate_domains(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid'              => (string) \Illuminate\Support\Str::uuid(),
            'user_id'           => $user->id,
            'name'              => 'Test Site 1',
            'slug'              => 'test-site-1',
            'original_filename' => 'site.zip',
            'storage_path'      => 'websites/' . $user->id . '/site1',
            'status'            => 'ready',
        ]);

        // Reserved EcoHost platform domains
        $reservedDomains = ['ecohost.local', 'sub.lvh.me', 'localhost', 'app.internal'];
        foreach ($reservedDomains as $reserved) {
            $resp = $this->actingAs($user)->post(route('websites.custom-domain.attach', $website), [
                'custom_domain' => $reserved,
            ]);
            $resp->assertSessionHasErrors('custom_domain');
        }

        // Attach valid domain
        $this->actingAs($user)->post(route('websites.custom-domain.attach', $website), [
            'custom_domain' => 'first-site.org',
        ]);

        // Attempt to claim same domain on another website
        $website2 = Website::create([
            'uuid'              => (string) \Illuminate\Support\Str::uuid(),
            'user_id'           => $user->id,
            'name'              => 'Test Site 2',
            'slug'              => 'test-site-2',
            'original_filename' => 'site.zip',
            'storage_path'      => 'websites/' . $user->id . '/site2',
            'status'            => 'ready',
        ]);

        $dupResp = $this->actingAs($user)->post(route('websites.custom-domain.attach', $website2), [
            'custom_domain' => 'first-site.org',
        ]);
        $dupResp->assertSessionHasErrors('custom_domain');
    }

    public function test_domain_verification_succeeds_when_dns_txt_record_matches(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid'                     => (string) \Illuminate\Support\Str::uuid(),
            'user_id'                  => $user->id,
            'name'                     => 'Verified Site',
            'slug'                     => 'verified-site',
            'original_filename'        => 'site.zip',
            'storage_path'             => 'websites/' . $user->id . '/verified-site',
            'status'                   => 'live',
            'custom_domain'            => 'verified.company.com',
            'custom_domain_status'     => Website::DOMAIN_STATUS_PENDING,
            'domain_verification_token'=> 'abcd1234efgh5678ijkl9012mnop3456',
        ]);

        // Mock DNS resolver to simulate matched TXT record
        DomainVerificationService::setDnsResolver(function (string $host, int $type) use ($website) {
            if ($host === $website->challenge_host) {
                return [
                    ['txt' => $website->challenge_record],
                ];
            }
            return [];
        });

        $response = $this->actingAs($user)->post(route('websites.custom-domain.verify', $website));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $website->refresh();
        $this->assertEquals(Website::DOMAIN_STATUS_VERIFIED, $website->custom_domain_status);
        $this->assertEquals(Website::SSL_STATUS_ACTIVE, $website->ssl_status);
        $this->assertNotNull($website->domain_verified_at);
        $this->assertNull($website->domain_verification_error);
        $this->assertTrue($website->isDomainVerified());
    }

    public function test_domain_verification_fails_gracefully_when_dns_record_missing(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid'                     => (string) \Illuminate\Support\Str::uuid(),
            'user_id'                  => $user->id,
            'name'                     => 'Unverified Site',
            'slug'                     => 'unverified-site',
            'original_filename'        => 'site.zip',
            'storage_path'             => 'websites/' . $user->id . '/unverified-site',
            'status'                   => 'live',
            'custom_domain'            => 'unpropagated.org',
            'custom_domain_status'     => Website::DOMAIN_STATUS_PENDING,
            'domain_verification_token'=> 'randomtoken1234567890123456789012',
        ]);

        // Mock DNS resolver with empty or unrelated TXT
        DomainVerificationService::setDnsResolver(function () {
            return [
                ['txt' => 'v=spf1 include:_spf.google.com ~all'],
            ];
        });

        $response = $this->actingAs($user)->post(route('websites.custom-domain.verify', $website));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $website->refresh();
        $this->assertEquals(Website::DOMAIN_STATUS_FAILED, $website->custom_domain_status);
        $this->assertNotNull($website->domain_verification_error);
        $this->assertStringContainsString('DNS TXT record', $website->domain_verification_error);
        $this->assertFalse($website->isDomainVerified());
    }

    public function test_user_can_disconnect_custom_domain(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid'                     => (string) \Illuminate\Support\Str::uuid(),
            'user_id'                  => $user->id,
            'name'                     => 'Disconnect Site',
            'slug'                     => 'disconnect-site',
            'original_filename'        => 'site.zip',
            'storage_path'             => 'websites/' . $user->id . '/disconnect-site',
            'status'                   => 'live',
            'custom_domain'            => 'to-be-removed.com',
            'custom_domain_status'     => Website::DOMAIN_STATUS_VERIFIED,
            'domain_verification_token'=> 'token123',
            'domain_verified_at'       => now(),
        ]);

        $response = $this->actingAs($user)->delete(route('websites.custom-domain.remove', $website));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $website->refresh();
        $this->assertNull($website->custom_domain);
        $this->assertNull($website->custom_domain_status);
        $this->assertNull($website->domain_verification_token);
        $this->assertNull($website->domain_verified_at);
        $this->assertFalse($website->hasCustomDomain());
    }

    public function test_edge_proxy_ssl_validation_api_endpoint(): void
    {
        $user = User::factory()->create();

        // 1. Verified website
        Website::create([
            'uuid'                 => (string) \Illuminate\Support\Str::uuid(),
            'user_id'              => $user->id,
            'name'                 => 'SSL Ready Site',
            'slug'                 => 'ssl-ready-site',
            'original_filename'    => 'site.zip',
            'storage_path'         => 'websites/' . $user->id . '/ssl',
            'status'               => 'live',
            'custom_domain'        => 'secure.example.com',
            'custom_domain_status' => Website::DOMAIN_STATUS_VERIFIED,
        ]);

        // Authorized domain request
        $resp = $this->getJson('/api/domains/validate-ssl?domain=secure.example.com');
        $resp->assertStatus(200);
        $resp->assertJson([
            'status' => 'authorized',
            'domain' => 'secure.example.com',
        ]);

        // Unauthorized domain request (domain not registered or not verified)
        $unauthResp = $this->getJson('/api/domains/validate-ssl?domain=unknown-domain.com');
        $unauthResp->assertStatus(404);
        $unauthResp->assertJson([
            'status' => 'unauthorized',
            'domain' => 'unknown-domain.com',
        ]);

        // Missing domain parameter
        $badReqResp = $this->getJson('/api/domains/validate-ssl');
        $badReqResp->assertStatus(400);
    }

    public function test_ingress_middleware_proxies_verified_custom_domain(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid'                 => (string) \Illuminate\Support\Str::uuid(),
            'user_id'              => $user->id,
            'name'                 => 'Proxy Test Site',
            'slug'                 => 'proxy-test-site',
            'original_filename'    => 'site.zip',
            'storage_path'         => 'websites/' . $user->id . '/proxy',
            'status'               => 'live',
            'live_url'             => 'https://node-1.cocalc.io/site-proxy/',
            'custom_domain'        => 'app.customer.io',
            'custom_domain_status' => Website::DOMAIN_STATUS_VERIFIED,
        ]);

        // Mock IngressRoutingService
        $this->mock(IngressRoutingService::class, function ($mock) use ($website) {
            $mock->shouldReceive('proxyRequest')
                ->once()
                ->withArgs(function ($argWebsite, $path, $req) use ($website) {
                    return $argWebsite->id === $website->id && $path === '/about';
                })
                ->andReturn(new Response('Proxied Custom Domain Content', 200, ['Content-Type' => 'text/html']));
        });

        $response = $this->get('http://app.customer.io/about');

        $response->assertStatus(200);
        $response->assertSee('Proxied Custom Domain Content');
    }

    public function test_ingress_middleware_blocks_unverified_custom_domain(): void
    {
        $user = User::factory()->create();
        Website::create([
            'uuid'                 => (string) \Illuminate\Support\Str::uuid(),
            'user_id'              => $user->id,
            'name'                 => 'Unverified Ingress Site',
            'slug'                 => 'unverified-ingress',
            'original_filename'    => 'site.zip',
            'storage_path'         => 'websites/' . $user->id . '/unverified-ingress',
            'status'               => 'live',
            'custom_domain'        => 'pending.customer.io',
            'custom_domain_status' => Website::DOMAIN_STATUS_PENDING,
        ]);

        $response = $this->get('http://pending.customer.io/');

        $response->assertStatus(403);
    }

    public function test_artisan_command_verifies_pending_domains(): void
    {
        $user = User::factory()->create();
        $website = Website::create([
            'uuid'                     => (string) \Illuminate\Support\Str::uuid(),
            'user_id'                  => $user->id,
            'name'                     => 'Cron Verified Site',
            'slug'                     => 'cron-verified-site',
            'original_filename'        => 'site.zip',
            'storage_path'             => 'websites/' . $user->id . '/cron-site',
            'status'                   => 'live',
            'custom_domain'            => 'cron.mycompany.org',
            'custom_domain_status'     => Website::DOMAIN_STATUS_PENDING,
            'domain_verification_token'=> 'cronverificationtoken12345678901',
        ]);

        // Mock DNS resolver to verify
        DomainVerificationService::setDnsResolver(function (string $host) use ($website) {
            if ($host === $website->challenge_host) {
                return [['txt' => $website->challenge_record]];
            }
            return [];
        });

        $this->artisan('websites:verify-domains')
            ->expectsOutputToContain('cron.mycompany.org')
            ->expectsOutputToContain('1 verified, 0 pending/failed')
            ->assertExitCode(0);

        $website->refresh();
        $this->assertEquals(Website::DOMAIN_STATUS_VERIFIED, $website->custom_domain_status);
    }
}
