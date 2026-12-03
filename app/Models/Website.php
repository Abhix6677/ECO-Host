<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Website extends Model
{
    public const DOMAIN_STATUS_PENDING = 'pending_dns';
    public const DOMAIN_STATUS_VERIFIED = 'verified';
    public const DOMAIN_STATUS_ACTIVE = 'active';
    public const DOMAIN_STATUS_FAILED = 'failed';

    public const SSL_STATUS_PENDING = 'pending';
    public const SSL_STATUS_ACTIVE = 'active';
    public const SSL_STATUS_FAILED = 'failed';

    protected $fillable = [
        'uuid',
        'user_id',
        'name',
        'project_type',
        'framework',
        'docroot',
        'entry_point',
        'php_version',
        'node_version',
        'python_version',
        'env_vars',
        'assigned_port',
        'start_command',
        'slug',
        'custom_domain',
        'custom_domain_status',
        'domain_verification_token',
        'domain_verified_at',
        'domain_last_checked_at',
        'domain_verification_error',
        'ssl_status',
        'original_filename',
        'storage_path',
        'public_path',
        'size_kb',
        'status',
        'live_url',
        'last_health_status',
        'last_latency_ms',
        'last_probed_at',
    ];

    protected $casts = [
        'domain_verified_at' => 'datetime',
        'domain_last_checked_at' => 'datetime',
        'last_probed_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     * Automatically invalidates edge ingress cache when website records change.
     */
    protected static function booted(): void
    {
        static::saved(function (Website $website) {
            \App\Services\IngressRoutingService::forgetWebsiteCache($website);
        });

        static::deleted(function (Website $website) {
            \App\Services\IngressRoutingService::forgetWebsiteCache($website);
        });
    }

    /**
     * Get unique immutable site key for cluster deployment and terminal deletion.
     */
    public function getSiteKeyAttribute(): string
    {
        return (string) ($this->attributes['site_key'] ?? $this->uuid);
    }

    /**
     * Check if a custom domain is configured.
     */
    public function hasCustomDomain(): bool
    {
        return !empty($this->custom_domain);
    }

    /**
     * Check if the custom domain has been verified and is active.
     */
    public function isDomainVerified(): bool
    {
        return $this->hasCustomDomain() && in_array($this->custom_domain_status, [self::DOMAIN_STATUS_VERIFIED, self::DOMAIN_STATUS_ACTIVE], true);
    }

    /**
     * Get the full URL for the custom domain (defaulting to https).
     */
    public function getCustomDomainUrlAttribute(): ?string
    {
        if (!$this->hasCustomDomain()) {
            return null;
        }

        return 'https://' . $this->custom_domain;
    }

    /**
     * Get the DNS challenge TXT host (e.g. _ecohost-challenge.example.com).
     */
    public function getChallengeHostAttribute(): ?string
    {
        if (!$this->hasCustomDomain()) {
            return null;
        }

        return '_ecohost-challenge.' . $this->custom_domain;
    }

    /**
     * Get the expected DNS TXT record value.
     */
    public function getChallengeRecordAttribute(): ?string
    {
        if (empty($this->domain_verification_token)) {
            return null;
        }

        return 'ecohost-verify=' . $this->domain_verification_token;
    }

    /**
     * Scope to find a website matching a verified custom domain.
     */
    public function scopeWithVerifiedDomain($query, string $domain)
    {
        $normalized = strtolower(trim($domain));
        return $query->where('custom_domain', $normalized)
                     ->whereIn('custom_domain_status', [self::DOMAIN_STATUS_VERIFIED, self::DOMAIN_STATUS_ACTIVE]);
    }

    /**
     * Recent health probes history for this website.
     */
    public function healthProbes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WebsiteHealthProbe::class)->latest('checked_at');
    }

    /**
     * Check if the website requires a dynamic background process (PHP, Laravel, etc.).
     */
    public function isDynamic(): bool
    {
        return in_array($this->project_type, ['php', 'laravel', 'nodejs', 'python'], true);
    }

    /**
     * Check if the website is a Laravel framework application.
     */
    public function isLaravel(): bool
    {
        return $this->project_type === 'laravel';
    }

    /**
     * Check if the website is a PHP application.
     */
    public function isPhp(): bool
    {
        return in_array($this->project_type, ['php', 'laravel'], true);
    }

    /**
     * Get environment variables as associative array.
     */
    public function getEnvArray(): array
    {
        if (empty($this->env_vars)) {
            return [];
        }

        $decoded = json_decode($this->env_vars, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function deployments()
    {
        return $this->hasMany(Deployment::class);
    }

    /**
     * Resolve the universal, worldwide public live URL accessible from any device or phone globally.
     * Prevents returning local-only URLs (localhost, 127.0.0.1) when public nodes or tunnels are available.
     */
    public function getWorldwideLiveUrl(): string
    {
        $rawUrl = $this->live_url;

        // In test environments, preserve explicitly configured test URLs
        if (app()->environment('testing') && !empty($rawUrl)) {
            return $rawUrl;
        }

        // If raw live_url is already a valid global public URL (not localhost/127.0.0.1/lvh.me)
        if (!empty($rawUrl) && filter_var($rawUrl, FILTER_VALIDATE_URL)) {
            $host = parse_url($rawUrl, PHP_URL_HOST);
            if ($host && !in_array($host, ['localhost', '127.0.0.1', '0.0.0.0'], true) && !str_ends_with($host, '.local') && !str_ends_with($host, '.lvh.me')) {
                return $rawUrl;
            }
        }

        // If website is hosted locally via local fallback, do not rewrite to remote cluster node
        if ($this->public_path && str_starts_with($this->public_path, 'local://')) {
            return $rawUrl ?: url('/storage/sites/' . $this->slug . '/' . ($this->entry_point ?: 'index.html'));
        }

        // Try to obtain the public base URL from active or standby cluster nodes
        $publicBase = null;
        $activeNode = Node::where('status', Node::STATUS_ACTIVE)->first()
            ?? Node::whereIn('status', [Node::STATUS_AVAILABLE, Node::STATUS_BACKUP])->first()
            ?? Node::first();

        if ($activeNode && !empty($activeNode->base_url)) {
            $nodeHost = parse_url($activeNode->base_url, PHP_URL_HOST);
            if ($nodeHost && !in_array($nodeHost, ['localhost', '127.0.0.1'], true) && !str_ends_with($nodeHost, '.local')) {
                $publicBase = rtrim($activeNode->base_url, '/');
            }
        }

        // Fallback to configured receiver URL in services config or .env
        if (!$publicBase) {
            $configuredUrl = config('services.cocalc.receiver_url');
            if (!empty($configuredUrl) && filter_var($configuredUrl, FILTER_VALIDATE_URL)) {
                $confHost = parse_url($configuredUrl, PHP_URL_HOST);
                if ($confHost && !in_array($confHost, ['localhost', '127.0.0.1'], true)) {
                    $publicBase = rtrim($configuredUrl, '/');
                }
            }
        }

        if (!$publicBase && class_exists(CloudflareTunnelService::class)) {
            $tunnelUrl = app(CloudflareTunnelService::class)->getTunnelBaseUrl();
            $tunnelHost = parse_url($tunnelUrl, PHP_URL_HOST);
            if ($tunnelHost && !in_array($tunnelHost, ['localhost', '127.0.0.1'], true)) {
                $publicBase = rtrim($tunnelUrl, '/');
            }
        }

        if ($publicBase) {
            // Check if rawUrl has a subpath we can map, or default to /storage/sites/{slug}/
            if (!empty($rawUrl)) {
                $path = parse_url($rawUrl, PHP_URL_PATH);
                if ($path && (str_starts_with($path, '/storage/sites/') || str_starts_with($path, '/site/'))) {
                    return $publicBase . $path;
                }
            }
            return $publicBase . '/storage/sites/' . $this->slug . '/';
        }

        // Absolute fallback to local URL
        return $rawUrl ?: url('/live/' . $this->slug);
    }

    public function getWorldwideLiveUrlAttribute(): string
    {
        return $this->getWorldwideLiveUrl();
    }
}
