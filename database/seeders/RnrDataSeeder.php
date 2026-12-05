<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Inquiry;
use App\Models\Page;
use App\Models\Post;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\SiteSetting;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RnrDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Admin User
        User::updateOrCreate(
            ['email' => 'admin@rnrinfra.in'],
            [
                'name' => 'RNR Super Admin',
                'password' => Hash::make('RnrAdmin@2026'),
                'is_admin' => true,
                'role' => 'admin',
                'designation' => 'Super Administrator',
                'is_active' => true,
            ]
        );

        // 2. Global Site Settings (1-Click editable from /admin/settings)
        $settings = [
            ['key' => 'site_name', 'value' => 'RNR Infra', 'group' => 'brand', 'label' => 'Website Name'],
            ['key' => 'tagline', 'value' => "India's Trusted Real Estate Investment Advisory", 'group' => 'brand', 'label' => 'Brand Tagline'],
            ['key' => 'logo_dark', 'value' => 'uploads/brand/newlogo-1.png', 'group' => 'brand', 'label' => 'Header Dark Logo Path'],
            ['key' => 'logo_white', 'value' => 'uploads/brand/newlogo_white.png', 'group' => 'brand', 'label' => 'Footer White Logo Path'],
            ['key' => 'hero_banner_image', 'value' => 'uploads/brand/home_hero_banner.jpg', 'group' => 'hero', 'label' => 'Homepage Hero Background'],
            ['key' => 'hero_subtitle', 'value' => 'FIND THE BEST PROPERTIES HERE!', 'group' => 'hero', 'label' => 'Hero Pill / Subtitle'],
            ['key' => 'hero_title', 'value' => 'Your Trusted Real Estate Partner', 'group' => 'hero', 'label' => 'Hero Main Headline'],
            ['key' => 'whatsapp_number', 'value' => '917011830509', 'group' => 'contact', 'label' => 'WhatsApp Number (with 91, no +)'],
            ['key' => 'calling_phone', 'value' => '+91 7011830509', 'group' => 'contact', 'label' => 'Calling Phone Number'],
            ['key' => 'secondary_phone', 'value' => '+91 8448692004', 'group' => 'contact', 'label' => 'Secondary Advisory Line'],
            ['key' => 'email', 'value' => 'info@rnrinfra.in', 'group' => 'contact', 'label' => 'Official Email Address'],
            ['key' => 'corporate_address', 'value' => 'C-12/6, Cotton Jersey, Sector 85, NOIDA', 'group' => 'contact', 'label' => 'Corporate Office Address'],
            ['key' => 'branch_address', 'value' => 'A-75, Sector 4, NOIDA', 'group' => 'contact', 'label' => 'Branch Office Address'],
            ['key' => 'office_hours', 'value' => 'Mon – Sun | 9:30 AM – 7:30 PM (IST)', 'group' => 'contact', 'label' => 'Working Hours'],
            ['key' => 'facebook_url', 'value' => 'https://www.facebook.com/profile.php?id=61566943404687&mibextid=LQQJ4d', 'group' => 'social', 'label' => 'Facebook URL'],
            ['key' => 'instagram_url', 'value' => 'https://www.instagram.com/rnr.infra/', 'group' => 'social', 'label' => 'Instagram URL'],
            ['key' => 'linkedin_url', 'value' => 'https://www.linkedin.com/company/rnr-infra/', 'group' => 'social', 'label' => 'LinkedIn URL'],
            ['key' => 'youtube_url', 'value' => '', 'group' => 'social', 'label' => 'YouTube URL (Optional)'],
        ];

        foreach ($settings as $s) {
            SiteSetting::updateOrCreate(['key' => $s['key']], $s);
        }
        SiteSetting::flushCache();

        $jsonPath = database_path('seeders/data/seed_bundle.json');
        $bundle = json_decode(file_get_contents($jsonPath), true);

        // 3. Cities
        $cityMap = [];
        foreach ($bundle['cities'] as $c) {
            $city = City::updateOrCreate(['slug' => $c['slug']], $c);
            $cityMap[$c['slug']] = $city->id;
        }

        // 4. Properties + Galleries
        foreach ($bundle['properties'] as $p) {
            $cityId = $cityMap[$p['city_slug']] ?? reset($cityMap);
            $gallery = $p['gallery'] ?? [];
            unset($p['city_slug'], $p['gallery']);
            $p['city_id'] = $cityId;

            $prop = Property::updateOrCreate(['slug' => $p['slug']], $p);

            if ($prop->images()->count() === 0 && count($gallery) > 0) {
                foreach ($gallery as $i => $imgPath) {
                    PropertyImage::create([
                        'property_id' => $prop->id,
                        'image_path' => $imgPath,
                        'sort_order' => $i + 1,
                    ]);
                }
            }
        }

        // 5. Blog Posts
        foreach ($bundle['posts'] as $post) {
            Post::updateOrCreate(
                ['slug' => $post['slug']],
                array_merge($post, ['is_published' => true, 'author_name' => 'RNR Research Desk'])
            );
        }

        // 6. Research & Company Pages
        foreach ($bundle['pages'] as $pg) {
            Page::updateOrCreate(
                ['slug' => $pg['slug']],
                array_merge($pg, ['is_published' => true])
            );
        }

        // 7. Initial Sample Leads for CRM Demo (if empty)
        if (Inquiry::count() === 0) {
            $sampleProp = Property::where('slug', 'm3m-the-line-sector-72-noida')->first();
            Inquiry::create([
                'property_id' => $sampleProp?->id,
                'name' => 'Ankit Verma',
                'phone' => '+91 98110 44210',
                'email' => 'ankit.verma@example.com',
                'city' => 'Noida',
                'category' => 'Commercial Retail & Studios',
                'budget' => '₹50 Lac - ₹1 Cr',
                'message' => 'Interested in M3M The Line studio apartment floor plan and payment schedule.',
                'source' => 'property_detail',
                'status' => 'new',
            ]);
            Inquiry::create([
                'name' => 'Priya Nair',
                'phone' => '+91 99580 11223',
                'email' => 'priya.nair@example.com',
                'city' => 'Gurugram',
                'category' => 'Residential Luxury',
                'budget' => '₹3 Cr - ₹5 Cr',
                'message' => 'Looking for 3 BHK in Godrej Aristocrat Sector 49 for weekend site visit.',
                'source' => 'contact_page',
                'status' => 'site_visit',
            ]);
        }

        if (Subscriber::count() === 0) {
            Subscriber::create([
                'email' => 'investor.updates@example.com',
                'phone' => '+91 9876543210',
                'source' => 'footer',
            ]);
        }
    }
}
