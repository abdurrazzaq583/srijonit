<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Transaction extends Model
{
    use BelongsToAdmin, HasFactory;

    protected $fillable = [
        'admin_id',
        'reseller_id',
        'transaction_id',
        'client_id',
        'type',
        'method',
        'amount',
        'fee',
        'net_amount',
        'package_id',
        'selling_package_id',
        'voucher_id',
        'payment_ref',
        'sender_number',
        'receiver_number',
        'status',
        'notes',
        'processed_by',
        'gateway_response',
        'commission_amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'gateway_response' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction) {
            if (empty($transaction->transaction_id)) {
                $transaction->transaction_id = 'TXN-'.strtoupper(Str::random(10));
            }

            if (is_null($transaction->net_amount)) {
                $transaction->net_amount = (float) $transaction->amount - (float) ($transaction->fee ?? 0);
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function sellingPackage(): BelongsTo
    {
        return $this->belongsTo(SellingPackage::class, 'selling_package_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'processed_by');
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    protected static function newFactory(): TransactionFactory
    {
        return TransactionFactory::new();
    }
}
