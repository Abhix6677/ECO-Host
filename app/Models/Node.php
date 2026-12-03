<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class Node extends Model
{
    use HasFactory;

    const STATUS_OFFLINE = 'offline';
    const STATUS_JOINING = 'joining';
    const STATUS_AVAILABLE = 'available';
    const STATUS_ACTIVE = 'active';
    const STATUS_DRAINING = 'draining';
    const STATUS_PAUSED = 'paused';

    // Backward compatibility aliases
    const STATUS_BACKUP = 'backup';
    const STATUS_DOWN = 'down';

    protected $fillable = [
        'name',
        'base_url',
        'sshx_url',
        'ssh_command',
        'slug',
        'auth_token',
        'status',
        'cpu_usage',
        'ram_usage',
        'ram_total',
        'ram_used',
        'disk_usage',
        'disk_total',
        'disk_used',
        'agent_version',
        'os_type',
        'architecture',
        'cpu_cores',
        'network_latency_ms',
        'supported_runtimes',
        'max_concurrent_jobs',
        'active_jobs_count',
        'is_cordoned',
        'agent_mode',
        'last_online_at',
        'last_heartbeat_at',
    ];

    protected $casts = [
        'last_online_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
        'cpu_usage' => 'float',
        'ram_usage' => 'float',
        'ram_total' => 'float',
        'ram_used' => 'float',
        'disk_usage' => 'float',
        'disk_total' => 'float',
        'disk_used' => 'float',
        'cpu_cores' => 'integer',
        'network_latency_ms' => 'float',
        'supported_runtimes' => 'array',
        'max_concurrent_jobs' => 'integer',
        'active_jobs_count' => 'integer',
        'is_cordoned' => 'boolean',
    ];

    public function tasks()
    {
        return $this->hasMany(JobTask::class);
    }

    public function terminalSessions()
    {
        return $this->hasMany(TerminalSession::class, 'active_node_id');
    }

    public function isUsableForJobs(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_AVAILABLE])
            && !$this->is_cordoned
            && $this->isHealthy();
    }

    public function getAvailableJobSlots(): int
    {
        return max(0, ($this->max_concurrent_jobs ?? 4) - ($this->active_jobs_count ?? 0));
    }

    public function getTotalRamMb(): float
    {
        $raw = (float) ($this->ram_total ?? 0);
        if ($raw <= 0) {
            return 1024.0;
        }
        // If reported in raw bytes (> 1,000,000)
        if ($raw > 1000000) {
            return $raw / (1024 * 1024);
        }
        // If reported in GB (e.g. 0.93 GB, 1.0 GB, 4.0 GB, up to 128.0 GB)
        if ($raw <= 128.0) {
            return $raw * 1024.0;
        }
        // Otherwise already in MB (e.g. 1024, 2048, 16384, etc.)
        return $raw;
    }

    public function getUsedRamMb(): float
    {
        $totalMb = $this->getTotalRamMb();
        $rawUsed = $this->ram_used !== null ? (float) $this->ram_used : null;
        if ($rawUsed !== null && $rawUsed > 0) {
            if ($rawUsed > 1000000) {
                return min($totalMb, $rawUsed / (1024 * 1024));
            }
            if ($rawUsed <= 128.0 && (float) ($this->ram_total ?? 0) <= 128.0) {
                return min($totalMb, $rawUsed * 1024.0);
            }
            return min($totalMb, $rawUsed);
        }

        $pct = (float) ($this->ram_usage ?? 50.0);
        return $totalMb * ($pct / 100.0);
    }

    public function getEstimatedFreeRamMb(): float
    {
        $totalMb = $this->getTotalRamMb();
        $usedMb = $this->getUsedRamMb();
        return max(0.0, $totalMb - $usedMb);
    }

    public function getTotalDiskMb(): float
    {
        $raw = (float) ($this->disk_total ?? 0);
        if ($raw <= 0) {
            return 10240.0;
        }
        if ($raw > 1000000) {
            return $raw / (1024 * 1024);
        }
        if ($raw <= 1024.0) {
            return $raw * 1024.0;
        }
        return $raw;
    }

    public function getUsedDiskMb(): float
    {
        $totalMb = $this->getTotalDiskMb();
        $rawUsed = $this->disk_used !== null ? (float) $this->disk_used : null;
        if ($rawUsed !== null && $rawUsed > 0) {
            if ($rawUsed > 1000000) {
                return min($totalMb, $rawUsed / (1024 * 1024));
            }
            if ($rawUsed <= 1024.0 && (float) ($this->disk_total ?? 0) <= 1024.0) {
                return min($totalMb, $rawUsed * 1024.0);
            }
            return min($totalMb, $rawUsed);
        }

        $pct = (float) ($this->disk_usage ?? 20.0);
        return $totalMb * ($pct / 100.0);
    }

    public function getFreeDiskMb(): float
    {
        return max(0.0, $this->getTotalDiskMb() - $this->getUsedDiskMb());
    }

    public function deployments()
    {
        return $this->belongsToMany(Deployment::class, 'deployment_nodes')
            ->withPivot('status', 'live_url', 'log_output', 'artifact_hash', 'deployed_at')
            ->withTimestamps();
    }

    public function failoverLogsFrom()
    {
        return $this->hasMany(FailoverEventLog::class, 'from_node_id');
    }

    public function failoverLogsTo()
    {
        return $this->hasMany(FailoverEventLog::class, 'to_node_id');
    }

    public function isHeartbeatFresh(?int $timeoutSeconds = null): bool
    {
        if (!$this->last_heartbeat_at) {
            return false;
        }

        $timeout = $timeoutSeconds ?? (int) config('failover.heartbeat_timeout', 30);
        return $this->last_heartbeat_at->diffInSeconds(now()) <= $timeout;
    }

    /**
     * Resolve the token used to authenticate the master against this node.
     * Prefers the node's own auth token, falls back to the configured
     * cluster secret. Fails closed: throws when neither is configured.
     */
    public function clusterToken(): string
    {
        $token = $this->auth_token ?: config('ecohost.cluster_token');

        if (empty($token)) {
            throw new \RuntimeException(
                'No cluster secret configured (set COCALC_SECRET_KEY) and node "' . $this->name . '" has no auth token.'
            );
        }

        return (string) $token;
    }

    /**
     * HTTP client for node traffic. TLS verification is always on.
     * When ECOHOST_NODE_CA_BUNDLE is set, that PEM bundle is used to
     * verify self-signed node certificates; otherwise the system CA
     * bundle is used. Verification is never disabled.
     */
    public static function secureHttp(): PendingRequest
    {
        $caBundle = config('ecohost.node_ca_bundle');

        return Http::withOptions(['verify' => $caBundle ? $caBundle : true]);
    }

    public function isHealthy(): bool
    {
        // First check heartbeat freshness if available
        if ($this->last_heartbeat_at && $this->isHeartbeatFresh()) {
            return true;
        }

        try {
            $timeout = (int) config('failover.http_probe_timeout', 3);
            $baseUrl = rtrim($this->base_url, '/');
            $headers = [
                'ngrok-skip-browser-warning' => '69420',
                'User-Agent' => 'EcoHost-Master/1.0',
                'Accept' => 'application/json',
            ];

            $response = self::secureHttp()->timeout($timeout)->withHeaders($headers)->get($baseUrl . '/api/health');
            if (!$response->successful()) {
                $response = self::secureHttp()->timeout($timeout)->withHeaders($headers)->get($baseUrl . '/health');
            }
            return $response->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function isAvailable(): bool
    {
        return in_array($this->status, [self::STATUS_AVAILABLE, self::STATUS_BACKUP]);
    }

    public function isOnline(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_AVAILABLE]) || $this->isHealthy();
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isOffline(): bool
    {
        return in_array($this->status, [self::STATUS_OFFLINE, self::STATUS_DOWN]);
    }

    public function isPaused(): bool
    {
        return $this->status === self::STATUS_PAUSED;
    }

    public function getNormalizedStatusAttribute(): string
    {
        if ($this->status === self::STATUS_BACKUP) {
            return self::STATUS_AVAILABLE;
        }
        if ($this->status === self::STATUS_DOWN) {
            return self::STATUS_OFFLINE;
        }
        return $this->status;
    }
}
