<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Support\PortalCache;
use App\Support\PropertyAssetHelper;
use App\Support\SpamGuard;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MemberPropertyController extends Controller
{
    public function index(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->route('member.login', ['next' => '/my-properties']);
        }

        $ownedIds = Property::where('user_id', Auth::id())->pluck('id');
        $requestedPropId = $request->integer('property_id') ?: null;
        $selectedPropertyId = ($requestedPropId && $ownedIds->contains($requestedPropId)) ? $requestedPropId : null;

        $properties = Property::with('city')
            ->withCount(['images', 'inquiries'])
            ->where('user_id', Auth::id())
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $totalEnquiries = $ownedIds->isEmpty()
            ? 0
            : Inquiry::whereIn('property_id', $ownedIds)->count();
        $newEnquiriesCount = $ownedIds->isEmpty()
            ? 0
            : Inquiry::whereIn('property_id', $ownedIds)->where('status', 'new')->count();

        if ($ownedIds->isEmpty()) {
            $ownerInquiries = new LengthAwarePaginator([], 0, 12, 1, ['path' => $request->url()]);
        } else {
            $ownerInquiries = Inquiry::with('property')
                ->whereIn('property_id', $selectedPropertyId ? [$selectedPropertyId] : $ownedIds->all())
                ->orderByDesc('id')
                ->paginate(12, ['*'], 'enquiries_page')
                ->withQueryString();
        }

        return view('member.dashboard', [
            'properties' => $properties,
            'ownerInquiries' => $ownerInquiries,
            'totalListed' => $ownedIds->count(),
            'liveCount' => Property::where('user_id', Auth::id())->where('is_active', true)->count(),
            'totalViews' => (int) Property::where('user_id', Auth::id())->sum('views_count'),
            'totalEnquiries' => $totalEnquiries,
            'newEnquiriesCount' => $newEnquiriesCount,
            'selectedPropertyId' => $selectedPropertyId,
        ]);
    }

    public function create()
    {
        if (! Auth::check()) {
            return redirect()->route('member.register', ['next' => '/list-property'])
                ->with('info', 'Join Free or Sign In in 15 seconds to list your Buy, Rent, or PG property for FREE!');
        }

        $user = Auth::user();
        $property = new Property([
            'listing_status' => 'for_rent',
            'category' => 'residential',
            'listed_by' => strtolower($user->designation ?: 'owner') === 'agent / builder' ? 'agent' : 'owner',
            'furnishing' => 'Semi-Furnished',
            'possession_status' => 'Ready to Move',
            'contact_name' => $user->name,
            'contact_phone' => $user->phone,
            'is_active' => true,
        ]);

        return view('member.list-property', [
            'property' => $property,
            'cities' => City::orderBy('sort_order')->get(),
            'amenitiesPreset' => PropertyAssetHelper::ownerAmenitiesPreset(),
        ]);
    }

    public function store(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->route('member.register', ['next' => '/list-property']);
        }

        if (SpamGuard::hasHoneypotTriggered($request)) {
            return back()->withErrors(['title' => 'Submission rejected.'])->withInput();
        }

        $data = $this->validateOwnerProperty($request);
        if ($spamErr = $this->sanitizeAndCheck($data)) {
            return back()->withErrors($spamErr)->withInput();
        }

        $user = Auth::user();
        $data['user_id'] = $user->id;
        $data['sort_order'] = PropertyAssetHelper::nextTopSortOrder();
        $data['slug'] = PropertyAssetHelper::uniqueSlug($data['title']);
        $data['is_studio'] = $data['category'] === 'studio';
        $data['is_rera_verified'] = false;
        $data['is_active'] = true;
        $data['builder_name'] = $data['listed_by'] === 'agent' ? 'Verified Agent Listing' : 'Owner Direct Listing';
        $data['short_description'] = Str::limit(strip_tags((string) (($data['description'] ?? null) ?: $data['title'])), 180);
        $data['description'] = ($data['description'] ?? null) ?: $data['short_description'];

        if ($request->hasFile('featured_image_file') && $request->file('featured_image_file')->isValid()) {
            $data['featured_image'] = PropertyAssetHelper::saveImageUpload($request->file('featured_image_file'), 'properties');
        } else {
            $data['featured_image'] = 'uploads/properties/luxury_highrise_towers.jpg';
        }

        $property = Property::create($data);

        if ($request->hasFile('gallery_files')) {
            foreach (array_slice($request->file('gallery_files'), 0, 5) as $idx => $file) {
                if ($file && $file->isValid()) {
                    PropertyImage::create([
                        'property_id' => $property->id,
                        'image_path' => PropertyAssetHelper::saveImageUpload($file, 'properties'),
                        'sort_order' => $idx + 1,
                    ]);
                }
            }
        }

        PortalCache::flushPublic();

        return redirect()->route('member.properties.index')
            ->with('member_success', "Property \"{$property->title}\" listed for FREE and published LIVE!")
            ->with('published_slug', $property->slug);
    }

    public function edit(Property $property)
    {
        $this->authorizeOwner($property);

        return view('member.list-property', [
            'property' => $property->load('images'),
            'cities' => City::orderBy('sort_order')->get(),
            'amenitiesPreset' => PropertyAssetHelper::ownerAmenitiesPreset(),
        ]);
    }

    public function update(Request $request, Property $property)
    {
        $this->authorizeOwner($property);

        if (SpamGuard::hasHoneypotTriggered($request)) {
            return back()->withErrors(['title' => 'Submission rejected.']);
        }

        $data = $this->validateOwnerProperty($request);
        if ($spamErr = $this->sanitizeAndCheck($data)) {
            return back()->withErrors($spamErr)->withInput();
        }

        $data['is_studio'] = $data['category'] === 'studio';
        $data['short_description'] = Str::limit(strip_tags((string) (($data['description'] ?? null) ?: $data['title'])), 180);
        $data['description'] = ($data['description'] ?? null) ?: $data['short_description'];

        if ($request->hasFile('featured_image_file') && $request->file('featured_image_file')->isValid()) {
            $data['featured_image'] = PropertyAssetHelper::saveImageUpload($request->file('featured_image_file'), 'properties');
        }

        $property->update($data);

        if ($request->hasFile('gallery_files')) {
            $maxOrder = (int) $property->images()->max('sort_order');
            foreach (array_slice($request->file('gallery_files'), 0, 5) as $idx => $file) {
                if ($file && $file->isValid()) {
                    PropertyImage::create([
                        'property_id' => $property->id,
                        'image_path' => PropertyAssetHelper::saveImageUpload($file, 'properties'),
                        'sort_order' => $maxOrder + $idx + 1,
                    ]);
                }
            }
        }

        PortalCache::flushPublic();

        return redirect()->route('member.properties.index')
            ->with('member_success', "Updated \"{$property->title}\" successfully!");
    }

    public function toggleActive(Property $property)
    {
        $this->authorizeOwner($property);
        $property->update(['is_active' => ! $property->is_active]);
        PortalCache::flushPublic();

        $stateText = $property->is_active ? 'is now Live' : 'paused (hidden from search)';

        return back()->with('member_success', "Property \"{$property->title}\" {$stateText}.");
    }

    public function destroy(Property $property)
    {
        $this->authorizeOwner($property);
        $title = $property->title;
        $property->delete();
        PortalCache::flushPublic();

        return redirect()->route('member.properties.index')
            ->with('member_success', "Deleted listing \"{$title}\".");
    }

    private function authorizeOwner(Property $property): void
    {
        $user = Auth::user();
        abort_unless($user && ($property->user_id === $user->id || $user->isSuperAdmin()), 403);
    }

    private function validateOwnerProperty(Request $request): array
    {
        $rawPrice = $request->input('price_numeric');
        $cleanPrice = ($rawPrice !== null && trim((string) $rawPrice) !== '')
            ? preg_replace('/\D+/', '', (string) $rawPrice)
            : null;
        $request->merge(['price_numeric' => $cleanPrice !== '' ? $cleanPrice : null]);

        $validated = $request->validate([
            'listing_status' => ['required', 'in:for_sale,for_rent,pg,for_lease'],
            'category' => ['required', 'in:residential,commercial,studio,pg'],
            'listed_by' => ['nullable', 'in:owner,agent'],
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'city_id' => ['required', 'exists:cities,id'],
            'locality' => ['required', 'string', 'max:200'],
            'sector' => ['nullable', 'string', 'max:100'],
            'price_numeric' => ['required', 'integer', 'min:500', 'max:9999999999'],
            'price_display' => ['nullable', 'string', 'max:100'],
            'config_badge' => ['nullable', 'string', 'max:120'],
            'area_display' => ['nullable', 'string', 'max:100'],
            'furnishing' => ['nullable', 'string', 'max:60'],
            'possession_status' => ['nullable', 'string', 'max:100'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'min:7', 'max:30'],
            'description' => ['nullable', 'string', 'max:3000'],
            'amenities' => ['nullable', 'array'],
            'featured_image_file' => ['nullable', 'image', 'max:10240'],
            'gallery_files.*' => ['nullable', 'image', 'max:10240'],
        ]);

        if ($validated['listing_status'] === 'pg' && $validated['category'] !== 'pg') {
            $validated['category'] = 'pg';
        }

        $validated['price_display'] = ! empty($validated['price_display'])
            ? trim($validated['price_display'])
            : PropertyAssetHelper::formatPriceDisplay((int) $validated['price_numeric'], $validated['listing_status']);

        $validated['listed_by'] = $validated['listed_by'] ?? 'owner';
        $validated['possession_status'] = ! empty($validated['possession_status'])
            ? $validated['possession_status']
            : ($validated['listing_status'] === 'for_sale' ? 'Ready to Move' : 'Available Immediately');
        $validated['furnishing'] = ! empty($validated['furnishing']) ? $validated['furnishing'] : 'Semi-Furnished';
        $validated['amenities'] = $validated['amenities'] ?? [];
        $validated['sub_type'] = match ($validated['listing_status']) {
            'for_rent' => 'Property on Rent',
            'pg' => 'PG / Paying Guest',
            default => ucfirst($validated['category']),
        };

        unset($validated['featured_image_file'], $validated['gallery_files']);

        return $validated;
    }

    private function sanitizeAndCheck(array &$data): ?array
    {
        foreach (['title', 'locality', 'description', 'config_badge', 'contact_name'] as $textField) {
            if (! empty($data[$textField]) && SpamGuard::containsHtmlOrUrl($data[$textField])) {
                return [$textField => 'HTML tags and external URLs are not allowed in listings.'];
            }
        }
        if (! SpamGuard::hasValidPhoneDigits((string) ($data['contact_phone'] ?? ''))) {
            return ['contact_phone' => 'Please enter a valid 8-15 digit contact mobile number.'];
        }
        $data['title'] = SpamGuard::sanitizePlainText($data['title']) ?? $data['title'];
        $data['locality'] = SpamGuard::sanitizePlainText($data['locality']) ?? $data['locality'];
        $data['contact_name'] = SpamGuard::sanitizePlainText($data['contact_name']) ?? $data['contact_name'];
        if (! empty($data['description'])) {
            $data['description'] = SpamGuard::sanitizeMultilineText($data['description']);
        }

        return null;
    }
}
