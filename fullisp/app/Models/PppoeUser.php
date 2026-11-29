<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class PppoeUser extends Model implements AuthenticatableContract
{
    use Authenticatable;

    protected $fillable = [
        'admin_id', 'router_id', 'profile_id', 'mikrotik_id',
        'username', 'password', 'profile', 'profile_alias',
        'local_address', 'remote_address', 'caller_id',
        'comment', 'service', 'is_disabled', 'is_demo',
        'client_name', 'phone_number', 'whatsapp_number', 'email',
        'flat_level', 'house_road', 'division', 'district', 'thana',
        'post_office', 'address',
        'father_name', 'mother_name', 'dob', 'profession', 'nationality',
        'id_type', 'nid_number', 'reference_name', 'reference_phone',
        'btrc_category', 'allocated_ip',
        'signature_file', 'client_photo', 'nid_front', 'nid_back',
        'zone_id', 'subzone_id', 'box_id',
        'software_client_id', 'activation_date', 'billing_type', 'billing_day',
        'monthly_bill', 'user_type', 'automatic', 'extended_date',
    ];

    protected $casts = [
        'is_disabled' => 'boolean',
        'is_demo' => 'boolean',
        'automatic' => 'boolean',
        'billing_day' => 'integer',
        'monthly_bill' => 'decimal:2',
        'activation_date' => 'date',
        'extended_date' => 'date',
        'dob' => 'date',
    ];

    protected $hidden = ['password'];

    public function getPasswordAttribute(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }

    public function setPasswordAttribute(?string $value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['password'] = $value;

            return;
        }

        try {
            Crypt::decryptString($value);
            $this->attributes['password'] = $value;
        } catch (DecryptException) {
            $this->attributes['password'] = Crypt::encryptString($value);
        }
    }

    protected static function booted(): void
    {
        static::addGlobalScope('admin', function ($q) {
            if (auth('admin')->check()) {
                $q->where('admin_id', auth('admin')->id());
                if (session('active_branch_id')) {
                    $q->whereHas('router', fn ($router) => $router->where('branch_id', session('active_branch_id')));
                }
            }
        });
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(PppProfile::class, 'profile_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(PppoeInvoice::class, 'pppoe_user_id')->orderBy('year')->orderBy('month');
    }

    public function invoicePayments(): HasMany
    {
        return $this->hasMany(PppoeInvoicePayment::class, 'pppoe_user_id');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }

    public function subzone(): BelongsTo
    {
        return $this->belongsTo(Subzone::class, 'subzone_id');
    }

    public function box(): BelongsTo
    {
        return $this->belongsTo(ZoneBox::class, 'box_id');
    }
}
