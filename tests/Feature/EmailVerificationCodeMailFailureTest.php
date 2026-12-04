<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\EmailVerificationCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

/**
 * A mail-provider failure (e.g. Resend rejecting a recipient because
 * the sender domain is not verified — its sandbox only allows mail
 * to the account owner's own address) must never break registration
 * or the resend flow: the code row is kept and the user is told the
 * send failed, instead of seeing a 500.
 */
class EmailVerificationCodeMailFailureTest extends TestCase
{
    use RefreshDatabase;

    /** Swap the default mailer for one whose transport always throws. */
    protected function useFailingMailer(): void
    {
        Mail::extend('throwing', fn () => new class extends AbstractTransport {
            protected function doSend(SentMessage $message): void
            {
                throw new TransportException('Simulated mail provider failure.');
            }

            public function __toString(): string
            {
                return 'throwing://';
            }
        });
        config(['mail.default' => 'throwing']);
    }

    public function test_service_returns_send_failed_and_keeps_the_code_row_when_mail_throws(): void
    {
        $this->useFailingMailer();
        $user = User::factory()->unverified()->create();

        $result = app(EmailVerificationCodeService::class)->send($user);

        $this->assertSame('send_failed', $result['status']);
        $this->assertDatabaseHas('email_verification_codes', ['user_id' => $user->id]);
    }

    public function test_registration_succeeds_with_a_warning_when_verification_mail_fails(): void
    {
        $this->useFailingMailer();

        $response = $this->post('/register', [
            'name' => 'Mail Fail User',
            'email' => 'mail-fail@ecohost.local',
            'password' => '123456', // 6-digit rule (§35)
            'password_confirmation' => '123456',
        ]);

        $response->assertRedirect('/email/verify');
        $response->assertSessionHas('warning');
        $user = User::where('email', 'mail-fail@ecohost.local')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseHas('email_verification_codes', ['user_id' => $user->id]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_resend_reports_a_send_failure_instead_of_crashing(): void
    {
        $this->useFailingMailer();
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->post(route('verification.send'));

        $response->assertSessionHasErrors('code');
        $this->assertDatabaseHas('email_verification_codes', ['user_id' => $user->id]);
    }
}
