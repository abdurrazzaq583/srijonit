<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VpnAccount extends Model
{
    protected $fillable = [
        'name', 'password', 'connect_to', 'fixed_ip',
        'api_port', 'winbox_port', 'web_port',
        'api_to', 'winbox_to', 'web_to',
        'verify_cert', 'disabled',
        'company_name', 'proprietor_name', 'phone',
    ];

    protected $casts = [
        'api_port' => 'integer',
        'winbox_port' => 'integer',
        'web_port' => 'integer',
        'api_to' => 'integer',
        'winbox_to' => 'integer',
        'web_to' => 'integer',
        'disabled' => 'boolean',
    ];

    public function statusLabel(): string
    {
        return $this->disabled ? 'Disabled' : 'Active';
    }
}