<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PppoeSelfCareRequest extends Model
{
    use BelongsToAdmin;

    protected $table = 'pppoe_selfcare_requests';

    public const TYPE_PACKAGE_CHANGE = 'package_change';

    public const TYPE_EXTEND_TIME = 'extend_time';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'admin_id',
        'pppoe_user_id',
        'type',
        'requested_value',
        'requested_days',
        'message',
        'status',
        'admin_note',
        'decided_by',
        'decided_at',
    ];

    protected $casts = [
        'requested_days' => 'integer',
        'decided_at' => 'datetime',
    ];

    public function pppoeUser(): BelongsTo
    {
        return $this->belongsTo(PppoeUser::class, 'pppoe_user_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'decided_by');
    }

    public function typeLabel(): string
    {
        return $this->type === self::TYPE_EXTEND_TIME ? 'Extend Time' : 'Change Package';
    }

    public function statusLabel(): string
    {
        return ucfirst($this->status);
    }
}
