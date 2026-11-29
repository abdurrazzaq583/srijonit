<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientInvoice extends Model
{
    use BelongsToAdmin;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'admin_id',
        'client_id',
        'reseller_id',
        'package_id',
        'selling_package_id',
        'router_id',
        'invoice_no',
        'period_start',
        'period_end',
        'due_date',
        'amount',
        'cost_amount',
        'paid_amount',
        'status',
        'payment_method',
        'reminders_sent',
        'last_reminder_at',
        'generated_at',
        'paid_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'cost_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'reminders_sent' => 'integer',
            'last_reminder_at' => 'datetime',
            'generated_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function getProfitAttribute(): float
    {
        return (float) $this->amount - (float) $this->cost_amount;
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

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', [self::STATUS_DRAFT, self::STATUS_UNPAID]);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_UNPAID], true);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function dueAmount(): float
    {
        return max(0, (float) $this->amount - (float) $this->paid_amount);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_UNPAID => 'Unpaid',
            self::STATUS_PAID => 'Paid',
            self::STATUS_CANCELLED => 'Cancelled',
            default => ucfirst((string) $this->status),
        };
    }

    public static function nextInvoiceNo(int $clientId, $periodStart): string
    {
        $stamp = $periodStart ? \Carbon\Carbon::parse($periodStart)->format('Ym') : now()->format('Ym');

        return 'INV-'.$clientId.'-'.$stamp;
    }
}
