<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NodeCleanupTask extends Model
{
    use HasFactory;

    public const STATUS_PENDING     = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED  = 'completed';
    public const STATUS_FAILED     = 'failed';

    protected $fillable = [
        'node_id',
        'node_base_url',
        'website_id',
        'site_uuid',
        'site_slug',
        'user_id',
        'status',
        'attempts',
        'last_error',
        'cleanup_details',
        'cleaned_at',
    ];

    protected $casts = [
        'cleanup_details' => 'array',
        'cleaned_at'      => 'datetime',
        'attempts'        => 'integer',
    ];

    public function node()
    {
        return $this->belongsTo(Node::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeForNode($query, $nodeId)
    {
        return $query->where('node_id', $nodeId);
    }

    public function markCompleted(array $details = []): self
    {
        $merged = array_merge($this->cleanup_details ?? [], $details);

        $this->update([
            'status'          => self::STATUS_COMPLETED,
            'cleanup_details' => $merged,
            'last_error'      => null,
            'cleaned_at'      => now(),
        ]);

        return $this;
    }

    public function markFailed(string $error): self
    {
        $this->increment('attempts');
        $this->update([
            'status'     => self::STATUS_PENDING, // keep pending for retry unless exceeded
            'last_error' => $error,
        ]);

        return $this;
    }
}
