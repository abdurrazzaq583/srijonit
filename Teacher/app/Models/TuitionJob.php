<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TuitionJob extends Model
{
    protected $fillable = [
        'user_id', 'title', 'student_class', 'medium', 'subjects', 'days', 'city', 'thana',
        'specific_location', 'salary', 'preferred_gender', 'preferred_uni',
        'parent_name', 'parent_phone', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
