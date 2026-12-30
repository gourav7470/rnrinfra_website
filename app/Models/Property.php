<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    protected $fillable = [
        'user_id', 'latitude', 'longitude', 'sector', 'area_sqft',
        'title',
        'slug',
        'city_id',
        'locality',
        'pincode',
        'category',
        'sub_type',
        'listing_status',
        'listed_by',
        'possession_status',
        'furnishing',
        'builder_name',
        'rera_number',
        'contact_name',
        'contact_phone',
        'price_numeric',
        'price_display',
        'area_display',
        'config_badge',
        'short_description',
        'description',
        'highlights',
        'amenities',
        'location_distances',
        'featured_image',
        'is_featured',
        'is_studio',
        'is_rera_verified',
        'is_active',
        'sort_order',
        'views_count',
    ];

    protected $casts = [
        'highlights' => 'array',
        'amenities' => 'array',
        'location_distances' => 'array',
        'is_featured' => 'boolean',
        'is_studio' => 'boolean',
        'is_rera_verified' => 'boolean',
        'is_active' => 'boolean',
        'price_numeric' => 'integer',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(PropertyVideo::class)->orderBy('sort_order');
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'commercial' => 'Commercial',
            'residential' => 'Residential',
            'studio' => 'Studio Suites',
            'pg' => 'PG / Co-living',
            default => ucfirst($this->category),
        };
    }

    public function getListingStatusLabelAttribute(): string
    {
        return match ($this->listing_status) {
            'for_sale' => 'For Sale',
            'for_rent' => 'For Rent',
            'for_lease' => 'For Lease / Pre-Leased',
            'pg' => 'PG / Paying Guest',
            'new_launch' => 'New Launch',
            'ready_to_move' => 'Ready to Move',
            default => ucfirst(str_replace('_', ' ', $this->listing_status)),
        };
    }
}
