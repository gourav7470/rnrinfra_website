<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Support\ImageOptimizer;
use App\Support\PortalCache;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CityController extends Controller
{
    public function index()
    {
        $cities = City::withCount('properties')->orderBy('sort_order')->get();

        return view('admin.cities.index', compact('cities'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'country' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'name' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'image_file' => ['nullable', 'image', 'max:10240'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $slug = $this->uniqueSlug($data['name']);
        $imgPath = 'uploads/properties/luxury_highrise_towers.jpg';
        if ($request->hasFile('image_file') && $request->file('image_file')->isValid()) {
            $imgPath = $this->saveCityImage($request->file('image_file'), $slug);
        }

        City::create([
            'country' => $data['country'] ?? 'India', 'latitude' => $data['latitude'] ?? null, 'longitude' => $data['longitude'] ?? null,
            'name' => $data['name'],
            'slug' => $slug,
            'state' => $data['state'] ?? null,
            'tagline' => $data['tagline'] ?? null,
            'image' => $imgPath,
            'is_featured' => true,
            'sort_order' => $data['sort_order'] ?? 10,
        ]);

        PortalCache::flushPublic();

        return back()->with('success', "City \"{$data['name']}\" added successfully!");
    }

    public function update(Request $request, City $city)
    {
        $data = $request->validate([
            'country' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'name' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'image_file' => ['nullable', 'image', 'max:10240'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $slug = $this->uniqueSlug($data['name'], $city->id);
        $imgPath = $city->image;
        if ($request->hasFile('image_file') && $request->file('image_file')->isValid()) {
            $imgPath = $this->saveCityImage($request->file('image_file'), $slug);
        }

        $city->update([
            'country' => $data['country'] ?? $city->country ?? 'India', 'latitude' => $data['latitude'] ?? $city->latitude, 'longitude' => $data['longitude'] ?? $city->longitude,
            'name' => $data['name'],
            'slug' => $slug,
            'state' => $data['state'] ?? null,
            'tagline' => $data['tagline'] ?? null,
            'image' => $imgPath,
            'sort_order' => $data['sort_order'] ?? $city->sort_order,
        ]);

        PortalCache::flushPublic();

        return back()->with('success', "City \"{$city->name}\" updated successfully!");
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'city';
        $slug = $base;
        $i = 2;
        while (City::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    private function saveCityImage($file, string $slug): string
    {
        $dest = public_path('uploads/cities');
        $name = ImageOptimizer::saveUploadedAsWebp($file, $dest, $slug, 1024, 80);

        return "uploads/cities/{$name}";
    }

    public function destroy(City $city)
    {
        if ($city->properties()->count() > 0) {
            return back()->with('error', 'Cannot delete a city that has active properties.');
        }
        $city->delete();
        PortalCache::flushPublic();

        return back()->with('success', 'City removed.');
    }
}
