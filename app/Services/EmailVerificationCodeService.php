<?php

namespace App\Services;

use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Notifications\VerifyEmailWithCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Email verification by 6-digit CODE (replaces the signed-link
 * system). Rules:
 *
 * - The plain code is generated here, mailed once, and NEVER stored.
 *   Only its bcrypt hash is persisted (EmailVerificationCode.code_hash).
 * - A code lives 15 minutes. A resend invalidates the previous code
 *   and issues a fresh one.
 * - Resend cooldown: 60 seconds between sends. Max 5 resends per
 *   code window; after that the user must wait for the code to expire.
 * - Wrong attempts: max 5 per code. On the 5th wrong attempt the code
 *   is invalidated (locked) and a resend is required.
 * - A correct code marks the email verified (the standard
 *   markEmailAsVerified) and deletes the code row.
 */
class EmailVerificationCodeService
{
    public const CODE_LENGTH = 6;
    public const CODE_TTL_MINUTES = 15;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_RESENDS = 5;

    /**
     * Issue a fresh code and mail it. Returns one of:
     *  - ['status' => 'sent']
     *  - ['status' => 'send_failed'] — the code row exists but the
     *    mail could not be sent (provider rejection, outage, or an
     *    unverified sender domain). The caller must surface this;
     *    registration must NOT fail on it.
     *  - ['status' => 'cooldown', 'wait_seconds' => int]
     *  - ['status' => 'too_many_resends']
     */
    public function send(User $user): array
    {
        $latest = $this->latestCode($user);

        if ($latest && ! $latest->isExpired()) {
            if ($latest->resends >= self::MAX_RESENDS) {
                return ['status' => 'too_many_resends'];
            }

            // Elapsed seconds since the last code was issued. Plain
            // timestamp math on purpose: Carbon 3's diffInSeconds()
            // returns a SIGNED value by default, so `now()->diffInSeconds($created_at)`
            // goes negative as time passes and the cooldown would never
            // expire (caught by the resend tests).
            $elapsed = now()->getTimestamp() - $latest->created_at->getTimestamp();
            $wait = self::RESEND_COOLDOWN_SECONDS - $elapsed;

            if ($wait > 0) {
                return ['status' => 'cooldown', 'wait_seconds' => $wait];
            }

            $resends = $latest->resends + 1;
            $latest->delete();
        } else {
            // Expired (or no) code: a fresh window starts, resend count resets.
            $resends = 0;
            $latest?->delete();
        }

        $code = $this->generateCode();

        EmailVerificationCode::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            'attempts' => 0,
            'resends' => $resends,
        ]);

        try {
            $user->notify(new VerifyEmailWithCode($code));
        } catch (\Throwable $e) {
            // A mail failure (provider rejection, outage, or an
            // unverified sender domain — e.g. Resend's sandbox only
            // allows mail to the account owner's own address) must
            // never break registration or the resend flow: the code
            // row already exists, so a later resend can still deliver
            // it once mail works. Log the failure and tell the caller
            // the send failed instead of throwing.
            Log::warning('Verification code mail failed', [
                'user_id' => $user->id,
                'error' => mb_substr($e->getMessage(), 0, 300),
            ]);

            return ['status' => 'send_failed'];
        }

        return ['status' => 'sent'];
    }

    /**
     * Check a submitted code. Returns one of:
     *  - 'verified' — correct; email marked verified, code deleted.
     *  - 'invalid'  — wrong code; attempts incremented.
     *  - 'expired'  — no live code (none issued, or expired).
     *  - 'locked'   — 5 wrong attempts; code invalidated, resend needed.
     */
    public function verify(User $user, string $code): string
    {
        $latest = $this->latestCode($user);

        if (! $latest) {
            return 'expired';
        }

        if ($latest->isExpired()) {
            $latest->delete();

            return 'expired';
        }

        if ($latest->attempts >= self::MAX_ATTEMPTS) {
            $latest->delete();

            return 'locked';
        }

        if (! Hash::check($code, $latest->code_hash)) {
            $latest->increment('attempts');

            if ($latest->fresh()->attempts >= self::MAX_ATTEMPTS) {
                $latest->delete();

                return 'locked';
            }

            return 'invalid';
        }

        $user->markEmailAsVerified();
        $latest->delete();

        return 'verified';
    }

    public function latestCode(User $user): ?EmailVerificationCode
    {
        return EmailVerificationCode::where('user_id', $user->id)
            ->latest('id')
            ->first();
    }

    protected function generateCode(): string
    {
        return (string) random_int(100000, 999999);
    }
}
