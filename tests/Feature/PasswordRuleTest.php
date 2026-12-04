<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Password rule (Aarush's decision, 2026-12-05, §35): passwords are
 * EXACTLY 6 numeric digits (000000-999999) at registration, password
 * change, and password reset.
 *
 * This DELIBERATELY replaces the Phase 2 12-character minimum (F14)
 * and the Laravel default (min 8) that the settings change used.
 * A 6-digit password has only 1,000,000 combinations — the
 * brute-force risk was explained to Aarush in plain words and he
 * confirmed it ("kro tum"). These tests lock in the rule as decided;
 * they are NOT a recommendation of the rule.
 */
class PasswordRuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_accepts_6_digit_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => '654321',
            'password_confirmation' => '654321',
        ]);

        $response->assertRedirect('/login');
        $this->assertTrue(Hash::check('654321', $user->fresh()->password));
    }

    public function test_password_reset_rejects_non_6_digit_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password1234', // 12 chars — valid under the OLD rule
            'password_confirmation' => 'password1234',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertFalse(Hash::check('password1234', $user->fresh()->password));
    }

    public function test_password_change_accepts_6_digit_password(): void
    {
        $user = User::factory()->create(); // factory password is 'password'

        $response = $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'password',
            'password' => '112233',
            'password_confirmation' => '112233',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('112233', $user->fresh()->password));
    }

    public function test_password_change_rejects_letters_and_wrong_length(): void
    {
        $user = User::factory()->create();

        foreach (['abc123', '12345', '1234567'] as $bad) {
            $response = $this->actingAs($user)->put('/settings/password', [
                'current_password' => 'password',
                'password' => $bad,
                'password_confirmation' => $bad,
            ]);

            $response->assertSessionHasErrors('password');
        }

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
