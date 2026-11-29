<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResellerTicketReply extends Model
{
    protected $fillable = [
        'ticket_id',
        'author_type',
        'author_id',
        'message',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(ResellerTicket::class, 'ticket_id');
    }
}
