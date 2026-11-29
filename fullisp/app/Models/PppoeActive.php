<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PppoeActive extends Model
{
    protected $fillable = [
        'admin_id',
        'router_id',
        'client_id',
        'username',
        'profile',
        'service_name',
        'caller_id',
        'address',
        'uptime',
        'bytes_in',
        'bytes_out',
        'session_id',
        'started_at',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'bytes_in' => 'integer',
            'bytes_out' => 'integer',
            'started_at' => 'datetime',
            'synced_at' => 'datetime',
            'ping_ms' => 'integer',
            'is_reachable' => 'boolean',
            'last_ping_at' => 'datetime',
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

    public function getIsDemoAttribute(): bool
    {
        return str_starts_with((string) $this->username, 'DEMO-');
    }
}
