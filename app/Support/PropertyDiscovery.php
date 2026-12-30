<?php

namespace App\Support;

use App\Models\City;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PropertyDiscovery
{
    public static function filters(Request $r, $query): void
    {
        $d = $r->validate([
            'country' => 'nullable|string|max:100', 'state' => 'nullable|string|max:100',
            'locality' => 'nullable|string|max:255', 'sector' => 'nullable|string|max:100',
            'sub_type' => 'nullable|string|max:120', 'possession_status' => 'nullable|string|max:100',
            'min_area' => 'nullable|numeric|min:0', 'max_area' => 'nullable|numeric|min:0',
            'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude',
            'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude',
            'distance' => 'nullable|numeric|between:1,500',
        ]);
        foreach (['country', 'state'] as $key) {
            if (! empty($d[$key])) {
                $query->whereHas('city', fn ($q) => $q->where($key, $d[$key]));
            }
        }
        foreach (['locality', 'sector', 'sub_type', 'possession_status'] as $key) {
            if (! empty($d[$key])) {
                $query->where($key, 'like', '%'.$d[$key].'%');
            }
        }
        if (isset($d['min_area'])) {
            $query->where('area_sqft', '>=', $d['min_area']);
        }
        if (isset($d['max_area'])) {
            $query->where('area_sqft', '<=', $d['max_area']);
        }
        if (isset($d['latitude'], $d['longitude'])) {
            if ($query->getConnection()->getDriverName() === 'sqlite') {
                $pdo = $query->getConnection()->getPdo();
                foreach (['sin', 'cos', 'acos'] as $fn) {
                    $pdo->sqliteCreateFunction($fn, $fn, 1);
                }
                $pdo->sqliteCreateFunction('radians', 'deg2rad', 1);
            }
            // Portable spherical distance; parameter bindings protect all coordinates.
            $sql = '6371 * acos(min(1.0, max(-1.0, sin(radians(?))*sin(radians(latitude)) + cos(radians(?))*cos(radians(latitude))*cos(radians(longitude)-radians(?)))))';
            if ($query->getConnection()->getDriverName() !== 'sqlite') {
                $sql = str_replace(['min(', 'max('], ['least(', 'greatest('], $sql);
            }
            $bindings = [$d['latitude'], $d['latitude'], $d['longitude']];
            $query->select('properties.*')->selectRaw("$sql as distance_km", $bindings)->whereNotNull('latitude')->whereNotNull('longitude');
            $query->whereRaw("$sql <= ?", [...$bindings, $d['distance'] ?? 50]);
            if ($r->input('sort') === 'distance') {
                $query->orderBy('distance_km');
            }
        }
    }

    public static function recommended(Request $r)
    {
        $d = $r->validate(['city' => 'nullable|string|max:120', 'category' => 'nullable|string|max:50', 'locality' => 'nullable|string|max:255', 'max_price' => 'nullable|numeric|min:0', 'property_id' => 'nullable|integer|exists:properties,id']);
        $p = isset($d['property_id']) ? Property::where('is_active', true)->find($d['property_id']) : null;
        $w = Analytics::settings()['weights'];
        $city = $p?->city_id ?? City::where('slug', $d['city'] ?? '')->value('id');

        return Property::with('city')->where('is_active', true)->when($p, fn ($q) => $q->where('id', '!=', $p->id))
            ->select('properties.*')->selectRaw('CASE WHEN city_id = ? THEN ? ELSE 0 END + CASE WHEN category = ? THEN ? ELSE 0 END + CASE WHEN locality = ? THEN ? ELSE 0 END + CASE WHEN price_numeric <= ? THEN ? ELSE 0 END + CASE WHEN is_featured = 1 THEN ? ELSE 0 END as recommendation_score', [$city, $w['city'], $p?->category ?? $d['category'] ?? '', $w['category'], $p?->locality ?? $d['locality'] ?? '', $w['locality'], $d['max_price'] ?? $p?->price_numeric ?? 0, $w['budget'], $w['featured']])
            ->orderByDesc('recommendation_score')->orderByDesc('views_count')->orderByDesc('id')->limit(8)->get();
    }

    public static function collections(Request $r): array
    {
        $d = $r->validate(['city' => 'nullable|string|max:120', 'recent' => 'nullable|array|max:12', 'recent.*' => 'integer|min:1']);
        $base = Property::with('city')->where('is_active', true);
        $city = $d['city'] ?? null;
        if ($city === 'gurgaon') {
            $city = 'gurugram';
        }
        $local = (clone $base)->when($city, fn ($q) => $q->whereHas('city', fn ($q) => $q->where('slug', $city)));
        $trends = DB::table('analytics_events')->where('name', 'property_view')->where('created_at', '>=', now()->subDays(7))->selectRaw('property_id,count(*) as activity')->groupBy('property_id');

        $nearbyLatest = $city
            ? (clone $local)->orderByDesc('id')->limit(4)->get()
            : (clone $base)->orderByDesc('id')->limit(4)->get();

        return [
            'Properties Near You' => $nearbyLatest,
            'Recommended Properties' => self::recommended($r),
            'Properties in Your Selected City' => $city ? (clone $local)->orderByDesc('id')->limit(4)->get() : [],
            'Popular Properties in Your City' => $city ? (clone $local)->orderByDesc('views_count')->limit(4)->get() : [],
            'Trending Projects' => (clone $base)->joinSub($trends, 'trends', 'trends.property_id', '=', 'properties.id')->select('properties.*')->orderByDesc('trends.activity')->limit(4)->get(),
            'Featured Projects' => (clone $base)->where('is_featured', true)->orderByDesc('id')->limit(4)->get(),
            'Recently Viewed Properties' => $r->session()->get('analytics_consent') === true && ! empty($d['recent']) ? (clone $base)->whereIn('id', $d['recent'])->get()->sortBy(fn ($p) => array_search($p->id, $d['recent']))->values() : [],
        ];
    }
}
