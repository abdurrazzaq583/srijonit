<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PppoeInvoicePayment extends Model
{
    protected $fillable = [
        'admin_id', 'pppoe_invoice_id', 'pppoe_user_id', 'billing_payment_id',
        'amount', 'running_paid', 'running_due',
        'paid_at', 'method', 'note', 'processed_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'running_paid' => 'decimal:2',
        'running_due' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(PppoeInvoice::class, 'pppoe_invoice_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PppoeUser::class, 'pppoe_user_id');
    }
}
