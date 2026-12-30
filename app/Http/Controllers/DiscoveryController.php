<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Support\Analytics;
use App\Support\PropertyDiscovery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class DiscoveryController extends Controller
{
    public function locations(Request $r)
    {
        abort_unless(Analytics::settings()['location_enabled'], 404);
        $d = $r->validate(['q' => 'nullable|string|max:100']);

        return City::select('id', 'name', 'slug', 'state', 'country', 'latitude', 'longitude')
            ->when($d['q'] ?? null, fn ($q, $value) => $q->where('name', 'like', '%'.$value.'%'))
            ->withCount(['properties' => fn ($q) => $q->where('is_active', true)])->orderBy('name')->limit(100)->get();
    }

    public function detectIp(Request $r)
    {
        abort_unless(Analytics::settings()['location_enabled'], 404);

        $lat = null;
        $lng = null;
        $geoCityName = null;

        // 1. Check trusted proxy / CDN geo headers first (zero external latency)
        $cfLat = $r->header('CF-IPLatitude');
        $cfLng = $r->header('CF-IPLongitude');
        $gaeCoords = $r->header('X-AppEngine-CityLatLong');
        if (is_numeric($cfLat) && is_numeric($cfLng)) {
            $lat = (float) $cfLat;
            $lng = (float) $cfLng;
            $geoCityName = $r->header('CF-IPCity');
        } elseif ($gaeCoords && str_contains($gaeCoords, ',')) {
            [$glat, $glng] = explode(',', $gaeCoords, 2);
            if (is_numeric($glat) && is_numeric($glng)) {
                $lat = (float) $glat;
                $lng = (float) $glng;
                $geoCityName = $r->header('X-AppEngine-City');
            }
        } else {
            // 2. Public IP approximate lookup (never queries for localhost/private networks)
            $ip = (string) $r->ip();
            $isPublic = (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            if (! $isPublic) {
                return response()->json(['ok' => false, 'reason' => 'local_network', 'city' => null]);
            }

            $geo = Cache::remember('rnr_ip_geo_'.hash('sha256', $ip), 21600, function () use ($ip) {
                try {
                    $resp = Http::timeout(2)->acceptJson()->get("https://ipwho.is/{$ip}");
                    $json = $resp->successful() ? $resp->json() : null;
                    if (is_array($json) && ! empty($json['success'])) {
                        return [
                            'lat' => $json['latitude'] ?? null,
                            'lng' => $json['longitude'] ?? null,
                            'city' => $json['city'] ?? null,
                        ];
                    }
                } catch (\Throwable) {
                }

                return null;
            });

            if (is_array($geo)) {
                $lat = isset($geo['lat']) && is_numeric($geo['lat']) ? (float) $geo['lat'] : null;
                $lng = isset($geo['lng']) && is_numeric($geo['lng']) ? (float) $geo['lng'] : null;
                $geoCityName = $geo['city'] ?? null;
            }
        }

        $cities = City::select('id', 'name', 'slug', 'latitude', 'longitude')
            ->whereHas('properties', fn ($q) => $q->where('is_active', true))
            ->get();

        if ($cities->isEmpty()) {
            return response()->json(['ok' => false, 'city' => null]);
        }

        $matched = null;
        $minDist = null;
        if ($lat !== null && $lng !== null) {
            foreach ($cities as $c) {
                if ($c->latitude === null || $c->longitude === null) {
                    continue;
                }
                $dLat = deg2rad((float) $c->latitude - $lat);
                $dLng = deg2rad((float) $c->longitude - $lng);
                $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad((float) $c->latitude)) * sin($dLng / 2) ** 2;
                $dist = 6371 * 2 * asin(min(1.0, sqrt($a)));
                if ($minDist === null || $dist < $minDist) {
                    $minDist = $dist;
                    $matched = $c;
                }
            }
        } elseif ($geoCityName) {
            $needle = strtolower(trim($geoCityName));
            if ($needle === 'gurgaon') {
                $needle = 'gurugram';
            }
            $matched = $cities->first(fn ($c) => strtolower($c->name) === $needle || strtolower($c->slug) === $needle);
        }

        if (! $matched) {
            return response()->json(['ok' => false, 'city' => null]);
        }

        return response()->json([
            'ok' => true,
            'method' => 'ip',
            'city' => ['id' => $matched->id, 'name' => $matched->name, 'slug' => $matched->slug],
            'distance_km' => $minDist !== null ? round($minDist, 1) : null,
        ]);
    }

    public function recommended(Request $r)
    {
        abort_unless(Analytics::settings()['recommendations_enabled'], 404);

        return response()->json(['data' => PropertyDiscovery::recommended($r)]);
    }

    public function collections(Request $r)
    {
        $s = Analytics::settings();
        abort_unless($s['recommendations_enabled'] || $s['location_enabled'], 404);

        return response()->json(PropertyDiscovery::collections($r));
    }

    public function nearby(Request $r)
    {
        abort_unless(Analytics::settings()['location_enabled'], 404);
        $r->validate(['latitude' => 'required|numeric|between:-90,90', 'longitude' => 'required|numeric|between:-180,180']);

        return app(PropertyController::class)->index($r);
    }
}
