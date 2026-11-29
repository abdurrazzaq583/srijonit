<?php

namespace App\Models;

use Database\Factories\PaymentGatewayFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentGateway extends Model
{
    use HasFactory;

    protected $table = 'payment_gateways';

    protected $fillable = [
        'name',
        'slug',
        'merchant_id',
        'merchant_key',
        'api_url',
        'callback_url',
        'fee_percent',
        'fee_fixed',
        'min_amount',
        'max_amount',
        'status',
        'config_data',
    ];

    protected $hidden = [
        'merchant_key',
    ];

    protected function casts(): array
    {
        return [
            'config_data' => 'array',
            'fee_percent' => 'decimal:2',
            'fee_fixed' => 'decimal:2',
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'status' => 'boolean',
        ];
    }

    public function calculateFee(float $amount): float
    {
        $percentFee = $amount * ((float) $this->fee_percent / 100);

        return round($percentFee + (float) $this->fee_fixed, 2);
    }

    public function isAmountValid(float $amount): bool
    {
        return $amount >= (float) $this->min_amount && $amount <= (float) $this->max_amount;
    }

    protected static function newFactory(): PaymentGatewayFactory
    {
        return PaymentGatewayFactory::new();
    }
}
