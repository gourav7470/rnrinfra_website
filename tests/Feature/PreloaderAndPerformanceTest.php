<?php

namespace Tests\Feature;

use App\Models\CareerJob;
use App\Models\City;
use App\Models\Inquiry;
use App\Models\JobApplication;
use App\Models\Property;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\PortalCache;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PreloaderAndPerformanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_layout_renders_branded_logo_loader_and_local_css(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('id="rnrPageLoader"', false)
            ->assertSee('MIN_DISPLAY_MS = 1000', false)
            ->assertSee('newlogo_white.png', false)
            ->assertSee('css/rnr-tailwind.css', false)
            ->assertSee('uploads/brand/favicon.png', false)
            ->assertSee('favicon.ico', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('viewBox="0 0 16 16"', false)
            ->assertSee('id="topLoginBtn"', false)
            ->assertSee('id="mobileLoginBtn"', false)
            ->assertSee('id="mobileLoginOptions"', false)
            ->assertSee('toggleMobileLoginOptions()', false)
            ->assertDontSee('id="topLoginChevron"', false)
            ->assertDontSee('Select Portal Login', false)
            ->assertSee('Admin Login', false)
            ->assertSee('Staff Login', false)
            ->assertDontSee('Admin Panel', false)
            ->assertDontSee('Request VIP Callback', false)
            ->assertDontSee('cdn.tailwindcss.com', false);
    }

    public function test_admin_and_staff_login_modes_render_cleanly(): void
    {
        $this->get('/admin/login?type=admin')
            ->assertStatus(200)
            ->assertSee('Admin Login')
            ->assertSee('Staff Login')
            ->assertSee('Sign In as Admin');

        $this->get('/admin/login?type=staff')
            ->assertStatus(200)
            ->assertSee('Admin Login')
            ->assertSee('Staff Login')
            ->assertSee('Sign In as Staff');

        // A signed-in Staff member opening ?type=admin can switch to Admin Login without being forced back to /admin
        $staff = User::create([
            'name' => 'Switch Test Staff',
            'email' => 'switch.staff@rnrinfra.in',
            'password' => Hash::make('Switch@123'),
            'role' => User::ROLE_STAFF,
            'is_admin' => false,
            'is_active' => true,
            'permissions' => ['properties'],
        ]);
        $this->actingAs($staff)->get('/admin/login?type=admin')
            ->assertStatus(200)
            ->assertSee('Switch Test Staff')
            ->assertSee('Sign In as Admin');
    }

    public function test_youtube_social_setting_renders_in_admin_and_footer(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin/settings')
            ->assertStatus(200)
            ->assertSee('settings[youtube_url]', false);

        SiteSetting::where('key', 'youtube_url')->update(['value' => 'https://www.youtube.com/@rnrinfra']);
        SiteSetting::flushCache();

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('https://www.youtube.com/@rnrinfra', false)
            ->assertSee('title="YouTube"', false);

        SiteSetting::flushCache();
    }

    public function test_portal_cache_builds_and_flushes_home_payload(): void
    {
        PortalCache::flushPublic();
        $data = PortalCache::homeData();

        $this->assertArrayHasKey('cities', $data);
        $this->assertArrayHasKey('featuredProperties', $data);
        $this->assertArrayHasKey('totalCount', $data);
        $this->assertGreaterThan(0, $data['totalCount']);

        PortalCache::flushPublic();
    }

    public function test_newly_added_property_appears_at_top_and_add_button_exists_for_admin_and_staff(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $staff = User::create([
            'name' => 'Temp Test Staff',
            'email' => 'temp.staff.test@rnrinfra.in',
            'password' => Hash::make('TempStaff@123'),
            'role' => User::ROLE_STAFF,
            'is_admin' => false,
            'is_active' => true,
            'permissions' => ['properties'],
        ]);

        // Both Admin and Staff (with properties permission) see the + Add button on /admin/properties
        $this->actingAs($admin)->get('/admin/properties')
            ->assertStatus(200)
            ->assertSee('+ Add')
            ->assertSee(route('admin.properties.create'), false);

        $this->actingAs($staff)->get('/admin/properties')
            ->assertStatus(200)
            ->assertSee('+ Add')
            ->assertSee(route('admin.properties.create'), false);

        $city = City::firstOrFail();
        $title = 'Test Top Priority Skyline Tower';

        $this->actingAs($staff)->post('/admin/properties', [
            'title' => $title,
            'city_id' => $city->id,
            'category' => 'commercial',
            'listing_status' => 'new_launch',
            'price_display' => '₹1.10 Cr*',
            'price_numeric' => '11000000',
            'is_active' => 1,
        ])->assertRedirect();

        // 1. Top of Homepage Featured Portfolio
        $homeData = PortalCache::homeData();
        $this->assertSame($title, $homeData['featuredProperties']->first()?->title);

        // 2. Top of Public /properties page
        $publicProps = $this->get('/properties')->assertStatus(200)->viewData('properties');
        $this->assertSame($title, $publicProps->first()?->title);

        // 3. Top of Admin/Staff /admin/properties table
        $adminProps = $this->actingAs($admin)->get('/admin/properties')->assertStatus(200)->viewData('properties');
        $this->assertSame($title, $adminProps->first()?->title);

        PortalCache::flushPublic();
    }

    public function test_multiple_property_videos_upload_render_and_delete_cleanly(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $city = City::firstOrFail();

        $this->actingAs($admin)->get('/admin/properties/create')
            ->assertStatus(200)
            ->assertSee('name="video_files[]"', false)
            ->assertSee('name="video_urls"', false);

        $vid1 = UploadedFile::fake()->create('walkthrough-one.mp4', 128, 'video/mp4');
        $vid2 = UploadedFile::fake()->create('walkthrough-two.webm', 96, 'video/webm');

        $title = 'Test Video Enabled Luxury Plaza';
        $uploadedFiles = [];

        try {
            $this->actingAs($admin)->post('/admin/properties', [
                'title' => $title,
                'city_id' => $city->id,
                'category' => 'commercial',
                'listing_status' => 'new_launch',
                'price_display' => '₹1.50 Cr*',
                'price_numeric' => '15000000',
                'is_active' => 1,
                'video_files' => [$vid1, $vid2],
                'video_urls' => "https://www.youtube.com/watch?v=dQw4w9WgXcQ",
            ])->assertRedirect();

            $property = Property::with('videos')->where('title', $title)->firstOrFail();
            $this->assertCount(3, $property->videos);

            foreach ($property->videos as $v) {
                if ($v->video_type === 'upload') {
                    $full = public_path($v->video_path);
                    $this->assertFileExists($full);
                    $uploadedFiles[] = $full;
                }
            }

            // Admin edit page renders saved videos & delete button
            $this->actingAs($admin)->get(route('admin.properties.edit', $property))
                ->assertStatus(200)
                ->assertSee('Saved Videos (3)')
                ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);

            // Public detail page renders uploaded HTML5 videos and YouTube embed
            $this->get(route('properties.show', $property->slug))
                ->assertStatus(200)
                ->assertSee('Project Walkthrough &amp; Videos (3)', false)
                ->assertSee('<video', false)
                ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);

            // Deleting one uploaded video removes both DB record and file
            $firstUpload = $property->videos->firstWhere('video_type', 'upload');
            $firstFullPath = public_path($firstUpload->video_path);
            $this->actingAs($admin)->delete(route('admin.property-videos.destroy', $firstUpload))
                ->assertRedirect();
            $this->assertDatabaseMissing('property_videos', ['id' => $firstUpload->id]);
            $this->assertFileDoesNotExist($firstFullPath);

            PortalCache::flushPublic();
        } finally {
            foreach ($uploadedFiles as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }
    }

    public function test_login_validation_password_toggle_and_mobile_responsive_safeguards(): void
    {
        $admin = User::where('role', 'admin')->where('is_active', true)->firstOrFail();

        // Unknown account shows expected validation message
        $this->post(route('admin.login.post'), [
            'email' => 'missing-account@rnrinfra.in',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        // Live Admin credentials authenticate cleanly and reach dashboard
        $this->post(route('admin.login.post'), [
            'email' => $admin->email,
            'password' => 'RnrAdmin@2026',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        // Login page includes Show/Hide password toggle
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))
            ->assertStatus(200)
            ->assertSee('id="loginPasswordInput"', false)
            ->assertSee('Toggle password visibility', false);

        // Public pages include overflow-x: clip and responsive min-w-0 grid/spec safeguards
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('overflow-x: clip', false)
            ->assertSee('View Saved Properties', false);

        $this->get(route('properties.index'))
            ->assertStatus(200)
            ->assertSee('id="propertiesResultsArea" class="lg:col-span-9 min-w-0"', false);

        $property = Property::where('is_active', true)->firstOrFail();
        $this->get(route('properties.show', $property->slug))
            ->assertStatus(200)
            ->assertSee('lg:col-span-8 min-w-0', false)
            ->assertSee('break-all sm:break-words', false);
    }

    public function test_homepage_renders_safely_when_site_settings_are_empty(): void
    {
        SiteSetting::query()->delete();
        SiteSetting::flushCache();

        $this->assertSame([], SiteSetting::allAsMap());

        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('FIND THE BEST PROPERTIES HERE!')
            ->assertSee('Your Trusted Real Estate Partner');

        SiteSetting::flushCache();
    }

    public function test_hero_autocomplete_no_city_popup_empty_filter_and_admin_mobile_featured_toggle_and_select_all_amenities(): void
    {
        // 1. Homepage hero defaults to z-10 (so collection strip overlaps cleanly), elevates to z-30 only when open, restricts text cursor to search input, has no View Alternatives, and renders scrollable mobile menu + mobile-safe shortlist toggle
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('id="heroSection" class="relative z-10 bg-rnr-navy', false)
            ->assertSee('setDropdownOpen(open)', false)
            ->assertSee('cursor: text !important;', false)
            ->assertSee('return p.q.length >= 2;', false)
            ->assertSee('max-height: calc(100dvh - 64px);', false)
            ->assertSee('toggleMobileMenu()', false)
            ->assertSee('rnrMobileSavedCount', false)
            ->assertSee("btn.style.color = exists ? '#f43f5e' : '#94a3b8';", false)
            ->assertDontSee('View Alternatives');

        // 2. Empty filter state on /properties shows friendly message without Recommended Alternative Projects
        $this->get('/properties?city=noida&category=commercial&min_price=90000000')
            ->assertStatus(200)
            ->assertSee('No Properties Match Your Selected Filters')
            ->assertDontSee('Recommended Alternative Projects');

        // 3. Admin mobile + desktop toggle-featured works repeatedly (Standard -> Featured -> Standard)
        $admin = User::where('role', 'admin')->where('is_active', true)->firstOrFail();
        $property = Property::firstOrFail();
        $initialFeatured = (bool) $property->is_featured;

        $this->actingAs($admin)->get(route('admin.properties.index'))
            ->assertStatus(200)
            ->assertSee('data-rnr-toggle="featured"', false)
            ->assertSee('md:hidden divide-y divide-slate-100', false);

        $this->actingAs($admin)->postJson(route('admin.properties.toggle-featured', $property))
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'is_featured' => !$initialFeatured]);
        $this->assertSame(!$initialFeatured, (bool) $property->fresh()->is_featured);

        $this->actingAs($admin)->postJson(route('admin.properties.toggle-featured', $property))
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'is_featured' => $initialFeatured]);
        $this->assertSame($initialFeatured, (bool) $property->fresh()->is_featured);

        // 4. Property Add form renders Select All checkbox for Tick Amenities
        $this->actingAs($admin)->get(route('admin.properties.create'))
            ->assertStatus(200)
            ->assertSee('id="selectAllAmenities"', false)
            ->assertSee('rnr-amenity-checkbox', false);
    }

    public function test_ist_timezone_and_careers_job_application_workflow(): void
    {
        $this->assertSame('Asia/Kolkata', config('app.timezone'));

        $admin = User::where('role', 'admin')->where('is_active', true)->firstOrFail();

        Inquiry::create([
            'name' => 'IST Check Lead',
            'phone' => '9899001122',
            'email' => 'ist@example.com',
            'message' => 'Timezone check',
            'status' => 'new',
        ]);

        $this->actingAs($admin)->get(route('admin.inquiries.index'))
            ->assertStatus(200)
            ->assertSee('IST Check Lead')
            ->assertSee('IST');

        // Admin creates a new job opening via Admin Careers UI & Controller
        $this->actingAs($admin)->get(route('admin.jobs.index'))
            ->assertStatus(200)
            ->assertSee('Post New Job');
        $this->actingAs($admin)->get(route('admin.jobs.create'))
            ->assertStatus(200)
            ->assertSee('Publish Job Opening');

        $this->actingAs($admin)->post(route('admin.jobs.store'), [
            'title' => 'Commercial Leasing Specialist',
            'department' => 'Commercial Sales',
            'location' => 'Gurugram',
            'employment_type' => 'Full-Time',
            'experience_required' => '2-4 Years',
            'salary_display' => 'Fixed + Incentives',
            'summary' => 'Drive commercial retail and office leasing mandates.',
            'description' => "Manage client site visits.\nCoordinate developer proposals.",
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.jobs.index'));

        $job = CareerJob::where('title', 'Commercial Leasing Specialist')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.jobs.edit', $job))
            ->assertStatus(200)
            ->assertSee('Commercial Leasing Specialist');

        // Public Careers page renders job card and dropdown option
        $this->get(route('page.careers'))
            ->assertStatus(200)
            ->assertSee('Commercial Leasing Specialist - Commercial Sales')
            ->assertSee('id="jobApplicationForm"', false)
            ->assertSee('name="career_job_id"', false);

        // Candidate submits application with resume upload
        Storage::fake('local');
        $resume = UploadedFile::fake()->create('candidate_cv.pdf', 120, 'application/pdf');

        $this->post(route('careers.apply'), [
            'full_name' => 'Aman Verma',
            'email' => 'aman.verma@example.com',
            'phone' => '9876501234',
            'career_job_id' => $job->id,
            'experience' => '3-5 years',
            'current_company' => 'ABC Realty',
            'resume' => $resume,
            'cover_letter' => 'Excited to join RNR Infra advisory desk.',
        ])->assertRedirect(route('page.careers') . '#jobApplicationForm');

        $application = JobApplication::where('email', 'aman.verma@example.com')->firstOrFail();
        $this->assertSame('Commercial Leasing Specialist - Commercial Sales', $application->position_title);
        $this->assertSame('candidate_cv.pdf', $application->resume_original_name);
        $this->assertTrue(Storage::disk('local')->exists($application->resume_path));

        // Admin views Job Applications CRM, updates stage, downloads resume, exports CSV, toggles job
        $this->actingAs($admin)->get(route('admin.job-applications.index'))
            ->assertStatus(200)
            ->assertSee('Aman Verma')
            ->assertSee('IST')
            ->assertSee('ABC Realty');

        $this->actingAs($admin)->patch(route('admin.job-applications.status', $application), [
            'status' => 'shortlisted',
            'admin_notes' => 'Schedule interview tomorrow 11 AM IST',
        ])->assertSessionHasNoErrors();

        $this->assertSame('shortlisted', $application->fresh()->status);

        $this->actingAs($admin)->get(route('admin.job-applications.resume', $application))
            ->assertStatus(200);

        $this->actingAs($admin)->get(route('admin.job-applications.export'))
            ->assertStatus(200);

        // Closed jobs are hidden from active Careers page
        $this->actingAs($admin)->post(route('admin.jobs.toggle-active', $job))
            ->assertSessionHasNoErrors();
        $this->assertFalse((bool) $job->fresh()->is_active);
        $this->get(route('page.careers'))
            ->assertStatus(200)
            ->assertDontSee('Commercial Leasing Specialist - Commercial Sales');

        // Staff permission enforcement for 'careers'
        $noCareerStaff = User::create([
            'name' => 'No Career Staff',
            'email' => 'nocareer_' . uniqid() . '@rnrinfra.in',
            'password' => Hash::make('Secret@123'),
            'role' => User::ROLE_STAFF,
            'permissions' => ['inquiries'],
            'is_active' => true,
        ]);
        $this->actingAs($noCareerStaff)->get(route('admin.jobs.index'))->assertStatus(403);
        $this->actingAs($noCareerStaff)->get(route('admin.job-applications.index'))->assertStatus(403);

        $careerStaff = User::create([
            'name' => 'HR Career Staff',
            'email' => 'hrcareer_' . uniqid() . '@rnrinfra.in',
            'password' => Hash::make('Secret@123'),
            'role' => User::ROLE_STAFF,
            'permissions' => ['careers'],
            'is_active' => true,
        ]);
        $this->actingAs($careerStaff)->get(route('admin.jobs.index'))->assertStatus(200);
        $this->actingAs($careerStaff)->get(route('admin.job-applications.index'))->assertStatus(200);
        $this->actingAs($careerStaff)->delete(route('admin.job-applications.destroy', $application))->assertStatus(403);

        // Admin delete cleans up stored resume file
        $storedPath = $application->resume_path;
        $this->actingAs($admin)->delete(route('admin.job-applications.destroy', $application))
            ->assertSessionHasNoErrors();
        $this->assertFalse(Storage::disk('local')->exists($storedPath));

        $this->actingAs($admin)->delete(route('admin.jobs.destroy', $job))
            ->assertRedirect(route('admin.jobs.index'));

        // Verify Branch Office [A-75, Sector 4, NOIDA] is completely removed from public and admin pages
        foreach (['/', '/contact-us', '/careers'] as $url) {
            $this->get($url)->assertStatus(200)
                ->assertDontSee('A-75, Sector 4, NOIDA')
                ->assertDontSee('Branch Office');
        }
        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertStatus(200)
            ->assertDontSee('A-75, Sector 4, NOIDA')
            ->assertDontSee('branch_address');

        // Verify all 12 requested Positions render cleanly without '- General', plus 'Other' option support
        $this->get(route('page.careers'))
            ->assertStatus(200)
            ->assertSee('Digital Marketing Executive')
            ->assertSee('Customer Care Executive')
            ->assertSee('HR Recruiter')
            ->assertSee('Hiring Freshers')
            ->assertSee('B2B Lead Generation Executive')
            ->assertSee('Accounts Executive')
            ->assertSee('IT Executive')
            ->assertSee('Listing Specialist')
            ->assertSee('Quality Analyst')
            ->assertSee('Amazon Global Business Manager')
            ->assertSee('Associate DevOps Engineer – Automation & Python')
            ->assertSee('Content Writer')
            ->assertDontSee('Digital Marketing Executive - General')
            ->assertDontSee('Content Writer - General')
            ->assertSee('<option value="other"', false)
            ->assertSee('>Other</option>', false)
            ->assertSee('id="jobDetailsModal"', false)
            ->assertSee('id="modalScrollBody"', false)
            ->assertSee('min-height: 0;', false)
            ->assertSee('font-size: 17.5px;', false)
            ->assertSee('rnrCursorRing', false);

        // Candidate applying with 'Other' + custom specified role saves cleanly
        $this->post(route('careers.apply'), [
            'full_name' => 'Rohan Mehta',
            'email' => 'rohan.other@example.com',
            'phone' => '9876509988',
            'career_job_id' => 'other',
            'other_position' => 'Business Development Manager',
            'experience' => '4 years',
            'resume' => UploadedFile::fake()->create('rohan_cv.pdf', 80, 'application/pdf'),
        ])->assertRedirect(route('page.careers') . '#jobApplicationForm');

        $otherApp = JobApplication::where('email', 'rohan.other@example.com')->firstOrFail();
        $this->assertNull($otherApp->career_job_id);
        $this->assertSame('Other (Business Development Manager)', $otherApp->position_title);

        $this->actingAs($admin)->get(route('admin.jobs.create'))
            ->assertStatus(200)
            ->assertSee('font-size: 17px;', false)
            ->assertSee('rnr-admin-heading', false)
            ->assertSee('id="adminDesktopSidebar"', false);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('grid-cols-2 sm:grid-cols-3 lg:grid-cols-5', false)
            ->assertSee('grid-cols-1 md:grid-cols-2 lg:grid-cols-3', false);
    }
}
