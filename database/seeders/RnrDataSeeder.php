<?php

namespace Database\Seeders;

use App\Models\CareerJob;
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

        // 8. Initial Career Openings (if empty)
        if (CareerJob::count() === 0) {
            $jobs = [
                [
                    'title' => 'Senior Investment Advisor',
                    'slug' => 'senior-investment-advisor',
                    'department' => 'Commercial & Luxury',
                    'location' => 'Noida Sector 85 & Gurugram',
                    'employment_type' => 'Full-Time',
                    'experience_required' => '3-6 Years',
                    'salary_display' => 'Competitive + Incentives',
                    'summary' => 'Consult HNIs, corporate buyers & NRI clients across flagship NCR launches with transparent builder inventory.',
                    'description' => "Key Responsibilities:\n- Advise HNI, corporate, and NRI investors on RERA-verified commercial and luxury residential portfolios across Noida and Gurugram.\n- Conduct site walkthroughs, financial ROI projections, and direct developer allocation coordination.\n- Build long-term client relationships with complete post-allotment assistance.\n\nRequirements:\n- 3-6 years of proven consultative sales experience in real estate or wealth advisory.\n- Strong communication, presentation, and negotiation skills.",
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                [
                    'title' => 'Client Relations & Site Inspection Specialist',
                    'slug' => 'client-relations-site-inspection-specialist',
                    'department' => 'CRM & Operations',
                    'location' => 'Noida',
                    'employment_type' => 'Full-Time',
                    'experience_required' => '1-3 Years',
                    'salary_display' => 'Best in Industry',
                    'summary' => 'Coordinate VIP client site visits, RERA documentation handovers, and developer allocation desks.',
                    'description' => "Key Responsibilities:\n- Coordinate scheduled site visits, client onboarding, and builder desk follow-ups.\n- Maintain CRM inquiry status updates, documentation checklists, and client satisfaction metrics.\n\nRequirements:\n- 1-3 years experience in client servicing, CRM operations, or real estate coordination.\n- Organized, detail-oriented, and fluent in English and Hindi.",
                    'is_active' => true,
                    'sort_order' => 2,
                ],
                [
                    'title' => 'Digital Marketing Executive',
                    'slug' => 'digital-marketing-executive',
                    'department' => 'General',
                    'location' => 'Noida',
                    'employment_type' => 'Full-Time',
                    'experience_required' => '1-3 Years',
                    'salary_display' => 'Best in Industry',
                    'summary' => 'Manage performance campaigns, SEO landing pages, and lead generation funnels for RNR Infra projects.',
                    'description' => "Key Responsibilities:\n- Plan and optimize Meta, Google Search, and YouTube campaigns for real estate launches.\n- Improve organic search rankings, ad creatives, and landing page conversion rates.\n\nRequirements:\n- Hands-on experience with Google Ads, Meta Ads Manager, GA4, and SEO best practices.",
                    'is_active' => true,
                    'sort_order' => 3,
                ],
                [
                    'title' => 'HR & Talent Acquisition Executive',
                    'slug' => 'hr-talent-acquisition-executive',
                    'department' => 'General',
                    'location' => 'Noida',
                    'employment_type' => 'Full-Time',
                    'experience_required' => '1-4 Years',
                    'salary_display' => 'Best in Industry',
                    'summary' => 'Drive end-to-end hiring, onboarding, and team engagement for sales, marketing, and operations desks.',
                    'description' => "Key Responsibilities:\n- Source, screen, and schedule interviews for advisory, marketing, and CRM openings.\n- Coordinate onboarding, attendance/HR documentation, and performance review cycles.\n\nRequirements:\n- 1-4 years in recruitment / HR operations, preferably in real estate or corporate services.",
                    'is_active' => true,
                    'sort_order' => 4,
                ],
            ];
            foreach ($jobs as $j) {
                CareerJob::updateOrCreate(['slug' => $j['slug']], $j);
            }
        }
    }
}
