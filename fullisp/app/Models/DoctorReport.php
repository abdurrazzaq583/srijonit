<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Net Doctor diagnostic report, attributed to the hotspot user who sent it.
 *
 * The phone cannot reach the admin panel session, so reports arrive through the
 * token-guarded API and `admin_id` is resolved from the username's Client row.
 */
class DoctorReport extends Model
{
    use BelongsToAdmin;

    protected $fillable = [
        'admin_id',
        'client_id',
        'username',
        'bound_mac',
        'current_mac',
        'mac_status',
        'mac_message',
        'report_id',
        'checked_at',
        'layer',
        'title',
        'summary',
        'confidence',
        'device',
        'network',
        'checks',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'device' => 'array',
            'network' => 'array',
            'checks' => 'array',
            'payload' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withoutGlobalScopes();
    }

    /** Short, stable layer label for the admin list. */
    public function layerLabel(): string
    {
        return match ($this->layer) {
            'ok' => 'OK',
            'phone' => 'Phone / Wi-Fi',
            'dhcp' => 'DHCP / IP',
            'mikrotik' => 'MikroTik',
            'radius' => 'RADIUS / Login',
            'dns' => 'DNS',
            'upstream' => 'Internet upstream',
            'billing' => 'Billing',
            default => 'Unknown',
        };
    }

    public function isHealthy(): bool
    {
        return $this->layer === 'ok';
    }
}
