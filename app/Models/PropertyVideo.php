<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyVideo extends Model
{
    protected $fillable = [
        'property_id',
        'video_path',
        'video_type',
        'title',
        'sort_order',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function youtubeEmbedUrl(): ?string
    {
        $url = $this->video_path;
        if (!preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})~i', $url, $m)) {
            return null;
        }

        return 'https://www.youtube.com/embed/' . $m[1];
    }

    public function playbackUrl(): string
    {
        if (str_starts_with($this->video_path, 'http://') || str_starts_with($this->video_path, 'https://')) {
            return $this->video_path;
        }

        return asset($this->video_path);
    }
}
