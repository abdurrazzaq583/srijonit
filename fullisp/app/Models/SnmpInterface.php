<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;

class SnmpInterface extends Model
{
    use BelongsToAdmin;

    protected $fillable = [
        'admin_id', 'device_type', 'device_id', 'if_index', 'if_name',
        'if_descr', 'if_alias', 'if_speed', 'oper_status',
    ];

    protected function casts(): array
    {
        return [
            'if_index' => 'integer',
            'if_speed' => 'integer',
        ];
    }
}
