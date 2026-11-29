<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NetworkAlert extends Model
{
    use BelongsToAdmin;

    protected $fillable = [
        'admin_id', 'device_id', 'link_id', 'event', 'severity', 'title',
        'message', 'channel', 'status', 'response', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(NetworkDevice::class, 'device_id');
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(NetworkLink::class, 'link_id');
    }

    public function getIsDemoAttribute(): bool
    {
        return $this->channel === 'demo';
    }
}
