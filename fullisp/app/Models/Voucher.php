<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Database\Factories\VoucherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Voucher extends Model
{
    use BelongsToAdmin, HasFactory;

    protected $fillable = [
        'admin_id',
        'reseller_id',
        'voucher_code',
        'scratch_code',
        'package_id',
        'selling_package_id',
        'router_id',
        'batch_id',
        'price',
        'bulk_price',
        'price_type',
        'status',
        'used_by',
        'used_at',
        'expires_at',
        'printed',
        'print_count',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'bulk_price' => 'decimal:2',
            'used_at' => 'datetime',
            'expires_at' => 'datetime',
            'printed' => 'boolean',
            'print_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Voucher $voucher) {
            if (empty($voucher->voucher_code)) {
                $voucher->voucher_code = strtoupper(Str::random(12));
            }
            if (empty($voucher->scratch_code)) {
                $voucher->scratch_code = strtoupper(Str::random(16));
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

    public function usedBy(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'used_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function isExpired(): bool
    {
        if (is_null($this->expires_at)) {
            return false;
        }

        return $this->expires_at->isPast();
    }

    public function isUsed(): bool
    {
        return ! is_null($this->used_by);
    }

    protected static function newFactory(): VoucherFactory
    {
        return VoucherFactory::new();
    }
}
