<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Database\Factories\ClientFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Client extends Model implements \Illuminate\Contracts\Auth\Authenticatable
{
    use Authenticatable, BelongsToAdmin, HasFactory;

    protected $fillable = [
        'admin_id',
        'reseller_id',
        'client_id',
        'username',
        'password',
        'pin',
        'full_name',
        'phone',
        'nid',
        'email',
        'mac_address',
        'mac_reset_at',
        'package_id',
        'selling_package_id',
        'router_id',
        'hotspot_server',
        'zone',
        'photo',
        'nid_photo',
        'registered_by',
        'registration_ip',
        'status',
        'voucher_id',
        'speed_profile',
        'expire_at',
        'billing_date',
        'last_login',
        'disabled_at',
        'total_usage',
        'balance',
        'is_active',
        'mikrotik_bound',
        'notes',
    ];

    protected $hidden = [
        'password',
        'pin',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'total_usage' => 'integer',
            'expire_at' => 'datetime',
            'billing_date' => 'date',
            'mac_reset_at' => 'datetime',
            'last_login' => 'datetime',
            'disabled_at' => 'datetime',
            'is_active' => 'boolean',
            'mikrotik_bound' => 'boolean',
            'pin_set_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Client $client) {
            if (empty($client->client_id)) {
                $client->client_id = 'USR-'.strtoupper(Str::random(8));
            }

            if ($client->password && ! Hash::isHashed($client->password)) {
                $client->password = Hash::make($client->password);
            }
        });

        static::updating(function (Client $client) {
            if ($client->isDirty('password') && $client->password && ! Hash::isHashed($client->password)) {
                $client->password = Hash::make($client->password);
            }
        });
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function sellingPackage(): BelongsTo
    {
        return $this->belongsTo(SellingPackage::class, 'selling_package_id');
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function radiusUser(): HasOne
    {
        return $this->hasOne(RadiusUser::class);
    }

    public function activeSession(): HasOne
    {
        return $this->hasOne(HotspotActive::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function hotspotSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->where('service_type', Subscription::SERVICE_HOTSPOT);
    }

    public function pppoeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->where('service_type', Subscription::SERVICE_PPPOE);
    }

    public function activeSubscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)
            ->where('is_active', true)
            ->where('status', Subscription::STATUS_ACTIVE);
    }

    public function serviceSwitches(): HasMany
    {
        return $this->hasMany(ServiceSwitch::class);
    }

    public function isExpired(): bool
    {
        if (is_null($this->expire_at)) {
            return false;
        }

        return $this->expire_at->isPast();
    }

    public function setPin(string $rawPin): void
    {
        $this->update([
            'pin' => Hash::make($rawPin),
            'pin_set_at' => now(),
        ]);
    }

    public function hasPin(): bool
    {
        return filled($this->pin);
    }

    public function verifyPin(string $rawPin): bool
    {
        if (! $this->hasPin()) {
            return false;
        }

        return Hash::check($rawPin, $this->pin);
    }

    public function isActive(): bool
    {
        return $this->is_active && ! $this->isExpired();
    }

    protected static function newFactory(): ClientFactory
    {
        return ClientFactory::new();
    }
}
