<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subzone extends Model
{
    protected $table = 'subzones';

    protected $fillable = ['admin_id', 'branch_id', 'zone_id', 'name'];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }
}
