<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NetworkDevice extends Model
{
    use BelongsToAdmin;

    public const TYPES = [
        'core_router' => 'Core Router',
        'router' => 'Router',
        'switch' => 'Switch',
        'olt' => 'OLT',
        'ap' => 'Access Point',
        'server' => 'Server',
        'node' => 'Node / Client',
    ];

    protected $fillable = [
        'admin_id', 'branch_id', 'name', 'type', 'ip_address', 'mac_address',
        'vendor', 'model', 'location', 'parent_id',
        'check_type', 'tcp_port', 'is_monitored',
        'status', 'latency_ms', 'last_checked_at', 'last_up_at', 'last_down_at',
        'map_x', 'map_y', 'snmp_community', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_monitored' => 'boolean',
            'latency_ms' => 'integer',
            'tcp_port' => 'integer',
            'last_checked_at' => 'datetime',
            'last_up_at' => 'datetime',
            'last_down_at' => 'datetime',
            'map_x' => 'float',
            'map_y' => 'float',
        ];
    }

    public function links(): HasMany
    {
        return $this->hasMany(NetworkLink::class, 'source_device_id');
    }

    public function incomingLinks(): HasMany
    {
        return $this->hasMany(NetworkLink::class, 'target_device_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(NetworkAlert::class, 'device_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    public function getIsOnlineAttribute(): bool
    {
        return $this->status === 'up';
    }

    public function getIsDemoAttribute(): bool
    {
        return str_contains((string) $this->notes, '[NETWORK-MONITOR-DEMO]');
    }
}
