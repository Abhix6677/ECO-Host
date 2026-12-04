<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email verification by 6-digit CODE. The mail contains the code
 * only — no verification link, no URL to click. The plain code lives
 * in this transient notification object only; the database stores
 * only its bcrypt hash (see EmailVerificationCodeService).
 */
class VerifyEmailWithCode extends Notification
{
    use Queueable;

    public function __construct(public readonly string $code)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your EcoHost verification code')
            ->greeting('Hello!')
            ->line('Use the verification code below to verify your EcoHost account. Enter it on the verification page — no link to click.')
            ->line('Your verification code is:')
            ->line($this->code)
            ->line('This code expires in 15 minutes. If you did not create an EcoHost account, no further action is required.');
    }
}
