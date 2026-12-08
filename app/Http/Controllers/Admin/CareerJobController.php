<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CareerJob;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CareerJobController extends Controller
{
    public function index()
    {
        $jobs = CareerJob::query()
            ->withCount('applications')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.jobs.index', compact('jobs'));
    }

    public function create()
    {
        $job = new CareerJob([
            'department' => 'General',
            'location' => 'Noida',
            'employment_type' => 'Full-Time',
            'is_active' => true,
            'sort_order' => ((int) CareerJob::max('sort_order')) + 1,
        ]);

        return view('admin.jobs.form', compact('job'));
    }

    public function store(Request $request)
    {
        $data = $this->validateJob($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $job = CareerJob::create($data);

        return redirect()->route('admin.jobs.index')
            ->with('success', "Job opening \"{$job->title}\" published on Careers page!");
    }

    public function edit(CareerJob $job)
    {
        return view('admin.jobs.form', compact('job'));
    }

    public function update(Request $request, CareerJob $job)
    {
        $data = $this->validateJob($request);
        if ($job->title !== $data['title']) {
            $data['slug'] = $this->uniqueSlug($data['title'], $job->id);
        }
        $job->update($data);

        return redirect()->route('admin.jobs.index')
            ->with('success', "Updated job opening \"{$job->title}\".");
    }

    public function toggleActive(CareerJob $job)
    {
        $job->update(['is_active' => !$job->is_active]);

        return back()->with(
            'success',
            $job->is_active ? "\"{$job->title}\" is now Active on Careers page." : "\"{$job->title}\" closed / hidden from Careers page."
        );
    }

    public function destroy(CareerJob $job)
    {
        $title = $job->title;
        $job->delete();

        return redirect()->route('admin.jobs.index')
            ->with('success', "Deleted job opening \"{$title}\".");
    }

    private function validateJob(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:150'],
            'employment_type' => ['required', 'string', 'max:60'],
            'experience_required' => ['nullable', 'string', 'max:80'],
            'salary_display' => ['nullable', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:600'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $validated['department'] = trim((string) ($validated['department'] ?? '')) ?: 'General';
        $validated['location'] = trim((string) ($validated['location'] ?? '')) ?: 'Noida';
        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        return $validated;
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'career-job';
        $slug = $base;
        $i = 2;
        while (CareerJob::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
