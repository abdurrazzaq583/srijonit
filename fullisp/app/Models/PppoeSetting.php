<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PppoeSetting extends Model
{
    public const DEFAULTS = [
        'activation_date' => null,
        'invoicing_method' => 'prorata',
        'cycle_day' => 1,
        'pppoe_prefix' => '',
        'pppoe_suffix' => '',
        'default_password' => '123456',
        'client_id_mode' => 'suggest_editable',
        'id_prefix' => 'CL-',
        'id_suffix' => '',
    ];

    protected $fillable = [
        'admin_id', 'activation_date', 'invoicing_method', 'cycle_day',
        'pppoe_prefix', 'pppoe_suffix', 'default_password',
        'client_id_mode', 'id_prefix', 'id_suffix',
    ];

    protected $casts = [
        'activation_date' => 'date',
        'cycle_day' => 'integer',
    ];

    public static function forAdmin(int $adminId): self
    {
        return static::firstOrCreate(
            ['admin_id' => $adminId],
            array_merge(static::DEFAULTS, ['admin_id' => $adminId])
        );
    }

    public function suggestedUsername(string $base): string
    {
        return $this->pppoe_prefix.$base.$this->pppoe_suffix;
    }

    public function nextClientId(int $seed): string
    {
        return $this->id_prefix.$seed.$this->id_suffix;
    }
}
