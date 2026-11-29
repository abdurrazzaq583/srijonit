<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterLog extends Model
{
    protected $fillable = [
        'branch_id',
        'admin_id',
        'router_name',
        'ip_address',
        'status',
    ];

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

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
