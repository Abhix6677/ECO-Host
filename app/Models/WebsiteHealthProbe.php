<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteHealthProbe extends Model
{
    protected $fillable = [
        'website_id',
        'target_url',
        'status_code',
        'latency_ms',
        'is_healthy',
        'ssl_verified',
        'error_message',
        'response_headers',
        'checked_at',
    ];

    protected $casts = [
        'is_healthy' => 'boolean',
        'ssl_verified' => 'boolean',
        'response_headers' => 'array',
        'checked_at' => 'datetime',
        'latency_ms' => 'integer',
        'status_code' => 'integer',
    ];

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }
}
