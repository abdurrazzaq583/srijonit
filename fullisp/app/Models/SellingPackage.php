<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SellingPackage extends Model
{
    use BelongsToAdmin, HasFactory;

    protected $fillable = [
        'admin_id',
        'router_id',
        'base_package_id',
        'name',
        'slug',
        'description',
        'price',
        'bulk_price',
        'reseller_cost',
        'duration_value',
        'device_limit',
        'status',
        'total_sold',
        'total_revenue',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'bulk_price' => 'decimal:2',
            'reseller_cost' => 'decimal:2',
            'duration_value' => 'integer',
            'device_limit' => 'integer',
            'status' => 'boolean',
            'total_sold' => 'integer',
            'total_revenue' => 'decimal:2',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function basePackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'base_package_id');
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class, 'selling_package_id');
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'selling_package_id');
    }

    public function mikrotikProfile(): ?string
    {
        return $this->basePackage?->user_profile ?: null;
    }

    protected static function booted(): void
    {
        static::creating(function (SellingPackage $package) {
            if (empty($package->slug)) {
                $package->slug = $package->generateSlug();
            }
        });
    }

    public function generateSlug(): string
    {
        do {
            $slug = Str::lower(Str::random(10));
            $exists = static::where('slug', $slug)->exists();
        } while ($exists);

        return $slug;
    }

    public function publicUrl(): string
    {
        return url('/p/'.$this->slug);
    }

    public function getDurationText(): string
    {
        $value = $this->duration_value;

        if (! $value) {
            return 'Unlimited';
        }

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

    public function isRecurring(): bool
    {
        return $this->basePackage?->isRecurring() ?? false;
    }

    /**
     * Next expiry for a client buying this package. Fix packages advance one
     * month from the given base (or now); one-time packages advance by duration.
     */
    public function nextExpiry($from = null): \Carbon\Carbon
    {
        $from = $from ? \Carbon\Carbon::parse($from) : now();

        if ($this->isRecurring()) {
            return $from->copy()->addMonthNoOverflow();
        }

        return $from->copy()->addMinutes($this->duration_value ?: 1440);
    }
}
