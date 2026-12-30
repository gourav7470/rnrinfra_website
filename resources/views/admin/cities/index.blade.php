@extends('admin.layouts.app')

@section('title', 'Cities Manager')
@section('page_title', 'Manage Real Estate Cities')

@section('content')
<div class="grid lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h2 class="font-extrabold text-lg text-[#0d1b2a] mb-4">+ Add New City</h2>
        <form action="{{ route('admin.cities.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-sm">
            @csrf
            @if(\App\Support\Analytics::settings()['location_enabled'])
            @foreach(['country','latitude','longitude'] as $field)
            <label class="block">{{ ucfirst($field) }}<input name="{{ $field }}" value="{{ old($field, $field==='country' ? 'India' : '') }}" class="w-full border rounded px-3 py-2"></label>
            @endforeach
            @endif
            <div>
                <label class="block font-bold text-slate-700 mb-1">City Name *</label>
                <input type="text" name="name" required placeholder="e.g. Ayodhya, Bengaluru" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none focus:border-cyan-500">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">State</label>
                <input type="text" name="state" placeholder="e.g. Uttar Pradesh" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none focus:border-cyan-500">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Short Tagline</label>
                <input type="text" name="tagline" placeholder="e.g. New Growth & Temple Corridor" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none focus:border-cyan-500">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Display Order</label>
                <input type="number" name="sort_order" value="10" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">City Cover Image</label>
                <input type="file" name="image_file" accept="image/*" class="w-full text-sm">
            </div>
            <button type="submit" class="w-full py-3 rounded-xl bg-[#0d1b2a] hover:bg-cyan-600 text-white font-bold text-base transition">Add City</button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200 text-xs">
                    <tr>
                        <th class="px-4 py-3.5">City</th>
                        <th class="px-4 py-3.5">State / Tagline</th>
                        <th class="px-4 py-3.5">Properties</th>
                        <th class="px-4 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($cities as $c)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3.5 flex items-center gap-3">
                            <img src="{{ asset($c->image ?: 'uploads/properties/luxury_highrise_towers.jpg') }}" class="w-14 h-11 object-cover rounded-lg shrink-0" alt="">
                            <div>
                                <div class="font-bold text-[#0d1b2a] text-[15px]">{{ $c->name }}</div>
                                <div class="text-xs text-slate-400">/{{ $c->slug }} &bull; Order: {{ $c->sort_order }}</div>
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-semibold">{{ $c->state }}</div>
                            <div class="text-slate-500 text-xs">{{ $c->tagline }}</div>
                        </td>
                        <td class="px-4 py-3.5 font-extrabold text-cyan-700">{{ $c->properties_count }}</td>
                        <td class="px-4 py-3.5 text-right space-x-2 whitespace-nowrap">
                            <button type="button"
                                    onclick="openEditCityModal('{{ route('admin.cities.update', $c) }}', @js($c->name), @js($c->state ?? ''), @js($c->tagline ?? ''), {{ (int) $c->sort_order }}, @js($c->country ?? 'India'), @js($c->latitude), @js($c->longitude))"
                                    class="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs">
                                Edit
                            </button>
                            @if(auth()->user()?->hasPermission('can_delete'))
                            <form action="{{ route('admin.cities.destroy', $c) }}" method="POST" class="inline" onsubmit="return confirm('Delete city?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white font-bold text-xs transition">Del</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- EDIT CITY MODAL -->
<div id="editCityModal" class="hidden fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 relative">
        <button type="button" onclick="document.getElementById('editCityModal').classList.add('hidden')" class="absolute top-4 right-4 w-8 h-8 rounded-full bg-slate-100 text-slate-600 font-bold">&times;</button>
        <h3 class="text-lg font-extrabold text-[#0d1b2a] mb-4">Edit City</h3>
        <form id="editCityForm" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-sm">
            @csrf @method('PUT')
            @if(\App\Support\Analytics::settings()['location_enabled'])
            @foreach(['country','latitude','longitude'] as $field)
            <label class="block">{{ ucfirst($field) }}<input name="{{ $field }}" id="ec-{{ $field }}" class="w-full border rounded px-3 py-2"></label>
            @endforeach
            @endif
            <div>
                <label class="block font-bold text-slate-700 mb-1">City Name *</label>
                <input type="text" name="name" id="ecName" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none focus:border-cyan-500">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">State</label>
                <input type="text" name="state" id="ecState" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none focus:border-cyan-500">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Tagline</label>
                <input type="text" name="tagline" id="ecTagline" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none focus:border-cyan-500">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Display Order</label>
                <input type="number" name="sort_order" id="ecOrder" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Replace Cover Image (Optional)</label>
                <input type="file" name="image_file" accept="image/*" class="w-full text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('editCityModal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl bg-slate-100 font-bold">Cancel</button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#0d1b2a] hover:bg-cyan-600 text-white font-bold">Update City</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditCityModal(url, name, state, tagline, order, country, latitude, longitude) {
    for (const [key,value] of Object.entries({country,latitude,longitude})) {
        const input = document.getElementById('ec-'+key); if(input) input.value = value ?? '';
    }
    document.getElementById('editCityForm').action = url;
    document.getElementById('ecName').value = name;
    document.getElementById('ecState').value = state;
    document.getElementById('ecTagline').value = tagline;
    document.getElementById('ecOrder').value = order;
    document.getElementById('editCityModal').classList.remove('hidden');
}
</script>
@endsection
