<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IspConnectionLog extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'admin_id', 'router_id', 'username',
        'ip', 'mac', 'event_type', 'status',
    ];

    public static function boot(): void
    {
        parent::boot();
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    protected static function booted(): void
    {
        static::addGlobalScope('admin', function ($q) {
            if (auth('admin')->check()) {
                $q->where('admin_id', auth('admin')->id());
            }
        });
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
