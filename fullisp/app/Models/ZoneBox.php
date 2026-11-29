<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZoneBox extends Model
{
    protected $table = 'zone_boxes';

    protected $fillable = ['admin_id', 'branch_id', 'zone_id', 'subzone_id', 'name'];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }

    public function subzone(): BelongsTo
    {
        return $this->belongsTo(Subzone::class, 'subzone_id');
    }
}
