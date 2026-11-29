<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotspotActive extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'client_id',
        'router_id',
        'username',
        'ip_address',
        'mac_address',
        'uptime',
        'bytes_in',
        'bytes_out',
        'session_id',
        'server_name',
        'started_at',
    ];

    protected function casts(): array
    {
        return [
            'bytes_in' => 'integer',
            'bytes_out' => 'integer',
            'started_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
