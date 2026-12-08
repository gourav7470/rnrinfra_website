<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CareerJob;
use App\Models\JobApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobApplicationController extends Controller
{
    public function index(Request $request)
    {
        $query = JobApplication::with('careerJob')->latest();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($jobId = $request->input('job_id')) {
            $query->where('career_job_id', $jobId);
        }
        if ($search = trim((string) $request->input('q'))) {
            $query->where(fn ($q) => $q->where('full_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('position_title', 'like', "%{$search}%")
                ->orWhere('current_company', 'like', "%{$search}%"));
        }

        $applications = $query->paginate(20)->withQueryString();
        $jobs = CareerJob::orderBy('sort_order')->orderBy('title')->get();

        return view('admin.job-applications.index', compact('applications', 'jobs'));
    }

    public function updateStatus(Request $request, JobApplication $application)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,shortlisted,interview,hired,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $application->update($validated);

        return back()->with('success', "Updated application status for {$application->full_name}.");
    }

    public function downloadResume(JobApplication $application)
    {
        if (!$application->resume_path || !Storage::disk('local')->exists($application->resume_path)) {
            return back()->with('error', 'Resume file could not be found on server.');
        }

        $downloadName = $application->resume_original_name ?: basename($application->resume_path);

        return Storage::disk('local')->download($application->resume_path, $downloadName);
    }

    public function destroy(JobApplication $application)
    {
        if ($application->resume_path && Storage::disk('local')->exists($application->resume_path)) {
            Storage::disk('local')->delete($application->resume_path);
        }

        $name = $application->full_name;
        $application->delete();

        return back()->with('success', "Deleted job application for {$name}.");
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = JobApplication::with('careerJob')->latest()->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Applied At (IST)', 'Full Name', 'Email', 'Phone', 'Position', 'Experience', 'Current Company', 'Status', 'Cover Letter', 'Notes']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->id,
                    $r->created_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d h:i A'),
                    $r->full_name,
                    $r->email,
                    $r->phone,
                    $r->position_title,
                    $r->experience,
                    $r->current_company,
                    $r->status,
                    $r->cover_letter,
                    $r->admin_notes,
                ]);
            }
            fclose($out);
        }, 'rnr_job_applications_' . now()->format('Y-m-d') . '.csv');
    }
}
