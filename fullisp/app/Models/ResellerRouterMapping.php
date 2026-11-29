<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResellerRouterMapping extends Model
{
    protected $fillable = [
        'reseller_id',
        'router_id',
        'hotspot_server_id',
    ];

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function hotspotServer(): BelongsTo
    {
        return $this->belongsTo(HotspotServer::class);
    }
}
