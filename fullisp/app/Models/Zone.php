<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zone extends Model
{
    protected $table = 'zones';

    protected $fillable = ['admin_id', 'branch_id', 'name', 'remarks'];

    public function subzones(): HasMany
    {
        return $this->hasMany(Subzone::class, 'zone_id');
    }

    public function boxes(): HasMany
    {
        return $this->hasMany(ZoneBox::class, 'zone_id');
    }
}
