<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BtrcActivityLog extends Model
{
    public const CREATED_AT = 'logged_at';

    public const UPDATED_AT = null;

    protected $fillable = [
        'admin_id',
        'router_id',
        'router_name',
        'router_ip',
        'subscriber_username',
        'subscriber_ip',
        'subscriber_mac',
        'user_type',
        'customer_name',
        'customer_id',
        'mobile_no',
        'session_id',
        'zone_name',
        'event_type',
        'protocol',
        'source_ip',
        'source_port',
        'public_nat_ip',
        'public_nat_port',
        'destination_ip',
        'destination_port',
        'domain',
        'url',
        'status',
        'raw_message',
        'logged_at',
    ];

    protected $casts = [
        'logged_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('admin', function ($query) {
            if (auth('admin')->check()) {
                $query->where('admin_id', auth('admin')->id());
                if (session('active_branch_id')) {
                    $query->whereHas('router', fn ($router) => $router->where('branch_id', session('active_branch_id')));
                }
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
