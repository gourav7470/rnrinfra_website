@extends('layouts.app')

@section('title', ($siteSettings['site_name'] ?? 'RNR Infra') . ' — Verified Commercial & Luxury Properties Across India')

@section('content')
@php
    $heroImg = asset($siteSettings['hero_banner_image'] ?? 'uploads/brand/home_hero_banner.jpg');
@endphp

<!-- 1. CRISP ARCHITECTURAL HERO & SMART KEYWORD + TYPE SEARCH -->
<style>
#heroSection,
#heroSection *:not(input):not(textarea) {
    cursor: default;
    -webkit-user-select: none;
    user-select: none;
    caret-color: transparent;
}
#heroSection [data-select-wrap],
#heroSection [data-select-wrap] *,
#heroSection select,
#heroSection button,
#heroSection a,
#heroSection #heroAutocompleteBox a,
#heroSection #heroAutocompleteBox a * {
    cursor: pointer !important;
}
#heroSection input#heroKeywordInput {
    cursor: text !important;
    -webkit-user-select: text;
    user-select: text;
    caret-color: #0d1b2a;
}
/* Clean multi-device Hero Search responsiveness (Mobile 1-col, Tablet 2-col grid, Laptop/PC pill row) */
@media (min-width: 640px) and (max-width: 1023px) {
    #heroSearchForm {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        border-radius: 1.25rem;
        padding: 0.75rem;
        gap: 0.5rem;
    }
    #heroSearchKeywordWrap {
        grid-column: span 2 / span 2;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
    }
    #heroSearchSubmitBtn {
        border-radius: 0.75rem;
    }
}
@media (min-width: 1024px) {
    #heroSearchForm {
        display: flex;
        flex-direction: row;
        align-items: center;
        border-radius: 9999px;
    }
    .rnr-hero-select-field {
        width: 11rem;
        border-right: 1px solid #e2e8f0;
    }
    #heroSearchKeywordWrap {
        border-right: 1px solid #e2e8f0;
    }
    #heroSearchSubmitBtn {
        border-radius: 9999px;
    }
}
</style>
<section id="heroSection" class="relative z-10 bg-rnr-navy overflow-x-clip min-h-[410px] md:min-h-[540px] flex items-center">
    <div class="absolute inset-0 overflow-hidden">
        <img src="{{ $heroImg }}" alt="RNR Infra Luxury Real Estate" class="rnr-hero-kenburns w-full h-full object-cover object-center opacity-100" decoding="async" fetchpriority="high">
        <div class="absolute inset-0 bg-gradient-to-b from-black/50 via-black/25 to-rnr-navy/85"></div>
        <div class="pointer-events-none absolute -top-20 -left-16 w-72 h-72 rounded-full bg-cyan-400/20 blur-3xl rnr-orb-float"></div>
        <div class="pointer-events-none absolute -bottom-24 right-6 w-80 h-80 rounded-full bg-amber-400/15 blur-3xl rnr-orb-float" style="animation-delay: -3s;"></div>
    </div>

    <div class="relative z-10 w-full max-w-6xl mx-auto px-3.5 sm:px-4 pt-12 pb-16 md:pt-20 md:pb-24 text-center">
        <p class="inline-block px-4 sm:px-5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/25 text-[11px] sm:text-sm md:text-[15px] font-semibold uppercase tracking-[0.16em] sm:tracking-[0.22em] text-cyan-200 mb-3.5 sm:mb-4 shadow-lg rnr-animate-in">
            {{ ($siteSettings['hero_subtitle'] ?? null) ?: 'FIND THE BEST PROPERTIES HERE!' }}
        </p>
        <h1 class="text-[28px] sm:text-5xl md:text-[56px] font-extrabold text-white tracking-tight leading-tight mb-6 sm:mb-8 drop-shadow-[0_4px_20px_rgba(0,0,0,0.75)] rnr-animate-in break-words">
            {{ $siteSettings['hero_title'] ?? 'Your Trusted Real Estate Partner' }}
        </h1>

        <!-- HOUSING.COM / 99ACRES STYLE PILL SEARCH BAR -->
        <div class="max-w-5xl mx-auto rnr-animate-in" style="animation-delay: 0.1s;">
            <!-- Main Floating Search Form -->
            <form action="{{ route('properties.index') }}" method="GET" id="heroSearchForm"
                  class="bg-white/95 backdrop-blur-md rounded-2xl p-2 sm:p-2.5 shadow-[0_25px_65px_-12px_rgba(0,188,212,0.38)] border border-white flex flex-col items-stretch gap-1.5 sm:gap-2 text-left relative">
                <input type="hidden" name="min_price" id="heroMinPrice" value="">
                <input type="hidden" name="max_price" id="heroMaxPrice" value="">

                <!-- City Select -->
                <div data-select-wrap class="rnr-hero-select-field px-3 py-2.5 flex items-center gap-2 shrink-0">
                    <svg class="w-4 h-4 text-rnr-teal shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <select name="city" id="heroCitySelect" class="w-full text-sm sm:text-[15px] font-semibold text-slate-800 bg-transparent outline-none cursor-pointer">
                        <option value="">All Cities</option>
                        @foreach($cities as $c)
                            <option value="{{ $c->slug }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Property Type Select (Keyword + Type Filter) -->
                <div data-select-wrap class="rnr-hero-select-field px-3 py-2.5 flex items-center gap-2 shrink-0">
                    <svg class="w-4 h-4 text-rnr-teal shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                    <select name="category" id="heroTypeSelect" class="w-full text-sm sm:text-[15px] font-semibold text-slate-800 bg-transparent outline-none cursor-pointer">
                        <option value="">All Types</option>
                        <option value="commercial">Commercial</option>
                        <option value="residential">Residential</option>
                        <option value="studio">Studio Suites</option>
                    </select>
                </div>

                <!-- Keyword + Autocomplete -->
                <div id="heroSearchKeywordWrap" class="flex-1 px-3 py-2.5 flex items-center gap-2 min-w-0">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" name="keyword" id="heroKeywordInput" autocomplete="off"
                           placeholder="Search Project, Builder, Retail, Office or Sector..."
                           class="w-full text-sm sm:text-[15px] text-slate-800 placeholder:text-slate-400 bg-transparent outline-none">
                </div>

                <!-- Budget Dropdown -->
                <div data-select-wrap class="px-3 py-2.5 flex items-center gap-2 shrink-0" style="min-width: 10.5rem;">
                    <span class="text-rnr-teal font-extrabold text-base">₹</span>
                    <select id="heroBudgetSelect" onchange="syncHeroBudget(this)" class="w-full text-sm sm:text-[15px] font-semibold text-slate-800 bg-transparent outline-none cursor-pointer">
                        <option value="">Budget</option>
                        <option value="0-5000000">Under ₹50 Lac</option>
                        <option value="5000000-10000000">₹50 Lac - ₹1 Cr</option>
                        <option value="10000000-30000000">₹1 Cr - ₹3 Cr</option>
                        <option value="30000000-50000000">₹3 Cr - ₹5 Cr</option>
                        <option value="50000000-0">Above ₹5 Cr</option>
                    </select>
                </div>

                <!-- Search CTA -->
                <button type="submit" id="heroSearchSubmitBtn" class="rnr-btn-shine px-7 py-3.5 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-600 hover:from-cyan-400 hover:to-teal-500 text-white font-bold text-sm sm:text-base shadow-lg shadow-cyan-500/35 transition inline-flex items-center justify-center gap-2 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <span>Search</span>
                </button>

                <!-- Instant Autocomplete Dropdown (only opens when typing a keyword) -->
                <div id="heroAutocompleteBox" style="max-height: 20rem; overflow-y: auto;"
                     class="hidden absolute left-0 right-0 top-full mt-2 bg-white rounded-2xl shadow-2xl border border-slate-200 z-50 text-left"></div>
            </form>
        </div>
    </div>
</section>

<!-- 2. MAGICBRICKS STYLE CURATED COLLECTIONS STRIP -->
<section class="max-w-7xl mx-auto px-3.5 sm:px-4 -mt-6 sm:-mt-8 relative z-20 mb-12 sm:mb-14 rnr-scroll-pop">
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3.5">
        <a href="{{ route('properties.commercial') }}" class="rnr-collection-card min-w-0 bg-white rounded-2xl p-3 sm:p-4 border border-slate-200 shadow-lg hover:border-cyan-400 flex items-center gap-2.5 sm:gap-3.5 group">
            <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-cyan-50 text-rnr-teal flex items-center justify-center shrink-0 group-hover:bg-cyan-500 group-hover:text-white transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M9 8h1"/><path d="M9 12h1"/><path d="M9 16h1"/><path d="M14 8h1"/><path d="M14 12h1"/><path d="M14 16h1"/><path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/></svg>
            </span>
            <div class="min-w-0">
                <div class="font-bold text-[13.5px] sm:text-[15px] text-rnr-dark leading-snug">High-Yield Commercial</div>
                <div class="text-[11px] sm:text-xs text-slate-500 truncate">Retail &amp; Malls &bull; {{ $commercialCount }} Projects</div>
            </div>
        </a>

        <a href="{{ route('properties.residential') }}" class="rnr-collection-card min-w-0 bg-white rounded-2xl p-3 sm:p-4 border border-slate-200 shadow-lg hover:border-amber-400 flex items-center gap-2.5 sm:gap-3.5 group">
            <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 group-hover:bg-amber-500 group-hover:text-white transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            </span>
            <div class="min-w-0">
                <div class="font-bold text-[13.5px] sm:text-[15px] text-rnr-dark leading-snug">Luxury Homes</div>
                <div class="text-[11px] sm:text-xs text-slate-500 truncate">Condos &amp; Floors &bull; {{ $residentialCount }} Projects</div>
            </div>
        </a>

        <a href="{{ route('properties.studio') }}" class="rnr-collection-card min-w-0 bg-white rounded-2xl p-3 sm:p-4 border border-slate-200 shadow-lg hover:border-indigo-400 flex items-center gap-2.5 sm:gap-3.5 group">
            <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 group-hover:bg-indigo-600 group-hover:text-white transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            </span>
            <div class="min-w-0">
                <div class="font-bold text-[13.5px] sm:text-[15px] text-rnr-dark leading-snug">Studio Suites</div>
                <div class="text-[11px] sm:text-xs text-slate-500 truncate">Serviced ROI &bull; {{ $studioCount }} Projects</div>
            </div>
        </a>

        <a href="{{ route('properties.index', ['status' => 'ready_to_move']) }}" class="rnr-collection-card min-w-0 bg-white rounded-2xl p-3 sm:p-4 border border-slate-200 shadow-lg hover:border-emerald-400 flex items-center gap-2.5 sm:gap-3.5 group">
            <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 group-hover:bg-emerald-600 group-hover:text-white transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            </span>
            <div class="min-w-0">
                <div class="font-bold text-[13.5px] sm:text-[15px] text-rnr-dark leading-snug">Ready to Move</div>
                <div class="text-[11px] sm:text-xs text-slate-500 truncate">Immediate Possession</div>
            </div>
        </a>

        <a href="{{ route('properties.index', ['max_price' => 10000000]) }}" class="rnr-collection-card min-w-0 col-span-2 sm:col-span-1 bg-white rounded-2xl p-3 sm:p-4 border border-slate-200 shadow-lg hover:border-rose-400 flex items-center gap-2.5 sm:gap-3.5 group">
            <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0 group-hover:bg-rose-600 group-hover:text-white transition">
                <span class="font-extrabold text-base">₹</span>
            </span>
            <div class="min-w-0">
                <div class="font-bold text-[13.5px] sm:text-[15px] text-rnr-dark leading-snug">Under ₹1 Crore</div>
                <div class="text-[11px] sm:text-xs text-slate-500 truncate">High-Growth Entry Picks</div>
            </div>
        </a>
    </div>
</section>

<!-- 3. 99ACRES STYLE "EXPLORE TOP CITIES" -->
<section class="max-w-7xl mx-auto px-3.5 sm:px-4 mb-14 sm:mb-16 rnr-scroll-pop">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 sm:gap-4 mb-6 sm:mb-7">
        <div>
            <span class="text-sm font-bold uppercase tracking-widest text-rnr-teal">Growth Corridors</span>
            <h2 class="text-2xl sm:text-4xl font-extrabold text-rnr-dark mt-1">Explore Real Estate in Top Cities</h2>
        </div>
        <a href="{{ route('properties.index') }}" class="text-base font-bold text-rnr-teal hover:text-rnr-dark inline-flex items-center gap-1 transition">
            View All {{ $totalCount }} Properties &rarr;
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
        @foreach($cities as $city)
        <a href="{{ route('properties.city', $city->slug) }}" class="rnr-city-card group relative h-44 sm:h-52 rounded-2xl overflow-hidden shadow-md border border-slate-200 block">
            <img src="{{ asset($city->image ?: 'uploads/properties/luxury_highrise_towers.jpg') }}" alt="{{ $city->name }}" class="w-full h-full object-cover group-hover:scale-110 transition duration-500" loading="lazy" decoding="async">
            <div class="rnr-shimmer"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-rnr-navy/95 via-rnr-navy/35 to-transparent"></div>
            <div class="absolute bottom-3.5 left-3.5 right-3.5 sm:bottom-4 sm:left-4 sm:right-4 text-white">
                <div class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-cyan-300">{{ $city->properties_count }} Projects</div>
                <h3 class="text-lg sm:text-xl font-extrabold leading-tight group-hover:text-cyan-300 transition">{{ $city->name }}</h3>
                <p class="text-[11px] sm:text-xs text-slate-300 line-clamp-1 mt-0.5">{{ $city->tagline }}</p>
            </div>
        </a>
        @endforeach
    </div>
</section>

<!-- 4. FEATURED ANIMATED PROPERTY PORTFOLIO -->
<section class="max-w-7xl mx-auto px-3.5 sm:px-4 mb-14 sm:mb-16 rnr-scroll-pop">
    <div class="text-center mb-7 sm:mb-8">
        <span class="inline-block bg-cyan-50 text-rnr-teal font-bold text-xs uppercase tracking-[2px] px-4 py-1.5 rounded-full border border-cyan-200 mb-3 shadow-sm">
            Exclusive Portfolio
        </span>
        <h2 class="text-2xl sm:text-4xl font-extrabold text-rnr-dark mb-2">Featured Commercial &amp; Luxury Projects</h2>
        <p class="text-[15px] sm:text-[17px] text-slate-500 max-w-2xl mx-auto">Curated projects backed by RNR Infra's 40-point builder &amp; legal due diligence process.</p>
    </div>

    <!-- Animated Filter Bar -->
    <div class="flex flex-wrap justify-center gap-1.5 sm:gap-2 mb-8 sm:mb-9 bg-slate-100 p-1.5 rounded-2xl sm:rounded-full max-w-full sm:max-w-fit mx-auto border border-slate-200">
        <button onclick="filterPortfolio('all', this)" class="pf-tab-btn px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full text-xs sm:text-[15px] font-bold bg-rnr-dark text-white shadow transition">All Featured</button>
        <button onclick="filterPortfolio('commercial', this)" class="pf-tab-btn px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full text-xs sm:text-[15px] font-semibold text-slate-600 hover:text-rnr-dark transition">Commercial</button>
        <button onclick="filterPortfolio('residential', this)" class="pf-tab-btn px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full text-xs sm:text-[15px] font-semibold text-slate-600 hover:text-rnr-dark transition">Residential</button>
        <button onclick="filterPortfolio('studio', this)" class="pf-tab-btn px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full text-xs sm:text-[15px] font-semibold text-slate-600 hover:text-rnr-dark transition">Studio Suites</button>
        <button onclick="filterPortfolio('noida', this)" class="pf-tab-btn px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full text-xs sm:text-[15px] font-semibold text-slate-600 hover:text-rnr-dark transition">Noida</button>
        <button onclick="filterPortfolio('gurugram', this)" class="pf-tab-btn px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full text-xs sm:text-[15px] font-semibold text-slate-600 hover:text-rnr-dark transition">Gurugram</button>
    </div>

    <!-- 3-Column Property Grid -->
    <div id="portfolioGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
        @foreach($featuredProperties as $property)
            @include('partials.property-card', ['property' => $property])
        @endforeach
    </div>

    <div class="text-center mt-10">
        <a href="{{ route('properties.index') }}" class="rnr-btn-shine inline-flex items-center gap-2 px-8 py-3.5 rounded-xl bg-rnr-dark hover:bg-gradient-to-r hover:from-teal-700 hover:to-cyan-500 text-white font-bold text-base shadow-xl shadow-cyan-500/20 transition hover:-translate-y-0.5">
            Explore Full Portfolio ({{ $totalCount }} Projects) &rarr;
        </a>
    </div>
</section>

<!-- 5. TOP DEVELOPERS & INSTITUTIONAL TRUST BAND -->
<section class="relative overflow-hidden bg-gradient-to-br from-rnr-navy via-rnr-dark to-rnr-slate text-white py-16 mb-16 rnr-scroll-pop">
    <div class="pointer-events-none absolute -top-24 -right-16 w-80 h-80 rounded-full bg-cyan-500/15 blur-3xl rnr-orb-float"></div>
    <div class="pointer-events-none absolute -bottom-24 -left-16 w-80 h-80 rounded-full bg-amber-400/10 blur-3xl rnr-orb-float" style="animation-delay: -4s;"></div>
    <div class="relative z-10 max-w-7xl mx-auto px-4">
        <div class="grid lg:grid-cols-2 gap-8 lg:gap-10 items-center">
            <div class="min-w-0">
                <span class="inline-block text-sm font-bold uppercase tracking-widest text-cyan-400 mb-2">Institutional Vetting</span>
                <h2 class="text-2xl sm:text-4xl font-extrabold mb-4">Why Discerning Investors Choose RNR Infra</h2>
                <p class="text-slate-200 text-[16.5px] leading-relaxed mb-6">
                    Every project passes our 40-point title, escrow, and rental sustainability audit—giving you direct builder inventory with zero brokerage and full post-sale advisory.
                </p>
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-white/5 backdrop-blur-sm border border-white/15 rounded-xl p-4 hover:border-cyan-400/60 hover:bg-white/10 hover:-translate-y-1 transition">
                        <div class="text-2xl font-extrabold text-cyan-400">₹2,500+ Cr</div>
                        <div class="text-sm text-slate-200 mt-0.5">Real Estate Assets Advised</div>
                    </div>
                    <div class="bg-white/5 backdrop-blur-sm border border-white/15 rounded-xl p-4 hover:border-amber-400/60 hover:bg-white/10 hover:-translate-y-1 transition">
                        <div class="text-2xl font-extrabold text-amber-400">100% Vetted</div>
                        <div class="text-sm text-slate-200 mt-0.5">Clear Title Guarantee</div>
                    </div>
                    <div class="bg-white/5 backdrop-blur-sm border border-white/15 rounded-xl p-4 hover:border-emerald-400/60 hover:bg-white/10 hover:-translate-y-1 transition">
                        <div class="text-2xl font-extrabold text-emerald-400">8% – 12%</div>
                        <div class="text-sm text-slate-200 mt-0.5">Target Commercial Yields</div>
                    </div>
                    <div class="bg-white/5 backdrop-blur-sm border border-white/15 rounded-xl p-4 hover:border-cyan-400/60 hover:bg-white/10 hover:-translate-y-1 transition">
                        <div class="text-2xl font-extrabold text-white">Zero Fee</div>
                        <div class="text-sm text-slate-200 mt-0.5">Direct Builder Allotments</div>
                    </div>
                </div>
            </div>

            <div class="min-w-0 bg-white/5 backdrop-blur-md border border-white/15 rounded-2xl p-5 sm:p-6 shadow-2xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-lg text-white">Filter by Tier-1 Developer</h3>
                    <a href="{{ route('page.diligence') }}" class="text-sm text-cyan-400 hover:underline font-semibold">Our Vetting Process &rarr;</a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($builders as $b)
                    <a href="{{ route('properties.index', ['builder' => $b->builder_name]) }}" class="bg-rnr-navy/80 hover:bg-cyan-500/20 border border-white/10 hover:border-cyan-400 hover:-translate-y-0.5 rounded-xl p-3.5 transition group">
                        <div class="font-bold text-sm sm:text-[15px] text-white group-hover:text-cyan-300 truncate">{{ $b->builder_name }}</div>
                        <div class="text-xs text-slate-400 mt-0.5">{{ $b->project_count }} {{ Str::plural('Project', $b->project_count) }}</div>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 6. LATEST MARKET INSIGHTS (BLOGS) -->
@if($latestPosts->count() > 0)
<section class="max-w-7xl mx-auto px-4 mb-16 rnr-scroll-pop">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-7">
        <div>
            <span class="text-sm font-bold uppercase tracking-widest text-rnr-teal">Knowledge Centre</span>
            <h2 class="text-3xl sm:text-4xl font-extrabold text-rnr-dark mt-1">Latest Real Estate Insights</h2>
        </div>
        <a href="{{ route('blog.index') }}" class="text-base font-bold text-rnr-teal hover:text-rnr-dark">Read All Articles &rarr;</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($latestPosts as $post)
        <article class="rnr-card bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col shadow-sm">
            <a href="{{ route('blog.show', $post->slug) }}" class="relative h-48 overflow-hidden block bg-slate-100">
                <img src="{{ asset($post->featured_image ?: 'uploads/blog/blog-01.jpg') }}" alt="{{ $post->title }}" class="rnr-card-img w-full h-full object-cover" loading="lazy" decoding="async">
                <div class="rnr-shimmer"></div>
            </a>
            <div class="p-5 flex flex-col flex-1">
                <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                    <span class="font-bold text-rnr-teal uppercase">{{ $post->category }}</span>
                    <span>{{ $post->published_at?->format('M d, Y') }}</span>
                </div>
                <h3 class="font-bold text-lg text-rnr-dark leading-snug mb-2 line-clamp-2 hover:text-rnr-teal transition">
                    <a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a>
                </h3>
                <p class="text-[15px] text-slate-600 line-clamp-2 mb-4 flex-1 leading-relaxed">{{ $post->excerpt }}</p>
                <a href="{{ route('blog.show', $post->slug) }}" class="text-sm font-bold text-rnr-dark hover:text-cyan-600 transition">Read Research Note &rarr;</a>
            </div>
        </article>
        @endforeach
    </div>
</section>
@endif

@push('scripts')
<script>
function syncHeroBudget(sel) {
    const val = sel.value;
    const minEl = document.getElementById('heroMinPrice');
    const maxEl = document.getElementById('heroMaxPrice');
    if (!val) {
        minEl.value = '';
        maxEl.value = '';
        return;
    }
    const [min, max] = val.split('-');
    minEl.value = min && min !== '0' ? min : '';
    maxEl.value = max && max !== '0' ? max : '';
}

// Clean search submission without empty query noise
document.getElementById('heroSearchForm')?.addEventListener('submit', function() {
    this.querySelectorAll('input[type="hidden"], input[type="text"], select').forEach(el => {
        if (!el.value) el.disabled = true;
    });
});

// Live AJAX Search Autocomplete supporting Keyword + Type + City + Budget
(function() {
    const inp = document.getElementById('heroKeywordInput');
    const typeSel = document.getElementById('heroTypeSelect');
    const citySel = document.getElementById('heroCitySelect');
    const budgetSel = document.getElementById('heroBudgetSelect');
    const minEl = document.getElementById('heroMinPrice');
    const maxEl = document.getElementById('heroMaxPrice');
    const box = document.getElementById('heroAutocompleteBox');
    const heroSection = document.getElementById('heroSection');
    let timer;
    let controller;
    if (!inp || !box) return;

    function setDropdownOpen(open) {
        box.classList.toggle('hidden', !open);
        if (heroSection) {
            heroSection.classList.toggle('z-30', open);
            heroSection.classList.toggle('z-10', !open);
        }
    }

    function esc(str) {
        return String(str ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));
    }

    function activeFilterParams() {
        const q = inp.value.trim();
        const city = citySel ? citySel.value : '';
        const category = typeSel ? typeSel.value : '';
        const minPrice = minEl ? minEl.value : '';
        const maxPrice = maxEl ? maxEl.value : '';
        return { q, city, category, minPrice, maxPrice };
    }

    function shouldSuggest(p) {
        return p.q.length >= 2;
    }

    function buildBrowseUrl(p) {
        const qp = new URLSearchParams();
        if (p.city) qp.set('city', p.city);
        if (p.category) qp.set('category', p.category);
        if (p.q) qp.set('keyword', p.q);
        if (p.minPrice) qp.set('min_price', p.minPrice);
        if (p.maxPrice) qp.set('max_price', p.maxPrice);
        const s = qp.toString();
        return `{{ route('properties.index') }}${s ? '?' + s : ''}`;
    }

    function runSuggest(immediate = false) {
        clearTimeout(timer);
        const p = activeFilterParams();
        if (!shouldSuggest(p)) {
            if (controller) controller.abort();
            setDropdownOpen(false);
            return;
        }

        const apiParams = new URLSearchParams();
        if (p.q) apiParams.set('q', p.q);
        if (p.category) apiParams.set('category', p.category);
        if (p.city) apiParams.set('city', p.city);
        if (p.minPrice) apiParams.set('min_price', p.minPrice);
        if (p.maxPrice) apiParams.set('max_price', p.maxPrice);

        const exec = async () => {
            if (controller) controller.abort();
            controller = new AbortController();
            try {
                const res = await fetch(`{{ route('properties.autocomplete') }}?${apiParams.toString()}`, {
                    signal: controller.signal
                });
                const items = await res.json();
                const browseUrl = buildBrowseUrl(p);
                if (!items.length) {
                    box.innerHTML = `
                        <div class="px-5 py-5 text-center">
                            <div class="text-sm font-bold text-rnr-dark">No matching properties found</div>
                            <p class="text-xs text-slate-500 mt-1">Try searching a different project, locality, builder, or adjust your selected filters.</p>
                        </div>`;
                    setDropdownOpen(true);
                    return;
                }
                box.innerHTML = items.map(it => `
                    <a href="${esc(it.url)}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-cyan-50 border-b border-slate-100 transition">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-rnr-dark truncate">${esc(it.title)}</div>
                            <div class="text-xs text-slate-500 mt-0.5">${esc([it.category, it.city, it.locality].filter(Boolean).join(' • '))}</div>
                        </div>
                        <span class="text-sm font-extrabold text-rnr-teal shrink-0">${esc(it.price)}</span>
                    </a>
                `).join('') + `
                    <a href="${esc(browseUrl)}" class="block px-4 py-2.5 bg-slate-50 hover:bg-cyan-50 text-xs font-bold text-rnr-teal text-center transition">
                        View All Matching Results &rarr;
                    </a>`;
                setDropdownOpen(true);
            } catch (err) {
                if (err.name !== 'AbortError') setDropdownOpen(false);
            }
        };

        if (immediate) exec();
        else timer = setTimeout(exec, 200);
    }

    inp.addEventListener('input', () => runSuggest(false));
    inp.addEventListener('focus', () => { if (shouldSuggest(activeFilterParams())) runSuggest(true); });
    typeSel?.addEventListener('change', () => { if (shouldSuggest(activeFilterParams()) && !box.classList.contains('hidden')) runSuggest(true); });
    citySel?.addEventListener('change', () => { if (shouldSuggest(activeFilterParams()) && !box.classList.contains('hidden')) runSuggest(true); });
    budgetSel?.addEventListener('change', () => {
        syncHeroBudget(budgetSel);
        if (shouldSuggest(activeFilterParams()) && !box.classList.contains('hidden')) runSuggest(true);
    });

    document.addEventListener('click', e => {
        if (!e.target.closest('#heroSearchForm')) setDropdownOpen(false);
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') setDropdownOpen(false);
    });
})();

// Portfolio Tab Filtering
function filterPortfolio(filter, btn) {
    document.querySelectorAll('.pf-tab-btn').forEach(b => {
        b.classList.remove('bg-rnr-dark', 'text-white', 'font-bold', 'shadow');
        b.classList.add('text-slate-600', 'font-semibold');
    });
    btn.classList.add('bg-rnr-dark', 'text-white', 'font-bold', 'shadow');
    btn.classList.remove('text-slate-600', 'font-semibold');

    document.querySelectorAll('#portfolioGrid > article').forEach(card => {
        const cat = card.getAttribute('data-category');
        const city = card.getAttribute('data-city');
        const studio = card.getAttribute('data-studio');
        const show = filter === 'all' || cat === filter || city === filter || (filter === 'studio' && studio === '1');
        card.style.display = show ? 'flex' : 'none';
    });
}
</script>
@endpush
@endsection
