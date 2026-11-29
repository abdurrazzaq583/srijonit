<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessPoint extends Model
{
    use BelongsToAdmin, HasFactory;

    protected $fillable = [
        'admin_id',
        'router_id',
        'reseller_id',
        'server_name',
        'zone',
        'name',
        'model',
        'ip_address',
        'remote_host',
        'remote_port',
        'ssh_port',
        'connection_type',
        'api_port',
        'snmp_community',
        'username',
        'password',
        'location',
        'mac_address',
        'onu_mac',
        'onu_power',
        'check_interval_min',
        'port_forward',
        'status',
        'last_checked_at',
        'last_status_change',
        'system_info',
        'notes',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'system_info' => 'array',
            'last_checked_at' => 'datetime',
            'last_status_change' => 'datetime',
            'port_forward' => 'boolean',
            'check_interval_min' => 'integer',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function isOnline(): bool
    {
        return $this->status === 'online';
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->isOnline() ? 'Up' : ($this->status === 'maintenance' ? 'Maintenance' : 'Down');
    }

    public function getStatusBucketAttribute(): string
    {
        return $this->isOnline() ? 'up' : 'down';
    }

    public function webUrl(): ?string
    {
        $host = $this->remote_host ?: $this->ip_address;
        $port = $this->remote_port ?: '80';

        return $host ? 'http://'.$host.':'.$port : null;
    }

    public function getSystemState(): ?array
    {
        if (! $this->system_info) {
            return null;
        }

        return [
            'hostname' => $this->system_info['hostname'] ?? $this->name,
            'uptime' => $this->system_info['uptime'] ?? null,
            'load' => $this->system_info['load'] ?? null,
            'version' => $this->system_info['version'] ?? null,
            'os' => $this->system_info['os'] ?? null,
            'kernel' => $this->system_info['kernel'] ?? $this->system_info['version'] ?? null,
            'cpu' => $this->system_info['cpu'] ?? null,
            'memory' => $this->system_info['memory'] ?? null,
            'wlan' => $this->system_info['wlan'] ?? null,
        ];
    }
}
