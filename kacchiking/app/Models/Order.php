<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_COOKING = 'cooking';

    public const STATUS_ON_THE_WAY = 'on_the_way';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_COD = 'cod';

    public const PAYMENT_BKASH = 'bkash';

    public const PAYMENT_NAGAD = 'nagad';

    public const PAYMENT_CARD = 'card';

    protected $fillable = [
        'order_number',
        'user_id',
        'rider_id',
        'customer_name',
        'phone',
        'email',
        'address',
        'area',
        'delivery_zone',
        'subtotal',
        'discount',
        'delivery_fee',
        'total',
        'coupon_code',
        'payment_method',
        'payment_status',
        'payment_reference',
        'paid_at',
        'status',
        'note',
        'cancel_reason',
        'placed_at',
        'confirmed_at',
        'cooking_at',
        'dispatched_at',
        'delivered_at',
        'cancelled_at',
        'is_seen',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
            'placed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cooking_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_seen' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_PENDING,
            self::STATUS_CONFIRMED,
            self::STATUS_COOKING,
            self::STATUS_ON_THE_WAY,
        ]);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('created_at', Carbon::today());
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? Str::headline($this->status);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'badge-warning',
            self::STATUS_CONFIRMED => 'badge-info',
            self::STATUS_COOKING => 'badge-primary',
            self::STATUS_ON_THE_WAY => 'badge-secondary',
            self::STATUS_DELIVERED => 'badge-success',
            self::STATUS_CANCELLED => 'badge-error',
            default => 'badge-ghost',
        };
    }

    public function paymentLabel(): string
    {
        return match ($this->payment_method) {
            self::PAYMENT_COD => 'Cash on Delivery',
            self::PAYMENT_BKASH => 'bKash',
            self::PAYMENT_NAGAD => 'Nagad',
            self::PAYMENT_CARD => 'Card',
            default => Str::headline($this->payment_method),
        };
    }

    public function paymentBadgeClass(): string
    {
        return match ($this->payment_status) {
            'paid' => 'badge-success',
            'failed' => 'badge-error',
            'refunded' => 'badge-warning',
            default => 'badge-ghost',
        };
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_CONFIRMED => 'Confirmed',
            self::STATUS_COOKING => 'Cooking',
            self::STATUS_ON_THE_WAY => 'On the Way',
            self::STATUS_DELIVERED => 'Delivered',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
    }

    public static function paymentMethods(): array
    {
        return [
            self::PAYMENT_COD => 'Cash on Delivery',
            self::PAYMENT_BKASH => 'bKash',
            self::PAYMENT_NAGAD => 'Nagad',
            self::PAYMENT_CARD => 'Card',
        ];
    }

    public static function timeline(): array
    {
        return [
            self::STATUS_PENDING => ['icon' => 'clock', 'label' => 'Order Received'],
            self::STATUS_CONFIRMED => ['icon' => 'check', 'label' => 'Confirmed'],
            self::STATUS_COOKING => ['icon' => 'flame', 'label' => 'Cooking in Kitchen'],
            self::STATUS_ON_THE_WAY => ['icon' => 'truck', 'label' => 'Out for Delivery'],
            self::STATUS_DELIVERED => ['icon' => 'check-circle', 'label' => 'Delivered'],
        ];
    }

    public function currentStep(): int
    {
        $keys = array_keys(self::timeline());
        $index = array_search($this->status, $keys, true);

        return $index === false ? 0 : (int) $index;
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_CONFIRMED,
        ], true);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::STATUS_DELIVERED, self::STATUS_CANCELLED], true);
    }

    public function totalItemsQty(): int
    {
        return (int) $this->items->sum('qty');
    }
}