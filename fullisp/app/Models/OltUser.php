<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OltUser extends Model
{
    protected $fillable = [
        'admin_id',
        'branch_id',
        'olt_device_id',
        'client_id',
        'client_name',
        'ip_address',
        'mac_address',
        'olt_name',
        'pon_port',
        'onu_id',
        'rx_power',
        'tx_power',
        'vlan',
        'distance',
        'voltage',
        'temperature',
        'onu_model',
        'onu_vendor',
        'status',
        'dereg_reason',
        'raw_payload',
        'last_seen_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('admin', function ($query) {
            if (auth('admin')->check()) {
                $query->where('admin_id', auth('admin')->id());
                if (session('active_branch_id')) {
                    $query->where('branch_id', session('active_branch_id'));
                }
            }
        });
    }

    public function olt(): BelongsTo
    {
        return $this->belongsTo(OltDevice::class, 'olt_device_id');
    }
}
