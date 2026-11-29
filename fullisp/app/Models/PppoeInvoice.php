<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PppoeInvoice extends Model
{
    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'admin_id', 'pppoe_user_id', 'router_id',
        'year', 'month', 'amount', 'paid_amount', 'status',
        'expire_date', 'billing_date', 'cycle_tag', 'invoice_no', 'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'year' => 'integer',
        'month' => 'integer',
        'expire_date' => 'date',
        'billing_date' => 'date',
    ];

    protected $appends = ['due'];

    public function getDueAttribute(): float
    {
        return round((float) $this->amount - (float) $this->paid_amount, 2);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PppoeUser::class, 'pppoe_user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PppoeInvoicePayment::class, 'pppoe_invoice_id');
    }

    public function monthName(): string
    {
        return Carbon::create(null, $this->month, 1)->format('F').' '.$this->year;
    }

    public function isPaid(): bool
    {
        return (float) $this->paid_amount >= (float) $this->amount;
    }

    public function isOverdue(): bool
    {
        return ! $this->isPaid()
            && $this->expire_date !== null
            && $this->expire_date->isPast();
    }
}
