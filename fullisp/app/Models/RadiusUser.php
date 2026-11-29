<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RadiusUser extends Model
{
    protected $table = 'radius_users';

    protected $fillable = [
        'client_id',
        'username',
        'password',
        'mac_address',
        'nas_ip_address',
        'framed_ip_address',
        'service_type',
        'fwd_protocol',
        'max_simultaneous',
        'expiration',
        'reply_message',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'max_simultaneous' => 'integer',
            'status' => 'boolean',
            'expiration' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
