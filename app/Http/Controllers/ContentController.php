<?php

namespace App\Http\Controllers;

use App\Models\CareerJob;
use App\Models\JobApplication;
use App\Models\Page;
use App\Models\Post;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ContentController extends Controller
{
    public function pageShow(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_published', true)->firstOrFail();
        $featuredProperties = Property::with('city')
            ->withCount(['images', 'videos'])
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->limit(3)
            ->get();

        return view('pages.show', compact('page', 'featuredProperties'));
    }

    public function careers()
    {
        $page = Page::where('slug', 'careers')->where('is_published', true)->first();
        $jobs = CareerJob::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        return view('pages.careers', compact('page', 'jobs'));
    }

    public function applyCareer(Request $request)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'career_job_id' => [
                'required',
                function ($attribute, $value, $fail) {
                    if ($value !== 'other' && !CareerJob::whereKey($value)->exists()) {
                        $fail('Please select a valid position applied for.');
                    }
                },
            ],
            'other_position' => ['nullable', 'string', 'max:150'],
            'experience' => ['required', 'string', 'max:80'],
            'current_company' => ['nullable', 'string', 'max:150'],
            'resume' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'cover_letter' => ['nullable', 'string', 'max:3000'],
        ], [
            'career_job_id.required' => 'Please select a position applied for.',
            'resume.required' => 'Please upload your resume (PDF, DOC, or DOCX up to 5MB).',
            'resume.mimes' => 'Accepted resume formats are PDF, DOC, and DOCX.',
            'resume.max' => 'Resume size must not exceed 5MB.',
        ]);

        $isOther = $validated['career_job_id'] === 'other';
        $job = $isOther ? null : CareerJob::findOrFail($validated['career_job_id']);
        $customRole = trim((string) ($validated['other_position'] ?? ''));
        $positionLabel = $isOther
            ? ($customRole !== '' ? "Other ({$customRole})" : 'Other')
            : $job->display_label;

        $file = $request->file('resume');
        $storedPath = Storage::disk('local')->putFile('resumes', $file);

        JobApplication::create([
            'career_job_id' => $job?->id,
            'position_title' => $positionLabel,
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'experience' => $validated['experience'],
            'current_company' => $validated['current_company'] ?? null,
            'resume_path' => $storedPath,
            'resume_original_name' => $file->getClientOriginalName(),
            'cover_letter' => $validated['cover_letter'] ?? null,
            'status' => 'new',
        ]);

        return redirect(route('page.careers') . '#jobApplicationForm')
            ->with('career_success', "Thank you, {$validated['full_name']}! Your application for \"{$positionLabel}\" has been received. Our HR desk will reach out shortly.");
    }

    public function blogIndex(Request $request)
    {
        $category = $request->input('category');
        $query = Post::where('is_published', true)->orderByDesc('published_at');

        if ($category) {
            $query->where('category', $category);
        }

        $posts = $query->paginate(9)->withQueryString();
        $categories = Post::where('is_published', true)->distinct()->pluck('category');

        return view('blog.index', compact('posts', 'categories', 'category'));
    }

    public function blogShow(string $slug)
    {
        $post = Post::where('slug', $slug)->where('is_published', true)->firstOrFail();
        $recentPosts = Post::where('is_published', true)
            ->where('id', '!=', $post->id)
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        return view('blog.show', compact('post', 'recentPosts'));
    }

    public function contact(Request $request)
    {
        $prefillSubject = $request->input('subject', '');
        return view('pages.contact', compact('prefillSubject'));
    }
}
