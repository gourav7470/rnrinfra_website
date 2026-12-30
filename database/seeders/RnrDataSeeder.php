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
        if (app()->environment('production')) {
            throw new \LogicException('Demo seed data must never be loaded into production.');
        }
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
            ['key' => 'hero_banner_image', 'value' => 'uploads/brand/home_hero_banner.webp', 'group' => 'hero', 'label' => 'Homepage Hero Background'],
            ['key' => 'hero_subtitle', 'value' => 'FIND THE BEST PROPERTIES HERE!', 'group' => 'hero', 'label' => 'Hero Pill / Subtitle'],
            ['key' => 'hero_title', 'value' => 'Your Trusted Real Estate Partner', 'group' => 'hero', 'label' => 'Hero Main Headline'],
            ['key' => 'whatsapp_number', 'value' => '917011830509', 'group' => 'contact', 'label' => 'WhatsApp Number (with 91, no +)'],
            ['key' => 'calling_phone', 'value' => '+91 7011830509', 'group' => 'contact', 'label' => 'Calling Phone Number'],
            ['key' => 'secondary_phone', 'value' => '+91 8448692004', 'group' => 'contact', 'label' => 'Secondary Advisory Line'],
            ['key' => 'email', 'value' => 'info@rnrinfra.in', 'group' => 'contact', 'label' => 'Official Email Address'],
            ['key' => 'corporate_address', 'value' => 'C-12/6, Cotton Jersey, Sector 85, NOIDA', 'group' => 'contact', 'label' => 'Corporate Office Address'],
            ['key' => 'office_hours', 'value' => 'Mon – Sun | 9:30 AM – 7:30 PM (IST)', 'group' => 'contact', 'label' => 'Working Hours'],
            ['key' => 'facebook_url', 'value' => 'https://www.facebook.com/profile.php?id=61566943404687&mibextid=LQQJ4d', 'group' => 'social', 'label' => 'Facebook URL'],
            ['key' => 'instagram_url', 'value' => 'https://www.instagram.com/rnr.infra/', 'group' => 'social', 'label' => 'Instagram URL'],
            ['key' => 'linkedin_url', 'value' => 'https://www.linkedin.com/company/rnr-infra/', 'group' => 'social', 'label' => 'LinkedIn URL'],
            ['key' => 'youtube_url', 'value' => '', 'group' => 'social', 'label' => 'YouTube URL (Optional)'],
        ];

        foreach ($settings as $s) {
            SiteSetting::updateOrCreate(['key' => $s['key']], $s);
        }
        SiteSetting::where('key', 'branch_address')->delete();
        SiteSetting::flushCache();

        $jsonPath = database_path('seeders/data/seed_bundle.json');
        $bundle = json_decode(file_get_contents($jsonPath), true);

        // 3. Cities (with verified city-center coordinates when absent in bundle)
        $cityCoords = [
            'noida' => ['country' => 'India', 'latitude' => 28.5355000, 'longitude' => 77.3910000],
            'gurugram' => ['country' => 'India', 'latitude' => 28.4595000, 'longitude' => 77.0266000],
            'mumbai' => ['country' => 'India', 'latitude' => 19.0760000, 'longitude' => 72.8777000],
            'pune' => ['country' => 'India', 'latitude' => 18.5204000, 'longitude' => 73.8567000],
            'goa' => ['country' => 'India', 'latitude' => 15.4909000, 'longitude' => 73.8278000],
        ];
        $cityMap = [];
        foreach ($bundle['cities'] as $c) {
            $slug = $c['slug'] ?? '';
            if (isset($cityCoords[$slug])) {
                $c = array_merge($cityCoords[$slug], $c);
            }
            $city = City::updateOrCreate(['slug' => $slug], $c);
            $cityMap[$city->slug] = $city->id;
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
            $defaultLoc = 'C-12/6, Cotton Jersey, Sector 85, NOIDA';
            $jobs = [
                ['title' => 'Digital Marketing Executive', 'slug' => 'digital-marketing-executive', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => '1-4 Years', 'salary_display' => 'Best in Industry', 'summary' => 'We are looking for a results-driven Digital Marketing professional who specializes in B2B lead generation through digital campaigns, SEO, and performance marketing.', 'description' => "Role Overview\nManage lead generation through digital campaigns, paid ads, and SEO.", 'is_active' => true, 'sort_order' => 1],
                ['title' => 'Customer Care Executive', 'slug' => 'customer-care-executive', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => '0-3 Years', 'salary_display' => 'Best in Industry', 'summary' => 'We are looking for a customer-focused Customer Support Executive to handle customer queries, resolve issues efficiently, and ensure a positive experience.', 'description' => "Role Overview\nHandle customer queries and maintain high client satisfaction.", 'is_active' => true, 'sort_order' => 2],
                ['title' => 'HR Recruiter', 'slug' => 'hr-recruiter', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => '1-4 Years', 'salary_display' => 'Best in Industry', 'summary' => 'We are looking for an enthusiastic and target-driven HR Recruiter to manage end-to-end hiring across departments.', 'description' => "Role Overview\nManage sourcing, interviews, and onboarding.", 'is_active' => true, 'sort_order' => 3],
                ['title' => 'Hiring Freshers', 'slug' => 'hiring-freshers', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => 'Fresher / 0-1 Year', 'salary_display' => 'Competitive + Training', 'summary' => 'We are looking for enthusiastic and motivated freshers to join our growing team and build a strong corporate career.', 'description' => "Role Overview\nStructured onboarding and mentorship for recent graduates.", 'is_active' => true, 'sort_order' => 4],
                ['title' => 'B2B Lead Generation Executive', 'slug' => 'b2b-lead-generation-executive', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => '1-5 Years', 'salary_display' => 'Competitive + Incentives', 'summary' => 'We are looking for a proactive and target-oriented B2B Lead Generation Executive responsible for identifying, qualifying, and generating high-quality business leads.', 'description' => "Role Overview\nOutbound prospecting, LinkedIn Sales Navigator outreach, and appointment setting.", 'is_active' => true, 'sort_order' => 5],
                ['title' => 'Accounts Executive', 'slug' => 'accounts-executive', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => '1-4 Years', 'salary_display' => 'Best in Industry', 'summary' => 'We are looking for a detail-oriented Accountant to manage day-to-day accounting operations, maintain accurate financial records, and support compliance.', 'description' => "Role Overview\nDay-to-day bookkeeping, GST/TDS, and financial reporting.", 'is_active' => true, 'sort_order' => 6],
                ['title' => 'IT Executive', 'slug' => 'it-executive', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => '1-4 Years', 'salary_display' => 'Best in Industry', 'summary' => 'Manage internal IT infrastructure, workstation setups, network connectivity, and day-to-day technical support.', 'description' => "Role Overview\nWorkstation setup, networking, and IT support.", 'is_active' => true, 'sort_order' => 7],
                ['title' => 'Listing Specialist', 'slug' => 'listing-specialist', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => '1-3 Years', 'salary_display' => 'Best in Industry', 'summary' => 'Curate, optimize, and maintain high-converting online listings with accurate specifications and SEO keywords.', 'description' => "Role Overview\nOptimize online listings and inventory details.", 'is_active' => true, 'sort_order' => 8],
                ['title' => 'Quality Analyst', 'slug' => 'quality-analyst', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => '1-4 Years', 'salary_display' => 'Best in Industry', 'summary' => 'Audit client communication, CRM updates, and operational workflows to uphold service excellence and compliance.', 'description' => "Role Overview\nAudit process quality and coach teams.", 'is_active' => true, 'sort_order' => 9],
                ['title' => 'Amazon Global Business Manager', 'slug' => 'amazon-global-business-manager', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => '2-5 Years', 'salary_display' => 'Competitive Package', 'summary' => 'Lead international marketplace expansion, Seller Central operations, PPC advertising, and global revenue growth.', 'description' => "Role Overview\nManage global marketplace accounts and PPC strategy.", 'is_active' => true, 'sort_order' => 10],
                ['title' => 'Associate DevOps Engineer – Automation & Python', 'slug' => 'associate-devops-engineer-automation-python', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => '1-3 Years', 'salary_display' => 'Competitive Package', 'summary' => 'Build Python automation workflows, streamline CI/CD pipelines, manage cloud servers, and enhance reliability.', 'description' => "Role Overview\nPython automation, CI/CD, Linux, and cloud infrastructure.", 'is_active' => true, 'sort_order' => 11],
                ['title' => 'Content Writer', 'slug' => 'content-writer', 'department' => 'General', 'location' => $defaultLoc, 'employment_type' => 'Full-Time', 'experience_required' => '1-4 Years', 'salary_display' => 'Best in Industry', 'summary' => 'Craft persuasive website copy, SEO blog articles, ad scripts, and brand communications.', 'description' => "Role Overview\nWrite SEO articles, landing page copy, and marketing creatives.", 'is_active' => true, 'sort_order' => 12],
            ];
            foreach ($jobs as $j) {
                CareerJob::updateOrCreate(['slug' => $j['slug']], $j);
            }
        }
    }
}
