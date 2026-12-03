<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class JobTask extends Model
{
    use HasFactory;

    const STATUS_QUEUED = 'queued';
    const STATUS_RUNNING = 'running';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_RETRYING = 'retrying';

    protected $fillable = [
        'task_uuid',
        'distributed_job_id',
        'node_id',
        'task_index',
        'command',
        'input_data',
        'output_data',
        'error_data',
        'exit_code',
        'execution_time_ms',
        'status',
        'retry_count',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'task_index' => 'integer',
        'exit_code' => 'integer',
        'execution_time_ms' => 'float',
        'retry_count' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($task) {
            if (empty($task->task_uuid)) {
                $task->task_uuid = 'task_' . (string) Str::uuid();
            }
        });
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(DistributedJob::class, 'distributed_job_id');
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }
}
