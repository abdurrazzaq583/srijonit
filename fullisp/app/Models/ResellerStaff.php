<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResellerStaff extends Model implements \Illuminate\Contracts\Auth\Authenticatable
{
    use Authenticatable, BelongsToAdmin;

    protected $table = 'reseller_staff';

    protected $fillable = [
        'admin_id',
        'reseller_id',
        'name',
        'username',
        'email',
        'password',
        'permissions',
        'status',
        'last_login',
        'login_attempts',
        'lock_until',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'permissions' => 'array',
            'status' => 'boolean',
            'last_login' => 'datetime',
            'lock_until' => 'datetime',
            'login_attempts' => 'integer',
        ];
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function canModule(string $module): bool
    {
        $modules = $this->permissions['modules'] ?? null;

        if (empty($modules)) {
            return true;
        }

        return in_array($module, $modules, true);
    }

    public function canAction(string $module, string $action): bool
    {
        $actions = $this->permissions['actions'] ?? null;

        if (empty($actions)) {
            return true;
        }

        return in_array($action, $actions[$module] ?? [], true);
    }
}
