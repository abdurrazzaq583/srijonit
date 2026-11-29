<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NetworkLink extends Model
{
    use BelongsToAdmin;

    public const MEDIA = [
        'fiber' => 'Fiber',
        'ethernet' => 'Ethernet',
        'wireless' => 'Wireless',
        'vpn' => 'VPN / Tunnel',
    ];

    protected $fillable = [
        'admin_id', 'branch_id', 'source_device_id', 'target_device_id',
        'label', 'medium', 'status', 'utilization', 'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'utilization' => 'float',
            'last_checked_at' => 'datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(NetworkDevice::class, 'source_device_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(NetworkDevice::class, 'target_device_id');
    }

    public function getMediumLabelAttribute(): string
    {
        return self::MEDIA[$this->medium] ?? ucfirst((string) $this->medium);
    }

    public function getIsDemoAttribute(): bool
    {
        // A link is demo when it touches a demo device, so demo links can keep
        // realistic labels such as "40G Backbone" instead of a DEMO prefix.
        return (bool) ($this->source?->is_demo || $this->target?->is_demo);
    }
}
