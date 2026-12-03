<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TerminalSession extends Model
{
    use HasFactory;

    const MODE_NORMAL = 'normal';
    const MODE_DISTRIBUTED = 'distributed';
    const MODE_HYBRID = 'hybrid';

    protected $fillable = [
        'name',
        'session_id',
        'user_id',
        'active_node_id',
        'mode',
        'execution_mode',
        'working_directory',
        'environment_variables',
        'history',
        'status',
        'last_active_at',
    ];

    protected $casts = [
        'environment_variables' => 'array',
        'history' => 'array',
        'last_active_at' => 'datetime',
    ];

    public function getExecutionModeAttribute(): ?string
    {
        return $this->attributes['mode'] ?? self::MODE_NORMAL;
    }

    public function setExecutionModeAttribute($value): void
    {
        $this->attributes['mode'] = $value;
    }

    public function getNameAttribute(): string
    {
        return $this->attributes['name'] ?? $this->attributes['session_id'] ?? 'Terminal Session';
    }

    protected static function booted()
    {
        static::creating(function ($session) {
            if (empty($session->session_id)) {
                $session->session_id = 'term_' . Str::random(16);
            }
            if (empty($session->last_active_at)) {
                $session->last_active_at = now();
            }
        });
    }

    public function appendHistory(string $command, int $exitCode = 0): void
    {
        $history = $this->history ?? [];
        $history[] = [
            'command' => $command,
            'exit_code' => $exitCode,
            'executed_at' => now()->toIso8601String(),
        ];
        if (count($history) > 100) {
            $history = array_slice($history, -100);
        }
        $this->update(['history' => $history]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activeNode(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'active_node_id');
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'active_node_id');
    }
}
