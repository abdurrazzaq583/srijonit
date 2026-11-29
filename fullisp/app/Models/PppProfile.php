<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PppProfile extends Model
{
    protected $fillable = [
        'admin_id', 'router_id', 'mikrotik_id',
        'name', 'local_address', 'remote_address',
        'rate_limit', 'session_timeout', 'only_one',
    ];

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

    public function pppoeUsers(): HasMany
    {
        return $this->hasMany(PppoeUser::class, 'profile_id');
    }
}
