@extends('admin.layouts.app')

@section('title', 'Career Jobs - Admin')
@section('page_title', 'Career Openings')

@section('content')
@php($canDelete = auth()->user()?->hasPermission('can_delete') ?? false)

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <p class="text-sm text-slate-500">Manage open positions shown on the public Careers page and application dropdown.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('page.careers') }}" target="_blank" rel="noopener"
           class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
            View Careers Page ↗
        </a>
        <a href="{{ route('admin.job-applications.index') }}"
           class="px-4 py-2 rounded-xl border border-cyan-200 bg-cyan-50 text-cyan-700 text-xs font-semibold hover:bg-cyan-100 transition">
            Job Applications
        </a>
        <a href="{{ route('admin.jobs.create') }}"
           class="px-4 py-2 rounded-xl bg-cyan-600 text-white text-xs font-semibold hover:bg-cyan-700 transition shadow-sm">
            + Post New Job
        </a>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    {{-- Mobile Cards --}}
    <div class="md:hidden divide-y divide-slate-100">
        @forelse($jobs as $job)
        <div class="p-4 space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="font-bold text-sm text-[#0d1b2a]">{{ $job->title }}</div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        {{ $job->department ?: 'General' }} • {{ $job->location ?: 'Noida / Gurugram' }}
                    </div>
                </div>
                <form action="{{ route('admin.jobs.toggle-active', $job) }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit"
                            class="px-2.5 py-1 rounded-full text-xs font-semibold transition {{ $job->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                        {{ $job->is_active ? 'Active' : 'Closed' }}
                    </button>
                </form>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                <span class="px-2.5 py-1 rounded-full bg-slate-100 font-medium">{{ $job->employment_type }}</span>
                @if($job->experience_required)
                <span class="px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 font-medium">{{ $job->experience_required }}</span>
                @endif
                <a href="{{ route('admin.job-applications.index', ['job_id' => $job->id]) }}"
                   class="px-2.5 py-1 rounded-full bg-cyan-50 text-cyan-700 font-semibold">
                    {{ $job->applications_count }} {{ $job->applications_count === 1 ? 'Applicant' : 'Applicants' }}
                </a>
            </div>

            <div class="flex items-center justify-end gap-3 pt-1">
                <a href="{{ route('admin.jobs.edit', $job) }}"
                   class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Edit
                </a>
                @if($canDelete)
                <form action="{{ route('admin.jobs.destroy', $job) }}" method="POST"
                      onsubmit="return confirm('Delete job opening {{ addslashes($job->title) }}? Existing applications will be kept without a linked job.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 text-xs font-semibold hover:bg-rose-100">
                        Delete
                    </button>
                </form>
                @endif
            </div>
        </div>
        @empty
        <div class="p-8 text-center text-sm text-slate-500">
            No career openings posted yet. Click <strong>+ Post New Job</strong> to add your first position.
        </div>
        @endforelse
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 font-semibold">Job Title &amp; Department</th>
                    <th class="px-4 py-3 font-semibold">Location &amp; Type</th>
                    <th class="px-4 py-3 font-semibold">Experience</th>
                    <th class="px-4 py-3 font-semibold text-center">Applicants</th>
                    <th class="px-4 py-3 font-semibold text-center">Status</th>
                    <th class="px-4 py-3 font-semibold text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($jobs as $job)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3">
                        <div class="font-bold text-[#0d1b2a]">{{ $job->title }}</div>
                        <div class="text-xs text-slate-500">{{ $job->department ?: 'General' }}@if($job->salary_display) • {{ $job->salary_display }}@endif</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-slate-700">{{ $job->location ?: 'Noida / Gurugram' }}</div>
                        <div class="text-xs text-slate-500">{{ $job->employment_type }}</div>
                    </td>
                    <td class="px-4 py-3 text-slate-600">
                        {{ $job->experience_required ?: 'Any' }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        <a href="{{ route('admin.job-applications.index', ['job_id' => $job->id]) }}"
                           class="inline-flex items-center px-2.5 py-1 rounded-full bg-cyan-50 text-cyan-700 text-xs font-semibold hover:bg-cyan-100 transition">
                            {{ $job->applications_count }}
                        </a>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <form action="{{ route('admin.jobs.toggle-active', $job) }}" method="POST" class="inline-block">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1 rounded-full text-xs font-semibold transition {{ $job->is_active ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                {{ $job->is_active ? 'Active' : 'Closed' }}
                            </button>
                        </form>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <div class="inline-flex items-center justify-end gap-3">
                            <a href="{{ route('admin.jobs.edit', $job) }}"
                               class="text-cyan-700 hover:text-cyan-900 font-semibold text-xs">
                                Edit
                            </a>
                            @if($canDelete)
                            <form action="{{ route('admin.jobs.destroy', $job) }}" method="POST" class="inline-block"
                                  onsubmit="return confirm('Delete job opening {{ addslashes($job->title) }}? Existing applications will be kept without a linked job.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline font-semibold text-xs">
                                    Delete
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                        No career openings posted yet. Click <strong>+ Post New Job</strong> to add your first position.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($jobs->hasPages())
<div class="mt-4">
    {{ $jobs->links() }}
</div>
@endif
@endsection
