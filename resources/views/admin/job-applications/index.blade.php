@extends('admin.layouts.app')

@section('title', 'Job Applications - Admin')
@section('page_title', 'Job Applications & Resumes')

@section('content')
@php
    $canDelete = auth()->user()?->hasPermission('can_delete') ?? false;
    $canExport = auth()->user()?->hasPermission('can_export') ?? false;
    $tz = config('app.timezone', 'Asia/Kolkata');
    $statuses = [
        'new' => 'New',
        'shortlisted' => 'Shortlisted',
        'interview' => 'Interview',
        'hired' => 'Hired',
        'rejected' => 'Rejected',
    ];
    $statusBadges = [
        'new' => 'bg-cyan-50 text-cyan-700',
        'shortlisted' => 'bg-indigo-100 text-indigo-700',
        'interview' => 'bg-amber-100 text-amber-800',
        'hired' => 'bg-emerald-100 text-emerald-700',
        'rejected' => 'bg-rose-100 text-rose-700',
    ];
@endphp

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <p class="text-sm text-slate-500">All candidate submissions and resumes received from the public Careers form (timestamps in IST).</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.jobs.index') }}"
           class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
            Manage Career Jobs
        </a>
        @if($canExport)
        <a href="{{ route('admin.job-applications.export') }}"
           class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition shadow-sm">
            ↓ Export CSV
        </a>
        @endif
    </div>
</div>

{{-- Filters --}}
<form id="adminJobAppsFilterForm" method="GET" action="{{ route('admin.job-applications.index') }}"
      class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-6 grid sm:grid-cols-4 gap-3">
    <input type="text" name="q" value="{{ request('q') }}"
           placeholder="Search candidate, email, mobile, company..."
           class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm text-[#0d1b2a] focus:outline-none focus:border-cyan-500">

    <select name="job_id"
            class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm text-[#0d1b2a] bg-white focus:outline-none focus:border-cyan-500">
        <option value="">All Job Positions</option>
        @foreach($jobs as $job)
            <option value="{{ $job->id }}" {{ (string) request('job_id') === (string) $job->id ? 'selected' : '' }}>
                {{ $job->display_label }}
            </option>
        @endforeach
    </select>

    <select name="status"
            class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm text-[#0d1b2a] bg-white focus:outline-none focus:border-cyan-500">
        <option value="">All Stages</option>
        @foreach($statuses as $key => $label)
            <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>

    <div class="flex items-center gap-2">
        <button type="submit"
                class="flex-1 px-4 py-2 rounded-xl bg-[#0d1b2a] text-white text-xs font-semibold hover:bg-cyan-700 transition">
            Filter
        </button>
        @if(request()->anyFilled(['q', 'job_id', 'status']))
        <a href="{{ route('admin.job-applications.index') }}"
           class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
            Reset
        </a>
        @endif
    </div>
</form>

<div id="adminJobAppsResults">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        {{-- Mobile Cards --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($applications as $app)
            @php
                $digits = preg_replace('/\D+/', '', (string) $app->phone);
                $waDigits = strlen($digits) === 10 ? '91' . $digits : $digits;
                $badgeClass = $statusBadges[$app->status] ?? 'bg-slate-100 text-slate-700';
            @endphp
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-[#0d1b2a]">{{ $app->full_name }}</div>
                        <div class="text-xs text-slate-400 mt-0.5">
                            {{ $app->created_at?->timezone($tz)->format('d M Y, h:i A') }} IST
                        </div>
                    </div>
                    <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeClass }}">
                        {{ $statuses[$app->status] ?? ucfirst($app->status) }}
                    </span>
                </div>

                <div class="rounded-xl bg-slate-50 p-3 text-xs space-y-1">
                    <div class="font-semibold text-[#0d1b2a]">{{ $app->position_title }}</div>
                    <div class="text-slate-600">
                        Experience: <strong>{{ $app->experience }}</strong>
                        @if($app->current_company)
                            • Current: <strong>{{ $app->current_company }}</strong>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="tel:{{ $app->phone }}" class="font-medium text-cyan-700">{{ $app->phone }}</a>
                        <a href="mailto:{{ $app->email }}" class="text-slate-600 break-all">{{ $app->email }}</a>
                        @if(strlen($waDigits) >= 10)
                        <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener"
                           class="text-emerald-700 font-semibold">WhatsApp</a>
                        @endif
                    </div>
                </div>

                @if($app->cover_letter)
                <div class="text-xs text-slate-600 bg-sky-50 border border-sky-100 rounded-xl p-2.5 whitespace-pre-line">
                    {{ $app->cover_letter }}
                </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <a href="{{ route('admin.job-applications.resume', $app) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-cyan-50 text-cyan-700 text-xs font-semibold hover:bg-cyan-100">
                        ↓ Resume{{ $app->resume_original_name ? ' (' . \Illuminate\Support\Str::limit($app->resume_original_name, 22) . ')' : '' }}
                    </a>
                    @if($canDelete)
                    <form action="{{ route('admin.job-applications.destroy', $app) }}" method="POST"
                          onsubmit="return confirm('Delete application from {{ addslashes($app->full_name) }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 text-xs font-semibold hover:bg-rose-100">
                            Delete
                        </button>
                    </form>
                    @endif
                </div>

                <form action="{{ route('admin.job-applications.status', $app) }}" method="POST" class="space-y-2 pt-2 border-t border-slate-100">
                    @csrf
                    @method('PATCH')
                    <div class="flex gap-2">
                        <select name="status" class="flex-1 px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white">
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" {{ $app->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit"
                                class="px-3 py-1.5 rounded-lg bg-[#0d1b2a] text-white text-xs font-semibold">
                            Save
                        </button>
                    </div>
                    <input type="text" name="admin_notes" value="{{ $app->admin_notes }}"
                           placeholder="HR interview notes..."
                           class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs">
                </form>
            </div>
            @empty
            <div class="p-8 text-center text-sm text-slate-500">
                No job applications received yet.
            </div>
            @endforelse
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Applied (IST)</th>
                        <th class="px-4 py-3 font-semibold">Candidate</th>
                        <th class="px-4 py-3 font-semibold">Position &amp; Experience</th>
                        <th class="px-4 py-3 font-semibold">Resume &amp; Cover Letter</th>
                        <th class="px-4 py-3 font-semibold">Stage &amp; HR Notes</th>
                        <th class="px-4 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($applications as $app)
                    @php
                        $digits = preg_replace('/\D+/', '', (string) $app->phone);
                        $waDigits = strlen($digits) === 10 ? '91' . $digits : $digits;
                        $badgeClass = $statusBadges[$app->status] ?? 'bg-slate-100 text-slate-700';
                    @endphp
                    <tr class="hover:bg-slate-50 align-top">
                        <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">
                            {{ $app->created_at?->timezone($tz)->format('d M Y, h:i A') }}
                            <span class="block text-[10px] text-slate-400 font-semibold">IST</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-[#0d1b2a]">{{ $app->full_name }}</div>
                            <div class="text-xs text-slate-600 mt-0.5">
                                <a href="tel:{{ $app->phone }}" class="text-cyan-700 font-medium hover:underline">{{ $app->phone }}</a>
                            </div>
                            <div class="text-xs text-slate-500 break-all">
                                <a href="mailto:{{ $app->email }}" class="hover:underline">{{ $app->email }}</a>
                            </div>
                            @if(strlen($waDigits) >= 10)
                            <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener"
                               class="inline-block mt-1 text-[11px] font-semibold text-emerald-700 hover:underline">
                                Chat on WhatsApp ↗
                            </a>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-[#0d1b2a]">{{ $app->position_title }}</div>
                            <div class="text-xs text-slate-600 mt-0.5">Exp: <strong>{{ $app->experience }}</strong></div>
                            @if($app->current_company)
                            <div class="text-xs text-slate-500">Current: {{ $app->current_company }}</div>
                            @endif
                            <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $badgeClass }}">
                                {{ $statuses[$app->status] ?? ucfirst($app->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 max-w-xs">
                            <a href="{{ route('admin.job-applications.resume', $app) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-cyan-50 text-cyan-700 text-xs font-semibold hover:bg-cyan-100 transition">
                                ↓ Download Resume
                            </a>
                            @if($app->resume_original_name)
                            <div class="text-[11px] text-slate-400 mt-1 truncate">{{ $app->resume_original_name }}</div>
                            @endif
                            @if($app->cover_letter)
                            <p class="text-xs text-slate-600 mt-2 line-clamp-3 whitespace-pre-line">{{ $app->cover_letter }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3" style="min-width: 220px;">
                            <form action="{{ route('admin.job-applications.status', $app) }}" method="POST" class="space-y-1.5">
                                @csrf
                                @method('PATCH')
                                <div class="flex items-center gap-1.5">
                                    <select name="status"
                                            class="flex-1 px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white text-[#0d1b2a]">
                                        @foreach($statuses as $key => $label)
                                            <option value="{{ $key }}" {{ $app->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-lg bg-[#0d1b2a] text-white text-xs font-semibold hover:bg-cyan-700 transition">
                                        Save
                                    </button>
                                </div>
                                <input type="text" name="admin_notes" value="{{ $app->admin_notes }}"
                                       placeholder="Add HR / interview notes..."
                                       class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs text-slate-700">
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if($canDelete)
                            <form action="{{ route('admin.job-applications.destroy', $app) }}" method="POST" class="inline-block"
                                  onsubmit="return confirm('Delete application from {{ addslashes($app->full_name) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline font-semibold text-xs">
                                    Delete
                                </button>
                            </form>
                            @else
                            <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                            No job applications received yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($applications->hasPages())
    <div class="mt-4">
        {{ $applications->links() }}
    </div>
    @endif
</div>

@include('partials.auto-filter-script', [
    'formId' => 'adminJobAppsFilterForm',
    'targets' => ['adminJobAppsResults'],
    'loadingTarget' => 'adminJobAppsResults',
    'debounceMs' => 250,
])
@endsection
