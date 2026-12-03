<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicketReply extends Model
{
    protected $fillable = [
        'ticket_id',
        'user_id',
        'author_name',
        'message',
    ];

    protected $casts = [
        'ticket_id' => 'integer',
        'user_id' => 'integer',
    ];

    public function ticket()
    {
        return $this->belongsTo(SupportTicket::class, 'ticket_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * True when this reply was written by an EcoHost admin.
     */
    public function isFromAdmin(): bool
    {
        return $this->user !== null && (bool) ($this->user->is_admin ?? false);
    }
}
