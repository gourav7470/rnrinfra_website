@extends('admin.layouts.app')

@section('title', 'Leads & Inquiries CRM')
@section('page_title', 'Customer Leads & Inquiries')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-sm flex flex-wrap items-center justify-between gap-3">
    <form id="adminInquiriesFilterForm" action="{{ route('admin.inquiries.index') }}" method="GET" class="flex flex-wrap items-center gap-2 text-sm">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, phone, city..." class="px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none focus:border-cyan-500">
        <select name="status" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white outline-none">
            <option value="">All Statuses</option>
            <option value="new" {{ request('status') === 'new' ? 'selected' : '' }}>New</option>
            <option value="contacted" {{ request('status') === 'contacted' ? 'selected' : '' }}>Contacted</option>
            <option value="site_visit" {{ request('status') === 'site_visit' ? 'selected' : '' }}>Site Visit</option>
            <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed / Booked</option>
        </select>
        <a href="{{ route('admin.inquiries.index') }}" class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Reset</a>
    </form>
    @if(auth()->user()?->hasPermission('can_export'))
    <a href="{{ route('admin.inquiries.export') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">Export Excel / CSV &darr;</a>
    @endif
</div>

<div id="adminInquiriesResults" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200 text-xs">
                <tr>
                    <th class="px-4 py-3.5">Client Details</th>
                    <th class="px-4 py-3.5">Interest / Message</th>
                    <th class="px-4 py-3.5">Status &amp; Notes</th>
                    <th class="px-4 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($inquiries as $inq)
                <tr class="hover:bg-slate-50 align-top">
                    <td class="px-4 py-3.5">
                        <div class="font-bold text-[#0d1b2a] text-[15px]">{{ $inq->name }}</div>
                        <div class="font-semibold text-cyan-700">{{ $inq->phone }}</div>
                        @if($inq->email) <div class="text-slate-500 text-xs">{{ $inq->email }}</div> @endif
                        <div class="text-xs text-slate-400 mt-1">{{ $inq->created_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }} IST</div>
                    </td>
                    <td class="px-4 py-3.5 max-w-xs">
                        @if($inq->property)
                            <div class="font-bold text-indigo-700">{{ $inq->property->title }}</div>
                        @endif
                        <div class="text-slate-600 text-xs">{{ $inq->city }} {{ $inq->category ? '• '.$inq->category : '' }} {{ $inq->budget ? '• '.$inq->budget : '' }}</div>
                        @if($inq->message) <p class="text-slate-500 mt-1 italic text-xs">"{{ $inq->message }}"</p> @endif
                    </td>
                    <td class="px-4 py-3.5">
                        <form action="{{ route('admin.inquiries.status', $inq) }}" method="POST" class="space-y-1.5">
                            @csrf @method('PATCH')
                            <div class="flex gap-1.5">
                                <select name="status" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-bold text-xs">
                                    @foreach(['new'=>'New','contacted'=>'Contacted','site_visit'=>'Site Visit','closed'=>'Closed'] as $k => $v)
                                        <option value="{{ $k }}" {{ $inq->status === $k ? 'selected' : '' }}>{{ $v }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0d1b2a] hover:bg-cyan-700 text-white font-bold text-xs">Save</button>
                            </div>
                            <input type="text" name="admin_notes" value="{{ $inq->admin_notes }}" placeholder="Add follow-up note..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs">
                        </form>
                    </td>
                    <td class="px-4 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                        <a href="https://wa.me/{{ preg_replace('/\D+/', '', $inq->phone) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-emerald-500 text-white font-bold text-xs">WhatsApp</a>
                        @if(auth()->user()?->hasPermission('can_delete'))
                        <form action="{{ route('admin.inquiries.destroy', $inq) }}" method="POST" class="inline" onsubmit="return confirm('Delete this inquiry?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white font-bold text-xs transition">Del</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400 text-base">No leads found matching filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">{{ $inquiries->links() }}</div>
</div>

@include('partials.auto-filter-script', [
    'formId' => 'adminInquiriesFilterForm',
    'targets' => ['adminInquiriesResults'],
    'loadingTarget' => 'adminInquiriesResults',
    'debounceMs' => 250,
])
@endsection
