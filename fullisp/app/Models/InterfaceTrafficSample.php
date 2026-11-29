<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;

class InterfaceTrafficSample extends Model
{
    use BelongsToAdmin;

    public $timestamps = false;

    protected $fillable = [
        'admin_id', 'device_type', 'device_id', 'if_index', 'sampled_at',
        'in_octets', 'out_octets', 'in_bps', 'out_bps', 'utilization',
    ];

    protected function casts(): array
    {
        return [
            'sampled_at' => 'datetime',
            'in_octets' => 'integer',
            'out_octets' => 'integer',
            'in_bps' => 'integer',
            'out_bps' => 'integer',
            'utilization' => 'float',
        ];
    }
}
