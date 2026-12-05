@extends('admin.layouts.app')

@section('title', 'Admin & Staff Permissions')
@section('page_title', 'Admin & Staff Permissions (' . $members->total() . ')')

@section('content')
<!-- KPI Summary Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <div class="text-xs font-bold uppercase text-slate-400">Total Team</div>
        <div class="text-2xl font-extrabold text-[#0d1b2a] mt-1">{{ $counts['total'] }}</div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <div class="text-xs font-bold uppercase text-slate-400">Full Admins</div>
        <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $counts['admins'] }}</div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <div class="text-xs font-bold uppercase text-slate-400">Staff Members</div>
        <div class="text-2xl font-extrabold text-cyan-700 mt-1">{{ $counts['staff'] }}</div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <div class="text-xs font-bold uppercase text-slate-400">Active Accounts</div>
        <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $counts['active'] }}</div>
    </div>
</div>

<!-- Live Auto-Filter Bar -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-sm">
    <form id="adminStaffFilterForm" action="{{ route('admin.staff.index') }}" method="GET" class="grid sm:grid-cols-4 gap-3 text-sm">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, email, phone, role..."
               class="px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none focus:border-cyan-500">
        <select name="role" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white outline-none">
            <option value="">All Roles</option>
            <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin (Full Access)</option>
            <option value="staff" {{ request('role') === 'staff' ? 'selected' : '' }}>Staff (Custom Permissions)</option>
        </select>
        <select name="status" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white outline-none">
            <option value="">All Statuses</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Disabled Only</option>
        </select>
        <div class="flex gap-2">
            <a href="{{ route('admin.staff.index') }}" class="flex-1 text-center px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Reset</a>
            <a href="{{ route('admin.staff.create') }}" class="flex-1 text-center px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold whitespace-nowrap">+ Add Member</a>
        </div>
    </form>
</div>

<!-- Team Directory Table -->
<div id="adminStaffResults" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200 text-xs">
                <tr>
                    <th class="px-4 py-3.5">Team Member</th>
                    <th class="px-4 py-3.5">Role</th>
                    <th class="px-4 py-3.5">Granted Permissions</th>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-4 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($members as $m)
                @php
                    $isMe = $m->id === auth()->id();
                    $isAdminRole = $m->role === 'admin' || ($m->is_admin && $m->role !== 'staff');
                    $perms = $m->permissions ?? [];
                @endphp
                <tr class="hover:bg-slate-50 align-top">
                    <td class="px-4 py-3.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-[#0d1b2a] text-[15px]">{{ $m->name }}</span>
                            @if($isMe)
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700">You</span>
                            @endif
                        </div>
                        <div class="text-slate-600 text-xs mt-0.5">{{ $m->email }}</div>
                        @if($m->designation || $m->phone)
                            <div class="text-slate-400 text-xs mt-0.5">
                                {{ $m->designation }}@if($m->designation && $m->phone) &bull; @endif{{ $m->phone }}
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        @if($isAdminRole)
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-[#09121d] text-amber-300">
                                ★ Admin
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-cyan-50 text-cyan-800 border border-cyan-200">
                                Staff
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 max-w-md">
                        @if($isAdminRole)
                            <span class="inline-block text-xs font-bold px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Full Access (All Modules &amp; Actions)
                            </span>
                        @elseif(count($perms) > 0)
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($perms as $permKey)
                                    @if(isset($allPermissions[$permKey]))
                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-md {{ ($allPermissions[$permKey]['group'] ?? '') === 'actions' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                            {{ $allPermissions[$permKey]['label'] }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <span class="text-xs font-semibold text-rose-600">No permissions assigned</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        @if($isMe)
                            <span class="inline-block px-3 py-1 rounded-lg text-xs font-bold bg-emerald-100 text-emerald-700">Active</span>
                        @else
                            <form action="{{ route('admin.staff.toggle-status', $m) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1 rounded-lg text-xs font-bold transition {{ $m->is_active ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-rose-100 text-rose-700 hover:bg-rose-200' }}"
                                        title="Click to toggle Active / Disabled">
                                    {{ $m->is_active ? 'Active' : 'Disabled' }}
                                </button>
                            </form>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-right space-x-2 whitespace-nowrap">
                        <a href="{{ route('admin.staff.edit', $m) }}" class="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs">
                            Edit &amp; Permissions
                        </a>
                        @if(!$isMe && auth()->user()?->hasPermission('can_delete'))
                            <form action="{{ route('admin.staff.destroy', $m) }}" method="POST" class="inline" onsubmit="return confirm('Remove this Admin/Staff account permanently?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white font-bold text-xs transition">Del</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-4 py-10 text-center text-slate-500 text-base">
                        No Admin or Staff members matched your filter.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">{{ $members->links() }}</div>
</div>

@include('partials.auto-filter-script', [
    'formId' => 'adminStaffFilterForm',
    'targets' => ['adminHeaderPageTitle', 'adminStaffResults'],
    'loadingTarget' => 'adminStaffResults',
    'debounceMs' => 250,
])
@endsection
