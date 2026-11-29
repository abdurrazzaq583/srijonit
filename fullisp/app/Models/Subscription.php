<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use BelongsToAdmin, HasFactory;

    public const SERVICE_HOTSPOT = 'hotspot';

    public const SERVICE_PPPOE = 'pppoe';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_SWITCHING = 'switching';

    public const STATUS_PENDING = 'pending';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'client_id',
        'admin_id',
        'service_type',
        'router_id',
        'selling_package_id',
        'package_id',
        'profile_id',
        'username',
        'remote_address',
        'local_address',
        'profile',
        'mikrotik_ref',
        'status',
        'is_active',
        'total_usage',
        'activated_at',
        'expires_at',
        'terminated_at',
        'last_synced_at',
        'meta',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'total_usage' => 'integer',
            'meta' => 'array',
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'terminated_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function router()
    {
        return $this->belongsTo(Router::class);
    }

    public function sellingPackage()
    {
        return $this->belongsTo(SellingPackage::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function profile()
    {
        return $this->belongsTo(PppProfile::class);
    }

    public function serviceSwitches()
    {
        return $this->hasMany(ServiceSwitch::class);
    }

    public function isHotspot(): bool
    {
        return $this->service_type === self::SERVICE_HOTSPOT;
    }

    public function isPppoe(): bool
    {
        return $this->service_type === self::SERVICE_PPPOE;
    }

    public function isRunning(): bool
    {
        return $this->is_active && $this->status === self::STATUS_ACTIVE;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
