<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseOneAuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('Create Account');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Hostinger Admin',
            'email' => 'admin@ecohost.com',
            'password' => '123456',
            'password_confirmation' => '123456',
        ]);

        $this->assertAuthenticated();
        // Registration stays open but the account is unverified until the
        // 6-digit verification code is entered: the user lands on the notice page.
        $response->assertRedirect('/email/verify');
        $this->assertDatabaseHas('users', ['email' => 'admin@ecohost.com']);
        $this->assertNull(User::where('email', 'admin@ecohost.com')->first()->email_verified_at);
    }

    /**
     * Password rule (Aarush's decision, 2026-12-05, §35): exactly 6
     * numeric digits. This REPLACES the old Phase 2 12-character
     * minimum (F14) — the old test asserted rejection of an 11-char
     * password; the new rule rejects anything that is not exactly
     * 6 digits. A 6-digit password is accepted (see
     * test_new_users_can_register).
     */
    public function test_registration_requires_exactly_6_digit_password(): void
    {
        $rejected = [
            'password123', // 11 chars, letters — was rejected by the old 12-min rule too
            '12345',       // 5 digits — too short
            '1234567',     // 7 digits — too long
            'abc123',      // 6 chars but contains letters
        ];

        foreach ($rejected as $i => $password) {
            $response = $this->post('/register', [
                'name' => "Bad Pass {$i}",
                'email' => "badpass{$i}@ecohost.com",
                'password' => $password,
                'password_confirmation' => $password,
            ]);

            $response->assertSessionHasErrors('password');
            $this->assertGuest();
            $this->assertDatabaseMissing('users', ['email' => "badpass{$i}@ecohost.com"]);
        }
    }

    public function test_unverified_users_are_redirected_to_email_verification(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect('/email/verify');
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Welcome Back');
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    public function test_dashboard_displays_correct_metrics(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Overview');
        $response->assertSee('Total Websites');
        $response->assertSee('Active Websites');
        $response->assertSee('Storage Used');
        $response->assertSee('Recent Deployments');
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    public function test_settings_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/settings');

        $response->assertStatus(200);
        $response->assertSee('Account &amp; System Settings', false);
    }
}
