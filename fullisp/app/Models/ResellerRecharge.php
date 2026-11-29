<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResellerRecharge extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'admin_id',
        'reseller_id',
        'approver_id',
        'amount',
        'method',
        'sender',
        'trx_id',
        'status',
        'notes',
        'approved_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Reseller::class, 'approver_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Requests without a parent reseller approver are handled by the ISP admin.
     */
    public function needsAdminApproval(): bool
    {
        return $this->approver_id === null;
    }

    public function getApproverLabelAttribute(): string
    {
        return $this->approver?->full_name ?: 'ISP Admin';
    }
}
