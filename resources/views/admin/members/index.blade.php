@extends('admin.layouts.app')

@section('title', 'Registered Members & Owners')
@section('page_title', 'Registered Members (' . $totalMembers . ')')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Signed-Up Users</div>
        <div class="text-2xl font-extrabold text-[#0d1b2a] mt-1">{{ $totalMembers }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Active Accounts</div>
        <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $activeMembers }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Owners Who Posted Properties</div>
        <div class="text-2xl font-extrabold text-cyan-700 mt-1">{{ $ownersWithListings }}</div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-sm">
    <form action="{{ route('admin.members.index') }}" method="GET" class="grid sm:grid-cols-4 gap-3 text-sm">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, mobile or email..."
               class="sm:col-span-2 px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none focus:border-cyan-500">
        <select name="type" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white outline-none">
            <option value="">All Member Types</option>
            <option value="Owner" {{ request('type') === 'Owner' ? 'selected' : '' }}>Property Owner</option>
            <option value="Buyer / Tenant" {{ request('type') === 'Buyer / Tenant' ? 'selected' : '' }}>Buyer / Tenant</option>
            <option value="Agent / Builder" {{ request('type') === 'Agent / Builder' ? 'selected' : '' }}>Agent / Builder</option>
        </select>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold">Filter</button>
            <a href="{{ route('admin.members.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Reset</a>
        </div>
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200 text-xs">
                <tr>
                    <th class="px-4 py-3.5">Member Details</th>
                    <th class="px-4 py-3.5">Mobile / WhatsApp</th>
                    <th class="px-4 py-3.5">Account Type</th>
                    <th class="px-4 py-3.5">Posted Properties</th>
                    <th class="px-4 py-3.5">Enquiries Received</th>
                    <th class="px-4 py-3.5">Joined (IST)</th>
                    <th class="px-4 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($members as $mem)
                @php($digits = preg_replace('/\D+/', '', (string) $mem->phone))
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3.5">
                        <div class="font-bold text-[#0d1b2a] text-[15px]">{{ $mem->name }}</div>
                        <div class="text-slate-500 text-xs">{{ $mem->email }}</div>
                    </td>
                    <td class="px-4 py-3.5">
                        <div class="font-bold text-[#0d1b2a]">{{ $mem->phone ?: '—' }}</div>
                        @if(strlen($digits) >= 8)
                            <a href="https://wa.me/{{ strlen($digits) === 10 ? '91'.$digits : $digits }}" target="_blank"
                               class="inline-block mt-1 px-2.5 py-0.5 rounded bg-[#25d366] text-white text-[11px] font-bold">
                                WhatsApp
                            </a>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-cyan-50 text-cyan-800 border border-cyan-200">
                            {{ $mem->designation ?: 'Member' }}
                        </span>
                    </td>
                    <td class="px-4 py-3.5">
                        @if($mem->properties_count > 0)
                            <a href="{{ route('admin.properties.index', ['user_id' => $mem->id]) }}"
                               class="px-3 py-1 rounded-lg bg-amber-100 text-amber-900 font-bold text-xs hover:bg-amber-200 transition">
                                {{ $mem->properties_count }} {{ Str::plural('Listing', $mem->properties_count) }} &rarr;
                            </a>
                        @else
                            <span class="text-slate-400 text-xs">0 listings</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        @if(($mem->property_inquiries_count ?? 0) > 0)
                            <a href="{{ route('admin.inquiries.index', ['owner_id' => $mem->id]) }}"
                               class="px-3 py-1 rounded-lg bg-cyan-100 text-cyan-800 font-bold text-xs hover:bg-cyan-200 transition">
                                {{ $mem->property_inquiries_count }} {{ Str::plural('Enquiry', $mem->property_inquiries_count) }} &rarr;
                            </a>
                        @else
                            <span class="text-slate-400 text-xs">0 enquiries</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-slate-500 text-xs whitespace-nowrap">
                        {{ $mem->created_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}
                    </td>
                    <td class="px-4 py-3.5 text-right space-x-2 whitespace-nowrap">
                        <form action="{{ route('admin.members.toggle-status', $mem) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $mem->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $mem->is_active ? 'Active' : 'Blocked' }}
                            </button>
                        </form>
                        @if(auth()->user()?->hasPermission('can_delete'))
                        <form action="{{ route('admin.members.destroy', $mem) }}" method="POST" class="inline" onsubmit="return confirm('Delete this member account?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white text-xs font-bold transition">Del</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400 text-base">No public users signed up via Join Free yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">{{ $members->links() }}</div>
</div>
@endsection
