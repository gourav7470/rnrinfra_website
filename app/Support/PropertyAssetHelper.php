<?php

namespace App\Support;

use App\Models\Property;
use Illuminate\Support\Str;

/**
 * Shared property media, slug, formatting, and preset helpers used by both Admin and Member listing flows.
 */
class PropertyAssetHelper
{
    public static function nextTopSortOrder(): int
    {
        $min = Property::min('sort_order');

        return $min === null ? 0 : min(0, (int) $min - 1);
    }

    public static function uniqueSlug(string $titleOrSlug, ?int $ignoreId = null): string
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

    public static function saveImageUpload($file, string $folder = 'properties'): string
    {
        $dest = public_path("uploads/{$folder}");
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $name = ImageOptimizer::saveUploadedAsWebp($file, $dest, $base, 1024, 80);

        return "uploads/{$folder}/{$name}";
    }

    public static function formatPriceDisplay(?int $numericPrice, string $listingStatus): string
    {
        if (! $numericPrice || $numericPrice <= 0) {
            return 'On Request';
        }

        if (in_array($listingStatus, ['for_rent', 'for_lease', 'pg'], true)) {
            return '₹'.number_format($numericPrice).' / month';
        }

        if ($numericPrice >= 10000000) {
            $cr = rtrim(rtrim(number_format($numericPrice / 10000000, 2, '.', ''), '0'), '.');

            return '₹'.$cr.' Cr*';
        }

        if ($numericPrice >= 100000) {
            $lac = rtrim(rtrim(number_format($numericPrice / 100000, 2, '.', ''), '0'), '.');

            return '₹'.$lac.' Lakh*';
        }

        return '₹'.number_format($numericPrice);
    }

    public static function amenitiesPreset(): array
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

    public static function ownerAmenitiesPreset(): array
    {
        return [
            '24x7 Security & CCTV',
            'Power Backup',
            'Covered Parking',
            'High-Speed Wi-Fi',
            'AC Rooms',
            'Meals / Tiffin Available',
            'Attached Bathroom',
            'Modular Kitchen',
            'Near Metro Station',
            'Elevator / Lift',
            'Laundry / Housekeeping',
            'Gated Society',
        ];
    }
}
