@extends('admin.layouts.app')

@section('title', 'Properties Manager')
@section('page_title', 'All Properties (' . $properties->total() . ')')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-sm">
    <form id="adminPropertiesFilterForm" action="{{ route('admin.properties.index') }}" method="GET" class="grid sm:grid-cols-4 gap-3 text-sm">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search title, builder, type, sector..."
               class="px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none focus:border-cyan-500">
        <select name="city_id" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white outline-none">
            <option value="">All Cities</option>
            @foreach($cities as $c)
                <option value="{{ $c->id }}" {{ request('city_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="category" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white outline-none">
            <option value="">All Property Types</option>
            <option value="commercial" {{ request('category') === 'commercial' ? 'selected' : '' }}>Commercial</option>
            <option value="residential" {{ request('category') === 'residential' ? 'selected' : '' }}>Residential</option>
            <option value="studio" {{ request('category') === 'studio' ? 'selected' : '' }}>Studio Suites</option>
        </select>
        <div class="flex gap-2">
            <a href="{{ route('admin.properties.index') }}" class="flex-1 text-center px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Reset</a>
            <a href="{{ route('admin.properties.create') }}" class="flex-1 text-center px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">+ Add</a>
        </div>
    </form>
</div>

<div id="adminPropertiesResults" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200 text-xs">
                <tr>
                    <th class="px-4 py-3.5">Property</th>
                    <th class="px-4 py-3.5">City / Type</th>
                    <th class="px-4 py-3.5">Price (Display / Numeric)</th>
                    <th class="px-4 py-3.5">Featured / Live Status</th>
                    <th class="px-4 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($properties as $prop)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3.5 flex items-center gap-3">
                        <img src="{{ asset($prop->featured_image ?: 'uploads/properties/luxury_highrise_towers.jpg') }}" class="w-16 h-12 object-cover rounded-lg border border-slate-200 shrink-0" alt="">
                        <div>
                            <div class="font-bold text-[#0d1b2a] text-[15px]">{{ $prop->title }}</div>
                            <div class="text-slate-500 text-xs">{{ $prop->builder_name }} &bull; {{ $prop->locality }}</div>
                        </div>
                    </td>
                    <td class="px-4 py-3.5">
                        <div class="font-bold">{{ $prop->city?->name }}</div>
                        <span class="inline-block text-xs uppercase font-bold px-2.5 py-0.5 rounded bg-cyan-50 text-cyan-700 mt-0.5">{{ $prop->category }}</span>
                    </td>
                    <td class="px-4 py-3.5">
                        <div class="font-extrabold text-[#0d1b2a]">{{ $prop->price_display }}</div>
                        <div class="text-slate-400 text-xs">Filter val: {{ $prop->price_numeric ? number_format($prop->price_numeric) : 'Not set' }}</div>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <form action="{{ route('admin.properties.toggle-featured', $prop) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-3 py-1 rounded-lg font-bold text-xs {{ $prop->is_featured ? 'bg-amber-100 text-amber-800 hover:bg-amber-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}" title="Click to toggle Featured">
                                {{ $prop->is_featured ? '★ Featured' : 'Standard' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.properties.toggle-active', $prop) }}" method="POST" class="inline ml-1">
                            @csrf
                            <button type="submit" class="px-3 py-1 rounded-lg text-xs font-bold {{ $prop->is_active ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-rose-100 text-rose-700 hover:bg-rose-200' }}" title="Click to toggle Live / Draft">
                                {{ $prop->is_active ? 'Live' : 'Draft' }}
                            </button>
                        </form>
                    </td>
                    <td class="px-4 py-3.5 text-right space-x-2 whitespace-nowrap">
                        <a href="{{ route('properties.show', $prop->slug) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold text-slate-700 text-xs">View</a>
                        <a href="{{ route('admin.properties.edit', $prop) }}" class="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs">Edit</a>
                        @if(auth()->user()?->hasPermission('can_delete'))
                        <form action="{{ route('admin.properties.destroy', $prop) }}" method="POST" class="inline" onsubmit="return confirm('Delete this property permanently?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white font-bold text-xs transition">Del</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500 text-base">No properties matched your search filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">{{ $properties->links() }}</div>
</div>

@include('partials.auto-filter-script', [
    'formId' => 'adminPropertiesFilterForm',
    'targets' => ['adminHeaderPageTitle', 'adminPropertiesResults'],
    'loadingTarget' => 'adminPropertiesResults',
    'debounceMs' => 250,
])
@endsection
