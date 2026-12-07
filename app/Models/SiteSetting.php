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
        $cached = Cache::get('rnr_site_settings_map');
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        $map = static::query()->pluck('value', 'key')->toArray();
        if ($map !== []) {
            Cache::put('rnr_site_settings_map', $map, 3600);
        }

        return $map;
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
