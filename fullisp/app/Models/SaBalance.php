<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaBalance extends Model
{
    protected $table = 'sa_balances';

    protected $fillable = [
        'admin_id',
        'type',
        'amount',
        'balance_after',
        'reference',
        'method',
        'status',
        'gateway_response',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'gateway_response' => 'array',
        ];
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
