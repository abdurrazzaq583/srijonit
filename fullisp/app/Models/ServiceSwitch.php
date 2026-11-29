<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceSwitch extends Model
{
    use BelongsToAdmin, HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_ROLLED_BACK = 'rolled_back';

    public const STEP_VALIDATE = 'validate';

    public const STEP_DEPROVISION = 'deprovision';

    public const STEP_PROVISION = 'provision';

    public const STEP_FINALIZE = 'finalize';

    protected $fillable = [
        'client_id',
        'subscription_id',
        'admin_id',
        'from_service_type',
        'to_service_type',
        'status',
        'current_step',
        'steps',
        'error',
        'reason',
        'requested_by',
        'idempotency_key',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_ROLLED_BACK], true);
    }

    public function recordStep(string $step, string $status, ?string $error = null): void
    {
        $steps = $this->steps ?? [];

        $steps[] = [
            'step' => $step,
            'status' => $status,
            'error' => $error,
            'at' => now()->toIso8601String(),
        ];

        $this->current_step = $step;
        $this->steps = $steps;
    }
}
