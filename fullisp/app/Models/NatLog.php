<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NatLog extends Model
{
    use BelongsToAdmin;

    protected $fillable = [
        'admin_id', 'router_id', 'username', 'event_type', 'logged_at',
        'source_ip', 'source_port', 'public_ip', 'public_port_start',
        'public_port_end', 'dest_ip', 'dest_port', 'protocol', 'action',
        'domain', 'bytes', 'raw_message',
    ];

    protected function casts(): array
    {
        return [
            'logged_at' => 'datetime',
            'bytes' => 'integer',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
