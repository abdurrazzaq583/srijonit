<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PppoeSupportTicket extends Model
{
    use BelongsToAdmin;

    public const STATUS_OPEN = 'open';

    public const STATUS_REPLIED = 'replied';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'admin_id',
        'pppoe_user_id',
        'subject',
        'message',
        'status',
        'admin_reply',
        'replied_at',
    ];

    public function pppoeUser(): BelongsTo
    {
        return $this->belongsTo(PppoeUser::class, 'pppoe_user_id');
    }

    public function isReplied(): bool
    {
        return $this->status === self::STATUS_REPLIED;
    }
}
