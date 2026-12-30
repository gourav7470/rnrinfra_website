@extends('layouts.app')

@section('title', ($property->exists ? 'Edit Listing' : 'Post Property FREE') . ' — RNR Infra')

@push('styles')
<style>
    .rnr-purpose-pill { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 14px 12px; border-radius: 14px; border: 2px solid #e2e8f0; background: #fff; cursor: pointer; transition: all 0.2s ease; }
    .rnr-purpose-pill:hover { border-color: #22d3ee; background: #f0fdfa; }
    .rnr-purpose-pill.is-selected { border-color: #0891b2; background: #ecfeff; box-shadow: 0 8px 20px -6px rgba(8, 145, 178, 0.25); }
    .rnr-owner-amenities-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 0.5rem; }
    @media (min-width: 400px) { .rnr-owner-amenities-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 768px) { .rnr-owner-amenities-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .rnr-owner-amenities-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .rnr-amenity-pill { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border-radius: 12px; border: 1px solid #e2e8f0; background: #f8fafc; font-size: 13px; font-weight: 600; color: #334155; cursor: pointer; min-width: 0; }
    .rnr-amenity-pill span { min-width: 0; overflow-wrap: break-word; }
    .rnr-select-all-pill { display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 10px; border: 1px solid #cbd5e1; background: #f1f5f9; font-size: 12.5px; font-weight: 700; color: #0f172a; cursor: pointer; touch-action: manipulation; }
    .rnr-select-all-pill:hover { background: #ecfeff; border-color: #06b6d4; }
</style>
@endpush

@section('content')
<section class="bg-gradient-to-r from-rnr-navy via-rnr-dark to-rnr-slate text-white py-8 border-b border-white/10">
    <div class="max-w-5xl mx-auto px-4 flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-amber-400/20 text-amber-300 border border-amber-400/40 text-xs font-extrabold uppercase tracking-wider mb-2">
                100% Free Property Listing • Zero Commission
            </span>
            <h1 class="text-2xl sm:text-4xl font-extrabold">
                {{ $property->exists ? 'Edit Your Property Listing' : 'Post / List Your Property for FREE' }}
            </h1>
            <p class="text-slate-300 text-sm sm:text-base mt-1">
                Apni property Rent, Sell (Buy) ya PG ke liye 2 minute me seedha live karein.
            </p>
        </div>
        <a href="{{ route('member.properties.index') }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-sm font-bold border border-white/15 transition">
            My Listings &rarr;
        </a>
    </div>
</section>

<section class="max-w-5xl mx-auto px-4 py-8 sm:py-10">
    @if($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ $property->exists ? route('member.properties.update', $property) : route('member.properties.store') }}"
          method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @if($property->exists) @method('PUT') @endif
        <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;opacity:0;">
            <label>Website <input type="text" name="_hp_website" value="" tabindex="-1" autocomplete="off"></label>
        </div>

        <!-- STEP 1: WHAT DO YOU WANT TO LIST? -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 shadow-sm space-y-5">
            <h2 class="text-lg sm:text-xl font-extrabold text-rnr-dark flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-full bg-cyan-600 text-white text-sm flex items-center justify-center shrink-0">1</span>
                <span>Step 1: Kya List Karna Hai? (Purpose &amp; Property Type)</span>
            </h2>

            @php($curStatus = old('listing_status', $property->listing_status ?: 'for_rent'))
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <label class="rnr-purpose-pill {{ $curStatus === 'for_rent' ? 'is-selected' : '' }}" data-purpose-card="for_rent">
                    <input type="radio" name="listing_status" value="for_rent" class="hidden" {{ $curStatus === 'for_rent' ? 'checked' : '' }}>
                    <span class="text-base font-extrabold text-rnr-dark">Rent / Lease Out</span>
                    <span class="text-xs text-slate-500 mt-1">Flat, Room, House, Shop ya Office kiraye par</span>
                </label>
                <label class="rnr-purpose-pill {{ $curStatus === 'for_sale' ? 'is-selected' : '' }}" data-purpose-card="for_sale">
                    <input type="radio" name="listing_status" value="for_sale" class="hidden" {{ $curStatus === 'for_sale' ? 'checked' : '' }}>
                    <span class="text-base font-extrabold text-rnr-dark">Sell (For Buy)</span>
                    <span class="text-xs text-slate-500 mt-1">Flat, Villa, Plot ya Commercial sale ke liye</span>
                </label>
                <label class="rnr-purpose-pill {{ $curStatus === 'pg' ? 'is-selected' : '' }}" data-purpose-card="pg">
                    <input type="radio" name="listing_status" value="pg" class="hidden" {{ $curStatus === 'pg' ? 'checked' : '' }}>
                    <span class="text-base font-extrabold text-rnr-dark">PG / Paying Guest</span>
                    <span class="text-xs text-slate-500 mt-1">Boys/Girls PG, Single/Sharing Room, Co-living</span>
                </label>
            </div>

            <div class="grid sm:grid-cols-3 gap-4 pt-2">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Property Category *</label>
                    <select name="category" id="ownerCategorySelect" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold outline-none focus:border-cyan-500">
                        <option value="residential" {{ old('category', $property->category) === 'residential' ? 'selected' : '' }}>Residential (Flat / House / Villa)</option>
                        <option value="commercial" {{ old('category', $property->category) === 'commercial' ? 'selected' : '' }}>Commercial (Shop / Office / SCO)</option>
                        <option value="studio" {{ old('category', $property->category) === 'studio' ? 'selected' : '' }}>Studio Suite / Service Apt</option>
                        <option value="pg" {{ old('category', $property->category) === 'pg' ? 'selected' : '' }}>PG / Co-living / Hostel</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Furnishing Status</label>
                    <select name="furnishing" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold outline-none focus:border-cyan-500">
                        @foreach(['Semi-Furnished', 'Fully Furnished', 'Unfurnished', 'Bare Shell'] as $furn)
                            <option value="{{ $furn }}" {{ old('furnishing', $property->furnishing ?: 'Semi-Furnished') === $furn ? 'selected' : '' }}>{{ $furn }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Listed By</label>
                    <select name="listed_by" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold outline-none focus:border-cyan-500">
                        <option value="owner" {{ old('listed_by', $property->listed_by ?: 'owner') === 'owner' ? 'selected' : '' }}>Property Owner (Direct)</option>
                        <option value="agent" {{ old('listed_by', $property->listed_by) === 'agent' ? 'selected' : '' }}>Agent / Broker</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- STEP 2: LOCATION, HEADLINE & PRICE -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 shadow-sm space-y-4">
            <h2 class="text-lg sm:text-xl font-extrabold text-rnr-dark flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-full bg-cyan-600 text-white text-sm flex items-center justify-center shrink-0">2</span>
                <span>Step 2: Location, Title &amp; Rent / Price</span>
            </h2>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">Property Title * <span class="font-normal text-xs text-slate-400">(e.g. 2 BHK Semi-Furnished Flat for Rent in Sector 62 Noida)</span></label>
                <input type="text" name="title" value="{{ old('title', $property->title) }}" required
                       placeholder="Write clear title with BHK/Room & Sector..."
                       class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base focus:border-cyan-500 outline-none">
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">City *</label>
                    <select name="city_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold outline-none focus:border-cyan-500">
                        @foreach($cities as $c)
                            <option value="{{ $c->id }}" {{ old('city_id', $property->city_id) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Sector / Locality *</label>
                    <input type="text" name="locality" value="{{ old('locality', $property->locality) }}" required
                           placeholder="e.g. Sector 62, Golf Course Road"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-cyan-500">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Unit / Room Size</label>
                    <input type="text" name="area_display" value="{{ old('area_display', $property->area_display) }}"
                           placeholder="e.g. 1200 Sq.Ft. or Single / Twin AC"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm outline-none focus:border-cyan-500">
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label id="ownerPriceLabel" class="block text-sm font-bold text-slate-700 mb-1.5">Monthly Rent / Expected Price in ₹ *</label>
                    <input type="text" inputmode="numeric" name="price_numeric" id="ownerPriceNumeric" value="{{ old('price_numeric', $property->price_numeric) }}" required
                           placeholder="e.g. 18000 (Numbers only)"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base font-bold outline-none focus:border-cyan-500">
                    <div id="ownerQuickPriceBtns" class="flex flex-wrap gap-1.5 mt-2">
                        <button type="button" onclick="setOwnerPrice(8000)" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">₹8k</button>
                        <button type="button" onclick="setOwnerPrice(12000)" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">₹12k</button>
                        <button type="button" onclick="setOwnerPrice(18000)" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">₹18k</button>
                        <button type="button" onclick="setOwnerPrice(25000)" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">₹25k</button>
                        <button type="button" onclick="setOwnerPrice(5000000)" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">₹50L</button>
                        <button type="button" onclick="setOwnerPrice(10000000)" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">₹1Cr</button>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">BHK / Room Config Badge <span class="font-normal text-xs text-slate-400">(Optional)</span></label>
                    <input type="text" name="config_badge" value="{{ old('config_badge', $property->config_badge) }}"
                           placeholder="e.g. 2 BHK Semi-Furnished / Single AC PG"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base outline-none focus:border-cyan-500">
                    <input type="hidden" name="price_display" value="">
                </div>
            </div>
        </div>

        <!-- STEP 3: PHOTOS, AMENITIES & CONTACT -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 shadow-sm space-y-5">
            <h2 class="text-lg sm:text-xl font-extrabold text-rnr-dark flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-full bg-cyan-600 text-white text-sm flex items-center justify-center shrink-0">3</span>
                <span>Step 3: Photos, Facilities &amp; Your Contact Number</span>
            </h2>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Cover Photo</label>
                    <input type="file" name="featured_image_file" accept="image/*"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-slate-50">
                    <p class="text-xs text-slate-400 mt-1">Photo nahi hai toh automatic clean cover use ho jayega.</p>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">More Photos (Up to 5)</label>
                    <input type="file" name="gallery_files[]" accept="image/*" multiple
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-slate-50">
                </div>
            </div>

            <div>
                @php($selectedAmenities = old('amenities', $property->amenities ?? []))
                @php($selectedAmenities = is_array($selectedAmenities) ? $selectedAmenities : [])
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                    <div class="flex items-center gap-2">
                        <label class="text-sm font-bold text-slate-700">Facilities &amp; Amenities</label>
                        <span id="ownerAmenitiesCount" class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-cyan-50 text-cyan-800 border border-cyan-200">
                            0 / {{ count($amenitiesPreset) }}
                        </span>
                    </div>
                    <label class="rnr-select-all-pill">
                        <input type="checkbox" id="selectAllOwnerAmenities" class="w-4 h-4 accent-cyan-600">
                        <span>Select All</span>
                    </label>
                </div>
                <div class="rnr-owner-amenities-grid">
                    @foreach($amenitiesPreset as $am)
                    <label class="rnr-amenity-pill">
                        <input type="checkbox" name="amenities[]" value="{{ $am }}" {{ in_array($am, $selectedAmenities, true) ? 'checked' : '' }} class="rnr-owner-amenity w-4 h-4 shrink-0 accent-cyan-600">
                        <span>{{ $am }}</span>
                    </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">Short Description (Optional)</label>
                <textarea name="description" rows="3" placeholder="Near metro station, gated society, family / working professionals welcome, deposit details..."
                          class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-cyan-500">{{ old('description', $property->description) }}</textarea>
            </div>

            <div class="grid sm:grid-cols-2 gap-4 bg-cyan-50/70 border border-cyan-200 rounded-2xl p-4">
                <div>
                    <label class="block text-sm font-bold text-rnr-dark mb-1.5">Your Name *</label>
                    <input type="text" name="contact_name" value="{{ old('contact_name', $property->contact_name) }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold outline-none focus:border-cyan-500">
                </div>
                <div>
                    <label class="block text-sm font-bold text-rnr-dark mb-1.5">WhatsApp / Call Number * <span class="font-normal text-xs text-slate-500">(Buyers/Tenants contact here)</span></label>
                    <input type="tel" name="contact_phone" value="{{ old('contact_phone', $property->contact_phone) }}" required
                           placeholder="10-digit mobile number"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold outline-none focus:border-cyan-500">
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('member.properties.index') }}" class="px-5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm">
                Cancel
            </a>
            <button type="submit" class="px-8 py-4 rounded-2xl bg-gradient-to-r from-cyan-500 to-teal-600 hover:from-cyan-400 hover:to-teal-500 text-white font-extrabold text-base shadow-xl transition">
                {{ $property->exists ? 'Save Listing Changes →' : 'Publish Property FREE →' }}
            </button>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script>
window.setOwnerPrice = function(val) {
    const el = document.getElementById('ownerPriceNumeric');
    if (el) el.value = val;
};
document.querySelectorAll('[data-purpose-card]').forEach(card => {
    card.addEventListener('click', function() {
        document.querySelectorAll('[data-purpose-card]').forEach(c => c.classList.remove('is-selected'));
        this.classList.add('is-selected');
        const radio = this.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
        const val = radio?.value;
        const cat = document.getElementById('ownerCategorySelect');
        const lbl = document.getElementById('ownerPriceLabel');
        if (val === 'pg') {
            if (cat) cat.value = 'pg';
            if (lbl) lbl.textContent = 'Monthly PG Rent per Bed/Room in ₹ *';
        } else if (val === 'for_rent') {
            if (cat && cat.value === 'pg') cat.value = 'residential';
            if (lbl) lbl.textContent = 'Monthly Rent in ₹ *';
        } else {
            if (cat && cat.value === 'pg') cat.value = 'residential';
            if (lbl) lbl.textContent = 'Expected Sale Price in ₹ *';
        }
    });
});
(function () {
    const master = document.getElementById('selectAllOwnerAmenities');
    const countBadge = document.getElementById('ownerAmenitiesCount');
    const boxes = Array.from(document.querySelectorAll('.rnr-owner-amenity'));
    if (!master || !boxes.length) return;

    function syncOwnerAmenities() {
        const checkedCount = boxes.filter(b => b.checked).length;
        master.checked = checkedCount === boxes.length;
        master.indeterminate = checkedCount > 0 && checkedCount < boxes.length;
        if (countBadge) {
            countBadge.textContent = `${checkedCount} / ${boxes.length}`;
        }
    }

    master.addEventListener('change', function () {
        boxes.forEach(b => { b.checked = master.checked; });
        syncOwnerAmenities();
    });

    boxes.forEach(b => b.addEventListener('change', syncOwnerAmenities));
    syncOwnerAmenities();
})();
</script>
@endpush
