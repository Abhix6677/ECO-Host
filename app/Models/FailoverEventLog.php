<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FailoverEventLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'website_id',
        'from_node_id',
        'to_node_id',
        'event_type',
        'reason',
        'status',
        'downtime_ms',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'downtime_ms' => 'integer',
    ];

    public function website()
    {
        return $this->belongsTo(Website::class);
    }

    public function fromNode()
    {
        return $this->belongsTo(Node::class, 'from_node_id');
    }

    public function toNode()
    {
        return $this->belongsTo(Node::class, 'to_node_id');
    }
}
