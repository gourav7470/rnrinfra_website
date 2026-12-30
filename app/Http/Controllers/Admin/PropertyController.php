<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyVideo;
use App\Support\PortalCache;
use App\Support\PropertyAssetHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PropertyController extends Controller
{
    public function index(Request $request)
    {
        $query = Property::with(['city', 'owner'])->withCount('inquiries')->orderByDesc('id');

        if ($search = trim((string) $request->input('q'))) {
            $terms = array_values(array_filter(preg_split('/[\s,]+/', $search) ?: []));
            $query->where(function ($outer) use ($terms) {
                foreach ($terms as $term) {
                    $like = "%{$term}%";
                    $outer->where(fn ($q) => $q->where('title', 'like', $like)
                        ->orWhere('builder_name', 'like', $like)
                        ->orWhere('contact_name', 'like', $like)
                        ->orWhere('contact_phone', 'like', $like)
                        ->orWhere('locality', 'like', $like)
                        ->orWhere('category', 'like', $like)
                        ->orWhere('sub_type', 'like', $like)
                        ->orWhereHas('city', fn ($cq) => $cq->where('name', 'like', $like)));
                }
            });
        }
        if ($cityId = $request->input('city_id')) {
            $query->where('city_id', $cityId);
        }
        if ($userId = $request->input('user_id')) {
            $query->where('user_id', (int) $userId);
        }
        if ($listedBy = $request->input('listed_by')) {
            if ($listedBy === 'owner') {
                $query->where(fn ($q) => $q->whereIn('listed_by', ['owner', 'agent'])->orWhereNotNull('user_id'));
            } elseif ($listedBy === 'builder') {
                $query->whereNull('user_id')->where('listed_by', 'builder');
            }
        }
        if ($cat = $request->input('category')) {
            if ($cat === 'studio') {
                $query->where(fn ($q) => $q->where('is_studio', true)->orWhere('category', 'studio'));
            } else {
                $query->where('category', $cat);
            }
        }

        $properties = $query->paginate(15)->withQueryString();
        $cities = City::orderBy('sort_order')->get();

        return view('admin.properties.index', compact('properties', 'cities'));
    }

    public function create()
    {
        $cities = City::orderBy('sort_order')->get();
        $amenitiesPreset = PropertyAssetHelper::amenitiesPreset();

        return view('admin.properties.form', [
            'property' => new Property([
                'is_active' => true,
                'is_rera_verified' => true,
                'listing_status' => 'for_sale',
                'category' => 'commercial',
                'sort_order' => PropertyAssetHelper::nextTopSortOrder(),
            ]),
            'cities' => $cities,
            'amenitiesPreset' => $amenitiesPreset,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateProperty($request);
        $data['sort_order'] = $data['sort_order'] ?? PropertyAssetHelper::nextTopSortOrder();
        $baseSlug = ! empty($data['slug']) ? Str::slug($data['slug']) : $data['title'];
        $data['slug'] = PropertyAssetHelper::uniqueSlug($baseSlug);

        if ($request->hasFile('featured_image_file') && $request->file('featured_image_file')->isValid()) {
            $data['featured_image'] = PropertyAssetHelper::saveImageUpload($request->file('featured_image_file'), 'properties');
        } elseif (! empty($data['featured_image_url'])) {
            $data['featured_image'] = $data['featured_image_url'];
        } else {
            $data['featured_image'] = 'uploads/properties/luxury_highrise_towers.jpg';
        }
        unset($data['featured_image_url']);

        $data['short_description'] = $data['short_description'] ?? Str::limit(strip_tags((string) ($data['description'] ?? $data['title'])), 200);
        $data['description'] = $data['description'] ?? $data['short_description'];
        $data['possession_status'] = $data['possession_status'] ?? 'Under Construction';

        $property = Property::create($data);

        if ($request->hasFile('gallery_files')) {
            foreach ($request->file('gallery_files') as $idx => $file) {
                if ($file && $file->isValid()) {
                    PropertyImage::create([
                        'property_id' => $property->id,
                        'image_path' => PropertyAssetHelper::saveImageUpload($file, 'properties'),
                        'sort_order' => $idx + 1,
                    ]);
                }
            }
        }

        $this->saveVideoAssets($request, $property);

        $msg = $property->is_active
            ? "New property \"{$property->title}\" submitted and published successfully!"
            : "New property \"{$property->title}\" submitted and saved as draft successfully!";

        PortalCache::flushPublic();

        if ($request->input('save_action') === 'add_another') {
            return redirect()->route('admin.properties.create')->with('success', $msg.' Ready to add the next property.');
        }

        return redirect()->route('admin.properties.edit', $property)->with('success', $msg);
    }

    public function edit(Property $property)
    {
        $property->load(['images', 'videos']);
        $cities = City::orderBy('sort_order')->get();
        $amenitiesPreset = PropertyAssetHelper::amenitiesPreset();

        return view('admin.properties.form', compact('property', 'cities', 'amenitiesPreset'));
    }

    public function update(Request $request, Property $property)
    {
        $data = $this->validateProperty($request, $property->id);
        if (! empty($data['slug'])) {
            $data['slug'] = PropertyAssetHelper::uniqueSlug($data['slug'], $property->id);
        } else {
            unset($data['slug']);
        }

        if ($request->hasFile('featured_image_file') && $request->file('featured_image_file')->isValid()) {
            $data['featured_image'] = PropertyAssetHelper::saveImageUpload($request->file('featured_image_file'), 'properties');
        } elseif (! empty($data['featured_image_url'])) {
            $data['featured_image'] = $data['featured_image_url'];
        }
        unset($data['featured_image_url']);

        $data['short_description'] = $data['short_description'] ?? ($property->short_description ?: $property->title);
        $data['description'] = $data['description'] ?? ($property->description ?: $data['short_description']);
        $data['possession_status'] = $data['possession_status'] ?? ($property->possession_status ?: 'Under Construction');
        $data['sort_order'] = $data['sort_order'] ?? $property->sort_order;

        $property->update($data);

        if ($request->hasFile('gallery_files')) {
            $maxOrder = (int) $property->images()->max('sort_order');
            foreach ($request->file('gallery_files') as $idx => $file) {
                if ($file && $file->isValid()) {
                    PropertyImage::create([
                        'property_id' => $property->id,
                        'image_path' => PropertyAssetHelper::saveImageUpload($file, 'properties'),
                        'sort_order' => $maxOrder + $idx + 1,
                    ]);
                }
            }
        }

        $this->saveVideoAssets($request, $property);

        $updateMsg = "Property \"{$property->title}\" details updated successfully!";

        PortalCache::flushPublic();

        if ($request->input('save_action') === 'add_another') {
            return redirect()->route('admin.properties.create')->with('success', $updateMsg);
        }

        return redirect()->route('admin.properties.edit', $property)->with('success', $updateMsg);
    }

    public function destroy(Property $property)
    {
        $title = $property->title;
        $videoPaths = $property->videos()->pluck('video_path')->all();
        $property->delete();
        foreach ($videoPaths as $vp) {
            $this->deleteLocalVideoFile($vp);
        }
        PortalCache::flushPublic();

        return redirect()->route('admin.properties.index')->with('success', "Deleted property \"{$title}\".");
    }

    public function toggleFeatured(Request $request, Property $property)
    {
        $property->update(['is_featured' => ! $property->is_featured]);
        PortalCache::flushPublic();
        $message = $property->is_featured
            ? "\"{$property->title}\" marked as Featured."
            : "\"{$property->title}\" removed from Featured.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'is_featured' => (bool) $property->is_featured,
                'message' => $message,
            ]);
        }

        return back()
            ->with('success', $message)
            ->withHeaders(['Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0']);
    }

    public function toggleActive(Request $request, Property $property)
    {
        $property->update(['is_active' => ! $property->is_active]);
        PortalCache::flushPublic();
        $message = $property->is_active
            ? "\"{$property->title}\" is now Live on website."
            : "\"{$property->title}\" moved to Draft.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'is_active' => (bool) $property->is_active,
                'message' => $message,
            ]);
        }

        return back()
            ->with('success', $message)
            ->withHeaders(['Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0']);
    }

    public function deleteImage(PropertyImage $image)
    {
        $image->delete();
        PortalCache::flushPublic();

        return back()->with('success', 'Gallery image removed.');
    }

    public function deleteVideo(PropertyVideo $video)
    {
        $path = $video->video_path;
        $video->delete();
        $this->deleteLocalVideoFile($path);
        PortalCache::flushPublic();

        return back()->with('success', 'Property video removed.');
    }

    private function validateProperty(Request $request, ?int $ignoreId = null): array
    {
        // Sanitize numeric inputs (strip commas, Rs/symbols, spaces) so typed formatted values never fail validation
        $rawPrice = $request->input('price_numeric');
        $cleanPrice = ($rawPrice !== null && trim((string) $rawPrice) !== '')
            ? preg_replace('/\D+/', '', (string) $rawPrice)
            : null;
        $rawOrder = $request->input('sort_order');
        $cleanOrder = ($rawOrder !== null && trim((string) $rawOrder) !== '')
            ? (int) preg_replace('/[^\d-]+/', '', (string) $rawOrder)
            : null;

        $request->merge([
            'price_numeric' => $cleanPrice !== '' ? $cleanPrice : null,
            'sort_order' => $cleanOrder,
        ]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'city_id' => ['required', 'exists:cities,id'],
            'locality' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'sector' => ['nullable', 'string', 'max:100'],
            'area_sqft' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'category' => ['required', 'in:commercial,residential,studio,pg'],
            'sub_type' => ['nullable', 'string', 'max:120'],
            'listing_status' => ['required', 'string', 'max:50'],
            'possession_status' => ['nullable', 'string', 'max:100'],
            'builder_name' => ['nullable', 'string', 'max:120'],
            'rera_number' => ['nullable', 'string', 'max:120'],
            'price_numeric' => ['nullable', 'integer', 'min:0'],
            'price_display' => ['required', 'string', 'max:100'],
            'area_display' => ['nullable', 'string', 'max:100'],
            'config_badge' => ['nullable', 'string', 'max:120'],
            'short_description' => ['nullable', 'string', 'max:600'],
            'description' => ['nullable', 'string'],
            'highlights_text' => ['nullable', 'string'],
            'distances_text' => ['nullable', 'string'],
            'amenities' => ['nullable', 'array'],
            'custom_amenities' => ['nullable', 'string'],
            'featured_image_url' => ['nullable', 'string', 'max:255'],
            'featured_image_file' => ['nullable', 'image', 'max:15360'],
            'gallery_files.*' => ['nullable', 'image', 'max:15360'],
            'video_files' => ['nullable', 'array'],
            'video_files.*' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime,video/x-m4v,video/ogg', 'mimes:mp4,webm,mov,m4v,ogv', 'max:51200'],
            'video_urls' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $highlights = array_values(array_filter(array_map('trim', explode("\n", (string) ($validated['highlights_text'] ?? '')))));
        $distances = array_values(array_filter(array_map('trim', explode("\n", (string) ($validated['distances_text'] ?? '')))));
        $amenities = $validated['amenities'] ?? [];
        if (! empty($validated['custom_amenities'])) {
            foreach (explode(',', $validated['custom_amenities']) as $extra) {
                $t = trim($extra);
                if ($t !== '' && ! in_array($t, $amenities)) {
                    $amenities[] = $t;
                }
            }
        }

        unset($validated['highlights_text'], $validated['distances_text'], $validated['custom_amenities'], $validated['featured_image_file'], $validated['gallery_files'], $validated['video_files'], $validated['video_urls']);

        $validated['highlights'] = $highlights;
        $validated['location_distances'] = $distances;
        $validated['amenities'] = $amenities;
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['is_studio'] = $request->boolean('is_studio') || $validated['category'] === 'studio';
        $validated['is_rera_verified'] = $request->boolean('is_rera_verified', true);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? null;

        return $validated;
    }

    private function nextTopSortOrder(): int
    {
        $min = Property::min('sort_order');

        return $min === null ? 0 : min(0, (int) $min - 1);
    }

    private function uniqueSlug(string $titleOrSlug, ?int $ignoreId = null): string
    {
        $base = Str::slug($titleOrSlug) ?: 'property';
        $slug = $base;
        $i = 2;
        while (Property::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    private function saveUpload($file, string $folder): string
    {
        return PropertyAssetHelper::saveImageUpload($file, $folder);
    }

    private function saveVideoAssets(Request $request, Property $property): void
    {
        $maxOrder = (int) $property->videos()->max('sort_order');

        if ($request->hasFile('video_files')) {
            foreach ($request->file('video_files') as $file) {
                if ($file && $file->isValid()) {
                    $maxOrder++;
                    $origTitle = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    PropertyVideo::create([
                        'property_id' => $property->id,
                        'video_path' => $this->saveVideoUpload($file),
                        'video_type' => 'upload',
                        'title' => Str::limit(trim($origTitle) ?: 'Property Video', 120),
                        'sort_order' => $maxOrder,
                    ]);
                }
            }
        }

        $rawUrls = (string) $request->input('video_urls', '');
        if (trim($rawUrls) !== '') {
            foreach (preg_split('/\r\n|\r|\n/', $rawUrls) ?: [] as $line) {
                $url = trim($line);
                if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
                    continue;
                }
                $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                if (! in_array($scheme, ['http', 'https'], true)) {
                    continue;
                }
                $maxOrder++;
                $isYt = (bool) preg_match('~(?:youtube\.com|youtu\.be)~i', $url);
                PropertyVideo::create([
                    'property_id' => $property->id,
                    'video_path' => $url,
                    'video_type' => $isYt ? 'youtube' : 'url',
                    'title' => $isYt ? 'Project Walkthrough Video' : 'Property Video',
                    'sort_order' => $maxOrder,
                ]);
            }
        }
    }

    private function saveVideoUpload($file): string
    {
        $dest = public_path('uploads/properties/videos');
        if (! is_dir($dest)) {
            mkdir($dest, 0755, true);
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'mp4');
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'video';
        $name = time().'_'.Str::random(5).'_'.$base.'.'.$ext;
        $file->move($dest, $name);

        return "uploads/properties/videos/{$name}";
    }

    private function deleteLocalVideoFile(string $videoPath): void
    {
        if (! str_starts_with($videoPath, 'uploads/properties/videos/')) {
            return;
        }
        if (PropertyVideo::where('video_path', $videoPath)->exists()) {
            return;
        }
        $fullPath = public_path($videoPath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function amenitiesPreset(): array
    {
        return [
            '24x7 Smart Security',
            '100% Power Backup',
            'High-Speed Elevators',
            'Multi-Level Parking',
            'Grand Entrance Lobby',
            'Fire Fighting System',
            'Earthquake Resistant Structure',
            'CCTV Surveillance',
            'Multi-Cuisine Food Court',
            'Central Air Conditioning',
            'Double-Height Retail Frontage',
            'Service / Goods Lift',
            'Infinity Swimming Pool',
            'Luxury Clubhouse & Spa',
            'Landscaped Central Greens',
            'Gymnasium & Yoga Deck',
            'Kids Play & Fun Zone',
            'EV Charging Stations',
        ];
    }
}
