<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;

class StaticClient extends Model
{
    use BelongsToAdmin;

    protected $table = 'static_clients';

    protected $fillable = [
        'admin_id',
        'name',
        'phone',
        'ip_address',
        'mac_address',
        'gateway',
        'subnet_mask',
        'rate_limit',
        'status',
        'address',
        'notes',
    ];

    public const STATUSES = [
        'active' => 'Active',
        'suspended' => 'Suspended',
    ];

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
