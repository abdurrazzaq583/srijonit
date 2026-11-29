<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use BelongsToAdmin, HasFactory;

    protected $fillable = [
        'admin_id',
        'router_id',
        'name',
        'description',
        'type',
        'duration_value',
        'duration_hours',
        'price',
        'speed_limit',
        'speed_up',
        'speed_down',
        'rate_limit_up',
        'rate_limit_down',
        'data_cap',
        'device_limit',
        'user_profile',
        'burst_limit',
        'burst_threshold',
        'burst_time',
        'priority',
        'status',
        'total_sold',
        'total_revenue',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_value' => 'integer',
            // rate_limit_up/down are varchar and hold MikroTik speed strings
            // such as "8M"; casting them to int would silently truncate them.
            'data_cap' => 'integer',
            'burst_limit' => 'integer',
            'burst_threshold' => 'integer',
            'burst_time' => 'integer',
            'priority' => 'integer',
            'status' => 'boolean',
            'total_sold' => 'integer',
            'total_revenue' => 'decimal:2',
        ];
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function sellingPackages(): HasMany
    {
        return $this->hasMany(SellingPackage::class, 'base_package_id');
    }

    public function getDurationText(): string
    {
        $value = $this->duration_value;

        if ($value >= 1440) {
            $days = intdiv($value, 1440);

            return $days.' '.str('day')->plural($days);
        }

        if ($value >= 60) {
            $hours = intdiv($value, 60);

            return $hours.' '.str('hour')->plural($hours);
        }

        return $value.' '.str('minute')->plural($value);
    }

    /**
     * A "fix" package bills monthly on the same day-of-month; a "one_time"
     * package is a single fixed period. Everything else is treated as one-time.
     */
    public function isRecurring(): bool
    {
        return $this->type === 'fix';
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'fix' => 'Fix',
            'one_time' => 'One Time',
            default => ucfirst((string) $this->type),
        };
    }

    /**
     * Next expiry based on the billing model. Fix packages advance one whole
     * month (keeping the day-of-month, clamped for short months); one-time
     * packages advance by their minute duration.
     */
    public function nextExpiry($from = null): \Carbon\Carbon
    {
        $from = $from ? \Carbon\Carbon::parse($from) : now();

        if ($this->isRecurring()) {
            return $from->copy()->addMonthNoOverflow();
        }

        return $from->copy()->addMinutes($this->duration_value ?: 1440);
    }

    protected static function newFactory(): PackageFactory
    {
        return PackageFactory::new();
    }
}
