<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaInvoice extends Model
{
    protected $table = 'sa_invoices';

    protected $fillable = [
        'admin_id',
        'invoice_no',
        'period_start',
        'period_end',
        'amount',
        'status',
        'paid_at',
        'method',
        'gateway_response',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'gateway_response' => 'array',
        ];
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
