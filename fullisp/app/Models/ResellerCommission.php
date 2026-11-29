<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResellerCommission extends Model
{
    protected $fillable = [
        'admin_id',
        'reseller_id',
        'selling_package_id',
        'commission_mode',
        'admin_share',
        'reseller_share',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'admin_share' => 'decimal:2',
            'reseller_share' => 'decimal:2',
            'status' => 'boolean',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function sellingPackage(): BelongsTo
    {
        return $this->belongsTo(SellingPackage::class);
    }
}
