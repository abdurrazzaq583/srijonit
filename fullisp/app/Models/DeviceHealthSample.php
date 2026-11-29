<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;

class DeviceHealthSample extends Model
{
    use BelongsToAdmin;

    public $timestamps = false;

    protected $fillable = [
        'admin_id', 'device_type', 'device_id', 'sampled_at',
        'cpu_percent', 'memory_percent', 'uptime_seconds', 'temperature', 'raw',
    ];

    protected function casts(): array
    {
        return [
            'sampled_at' => 'datetime',
            'cpu_percent' => 'float',
            'memory_percent' => 'float',
            'uptime_seconds' => 'integer',
            'temperature' => 'float',
            'raw' => 'array',
        ];
    }
}
