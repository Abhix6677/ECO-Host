<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Email verification must be a STANDALONE page: a logged-in but
 * unverified user sees only the verification card — no dashboard
 * sidebar, no app top bar. After the signed link is clicked, the
 * user lands on the dashboard home and the dashboard unlocks.
 */
class EmailVerificationStandaloneTest extends TestCase
{
    use RefreshDatabase;

    public function test_verify_notice_is_standalone_without_dashboard_chrome(): void
    {
        $user = User::factory()->unverified()->create();

        $page = $this->actingAs($user)->get(route('verification.notice'));

        $page->assertStatus(200);
        $page->assertSee('Verify your email');
        $page->assertDontSee('My Websites');
        $page->assertDontSee('Upload Website');
        $page->assertDontSee('Deployments');
        $page->assertDontSee('Terminal');
        $page->assertDontSee('Settings');
    }

    public function test_unverified_user_is_redirected_from_dashboard_to_verify(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertRedirect(route('verification.notice'));
    }

    public function test_signed_link_verifies_and_redirects_to_dashboard_home(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($url);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->actingAs($user->fresh())->get(route('dashboard'))->assertStatus(200);
    }

    public function test_verified_user_still_sees_dashboard_sidebar(): void
    {
        $user = User::factory()->create();

        $page = $this->actingAs($user)->get(route('dashboard'));

        $page->assertStatus(200);
        $page->assertSee('My Websites');
    }
}
