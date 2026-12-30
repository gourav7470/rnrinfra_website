@extends('layouts.app')

@section('title', ($activeCity ? $activeCity->name . ' Properties' : 'Verified Properties') . ' — RNR Infra')

@section('content')
<style>
#propertiesBannerSection *:not(input):not(textarea),
#propertiesFilterForm *:not(input):not(textarea) {
    cursor: default;
    -webkit-user-select: none;
    user-select: none;
    caret-color: transparent;
}
#propertiesBannerSection a,
#propertiesFilterForm select,
#propertiesFilterForm button,
#propertiesFilterForm a {
    cursor: pointer !important;
}
#propertiesFilterForm input[type="text"] {
    cursor: text !important;
    -webkit-user-select: text;
    user-select: text;
    caret-color: #0d1b2a;
}
</style>
<!-- COMPACT HEADER BANNER -->
<section id="propertiesBannerSection" class="bg-gradient-to-r from-rnr-navy via-rnr-dark to-rnr-slate text-white py-7 sm:py-10 border-b border-white/10">
    <div class="max-w-7xl mx-auto px-3.5 sm:px-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="text-xs sm:text-sm font-bold uppercase tracking-widest text-cyan-400 mb-1">
                RNR Portfolio &bull; {{ $properties->total() }} {{ Str::plural('Result', $properties->total()) }}
            </div>
            <h1 class="text-2xl sm:text-4xl font-extrabold break-words">
                @if($purpose === 'buy') Buy @elseif($purpose === 'rent') Rental @elseif($purpose === 'pg') PG / Co-living @endif
                @if($category && $category !== 'pg') {{ ucfirst($category) }} @endif
                Properties
                @if($activeCity) in {{ $activeCity->name }} @else Across India @endif
            </h1>
            @if($keyword)
                <p class="text-sm text-slate-300 mt-1">Showing results matching: <strong class="text-white">"{{ $keyword }}"</strong></p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach(['' => 'All', 'buy' => 'Buy', 'rent' => 'Rent', 'pg' => 'PG / Co-living'] as $pKey => $pLbl)
                <a href="{{ route('properties.index', array_merge(request()->except('page', 'purpose'), $pKey !== '' ? ['purpose' => $pKey] : [])) }}"
                   style="{{ $purpose === $pKey ? 'background: #fbbf24; color: #09121d; border-color: #fcd34d;' : 'background: rgba(255,255,255,0.1); color: #f8fafc; border-color: rgba(255,255,255,0.22);' }}"
                   class="px-3.5 py-1.5 rounded-full text-sm font-bold border transition hover:opacity-90">
                    {{ $pLbl }}
                </a>
            @endforeach
            @foreach($cities as $c)
                <a href="{{ route('properties.index', array_merge(request()->except('page'), ['city' => $c->slug])) }}"
                   style="{{ $citySlug === $c->slug ? 'background: #06b6d4; color: #09121d; border-color: #22d3ee;' : 'background: rgba(255,255,255,0.06); color: #e2e8f0; border-color: rgba(255,255,255,0.18);' }}"
                   class="px-4 py-1.5 rounded-full text-sm font-bold border transition hover:opacity-90">
                    {{ $c->name }}
                </a>
            @endforeach
            <a href="{{ route('properties.index') }}" style="background: rgba(255,255,255,0.08); color: #e2e8f0; border-color: rgba(255,255,255,0.16);" class="px-4 py-1.5 rounded-full text-sm font-semibold border hover:opacity-90">Reset All</a>
        </div>
    </div>
</section>

<!-- 99ACRES / HOUSING TWO-COLUMN FILTER + LISTING GRID -->
<section class="max-w-7xl mx-auto px-3.5 sm:px-4 py-7 sm:py-10">
    <div class="grid lg:grid-cols-12 gap-6 sm:gap-8 items-start">

        <!-- LEFT STICKY FILTER SIDEBAR -->
        <aside class="lg:col-span-3 min-w-0 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm lg:sticky lg:top-24">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <h2 class="font-bold text-lg text-rnr-dark">Filter Properties</h2>
                <a href="{{ route('properties.index') }}" class="text-sm font-semibold text-rnr-teal hover:underline">Clear</a>
            </div>

            <form id="propertiesFilterForm" action="{{ route('properties.index') }}" method="GET" class="space-y-4 text-sm">
                @if(\App\Support\Analytics::settings()['location_enabled'])
                <details class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <summary class="font-bold text-sm text-[#0d1b2a] cursor-pointer">More Location, Sector &amp; Size Filters</summary>
                    <div class="space-y-3 mt-3 pt-2 border-t border-slate-200">
                        @foreach(['country'=>'Country','state'=>'State','locality'=>'Locality','sector'=>'Sector','sub_type'=>'Property Subtype','possession_status'=>'Possession Status','min_area'=>'Minimum Sq.Ft','max_area'=>'Maximum Sq.Ft'] as $key=>$label)
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">{{ $label }}</label>
                            <input name="{{ $key }}" value="{{ request($key) }}" placeholder="{{ $label }}..." class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-sm focus:border-cyan-500 outline-none" type="text">
                        </div>
                        @endforeach
                    </div>
                </details>
                @endif
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Search Keyword</label>
                    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Project, Builder, Commercial, Sector..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-cyan-500 outline-none">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">City</label>
                    <select name="city" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-cyan-500 outline-none">
                        <option value="">All Cities</option>
                        @foreach($cities as $c)
                            <option value="{{ $c->slug }}" {{ $citySlug === $c->slug ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Looking To (Buy / Rent / PG)</label>
                    <select name="purpose" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-cyan-500 outline-none">
                        <option value="">All (Buy, Rent &amp; PG)</option>
                        <option value="buy" {{ $purpose === 'buy' ? 'selected' : '' }}>Buy Property</option>
                        <option value="rent" {{ $purpose === 'rent' ? 'selected' : '' }}>Rent / Lease Property</option>
                        <option value="pg" {{ $purpose === 'pg' ? 'selected' : '' }}>PG / Paying Guest / Co-living</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Property Type</label>
                    <select name="category" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-cyan-500 outline-none">
                        <option value="">All Property Types</option>
                        <option value="commercial" {{ $category === 'commercial' ? 'selected' : '' }}>Commercial Retail &amp; Office</option>
                        <option value="residential" {{ $category === 'residential' ? 'selected' : '' }}>Residential Luxury Homes</option>
                        <option value="studio" {{ $category === 'studio' ? 'selected' : '' }}>Studio Suites</option>
                        <option value="pg" {{ $category === 'pg' ? 'selected' : '' }}>PG / Hostel / Co-living</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Listing Status</label>
                    <select name="status" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-cyan-500 outline-none">
                        <option value="">All Statuses</option>
                        <option value="for_sale" {{ $status === 'for_sale' ? 'selected' : '' }}>For Sale</option>
                        <option value="for_rent" {{ $status === 'for_rent' ? 'selected' : '' }}>For Rent</option>
                        <option value="pg" {{ $status === 'pg' ? 'selected' : '' }}>PG / Paying Guest</option>
                        <option value="new_launch" {{ $status === 'new_launch' ? 'selected' : '' }}>New Launch</option>
                        <option value="ready_to_move" {{ $status === 'ready_to_move' ? 'selected' : '' }}>Ready to Move</option>
                        <option value="for_lease" {{ $status === 'for_lease' ? 'selected' : '' }}>Pre-Leased / Lease</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Developer / Builder</label>
                    <select name="builder" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-cyan-500 outline-none">
                        <option value="">All Tier-1 Builders</option>
                        @foreach($builders as $b)
                            <option value="{{ $b }}" {{ $builder === $b ? 'selected' : '' }}>{{ $b }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Min Budget</label>
                        <select name="min_price" class="w-full px-2.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white outline-none">
                            <option value="">No Min</option>
                            <option value="3000000" {{ (int) $minPrice === 3000000 ? 'selected' : '' }}>₹30 Lac+</option>
                            <option value="5000000" {{ (int) $minPrice === 5000000 ? 'selected' : '' }}>₹50 Lac+</option>
                            <option value="10000000" {{ (int) $minPrice === 10000000 ? 'selected' : '' }}>₹1 Cr+</option>
                            <option value="30000000" {{ (int) $minPrice === 30000000 ? 'selected' : '' }}>₹3 Cr+</option>
                            <option value="50000000" {{ (int) $minPrice === 50000000 ? 'selected' : '' }}>₹5 Cr+</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Max Budget</label>
                        <select name="max_price" class="w-full px-2.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white outline-none">
                            <option value="">No Max</option>
                            <option value="5000000" {{ (int) $maxPrice === 5000000 ? 'selected' : '' }}>₹50 Lac</option>
                            <option value="10000000" {{ (int) $maxPrice === 10000000 ? 'selected' : '' }}>₹1 Cr</option>
                            <option value="30000000" {{ (int) $maxPrice === 30000000 ? 'selected' : '' }}>₹3 Cr</option>
                            <option value="50000000" {{ (int) $maxPrice === 50000000 ? 'selected' : '' }}>₹5 Cr</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Sort Results</label>
                    <select name="sort" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white outline-none">
                        <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Newest Added</option>
                        <option value="popularity" {{ $sort === 'popularity' ? 'selected' : '' }}>Most Popular</option>
                        <option value="featured" {{ $sort === 'featured' ? 'selected' : '' }}>Featured First</option>
                        <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                        <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                    </select>
                </div>

                <div class="text-xs text-slate-400 pt-1">
                    Results update automatically as you type or select filters.
                </div>
            </form>
        </aside>

        <!-- RIGHT PROPERTIES GRID -->
        <div id="propertiesResultsArea" class="lg:col-span-9 min-w-0">
            @if($properties->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    @foreach($properties as $property)
                        @include('partials.property-card', ['property' => $property])
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $properties->links() }}
                </div>
            @else
                <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-12 text-center shadow-sm">
                    <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-cyan-50 border border-cyan-200 text-rnr-teal flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </div>
                    <h2 data-rnr-no-results class="text-xl sm:text-2xl font-extrabold text-rnr-dark mb-2">No Properties Match Your Selected Filters</h2>
                    <p class="text-sm sm:text-[15px] text-slate-500 max-w-lg mx-auto mb-6 leading-relaxed">
                        We currently don't have an active listing matching this exact combination of city, property type, or budget. Try adjusting your filters, or request a callback for upcoming verified inventory.
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ route('properties.index') }}" class="px-5 py-2.5 rounded-xl bg-rnr-dark hover:bg-cyan-600 text-white text-sm font-bold transition shadow">
                            Reset All Filters
                        </a>
                        <button type="button" onclick="openCallbackModal(null, 'Custom Property Requirement', @js($activeCity?->name ?? ''))"
                                class="px-5 py-2.5 rounded-xl bg-cyan-50 hover:bg-cyan-100 text-rnr-teal border border-cyan-200 text-sm font-bold transition">
                            Request Expert Callback
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

@push('scripts')
@include('partials.auto-filter-script', [
    'formId' => 'propertiesFilterForm',
    'targets' => ['propertiesBannerSection', 'propertiesResultsArea'],
    'loadingTarget' => 'propertiesResultsArea',
    'debounceMs' => 250,
])
@endpush
@endsection
