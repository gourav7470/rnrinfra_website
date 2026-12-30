<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inquiry extends Model
{
    protected $fillable = [
        'submission_key', 'sector', 'assigned_user_id',
        'property_id',
        'name',
        'phone',
        'email',
        'city',
        'category',
        'budget',
        'message',
        'source',
        'status',
        'admin_notes',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }
}
