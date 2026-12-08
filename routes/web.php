<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CareerJobController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\JobApplicationController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\SubscriberController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PropertyController;
use Illuminate\Support\Facades\Route;

// ==================== PUBLIC WEBSITE ROUTES ====================
Route::get('/', [HomeController::class, 'index'])->name('home');

// Properties Search, Filters & City Categories (Housing/99acres style)
Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
Route::get('/property', [PropertyController::class, 'index']); // Legacy WP search compatibility
Route::get('/property/{slug}', [PropertyController::class, 'show'])->name('properties.show');
Route::get('/api/search-suggestions', [PropertyController::class, 'autocomplete'])->name('properties.autocomplete');

// Category shortcuts
Route::get('/commercial', fn () => app(PropertyController::class)->index(request(), 'commercial'))->name('properties.commercial');
Route::get('/residential', fn () => app(PropertyController::class)->index(request(), 'residential'))->name('properties.residential');
Route::get('/studio-apartments', fn () => app(PropertyController::class)->index(request(), 'studio'))->name('properties.studio');
Route::get('/city/{city}', fn (string $city) => app(PropertyController::class)->index(request(), null, $city))->name('properties.city');

// Legacy WordPress SEO URL compatibility so existing links never 404
Route::get('/commercial-property-for-sale-{city}', fn (string $city) => app(PropertyController::class)->index(request(), 'commercial', $city));
Route::get('/residential-property-for-sale-{city}', fn (string $city) => app(PropertyController::class)->index(request(), 'residential', $city));
Route::get('/studio-apartments-for-sale-{city}', fn (string $city) => app(PropertyController::class)->index(request(), 'studio', $city));
Route::get('/sector-67-gurugram', fn () => redirect()->route('properties.show', 'elan-town-centre-sector-67-gurugram'));
Route::get('/sector-72-noida-2', fn () => redirect()->route('properties.show', 'm3m-the-line-sector-72-noida'));
Route::get('/sector-94-noida', fn () => redirect()->route('properties.show', 'm3m-the-cullinan-sector-94-noida'));
Route::get('/elan-epic-sector-70-gurugram', fn () => redirect()->route('properties.show', 'elan-epic-sector-70-gurugram'));
Route::get('/godrej-aristocrat-sector-49', fn () => redirect()->route('properties.show', 'godrej-aristocrat-sector-49'));
Route::get('/m3m-altitude-sector-65', fn () => redirect()->route('properties.show', 'm3m-altitude-sector-65'));
Route::get('/m3m-antalya-hills-sector-79-gurugram', fn () => redirect()->route('properties.show', 'm3m-antalya-hills-sector-79-gurugram'));
Route::get('/noida-sector-98', fn () => redirect()->route('properties.show', 'sikka-mall-of-noida-sector-98'));
Route::get('/paras-avenue-sector-129-noida', fn () => redirect()->route('properties.show', 'paras-avenue-sector-129-noida'));

// Research & Company Pages
Route::get('/our-story', fn () => app(ContentController::class)->pageShow('our-story'))->name('page.story');
Route::get('/due-diligence-process', fn () => app(ContentController::class)->pageShow('due-diligence-process'))->name('page.diligence');
Route::get('/why-commercial-real-estate', fn () => app(ContentController::class)->pageShow('why-commercial-real-estate'))->name('page.why-cre');
Route::get('/knowledge-centre', fn () => app(ContentController::class)->pageShow('knowledge-centre'))->name('page.knowledge');
Route::get('/careers', [ContentController::class, 'careers'])->name('page.careers');
Route::post('/careers/apply', [ContentController::class, 'applyCareer'])->name('careers.apply');

// Blog & Contact Us
Route::get('/blog', [ContentController::class, 'blogIndex'])->name('blog.index');
Route::get('/blog/{slug}', [ContentController::class, 'blogShow'])->name('blog.show');
Route::get('/contact-us', [ContentController::class, 'contact'])->name('contact');
Route::get('/contact-us-02', fn () => redirect()->route('contact'));

// Lead & Subscription POST Actions
Route::post('/inquiries', [LeadController::class, 'storeInquiry'])->name('inquiries.store');
Route::post('/subscribe', [LeadController::class, 'storeSubscribe'])->name('subscribe.store');

// ==================== CUSTOM LARAVEL ADMIN PANEL ====================
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Properties & Gallery
        Route::middleware('admin:properties')->group(function () {
            Route::resource('properties', AdminPropertyController::class)->except(['show', 'destroy']);
            Route::post('properties/{property}/toggle-featured', [AdminPropertyController::class, 'toggleFeatured'])->name('properties.toggle-featured');
            Route::post('properties/{property}/toggle-active', [AdminPropertyController::class, 'toggleActive'])->name('properties.toggle-active');
        });
        Route::delete('properties/{property}', [AdminPropertyController::class, 'destroy'])
            ->middleware('admin:properties,can_delete')
            ->name('properties.destroy');
        Route::delete('property-images/{image}', [AdminPropertyController::class, 'deleteImage'])
            ->middleware('admin:properties,can_delete')
            ->name('property-images.destroy');
        Route::delete('property-videos/{video}', [AdminPropertyController::class, 'deleteVideo'])
            ->middleware('admin:properties,can_delete')
            ->name('property-videos.destroy');

        // Leads CRM
        Route::middleware('admin:inquiries')->group(function () {
            Route::get('inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
            Route::patch('inquiries/{inquiry}/status', [InquiryController::class, 'updateStatus'])->name('inquiries.status');
        });
        Route::delete('inquiries/{inquiry}', [InquiryController::class, 'destroy'])
            ->middleware('admin:inquiries,can_delete')
            ->name('inquiries.destroy');
        Route::get('inquiries/export/csv', [InquiryController::class, 'exportCsv'])
            ->middleware('admin:inquiries,can_export')
            ->name('inquiries.export');

        // Subscribers
        Route::get('subscribers', [SubscriberController::class, 'index'])
            ->middleware('admin:subscribers')
            ->name('subscribers.index');
        Route::delete('subscribers/{subscriber}', [SubscriberController::class, 'destroy'])
            ->middleware('admin:subscribers,can_delete')
            ->name('subscribers.destroy');
        Route::get('subscribers/export/csv', [SubscriberController::class, 'exportCsv'])
            ->middleware('admin:subscribers,can_export')
            ->name('subscribers.export');

        // Careers Jobs & Job Applications CRM
        Route::middleware('admin:careers')->group(function () {
            Route::resource('jobs', CareerJobController::class)->except(['show', 'destroy']);
            Route::post('jobs/{job}/toggle-active', [CareerJobController::class, 'toggleActive'])->name('jobs.toggle-active');
            Route::get('job-applications', [JobApplicationController::class, 'index'])->name('job-applications.index');
            Route::patch('job-applications/{application}/status', [JobApplicationController::class, 'updateStatus'])->name('job-applications.status');
            Route::get('job-applications/{application}/resume', [JobApplicationController::class, 'downloadResume'])->name('job-applications.resume');
        });
        Route::delete('jobs/{job}', [CareerJobController::class, 'destroy'])
            ->middleware('admin:careers,can_delete')
            ->name('jobs.destroy');
        Route::delete('job-applications/{application}', [JobApplicationController::class, 'destroy'])
            ->middleware('admin:careers,can_delete')
            ->name('job-applications.destroy');
        Route::get('job-applications/export/csv', [JobApplicationController::class, 'exportCsv'])
            ->middleware('admin:careers,can_export')
            ->name('job-applications.export');

        // Blog Posts & Static Pages & Cities
        Route::resource('posts', PostController::class)
            ->except(['show', 'destroy'])
            ->middleware('admin:posts');
        Route::delete('posts/{post}', [PostController::class, 'destroy'])
            ->middleware('admin:posts,can_delete')
            ->name('posts.destroy');

        Route::middleware('admin:pages')->group(function () {
            Route::get('pages', [PageController::class, 'index'])->name('pages.index');
            Route::get('pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
            Route::put('pages/{page}', [PageController::class, 'update'])->name('pages.update');
        });

        Route::middleware('admin:cities')->group(function () {
            Route::get('cities', [CityController::class, 'index'])->name('cities.index');
            Route::post('cities', [CityController::class, 'store'])->name('cities.store');
            Route::put('cities/{city}', [CityController::class, 'update'])->name('cities.update');
        });
        Route::delete('cities/{city}', [CityController::class, 'destroy'])
            ->middleware('admin:cities,can_delete')
            ->name('cities.destroy');

        // Global Site Settings (WhatsApp, Address, Social Links, Hero, Logo)
        Route::middleware('admin:settings')->group(function () {
            Route::get('settings', [SiteSettingController::class, 'index'])->name('settings.index');
            Route::put('settings', [SiteSettingController::class, 'update'])->name('settings.update');
        });

        // Admin & Staff Team Permissions Manager
        Route::middleware('admin:staff')->group(function () {
            Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
            Route::get('staff/create', [StaffController::class, 'create'])->name('staff.create');
            Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
            Route::get('staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
            Route::put('staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
            Route::post('staff/{staff}/toggle-status', [StaffController::class, 'toggleStatus'])->name('staff.toggle-status');
        });
        Route::delete('staff/{staff}', [StaffController::class, 'destroy'])
            ->middleware('admin:staff,can_delete')
            ->name('staff.destroy');
    });
});
