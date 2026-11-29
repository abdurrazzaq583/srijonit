<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'credits', 'apply_credits', 'free_applies_left', 'free_applies_month', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_USER = 'user';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'credits' => 'integer',
            'apply_credits' => 'integer',
            'free_applies_left' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function applyRemaining(): int
    {
        return (int) $this->free_applies_left + (int) $this->apply_credits;
    }

    public function roleLabel(): string
    {
        return $this->isSuperAdmin() ? __('app.ui.role_super_admin') : __('app.ui.role_user');
    }

    public function tuitionJobs(): HasMany
    {
        return $this->hasMany(TuitionJob::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
