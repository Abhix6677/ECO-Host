<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DistributedJob extends Model
{
    use HasFactory;

    const STATUS_QUEUED = 'queued';
    const STATUS_SCHEDULING = 'scheduling';
    const STATUS_RUNNING = 'running';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_CANCELLED = 'cancelled';

    const MODE_NORMAL = 'normal';
    const MODE_DISTRIBUTED = 'distributed';
    const MODE_HYBRID = 'hybrid';

    protected $fillable = [
        'job_uuid',
        'uuid',
        'user_id',
        'title',
        'name',
        'execution_mode',
        'payload_type',
        'raw_command',
        'status',
        'required_cpu',
        'required_ram_mb',
        'target_os',
        'target_tags',
        'batch_strategy',
        'total_tasks',
        'completed_tasks',
        'failed_tasks',
        'aggregated_result',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected $appends = [
        'name',
        'uuid',
    ];

    public function getNameAttribute(): ?string
    {
        return $this->attributes['title'] ?? null;
    }

    public function setNameAttribute($value): void
    {
        $this->attributes['title'] = $value;
    }

    public function getUuidAttribute(): ?string
    {
        return $this->attributes['job_uuid'] ?? null;
    }

    public function setUuidAttribute($value): void
    {
        $this->attributes['job_uuid'] = $value;
    }

    protected $casts = [
        'target_tags' => 'array',
        'aggregated_result' => 'array',
        'required_cpu' => 'float',
        'required_ram_mb' => 'integer',
        'total_tasks' => 'integer',
        'completed_tasks' => 'integer',
        'failed_tasks' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($job) {
            if (empty($job->job_uuid)) {
                $job->job_uuid = 'djob_' . (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(JobTask::class);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_FAILED, self::STATUS_CANCELLED]);
    }
}
