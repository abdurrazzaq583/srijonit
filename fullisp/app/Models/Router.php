<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Database\Factories\RouterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Router extends Model
{
    use BelongsToAdmin, HasFactory;

    protected $fillable = [
        'admin_id',
        'name',
        'ip_address',
        'mac_address',
        'api_port',
        'username',
        'password',
        'location',
        'hotspot_interface',
        'hotspot_server',
        'address_pool',
        'gateway',
        'dns_server',
        'dhcp_pool_start',
        'dhcp_pool_end',
        'network',
        'dns_name',
        'login_url',
        'mac_auth',
        'trial_enabled',
        'trial_time',
        'trial_bandwidth_up',
        'trial_bandwidth_down',
        'idle_timeout',
        'session_timeout',
        'auth_mode',
        'radius_server',
        'radius_port',
        'radius_secret',
        'accounting_port',
        'coa_port',
        'interim_interval',
        'status',
        'last_sync',
        'system_info',
        'total_active_users',
        'total_registered_users',
        'notes',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'system_info' => 'array',
            'last_sync' => 'datetime',
            'total_active_users' => 'integer',
            'total_registered_users' => 'integer',
            'mac_auth' => 'boolean',
            'trial_enabled' => 'boolean',
            'trial_time' => 'integer',
            'idle_timeout' => 'integer',
            'session_timeout' => 'integer',
        ];
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    public function activeUsers(): HasMany
    {
        return $this->hasMany(HotspotActive::class);
    }

    public function hotspotServers(): HasMany
    {
        return $this->hasMany(HotspotServer::class);
    }

    public function sellingPackages(): HasMany
    {
        return $this->hasMany(SellingPackage::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function pppoeUsers(): HasMany
    {
        return $this->hasMany(PppoeUser::class);
    }

    public function pppProfiles(): HasMany
    {
        return $this->hasMany(PppProfile::class);
    }

    public function getSystemState(): ?array
    {
        if (! $this->system_info) {
            return null;
        }

        return [
            'name' => $this->system_info['board-name'] ?? $this->name,
            'version' => $this->system_info['version'] ?? null,
            'uptime' => $this->system_info['uptime'] ?? null,
            'cpu_load' => $this->system_info['cpu-load'] ?? null,
            'total_memory' => $this->system_info['total-memory'] ?? null,
            'free_memory' => $this->system_info['free-memory'] ?? null,
            'free_disk' => $this->system_info['free-disk-space'] ?? null,
            'total_disk' => $this->system_info['total-disk-space'] ?? null,
            'temperature' => $this->system_info['temperature'] ?? null,
            'active_users' => $this->total_active_users,
            'registered_users' => $this->total_registered_users,
        ];
    }

    protected static function newFactory(): RouterFactory
    {
        return RouterFactory::new();
    }
}
