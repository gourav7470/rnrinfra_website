<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'label',
    ];

    public static function allAsMap(): array
    {
        return Cache::remember('rnr_site_settings_map', 3600, function () {
            return static::query()->pluck('value', 'key')->toArray();
        });
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $map = static::allAsMap();
        return $map[$key] ?? $default;
    }

    public static function flushCache(): void
    {
        Cache::forget('rnr_site_settings_map');
        \App\Support\PortalCache::flushPublic();
    }
}
