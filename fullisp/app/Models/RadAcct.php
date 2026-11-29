<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * FreeRADIUS accounting session (radacct, upstream schema).
 *
 * The daemon writes this table directly; the application only reads it.
 * There is no admin_id column, so tenant scoping goes through the NAS
 * (routers.ip_address = radacct.nasipaddress).
 */
class RadAcct extends Model
{
    protected $table = 'radacct';

    protected $primaryKey = 'radacctid';

    public $incrementing = true;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'acctstarttime' => 'datetime',
            'acctupdatetime' => 'datetime',
            'acctstoptime' => 'datetime',
            'acctinputoctets' => 'integer',
            'acctoutputoctets' => 'integer',
            'acctsessiontime' => 'integer',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class, 'nasipaddress', 'ip_address');
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->acctstoptime === null;
    }

    public function getTotalOctetsAttribute(): int
    {
        return (int) ($this->acctinputoctets + $this->acctoutputoctets);
    }
}
