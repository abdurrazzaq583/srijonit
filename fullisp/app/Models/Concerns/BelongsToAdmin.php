<?php

namespace App\Models\Concerns;

use App\Models\Admin;
use Illuminate\Support\Facades\Auth;

trait BelongsToAdmin
{
    protected static function bootBelongsToAdmin(): void
    {
        static::addGlobalScope('admin', function ($builder) {
            $adminId = Auth::guard('admin')->id();

            if ($adminId) {
                $builder->where(static::getModel()->getTable().'.admin_id', $adminId);
            }
        });

        static::creating(function ($model) {
            if (empty($model->admin_id)) {
                $adminId = Auth::guard('admin')->id();
                if ($adminId) {
                    $model->admin_id = $adminId;
                }
            }
        });
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
