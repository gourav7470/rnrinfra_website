<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CareerJob;
use App\Models\City;
use App\Models\Inquiry;
use App\Models\JobApplication;
use App\Models\Post;
use App\Models\Property;
use App\Models\Subscriber;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'properties_total' => Property::count(),
            'properties_active' => Property::where('is_active', true)->count(),
            'commercial_count' => Property::where('category', 'commercial')->count(),
            'residential_count' => Property::where('category', 'residential')->count(),
            'inquiries_new' => Inquiry::where('status', 'new')->count(),
            'inquiries_total' => Inquiry::count(),
            'subscribers_total' => Subscriber::count(),
            'posts_total' => Post::count(),
            'cities_total' => City::count(),
            'career_jobs_active' => CareerJob::where('is_active', true)->count(),
            'job_applications_new' => JobApplication::where('status', 'new')->count(),
            'job_applications_total' => JobApplication::count(),
        ];

        $recentInquiries = Inquiry::with('property')
            ->latest()
            ->limit(8)
            ->get();

        $topProperties = Property::with('city')
            ->orderByDesc('views_count')
            ->orderByDesc('is_featured')
            ->limit(6)
            ->get();

        $cityBreakdown = City::withCount('properties')->orderBy('sort_order')->get();

        return view('admin.dashboard', compact('stats', 'recentInquiries', 'topProperties', 'cityBreakdown'));
    }
}
