<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    protected $fillable = [
        'career_job_id',
        'position_title',
        'full_name',
        'email',
        'phone',
        'experience',
        'current_company',
        'resume_path',
        'resume_original_name',
        'cover_letter',
        'status',
        'admin_notes',
    ];

    public function careerJob(): BelongsTo
    {
        return $this->belongsTo(CareerJob::class);
    }
}
