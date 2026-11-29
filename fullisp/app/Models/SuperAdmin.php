<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class SuperAdmin extends Model implements \Illuminate\Contracts\Auth\Authenticatable
{
    use Authenticatable, HasFactory;

    protected $table = 'super_admins';

    protected $fillable = [
        'username',
        'email',
        'password',
        'full_name',
        'phone',
        'avatar',
        'last_login',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SuperAdmin $admin) {
            if ($admin->password && ! Hash::isHashed($admin->password)) {
                $admin->password = Hash::make($admin->password);
            }
        });

        static::updating(function (SuperAdmin $admin) {
            if ($admin->isDirty('password') && $admin->password && ! Hash::isHashed($admin->password)) {
                $admin->password = Hash::make($admin->password);
            }
        });
    }
}
