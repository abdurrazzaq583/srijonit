<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class OltDevice extends Model
{
    protected $fillable = [
        'admin_id',
        'branch_id',
        'name',
        'vendor',
        'model',
        'firmware_version',
        'pon_ports',
        'username',
        'password',
        'host',
        'port',
        'last_connection_status',
        'last_connected_at',
    ];

    protected $casts = [
        'last_connected_at' => 'datetime',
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
        static::addGlobalScope('admin', function ($query) {
            if (auth('admin')->check()) {
                $query->where('admin_id', auth('admin')->id());
                if (session('active_branch_id')) {
                    $query->where('branch_id', session('active_branch_id'));
                }
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(OltUser::class);
    }
}
