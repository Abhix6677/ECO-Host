<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailWithCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Email verification must be a STANDALONE page: a logged-in but
 * unverified user sees only the verification card — no dashboard
 * sidebar, no app top bar. Verification is by 6-digit CODE (no
 * signed link): after the correct code is entered, the user lands
 * on the dashboard home and the dashboard unlocks.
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
        $page->assertSee('verification code');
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

    public function test_correct_code_verifies_and_redirects_to_dashboard_home(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();
        $user->sendEmailVerificationNotification();

        $code = null;
        Notification::assertSentTo($user, VerifyEmailWithCode::class, function ($notification) use (&$code) {
            $code = $notification->code;

            return true;
        });
        $this->assertNotNull($code);

        $response = $this->actingAs($user)->post(route('verification.verify'), [
            'code' => $code,
        ]);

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
