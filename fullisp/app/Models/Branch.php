<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Branch extends Model
{
    protected $fillable = [
        'admin_id',
        'name',
        'logo_path',
        'theme_color',
        'phone',
        'email',
        'division',
        'district',
        'thana',
        'address',
        'status',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('admin', function ($query) {
            if (auth('admin')->check()) {
                $query->where('admin_id', auth('admin')->id());
            }
        });
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
