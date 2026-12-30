@extends('admin.layouts.app')

@section('title', 'Properties Manager')
@section('page_title', 'All Properties (' . $properties->total() . ')')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-sm">
    <form id="adminPropertiesFilterForm" action="{{ route('admin.properties.index') }}" method="GET" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 text-sm">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search title, builder, phone, sector..."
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
            <option value="pg" {{ request('category') === 'pg' ? 'selected' : '' }}>PG / Co-living</option>
        </select>
        <select name="listed_by" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white outline-none">
            <option value="">All Sources (Admin &amp; Customer)</option>
            <option value="owner" {{ request('listed_by') === 'owner' ? 'selected' : '' }}>Customer Free Listings (Owner)</option>
            <option value="builder" {{ request('listed_by') === 'builder' ? 'selected' : '' }}>Admin / Builder Projects</option>
        </select>
        <div class="flex gap-2">
            <a href="{{ route('admin.properties.index') }}" class="flex-1 text-center px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Reset</a>
            <a href="{{ route('admin.properties.create') }}" class="flex-1 text-center px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">+ Add</a>
        </div>
    </form>
</div>

<div id="adminToggleFlash" class="hidden mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-sm font-bold flex items-center justify-between gap-2 shadow-sm">
    <span id="adminToggleFlashText"></span>
    <button type="button" onclick="this.parentElement.classList.add('hidden')" class="text-emerald-700 hover:text-emerald-950 font-bold px-2">&times;</button>
</div>

<div id="adminPropertiesResults" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <!-- MOBILE CARD LIST (Easy tap targets without horizontal table scrolling) -->
    <div class="md:hidden divide-y divide-slate-100">
        @forelse($properties as $prop)
        <div class="p-4 space-y-3">
            <div class="flex items-start gap-3">
                <img src="{{ asset($prop->featured_image ?: 'uploads/properties/luxury_highrise_towers.webp') }}" class="w-16 h-14 object-cover rounded-xl border border-slate-200 shrink-0" alt="">
                <div class="min-w-0 flex-1">
                    <div class="font-bold text-[#0d1b2a] text-[15px] leading-snug">{{ $prop->title }}</div>
                    <div class="text-slate-500 text-xs mt-0.5">{{ $prop->city?->name }} &bull; {{ ucfirst($prop->category) }}</div>
                    <div class="font-extrabold text-[#0d1b2a] text-sm mt-1">{{ $prop->price_display }}</div>
                    <a href="{{ route('admin.inquiries.index', ['property_id' => $prop->id]) }}"
                       class="inline-block mt-1 px-2 py-0.5 rounded-full text-[11px] font-bold {{ ($prop->inquiries_count ?? 0) > 0 ? 'bg-cyan-100 text-cyan-800' : 'bg-slate-100 text-slate-500' }}">
                        Enquiries: {{ $prop->inquiries_count ?? 0 }} &rarr;
                    </a>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form action="{{ route('admin.properties.toggle-featured', $prop) }}" method="POST"
                      class="inline" data-rnr-toggle="featured" data-prop-id="{{ $prop->id }}">
                    @csrf
                    <button type="submit" style="touch-action: manipulation;"
                            class="px-3.5 py-2 rounded-lg font-bold text-xs transition {{ $prop->is_featured ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                        {{ $prop->is_featured ? '★ Featured' : 'Standard' }}
                    </button>
                </form>

                <form action="{{ route('admin.properties.toggle-active', $prop) }}" method="POST"
                      class="inline" data-rnr-toggle="active" data-prop-id="{{ $prop->id }}">
                    @csrf
                    <button type="submit" style="touch-action: manipulation;"
                            class="px-3.5 py-2 rounded-lg font-bold text-xs transition {{ $prop->is_active ? 'bg-emerald-100 text-emerald-700 border border-emerald-200' : 'bg-rose-100 text-rose-700 border border-rose-200' }}">
                        {{ $prop->is_active ? 'Live' : 'Draft' }}
                    </button>
                </form>

                <div class="flex items-center gap-2 ml-auto">
                    <a href="{{ route('properties.show', $prop->slug) }}" target="_blank" class="px-3 py-2 rounded-lg bg-slate-100 font-bold text-slate-700 text-xs">View</a>
                    <a href="{{ route('admin.properties.edit', $prop) }}" class="px-3 py-2 rounded-lg bg-cyan-600 text-white font-bold text-xs">Edit</a>
                    @if(auth()->user()?->hasPermission('can_delete'))
                    <form action="{{ route('admin.properties.destroy', $prop) }}" method="POST" class="inline" onsubmit="return confirm('Delete this property permanently?')">
                        @csrf @method('DELETE')
                        <button type="submit" style="touch-action: manipulation;" class="px-3 py-2 rounded-lg bg-rose-50 text-rose-600 font-bold text-xs">Del</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="px-4 py-10 text-center text-slate-500 text-base">No properties matched your search filter.</div>
        @endforelse
    </div>

    <!-- DESKTOP TABLE VIEW -->
    <div class="hidden md:block overflow-x-auto">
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
                        <img src="{{ asset($prop->featured_image ?: 'uploads/properties/luxury_highrise_towers.webp') }}" class="w-16 h-12 object-cover rounded-lg border border-slate-200 shrink-0" alt="">
                        <div>
                            <div class="font-bold text-[#0d1b2a] text-[15px]">
                                {{ $prop->title }}
                                @if($prop->listed_by === 'owner' || $prop->listed_by === 'agent' || $prop->user_id)
                                    <span class="ml-1 inline-block px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Customer Free</span>
                                @endif
                            </div>
                            <div class="text-slate-500 text-xs">
                                {{ $prop->contact_name ?: $prop->builder_name }}
                                @if($prop->contact_phone) &bull; {{ $prop->contact_phone }} @endif
                                &bull; {{ $prop->locality }}
                            </div>
                            <a href="{{ route('admin.inquiries.index', ['property_id' => $prop->id]) }}"
                               class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ ($prop->inquiries_count ?? 0) > 0 ? 'bg-cyan-100 text-cyan-800 hover:bg-cyan-200' : 'bg-slate-100 text-slate-500' }} transition">
                                Enquiries: {{ $prop->inquiries_count ?? 0 }} &rarr;
                            </a>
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
                        <form action="{{ route('admin.properties.toggle-featured', $prop) }}" method="POST"
                              class="inline" data-rnr-toggle="featured" data-prop-id="{{ $prop->id }}">
                            @csrf
                            <button type="submit" style="touch-action: manipulation;"
                                    class="px-3 py-1 rounded-lg font-bold text-xs {{ $prop->is_featured ? 'bg-amber-100 text-amber-800 hover:bg-amber-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                {{ $prop->is_featured ? '★ Featured' : 'Standard' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.properties.toggle-active', $prop) }}" method="POST"
                              class="inline ml-1" data-rnr-toggle="active" data-prop-id="{{ $prop->id }}">
                            @csrf
                            <button type="submit" style="touch-action: manipulation;"
                                    class="px-3 py-1 rounded-lg text-xs font-bold {{ $prop->is_active ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-rose-100 text-rose-700 hover:bg-rose-200' }}">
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
                            <button type="submit" style="touch-action: manipulation;" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white font-bold text-xs transition">Del</button>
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

<script>
window.addEventListener('pageshow', function (e) {
    if (e.persisted) window.location.reload();
});

document.addEventListener('submit', async function (e) {
    const form = e.target;
    if (!form || !form.matches || !form.matches('form[data-rnr-toggle]')) return;
    e.preventDefault();

    const kind = form.getAttribute('data-rnr-toggle');
    const propId = form.getAttribute('data-prop-id');
    const btn = form.querySelector('button[type="submit"]');
    const tokenInput = form.querySelector('input[name="_token"]');
    if (!btn || btn.dataset.busy === '1') return;

    const matchingButtons = document.querySelectorAll(
        `form[data-rnr-toggle="${kind}"][data-prop-id="${propId}"] button[type="submit"]`
    );
    matchingButtons.forEach(b => {
        b.dataset.busy = '1';
        b.disabled = true;
        b.style.opacity = '0.6';
    });

    try {
        const res = await fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': tokenInput ? tokenInput.value : '',
            },
        });
        if (!res.ok) {
            form.submit();
            return;
        }
        const data = await res.json();
        if (!data || data.ok !== true) {
            form.submit();
            return;
        }

        if (kind === 'featured') {
            const featured = Boolean(data.is_featured);
            matchingButtons.forEach(b => {
                b.textContent = featured ? '★ Featured' : 'Standard';
                b.classList.toggle('bg-amber-100', featured);
                b.classList.toggle('text-amber-800', featured);
                b.classList.toggle('border-amber-200', featured);
                b.classList.toggle('bg-slate-100', !featured);
                b.classList.toggle('text-slate-600', !featured);
                b.classList.toggle('border-slate-200', !featured);
            });
        } else if (kind === 'active') {
            const active = Boolean(data.is_active);
            matchingButtons.forEach(b => {
                b.textContent = active ? 'Live' : 'Draft';
                b.classList.toggle('bg-emerald-100', active);
                b.classList.toggle('text-emerald-700', active);
                b.classList.toggle('border-emerald-200', active);
                b.classList.toggle('bg-rose-100', !active);
                b.classList.toggle('text-rose-700', !active);
                b.classList.toggle('border-rose-200', !active);
            });
        }

        const flash = document.getElementById('adminToggleFlash');
        const flashText = document.getElementById('adminToggleFlashText');
        if (flash && flashText && data.message) {
            flashText.textContent = '✓ ' + data.message;
            flash.classList.remove('hidden');
        }
    } catch (err) {
        form.submit();
    } finally {
        matchingButtons.forEach(b => {
            b.dataset.busy = '0';
            b.disabled = false;
            b.style.opacity = '1';
        });
    }
});
</script>
@endsection
