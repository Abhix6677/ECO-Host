<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Services\EmailVerificationCodeService;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function websites()
    {
        return $this->hasMany(Website::class);
    }

    public function emailVerificationCodes()
    {
        return $this->hasMany(EmailVerificationCode::class);
    }

    /**
     * Email verification is by 6-digit CODE, not a signed link.
     * This overrides the framework's link notification: sending a
     * verification notification now issues (and mails) a fresh code
     * through EmailVerificationCodeService. The plain code is never
     * stored — only its bcrypt hash.
     */
    public function sendEmailVerificationNotification(): void
    {
        app(EmailVerificationCodeService::class)->send($this);
    }

    public function deployments()
    {
        return $this->hasMany(Deployment::class);
    }

    /**
     * Entitlement rule -- single source of truth, shared by the HasActivePlan
     * middleware and the Terminal page: an admin, or a user holding an
     * ACTIVE order whose term has not expired (ends_at null = no expiry).
     * Note Order::isActive() does NOT check expiry -- this method does.
     */
    public function hasActivePlan(): bool
    {
        if ($this->is_admin ?? false) {
            return true;
        }

        return $this->orders()
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->exists();
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
