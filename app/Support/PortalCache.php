<?php

namespace App\Support;

use App\Models\City;
use App\Models\Inquiry;
use App\Models\JobApplication;
use App\Models\Post;
use App\Models\Property;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

class PortalCache
{
    public static function siteSettings(): array
    {
        $req = app()->bound('request') ? request() : null;
        if ($req && $req->attributes->has('_rnr_settings')) {
            return $req->attributes->get('_rnr_settings');
        }

        try {
            $data = SiteSetting::allAsMap();
            $req?->attributes->set('_rnr_settings', $data);
            return $data;
        } catch (\Throwable) {
            return [];
        }
    }

    public static function navCities()
    {
        $req = app()->bound('request') ? request() : null;
        if ($req && $req->attributes->has('_rnr_nav_cities')) {
            return $req->attributes->get('_rnr_nav_cities');
        }

        try {
            $cached = Cache::get('rnr_nav_cities');
            if ($cached instanceof \Illuminate\Support\Collection && $cached->isNotEmpty()) {
                $req?->attributes->set('_rnr_nav_cities', $cached);
                return $cached;
            }

            $data = City::query()
                ->withCount(['properties' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('sort_order')
                ->get();

            if ($data->isNotEmpty()) {
                Cache::put('rnr_nav_cities', $data, 1800);
            }

            $req?->attributes->set('_rnr_nav_cities', $data);
            return $data;
        } catch (\Throwable) {
            return collect();
        }
    }

    public static function newLeadsCount(): int
    {
        try {
            return Inquiry::where('status', 'new')->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    public static function newJobApplicationsCount(): int
    {
        try {
            return JobApplication::where('status', 'new')->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    public static function homeData(): array
    {
        $cached = Cache::get('rnr_home_payload');
        if (is_array($cached) && (($cached['totalCount'] ?? 0) > 0 || ($cached['cities'] ?? collect())->isNotEmpty())) {
            return $cached;
        }

        $cities = self::navCities();

        $featuredProperties = Property::query()
            ->with('city')
            ->withCount(['images', 'videos'])
            ->where('is_active', true)
            ->orderByRaw('CASE WHEN sort_order <= 0 THEN 0 ELSE 1 END')
            ->orderByRaw('DATE(created_at) DESC')
            ->orderByRaw('CASE WHEN sort_order <= 0 THEN sort_order ELSE 0 END ASC')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $counts = Property::query()
            ->where('is_active', true)
            ->selectRaw("
                COUNT(*) as total_count,
                SUM(CASE WHEN category = 'commercial' THEN 1 ELSE 0 END) as commercial_count,
                SUM(CASE WHEN category = 'residential' THEN 1 ELSE 0 END) as residential_count,
                SUM(CASE WHEN is_studio = 1 OR category = 'studio' THEN 1 ELSE 0 END) as studio_count,
                SUM(CASE WHEN listing_status IN ('for_rent', 'for_lease') THEN 1 ELSE 0 END) as rent_count,
                SUM(CASE WHEN listing_status = 'pg' OR category = 'pg' THEN 1 ELSE 0 END) as pg_count
            ")
            ->first();

        $builders = Property::query()
            ->where('is_active', true)
            ->whereNotNull('builder_name')
            ->selectRaw('builder_name, COUNT(*) as project_count')
            ->groupBy('builder_name')
            ->orderByDesc('project_count')
            ->limit(8)
            ->get();

        $latestPosts = Post::query()
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        $payload = [
            'cities' => $cities,
            'featuredProperties' => $featuredProperties,
            'commercialCount' => (int) ($counts->commercial_count ?? 0),
            'residentialCount' => (int) ($counts->residential_count ?? 0),
            'studioCount' => (int) ($counts->studio_count ?? 0),
            'rentCount' => (int) ($counts->rent_count ?? 0),
            'pgCount' => (int) ($counts->pg_count ?? 0),
            'totalCount' => (int) ($counts->total_count ?? 0),
            'builders' => $builders,
            'latestPosts' => $latestPosts,
        ];

        if ($payload['totalCount'] > 0 || $cities->isNotEmpty()) {
            Cache::put('rnr_home_payload', $payload, 600);
        }

        return $payload;
    }

    public static function flushPublic(): void
    {
        if (app()->bound('request')) {
            request()->attributes->remove('_rnr_settings');
            request()->attributes->remove('_rnr_nav_cities');
        }

        try {
            Cache::forget('rnr_nav_cities');
            Cache::forget('rnr_home_payload');
        } catch (\Throwable) {
        }
    }
}
