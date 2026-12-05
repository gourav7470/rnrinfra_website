<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Property;
use App\Support\PortalCache;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    public function index(Request $request, ?string $presetCategory = null, ?string $presetCity = null)
    {
        $citySlug = $presetCity ?: $request->input('city');
        $category = $presetCategory ?: ($request->input('category') ?: $request->input('type'));
        $status = $request->input('status');
        $builder = $request->input('builder');
        $keyword = trim((string) $request->input('keyword', ''));
        $minPrice = $request->input('min_price') ?? $request->input('min-price');
        $maxPrice = $request->input('max_price') ?? $request->input('max-price');
        $sort = $request->input('sort', 'newest');

        // Normalize common aliases from legacy links
        if ($citySlug === 'gurgaon') {
            $citySlug = 'gurugram';
        }
        if (in_array($category, ['apartment', 'flat', 'flats'])) {
            $category = 'residential';
        }

        $query = Property::query()
            ->with('city')
            ->withCount(['images', 'videos'])
            ->where('is_active', true);

        $this->applyCoreFilters($query, $citySlug, $category, $minPrice, $maxPrice);

        if ($status) {
            $query->where('listing_status', $status);
        }

        if ($builder) {
            $query->where('builder_name', 'like', "%{$builder}%");
        }

        if ($keyword !== '') {
            $this->applyKeywordFilter($query, $keyword);
        }

        match ($sort) {
            'price_asc' => $query->orderByRaw('CASE WHEN price_numeric IS NULL THEN 1 ELSE 0 END, price_numeric ASC'),
            'price_desc' => $query->orderByDesc('price_numeric'),
            'featured' => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };

        $properties = $query->paginate(12)->withQueryString();

        // Helpful fallback suggestions if zero items match strict filter
        $suggestions = collect();
        if ($properties->total() === 0) {
            $suggestions = Property::with('city')
                ->withCount(['images', 'videos'])
                ->where('is_active', true)
                ->when($citySlug, fn ($q) => $q->whereHas('city', fn ($cq) => $cq->where('slug', $citySlug)))
                ->orderByDesc('is_featured')
                ->limit(6)
                ->get();

            if ($suggestions->isEmpty()) {
                $suggestions = Property::with('city')->withCount(['images', 'videos'])->where('is_active', true)->orderByDesc('is_featured')->limit(6)->get();
            }
        }

        $cities = PortalCache::navCities();
        $builders = Property::where('is_active', true)
            ->whereNotNull('builder_name')
            ->distinct()
            ->pluck('builder_name')
            ->sort()
            ->values();

        $activeCity = $citySlug ? $cities->firstWhere('slug', $citySlug) : null;

        return view('properties.index', compact(
            'properties',
            'suggestions',
            'cities',
            'builders',
            'activeCity',
            'citySlug',
            'category',
            'status',
            'builder',
            'keyword',
            'minPrice',
            'maxPrice',
            'sort'
        ));
    }

    public function show(string $slug)
    {
        $property = Property::with(['city', 'images', 'videos'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $property->increment('views_count');

        $relatedProperties = Property::with('city')
            ->withCount(['images', 'videos'])
            ->where('is_active', true)
            ->where('id', '!=', $property->id)
            ->where(function ($q) use ($property) {
                $q->where('city_id', $property->city_id)
                  ->orWhere('category', $property->category);
            })
            ->orderByDesc('is_featured')
            ->limit(3)
            ->get();

        return view('properties.show', compact('property', 'relatedProperties'));
    }

    public function autocomplete(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $category = $request->input('category') ?: $request->input('type');
        $citySlug = $request->input('city');
        $minPrice = $request->input('min_price') ?? $request->input('min-price');
        $maxPrice = $request->input('max_price') ?? $request->input('max-price');

        if ($citySlug === 'gurgaon') {
            $citySlug = 'gurugram';
        }
        if (in_array($category, ['apartment', 'flat', 'flats'], true)) {
            $category = 'residential';
        }

        $hasFilter = (bool) ($citySlug || $category || (is_numeric($minPrice) && (int) $minPrice > 0) || (is_numeric($maxPrice) && (int) $maxPrice > 0));
        if ($q === '' && !$hasFilter) {
            return response()->json([]);
        }

        $query = Property::with('city')
            ->where('is_active', true);

        $this->applyCoreFilters($query, $citySlug, $category, $minPrice, $maxPrice);

        if ($q !== '') {
            $this->applyKeywordFilter($query, $q);
        }

        $matches = $query
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(8)
            ->get()
            ->map(fn ($p) => [
                'title' => $p->title,
                'slug' => $p->slug,
                'city' => $p->city?->name,
                'locality' => $p->locality,
                'category' => $p->category_label,
                'price' => $p->price_display,
                'url' => route('properties.show', $p->slug),
            ]);

        return response()->json($matches);
    }

    /**
     * Apply shared city, property category, and budget filters across listing and autocomplete queries.
     */
    private function applyCoreFilters($query, ?string $citySlug, ?string $category, mixed $minPrice, mixed $maxPrice): void
    {
        if ($citySlug) {
            $query->whereHas('city', fn ($cq) => $cq->where('slug', $citySlug));
        }

        if ($category === 'studio') {
            $query->where(fn ($sq) => $sq->where('is_studio', true)->orWhere('category', 'studio'));
        } elseif ($category && in_array($category, ['commercial', 'residential'], true)) {
            $query->where('category', $category);
        }

        if (is_numeric($minPrice) && (int) $minPrice > 0) {
            $query->where('price_numeric', '>=', (int) $minPrice);
        }
        if (is_numeric($maxPrice) && (int) $maxPrice > 0) {
            $query->where(function ($pq) use ($maxPrice) {
                $pq->where('price_numeric', '<=', (int) $maxPrice)
                   ->orWhereNull('price_numeric');
            });
        }
    }

    /**
     * Token-aware keyword matching across project names, localities, builders, and property types.
     */
    private function applyKeywordFilter($query, string $keyword): void
    {
        $terms = array_values(array_filter(
            preg_split('/[\s,]+/', mb_strtolower(trim($keyword))) ?: []
        ));

        if (empty($terms)) {
            return;
        }

        $typeAliases = [
            'commercial' => ['commercial'],
            'retail' => ['commercial'],
            'office' => ['commercial'],
            'offices' => ['commercial'],
            'shop' => ['commercial'],
            'shops' => ['commercial'],
            'mall' => ['commercial'],
            'sco' => ['commercial'],
            'residential' => ['residential'],
            'flat' => ['residential'],
            'flats' => ['residential'],
            'apartment' => ['residential'],
            'apartments' => ['residential'],
            'home' => ['residential'],
            'homes' => ['residential'],
            'villa' => ['residential'],
            'villas' => ['residential'],
            'bhk' => ['residential'],
            'penthouse' => ['residential'],
            'studio' => ['studio'],
            'studios' => ['studio'],
            'suite' => ['studio'],
            'suites' => ['studio'],
            'serviced' => ['studio'],
        ];

        $query->where(function ($outer) use ($terms, $typeAliases) {
            foreach ($terms as $term) {
                $like = "%{$term}%";
                $mappedCategories = $typeAliases[$term] ?? [];

                $outer->where(function ($q) use ($like, $term, $mappedCategories) {
                    $q->where('title', 'like', $like)
                      ->orWhere('locality', 'like', $like)
                      ->orWhere('builder_name', 'like', $like)
                      ->orWhere('category', 'like', $like)
                      ->orWhere('sub_type', 'like', $like)
                      ->orWhere('config_badge', 'like', $like)
                      ->orWhere('possession_status', 'like', $like)
                      ->orWhere('listing_status', 'like', $like)
                      ->orWhere('short_description', 'like', $like)
                      ->orWhere('description', 'like', $like)
                      ->orWhereHas('city', function ($cq) use ($like) {
                          $cq->where('name', 'like', $like)
                             ->orWhere('state', 'like', $like);
                      });

                    if (in_array('studio', $mappedCategories, true)) {
                        $q->orWhere('is_studio', true)->orWhere('category', 'studio');
                    } elseif (!empty($mappedCategories)) {
                        $q->orWhereIn('category', $mappedCategories);
                    }

                    if ($term === 'gurgaon') {
                        $q->orWhereHas('city', fn ($cq) => $cq->where('slug', 'gurugram'));
                    }
                });
            }
        });
    }
}
