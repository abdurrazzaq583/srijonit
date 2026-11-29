<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MacUnlockLog extends Model
{
    protected $table = 'mac_unlock_logs';

    protected $fillable = [
        'admin_id',
        'client_id',
        'phone',
        'old_mac',
        'new_mac',
        'ip_address',
        'verification_method',
        'router_id',
        'radius_server',
        'status',
        'failure_reason',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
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
