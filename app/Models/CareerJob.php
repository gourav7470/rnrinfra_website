<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CareerJob extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'department',
        'location',
        'employment_type',
        'experience_required',
        'salary_display',
        'summary',
        'description',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function getDisplayLabelAttribute(): string
    {
        $dept = trim((string) $this->department);

        return ($dept !== '' && strcasecmp($dept, 'General') !== 0)
            ? "{$this->title} - {$dept}"
            : $this->title;
    }
}
