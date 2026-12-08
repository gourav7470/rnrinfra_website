@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'RNR Infra Dashboard Overview')

@section('content')
@php $authUser = auth()->user(); @endphp

@if($authUser && !$authUser->isSuperAdmin())
<div class="mb-6 bg-white border border-cyan-200 rounded-2xl p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div>
        <div class="text-xs font-bold uppercase tracking-wider text-cyan-700">Staff Account &bull; {{ $authUser->designation ?: 'Team Member' }}</div>
        <div class="text-sm text-slate-600 mt-0.5">
            Signed in as <strong>{{ $authUser->name }}</strong>. Your active permissions:
        </div>
    </div>
    <div class="flex flex-wrap gap-1.5">
        @forelse($authUser->permissions ?? [] as $pk)
            @if(isset(\App\Models\User::availablePermissions()[$pk]))
                <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-cyan-50 text-cyan-800 border border-cyan-200">
                    {{ \App\Models\User::availablePermissions()[$pk]['label'] }}
                </span>
            @endif
        @empty
            <span class="text-xs font-bold text-rose-600">No modules assigned yet — contact Admin.</span>
        @endforelse
    </div>
</div>
@endif

<div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
        <div class="text-xs font-bold uppercase text-slate-400">Total Properties</div>
        <div class="text-3xl font-extrabold text-[#0d1b2a] mt-1">{{ $stats['properties_total'] }}</div>
        <div class="text-sm text-emerald-600 font-semibold mt-1">{{ $stats['commercial_count'] }} Comm. &bull; {{ $stats['residential_count'] }} Resi.</div>
    </div>
    @if($authUser?->hasPermission('inquiries'))
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
        <div class="text-xs font-bold uppercase text-slate-400">New Inquiries (Leads)</div>
        <div class="text-3xl font-extrabold text-rose-600 mt-1">{{ $stats['inquiries_new'] }}</div>
        <div class="text-sm text-slate-500 mt-1">{{ $stats['inquiries_total'] }} Total Received</div>
    </div>
    @endif
    @if($authUser?->hasPermission('subscribers'))
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
        <div class="text-xs font-bold uppercase text-slate-400">VIP Subscribers</div>
        <div class="text-3xl font-extrabold text-cyan-600 mt-1">{{ $stats['subscribers_total'] }}</div>
        <div class="text-sm text-slate-500 mt-1">Footer Newsletter List</div>
    </div>
    @endif
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
        <div class="text-xs font-bold uppercase text-slate-400">Blogs &amp; Cities</div>
        <div class="text-3xl font-extrabold text-amber-600 mt-1">{{ $stats['posts_total'] }}</div>
        <div class="text-sm text-slate-500 mt-1">Across {{ $stats['cities_total'] }} Active Cities</div>
    </div>
</div>

<!-- QUICK ACTION SHORTCUTS (Permission-aware) -->
<div class="grid sm:grid-cols-3 gap-4 mb-8">
    @if($authUser?->hasPermission('properties'))
    <a href="{{ route('admin.properties.create') }}" class="bg-gradient-to-r from-[#09121d] to-[#162a45] text-white rounded-2xl p-5 shadow-lg hover:-translate-y-1 transition flex items-center justify-between">
        <div>
            <div class="text-xs text-cyan-400 font-bold uppercase">Step-by-Step Form</div>
            <div class="text-lg font-extrabold mt-0.5">+ Add New Property</div>
        </div>
        <span class="text-2xl">🏢</span>
    </a>
    @endif
    @if($authUser?->hasPermission('settings'))
    <a href="{{ route('admin.settings.index') }}" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm hover:border-cyan-400 hover:-translate-y-1 transition flex items-center justify-between">
        <div>
            <div class="text-xs text-amber-600 font-bold uppercase">1-Click Global Control</div>
            <div class="text-lg font-extrabold text-[#0d1b2a] mt-0.5">Change WhatsApp / Address</div>
        </div>
        <span class="text-2xl">⚙️</span>
    </a>
    @endif
    @if($authUser?->hasPermission('inquiries'))
    <a href="{{ route('admin.inquiries.index') }}" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm hover:border-cyan-400 hover:-translate-y-1 transition flex items-center justify-between">
        <div>
            <div class="text-xs text-emerald-600 font-bold uppercase">Customer Requests</div>
            <div class="text-lg font-extrabold text-[#0d1b2a] mt-0.5">Open Leads CRM</div>
        </div>
        <span class="text-2xl">📞</span>
    </a>
    @endif
    @if($authUser?->hasPermission('careers'))
    <a href="{{ route('admin.job-applications.index') }}" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm hover:border-cyan-400 hover:-translate-y-1 transition flex items-center justify-between">
        <div>
            <div class="text-xs text-cyan-700 font-bold uppercase">Careers &amp; Hiring ({{ $stats['career_jobs_active'] }} Jobs)</div>
            <div class="text-lg font-extrabold text-[#0d1b2a] mt-0.5">Job Applications ({{ $stats['job_applications_new'] }} New)</div>
        </div>
        <span class="text-2xl">💼</span>
    </a>
    @endif
    @if($authUser?->hasPermission('staff'))
    <a href="{{ route('admin.staff.index') }}" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm hover:border-cyan-400 hover:-translate-y-1 transition flex items-center justify-between">
        <div>
            <div class="text-xs text-indigo-600 font-bold uppercase">Role Access Control</div>
            <div class="text-lg font-extrabold text-[#0d1b2a] mt-0.5">Admin &amp; Staff Permissions</div>
        </div>
        <span class="text-2xl">👥</span>
    </a>
    @endif
</div>

<div class="grid lg:grid-cols-12 gap-6">
    @if($authUser?->hasPermission('inquiries'))
    <!-- Recent Leads Table -->
    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-bold text-base text-[#0d1b2a]">Recent Client Inquiries</h2>
            <a href="{{ route('admin.inquiries.index') }}" class="text-sm font-bold text-cyan-700 hover:underline">Manage All &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200 text-xs">
                    <tr>
                        <th class="px-4 py-3.5">Client</th>
                        <th class="px-4 py-3.5">Interest</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentInquiries as $inq)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-[#0d1b2a]">{{ $inq->name }}</div>
                            <div class="text-slate-500 text-xs">{{ $inq->phone }}</div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-semibold">{{ $inq->property?->title ?: ($inq->category ?: 'General Consultation') }}</div>
                            <div class="text-slate-400 text-xs">{{ $inq->city }} {{ $inq->budget ? '• '.$inq->budget : '' }}</div>
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="px-3 py-1 rounded-full font-bold uppercase text-xs
                                {{ $inq->status === 'new' ? 'bg-rose-100 text-rose-700' : ($inq->status === 'site_visit' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700') }}">
                                {{ str_replace('_', ' ', $inq->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-right text-slate-400 text-xs">{{ $inq->created_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M, h:i A') }} IST</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">No inquiries yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- City Portfolio Summary -->
    <div class="{{ $authUser?->hasPermission('inquiries') ? 'lg:col-span-4' : 'lg:col-span-12' }} bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-bold text-base text-[#0d1b2a]">City Portfolio Breakdown</h2>
            @if($authUser?->hasPermission('cities'))
                <a href="{{ route('admin.cities.index') }}" class="text-sm font-bold text-cyan-700 hover:underline">Manage</a>
            @endif
        </div>
        <div class="space-y-3">
            @foreach($cityBreakdown as $cb)
            <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 border border-slate-100 text-sm">
                <span class="font-bold text-[#0d1b2a]">{{ $cb->name }}</span>
                <span class="font-extrabold text-cyan-700 bg-cyan-50 px-3 py-1 rounded-lg text-xs">{{ $cb->properties_count }} Properties</span>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
