@extends('admin.layouts.app')

@section('title', 'Leads & Inquiries CRM')
@section('page_title', 'Customer Leads & Inquiries')

@section('content')
@php
    $leadStatuses = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'interested' => 'Interested',
        'follow_up' => 'Follow-up',
        'site_visit_scheduled' => 'Site Visit Scheduled',
        'site_visit_completed' => 'Site Visit Completed',
        'negotiation' => 'Negotiation',
        'converted' => 'Converted',
        'lost' => 'Lost',
        'site_visit' => 'Site Visit (legacy)',
        'closed' => 'Closed (legacy)',
    ];
    $canDelete = auth()->user()?->hasPermission('can_delete') ?? false;
    $tz = config('app.timezone', 'Asia/Kolkata');
@endphp

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    <a href="{{ route('admin.inquiries.index') }}" class="bg-white rounded-2xl border {{ !request('lead_type') ? 'border-cyan-400' : 'border-slate-200' }} p-4 shadow-sm block hover:border-cyan-400 transition">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">All Website Leads</div>
        <div class="text-2xl font-extrabold text-[#0d1b2a] mt-1">{{ $totalLeads ?? $inquiries->total() }}</div>
    </a>
    <a href="{{ route('admin.inquiries.index', ['lead_type' => 'owner_property']) }}" class="bg-white rounded-2xl border {{ request('lead_type') === 'owner_property' ? 'border-amber-400' : 'border-slate-200' }} p-4 shadow-sm block hover:border-amber-400 transition">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Owner Property Enquiries</span>
            @if(($newOwnerPropertyLeads ?? 0) > 0)
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">{{ $newOwnerPropertyLeads }} New</span>
            @endif
        </div>
        <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $ownerPropertyLeads ?? 0 }}</div>
    </a>
    <a href="{{ route('admin.inquiries.index', ['lead_type' => 'website_builder']) }}" class="bg-white rounded-2xl border {{ request('lead_type') === 'website_builder' ? 'border-cyan-400' : 'border-slate-200' }} p-4 shadow-sm block hover:border-cyan-400 transition">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Admin / General Inquiries</div>
        <div class="text-2xl font-extrabold text-cyan-700 mt-1">{{ max(0, ($totalLeads ?? 0) - ($ownerPropertyLeads ?? 0)) }}</div>
    </a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-sm flex flex-wrap items-center justify-between gap-3">
    <form id="adminInquiriesFilterForm" action="{{ route('admin.inquiries.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5 text-sm">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search customer, number, location, owner or property..." class="px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none focus:border-cyan-500">
        <select name="lead_type" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white outline-none">
            <option value="">All Lead Sources</option>
            <option value="owner_property" {{ request('lead_type') === 'owner_property' ? 'selected' : '' }}>Owner Property Enquiries</option>
            <option value="website_builder" {{ request('lead_type') === 'website_builder' ? 'selected' : '' }}>Website / Builder Leads</option>
        </select>
        <select name="status" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white outline-none">
            <option value="">All Statuses</option>
            @foreach($leadStatuses as $k => $v)
                <option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
        <label class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer">
            <input type="checkbox" name="clean_only" value="1" {{ request()->boolean('clean_only') ? 'checked' : '' }} class="accent-cyan-600">
            Hide Legacy Link Spam
        </label>
        <a href="{{ route('admin.inquiries.index') }}" class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Reset</a>
    </form>
    @if(auth()->user()?->hasPermission('can_export'))
    <a href="{{ route('admin.inquiries.export') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm">Export Excel / CSV &darr;</a>
    @endif
</div>

<div id="adminInquiriesResults" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    {{-- Mobile Cards --}}
    <div class="md:hidden divide-y divide-slate-100">
        @forelse($inquiries as $inq)
        @php
            $attr = $attributions[$inq->id] ?? null;
            $scoreVal = $attr ? (int) $attr->score : null;
            $scoreTier = $scoreVal === null ? null : ($scoreVal >= 60 ? ['Hot', 'bg-rose-100 text-rose-700'] : ($scoreVal >= 25 ? ['Warm', 'bg-amber-100 text-amber-800'] : ['Cold', 'bg-slate-100 text-slate-600']));
            $cleanName = trim(strip_tags(html_entity_decode((string) $inq->name, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?: $inq->name;
            $isLegacySpam = (bool) preg_match('/<a|href=|https?:\/\/|myxa\.cc|scam\s+service|merepost\.com|wexxstudio/i', (string) $inq->name . ' ' . (string) $inq->email . ' ' . (string) $inq->message);
            $isOwnerProp = $inq->property && ($inq->property->user_id || in_array($inq->property->listed_by, ['owner', 'agent'], true));
            $propLoc = $inq->property ? trim(implode(', ', array_filter([$inq->property->locality, $inq->property->city?->name]))) : '';
            $ownerName = $isOwnerProp ? ($inq->property->owner?->name ?: $inq->property->contact_name) : null;
            $ownerPhone = $isOwnerProp ? ($inq->property->contact_phone ?: $inq->property->owner?->phone) : null;
            $propTotalEnq = $inq->property_id ? ($propertyLeadCounts[$inq->property_id] ?? 1) : 0;
        @endphp
        <div class="p-4 space-y-3">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-bold text-[#0d1b2a] text-[15px] break-words">{{ $cleanName }}</div>
                    <div class="text-sm font-semibold text-cyan-700">{{ $inq->phone }}</div>
                    @if($inq->email) <div class="text-xs text-slate-500 break-all">{{ $inq->email }}</div> @endif
                    <div class="text-xs text-slate-500 mt-0.5">Location: <strong>{{ $inq->city ?: ($propLoc ?: 'N/A') }}</strong></div>
                    <div class="text-xs text-slate-400 mt-0.5">{{ $inq->created_at?->timezone($tz)->format('d M Y, h:i A') }} IST</div>
                </div>
                <div class="flex flex-col items-end gap-1 shrink-0">
                    @if($isOwnerProp)
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">Owner Property ({{ $propTotalEnq }})</span>
                    @endif
                    @if($scoreTier)
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $scoreTier[1] }}">{{ $scoreTier[0] }} ({{ $scoreVal }})</span>
                    @endif
                    @if($isLegacySpam)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200">Bot / Link</span>
                    @endif
                </div>
            </div>

            <div class="bg-slate-50 rounded-xl p-3 text-xs space-y-1">
                @if($inq->property)
                    <div class="font-bold text-indigo-700">{{ $inq->property->title }}</div>
                    @if($propLoc)<div class="text-slate-600">Property Location: {{ $propLoc }}</div>@endif
                    @if($isOwnerProp && ($ownerName || $ownerPhone))
                        <div class="text-amber-800 font-semibold">Owner: {{ $ownerName }} @if($ownerPhone) ({{ $ownerPhone }}) @endif</div>
                    @endif
                @endif
                <div class="text-slate-600">{{ $inq->city }} {{ $inq->category ? '• '.$inq->category : '' }} {{ $inq->budget ? '• '.$inq->budget : '' }}</div>
                @if($inq->message) <p class="text-slate-500 italic break-words">"{{ $inq->message }}"</p> @endif
            </div>

            <form action="{{ route('admin.inquiries.status', $inq) }}" method="POST" class="space-y-2">
                @csrf @method('PATCH')
                <div class="flex gap-2">
                    <select name="status" class="flex-1 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-bold text-xs">
                        @foreach($leadStatuses as $k => $v)
                            <option value="{{ $k }}" {{ $inq->status === $k ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0d1b2a] text-white font-bold text-xs">Save</button>
                </div>
                @if($hasAssigneeCol)
                <select name="assigned_user_id" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs text-slate-700">
                    <option value="">Unassigned Executive</option>
                    @foreach($staffMembers as $member)
                        <option value="{{ $member->id }}" {{ (int) $inq->assigned_user_id === (int) $member->id ? 'selected' : '' }}>
                            Assigned: {{ $member->name }}
                        </option>
                    @endforeach
                </select>
                @endif
                <input type="text" name="admin_notes" value="{{ $inq->admin_notes }}" placeholder="Add follow-up note..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs">
            </form>

            <div class="flex justify-end gap-2">
                <a href="https://wa.me/{{ preg_replace('/\D+/', '', $inq->phone) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-emerald-500 text-white font-bold text-xs">WhatsApp</a>
                @if($canDelete)
                <form action="{{ route('admin.inquiries.destroy', $inq) }}" method="POST" onsubmit="return confirm('Delete this inquiry?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 font-bold text-xs">Del</button>
                </form>
                @endif
            </div>
        </div>
        @empty
        <div class="p-8 text-center text-slate-400 text-base">No leads found matching filter.</div>
        @endforelse
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200 text-xs">
                <tr>
                    <th class="px-4 py-3.5">Client Details</th>
                    <th class="px-4 py-3.5">Interest / Message</th>
                    <th class="px-4 py-3.5">Status, Owner &amp; Notes</th>
                    <th class="px-4 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($inquiries as $inq)
                @php
                    $attr = $attributions[$inq->id] ?? null;
                    $scoreVal = $attr ? (int) $attr->score : null;
                    $scoreTier = $scoreVal === null ? null : ($scoreVal >= 60 ? ['Hot', 'bg-rose-100 text-rose-700'] : ($scoreVal >= 25 ? ['Warm', 'bg-amber-100 text-amber-800'] : ['Cold', 'bg-slate-100 text-slate-600']));
                    $cleanName = trim(strip_tags(html_entity_decode((string) $inq->name, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?: $inq->name;
                    $isLegacySpam = (bool) preg_match('/<a|href=|https?:\/\/|myxa\.cc|scam\s+service|merepost\.com|wexxstudio/i', (string) $inq->name . ' ' . (string) $inq->email . ' ' . (string) $inq->message);
                    $isOwnerProp = $inq->property && ($inq->property->user_id || in_array($inq->property->listed_by, ['owner', 'agent'], true));
                    $propLoc = $inq->property ? trim(implode(', ', array_filter([$inq->property->locality, $inq->property->city?->name]))) : '';
                    $ownerName = $isOwnerProp ? ($inq->property->owner?->name ?: $inq->property->contact_name) : null;
                    $ownerPhone = $isOwnerProp ? ($inq->property->contact_phone ?: $inq->property->owner?->phone) : null;
                    $propTotalEnq = $inq->property_id ? ($propertyLeadCounts[$inq->property_id] ?? 1) : 0;
                @endphp
                <tr class="hover:bg-slate-50 align-top">
                    <td class="px-4 py-3.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-[#0d1b2a] text-[15px]">{{ $cleanName }}</span>
                            @if($isOwnerProp)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                Owner Property • {{ $propTotalEnq }} {{ Str::plural('Enquiry', $propTotalEnq) }}
                            </span>
                            @endif
                            @if($scoreTier)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $scoreTier[1] }}">
                                {{ $scoreTier[0] }} {{ $scoreVal }}/100
                            </span>
                            @endif
                            @if($isLegacySpam)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200">Bot / Link Spam</span>
                            @endif
                        </div>
                        <div class="font-semibold text-cyan-700 mt-0.5">{{ $inq->phone }}</div>
                        @if($inq->email) <div class="text-slate-500 text-xs">{{ $inq->email }}</div> @endif
                        <div class="text-xs text-slate-500 mt-0.5">Location: <strong>{{ $inq->city ?: ($propLoc ?: 'N/A') }}</strong></div>
                        <div class="text-xs text-slate-400 mt-1">
                            {{ $inq->created_at?->timezone($tz)->format('d M Y, h:i A') }} IST
                            @if($attr && $attr->source) • Source: {{ $attr->source }} @endif
                        </div>
                    </td>
                    <td class="px-4 py-3.5 max-w-xs">
                        @if($inq->property)
                            <div class="font-bold text-indigo-700">{{ $inq->property->title }}</div>
                            @if($propLoc)
                                <div class="text-xs text-slate-600">Location: {{ $propLoc }}</div>
                            @endif
                            @if($isOwnerProp && ($ownerName || $ownerPhone))
                                <div class="mt-1 inline-block px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-semibold">
                                    Owner: {{ $ownerName }} @if($ownerPhone) &bull; {{ $ownerPhone }} @endif
                                </div>
                            @endif
                        @endif
                        <div class="text-slate-600 text-xs mt-1">{{ $inq->city }} {{ $inq->category ? '• '.$inq->category : '' }} {{ $inq->budget ? '• '.$inq->budget : '' }}</div>
                        @if($inq->message) <p class="text-slate-500 mt-1 italic text-xs break-words">"{{ $inq->message }}"</p> @endif
                    </td>
                    <td class="px-4 py-3.5">
                        <form action="{{ route('admin.inquiries.status', $inq) }}" method="POST" class="space-y-1.5">
                            @csrf @method('PATCH')
                            <div class="flex gap-1.5">
                                <select name="status" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-bold text-xs">
                                    @foreach($leadStatuses as $k => $v)
                                        <option value="{{ $k }}" {{ $inq->status === $k ? 'selected' : '' }}>{{ $v }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0d1b2a] hover:bg-cyan-700 text-white font-bold text-xs">Save</button>
                            </div>
                            @if($hasAssigneeCol)
                            <select name="assigned_user_id" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs text-slate-700">
                                <option value="">Unassigned Executive</option>
                                @foreach($staffMembers as $member)
                                    <option value="{{ $member->id }}" {{ (int) $inq->assigned_user_id === (int) $member->id ? 'selected' : '' }}>
                                        Assigned: {{ $member->name }}
                                    </option>
                                @endforeach
                            </select>
                            @endif
                            <input type="text" name="admin_notes" value="{{ $inq->admin_notes }}" placeholder="Add follow-up note..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs">
                        </form>
                    </td>
                    <td class="px-4 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                        <a href="https://wa.me/{{ preg_replace('/\D+/', '', $inq->phone) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-emerald-500 text-white font-bold text-xs">WhatsApp</a>
                        @if($canDelete)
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
