<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResellerTicket extends Model
{
    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    public const STATUSES = ['open', 'pending', 'answered', 'closed'];

    protected $fillable = [
        'admin_id',
        'reseller_id',
        'subject',
        'priority',
        'status',
        'message',
    ];

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ResellerTicketReply::class, 'ticket_id');
    }

    public function statusLabel(): string
    {
        return ucfirst($this->status);
    }
}
