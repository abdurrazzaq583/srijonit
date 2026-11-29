<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tutor extends Model
{
    protected $fillable = [
        'name', 'gender', 'university', 'department', 'city', 'thana',
        'area_details', 'medium_experience', 'subjects', 'classes',
        'expected_salary', 'rating', 'verified', 'voice_intro_text',
        'video_intro_url', 'photo', 'is_active',
    ];

    protected $casts = [
        'verified'  => 'boolean',
        'is_active' => 'boolean',
        'rating'    => 'float',
    ];
}
