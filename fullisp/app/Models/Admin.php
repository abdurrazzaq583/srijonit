<?php

namespace App\Models;

use Database\Factories\AdminFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class Admin extends Model implements \Illuminate\Contracts\Auth\Authenticatable
{
    use Authenticatable, HasFactory;

    /** Services an ISP can offer. */
    public const SERVICES = ['hotspot', 'pppoe', 'static'];

    public const SERVICE_LABELS = [
        'hotspot' => 'Hotspot',
        'pppoe' => 'PPPoE',
        'static' => 'Static IP',
    ];

    protected $fillable = [
        'username',
        'email',
        'password',
        'full_name',
        'role',
        'phone',
        'avatar',
        'status',
        'isp_id',
        'address',
        'user_limit',
        'package_id',
        'advance_balance',
        'monthly_fee',
        'billing_start_date',
        'approved',
        'approved_by',
        'login_attempts',
        'lock_until',
        'last_login',
        'permissions',
        'reseller_commission_mode',
        'default_admin_share',
        'default_reseller_share',
        'division',
        'district',
        'thana',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => 'boolean',
            'approved' => 'boolean',
            'isp_id' => 'integer',
            'user_limit' => 'integer',
            'package_id' => 'integer',
            'advance_balance' => 'decimal:2',
            'monthly_fee' => 'decimal:2',
            'billing_start_date' => 'date',
            'permissions' => 'array',
            'default_admin_share' => 'decimal:2',
            'default_reseller_share' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Admin $admin) {
            if ($admin->password && ! Hash::isHashed($admin->password)) {
                $admin->password = Hash::make($admin->password);
            }
        });

        static::updating(function (Admin $admin) {
            if ($admin->isDirty('password') && $admin->password && ! Hash::isHashed($admin->password)) {
                $admin->password = Hash::make($admin->password);
            }
        });
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function saInvoices()
    {
        return $this->hasMany(SaInvoice::class, 'admin_id');
    }

    public function saBalances()
    {
        return $this->hasMany(SaBalance::class, 'admin_id');
    }

    public function resellers()
    {
        return $this->hasMany(Reseller::class);
    }

    public function package()
    {
        return $this->belongsTo(IspPackage::class, 'package_id');
    }

    /**
     * A freshly registered ISP must choose a capacity package on first login
     * before any other panel page is unlocked.
     */
    public function hasSelectedPlan(): bool
    {
        return ! is_null($this->package_id);
    }

    public function resellerCount(): int
    {
        return $this->resellers()->count();
    }

    public function approver()
    {
        return $this->belongsTo(SuperAdmin::class, 'approved_by');
    }

    public function clientsCount(): int
    {
        return Client::where('admin_id', $this->id)->count();
    }

    public function grantedModules(): array
    {
        $all = array_keys(config('saas.modules', []));

        if (empty($this->permissions['modules'])) {
            return $all;
        }

        return array_values(array_intersect($all, $this->permissions['modules']));
    }

    public function canModule(string $module): bool
    {
        if (empty($this->permissions['modules'])) {
            return true;
        }

        return in_array($module, $this->permissions['modules'], true);
    }

    /**
     * Services this ISP offers, chosen at signup.
     *
     * When nothing is recorded (all pre-existing ISPs) every service is
     * granted so no ISP loses access to the panel they already had.
     */
    public function grantedServices(): array
    {
        $granted = $this->permissions['services'] ?? null;

        if (! is_array($granted) || empty($granted)) {
            return self::SERVICES;
        }

        return array_values(array_intersect(self::SERVICES, $granted));
    }

    public function hasService(string $service): bool
    {
        if (empty($this->permissions['services'])) {
            return true;
        }

        return in_array($service, $this->grantedServices(), true);
    }

    public function servicesLabel(): string
    {
        return collect($this->grantedServices())
            ->map(fn ($s) => self::SERVICE_LABELS[$s] ?? ucfirst($s))
            ->implode(', ');
    }

    /**
     * The single connection mode chosen for the whole ISP (api|radius).
     *
     * Returns null when the ISP predates this field so the per-service
     * legacy grants can still be honoured.
     */
    public function grantedConnectionMode(): ?string
    {
        $value = $this->permissions['connection_mode'] ?? null;

        return is_string($value) && in_array($value, ['api', 'radius'], true) ? $value : null;
    }

    /**
     * The connection mode the Super Admin granted this ISP for Hotspot.
     *
     * Reads the per-service grant first; falls back to the legacy unified ISP
     * mode and finally to RADIUS, the platform default.
     */
    public function grantedHotspotMode(): string
    {
        return self::normalizeMode(
            $this->permissions['hotspot_mode'] ?? $this->grantedConnectionMode(),
            'radius'
        );
    }

    /**
     * The connection mode the Super Admin granted this ISP for PPPoE.
     *
     * Reads the per-service grant first; falls back to the legacy unified ISP
     * mode and finally to API, which is how every PPPoE client in the panel
     * is provisioned today.
     */
    public function grantedPppoeMode(): string
    {
        return self::normalizeMode(
            $this->permissions['pppoe_mode'] ?? $this->grantedConnectionMode(),
            'api'
        );
    }

    /**
     * The connection mode the Super Admin granted this ISP for Static IP.
     *
     * Static IP records are database-only today, but the mode is still stored
     * so the panel can be provisioned per-service.
     */
    public function grantedStaticMode(): string
    {
        return self::normalizeMode(
            $this->permissions['static_mode'] ?? $this->grantedConnectionMode(),
            'api'
        );
    }

    private static function normalizeMode($value, string $default): string
    {
        return is_string($value) && in_array($value, ['api', 'radius'], true)
            ? $value
            : $default;
    }

    public function isSubscriptionLocked(): bool
    {
        if (! $this->billing_start_date) {
            return false;
        }

        return $this->saInvoices()
            ->where('status', 'pending')
            ->whereDate('period_end', '<', now()->toDateString())
            ->exists();
    }

    public function currentInvoice(): ?SaInvoice
    {
        if (! $this->billing_start_date) {
            return null;
        }

        return $this->saInvoices()
            ->orderBy('period_start', 'desc')
            ->first();
    }

    public function unpaidInvoiceCount(): int
    {
        return $this->saInvoices()->where('status', 'pending')->count();
    }

    public function billingLabel(): string
    {
        if (! $this->approved) {
            return 'pending';
        }

        if (! $this->status) {
            return 'suspended';
        }

        if ($this->isSubscriptionLocked()) {
            return 'expired';
        }

        return 'active';
    }

    protected static function newFactory(): AdminFactory
    {
        return AdminFactory::new();
    }
}
