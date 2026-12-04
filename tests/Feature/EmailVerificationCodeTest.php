<?php

namespace Tests\Feature;

use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Notifications\VerifyEmailWithCode;
use App\Services\EmailVerificationCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Email verification by 6-digit CODE (replaces the signed-link
 * system): the code is mailed once, stored only as a bcrypt hash,
 * lives 15 minutes, allows 5 wrong attempts, and a resend
 * invalidates the previous code (60 s cooldown, max 5 resends).
 */
class EmailVerificationCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** Issue a code for the user and return the PLAIN code. */
    protected function issueCode(User $user): string
    {
        Notification::fake();
        $user->sendEmailVerificationNotification();

        $code = null;
        Notification::assertSentTo($user, VerifyEmailWithCode::class, function ($notification) use (&$code) {
            $code = $notification->code;

            return true;
        });

        $this->assertNotNull($code, 'No verification code notification was sent.');

        return $code;
    }

    public function test_registration_sends_a_code_notification_and_stores_only_its_hash(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Code User',
            'email' => 'code-user@ecohost.local',
            'password' => '123456', // 6-digit rule (§35)
            'password_confirmation' => '123456',
        ]);

        $response->assertRedirect('/email/verify');
        $user = User::where('email', 'code-user@ecohost.local')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);

        $code = null;
        Notification::assertSentTo($user, VerifyEmailWithCode::class, function ($notification) use (&$code) {
            $code = $notification->code;

            return true;
        });
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        // The plain code is NEVER stored: only its bcrypt hash is.
        $row = EmailVerificationCode::where('user_id', $user->id)->first();
        $this->assertNotNull($row);
        $this->assertNotSame($code, $row->code_hash);
        $this->assertStringStartsWith('$2y$', $row->code_hash);
        $this->assertTrue(Hash::check($code, $row->code_hash));
    }

    public function test_correct_code_verifies_the_user(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->issueCode($user);

        $response = $this->actingAs($user)->post(route('verification.verify'), ['code' => $code]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertDatabaseMissing('email_verification_codes', ['user_id' => $user->id]);
    }

    public function test_wrong_code_fails_and_counts_an_attempt(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->issueCode($user);
        $wrong = $code === '123456' ? '654321' : '123456';

        $response = $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.verify'), ['code' => $wrong]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertSame(1, EmailVerificationCode::where('user_id', $user->id)->first()->attempts);
    }

    public function test_five_wrong_attempts_lock_the_code(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->issueCode($user);
        $wrong = $code === '123456' ? '654321' : '123456';

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->post(route('verification.verify'), ['code' => $wrong]);
        }

        // The code is invalidated after the 5th wrong attempt, so even
        // the correct code no longer works — a resend is required.
        $this->assertDatabaseMissing('email_verification_codes', ['user_id' => $user->id]);
        $response = $this->actingAs($user)->post(route('verification.verify'), ['code' => $code]);
        $response->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_expired_code_fails(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->issueCode($user);

        EmailVerificationCode::where('user_id', $user->id)
            ->update(['expires_at' => now()->subMinute()]);

        $response = $this->actingAs($user)->post(route('verification.verify'), ['code' => $code]);

        $response->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_resend_invalidates_the_old_code_and_the_new_code_works(): void
    {
        $user = User::factory()->unverified()->create();
        $oldCode = $this->issueCode($user);

        Carbon::setTestNow(now()->addSeconds(61));
        $response = $this->actingAs($user)->post(route('verification.send'));
        $response->assertSessionHasNoErrors();

        $newCode = null;
        Notification::assertSentTo($user, VerifyEmailWithCode::class, function ($notification) use (&$newCode, $oldCode) {
            // The latest notification carries the NEW code.
            $newCode = $notification->code;

            return $notification->code !== $oldCode;
        });
        $this->assertNotNull($newCode);
        $this->assertNotSame($oldCode, $newCode);

        // Old code must not verify any more.
        $this->actingAs($user)->post(route('verification.verify'), ['code' => $oldCode]);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        // New code verifies.
        $response = $this->actingAs($user)->post(route('verification.verify'), ['code' => $newCode]);
        $response->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_resend_is_blocked_inside_the_60_second_cooldown(): void
    {
        $user = User::factory()->unverified()->create();
        $this->issueCode($user);

        $response = $this->actingAs($user)->post(route('verification.send'));

        $response->assertSessionHasErrors('code');
        $this->assertSame(1, EmailVerificationCode::where('user_id', $user->id)->count());
    }

    public function test_max_five_resends_then_refused_until_expiry(): void
    {
        $user = User::factory()->unverified()->create();
        $this->issueCode($user);

        for ($i = 0; $i < 5; $i++) {
            Carbon::setTestNow(now()->addSeconds(61));
            $this->actingAs($user)->post(route('verification.send'))->assertSessionHasNoErrors();
        }

        Carbon::setTestNow(now()->addSeconds(61));
        $response = $this->actingAs($user)->post(route('verification.send'));
        $response->assertSessionHasErrors('code');
    }

    public function test_old_signed_link_url_no_longer_exists(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/email/verify/'.$user->id.'/'.sha1($user->email));

        $response->assertStatus(404);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_code_submit_rejects_non_numeric_input(): void
    {
        $user = User::factory()->unverified()->create();
        $this->issueCode($user);

        $response = $this->actingAs($user)->post(route('verification.verify'), ['code' => 'abcdef']);

        $response->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
