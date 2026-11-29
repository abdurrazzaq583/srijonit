<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    protected $fillable = [
        'tuition_job_id', 'user_id', 'applicant_name', 'applicant_phone', 'message', 'status',
    ];

    public function tuitionJob(): BelongsTo
    {
        return $this->belongsTo(TuitionJob::class);
    }
}
