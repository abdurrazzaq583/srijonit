<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IspPackage extends Model
{
    protected $table = 'isp_packages';

    protected $fillable = [
        'name',
        'user_limit',
        'price',
        'description',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'user_limit' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function admins()
    {
        return $this->hasMany(Admin::class, 'package_id');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('user_limit');
    }
}
