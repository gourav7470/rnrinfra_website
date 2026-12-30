@extends('layouts.app')

@section('title', $property->title . ' — RNR Infra')
@section('meta_description', $property->short_description)

@section('content')
@php
    $rawPhone = $property->contact_phone ?: ($siteSettings['whatsapp_number'] ?? '917011830509');
    $waNumber = preg_replace('/\D+/', '', $rawPhone);
    if (strlen($waNumber) === 10) {
        $waNumber = '91' . $waNumber;
    }
    $callPhone = $property->contact_phone ?: ($siteSettings['calling_phone'] ?? '+91 7011830509');
    $galleryUrls = $property->images->pluck('image_path')->map(fn($p) => asset($p))->values();
    if ($galleryUrls->isEmpty()) {
        $galleryUrls = collect([asset($property->featured_image ?: 'uploads/properties/luxury_highrise_towers.webp')]);
    }
@endphp

<!-- BREADCRUMB -->
<div class="bg-white border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-3.5 sm:px-4 py-3 text-xs sm:text-sm text-slate-500 flex items-center gap-2 min-w-0 overflow-hidden">
        <a href="{{ route('home') }}" class="hover:text-rnr-teal shrink-0">Home</a>
        <span class="shrink-0">/</span>
        <a href="{{ route('properties.city', $property->city?->slug ?? 'noida') }}" class="hover:text-rnr-teal shrink-0">{{ $property->city?->name }}</a>
        <span class="shrink-0">/</span>
        <span class="font-semibold text-rnr-dark truncate min-w-0 flex-1">{{ $property->title }}</span>
    </div>
</div>

<section class="max-w-7xl mx-auto px-3.5 sm:px-4 py-6 sm:py-8">
    <div class="grid lg:grid-cols-12 gap-6 lg:gap-8 items-start">

        <!-- LEFT 8 COLUMNS: GALLERY, SPECS, HIGHLIGHTS, AMENITIES, DISTANCES -->
        <div class="lg:col-span-8 min-w-0 space-y-6 sm:space-y-7">

            <!-- Header Card -->
            <div class="border-b border-slate-200 pb-5">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="bg-cyan-50 text-rnr-teal border border-cyan-200 text-xs font-bold uppercase tracking-wider px-3.5 py-1 rounded-full">
                        {{ $property->sub_type ?: $property->category_label }}
                    </span>
                    <span class="bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold px-3.5 py-1 rounded-full">
                        {{ $property->possession_status }}
                    </span>
                    @if($property->furnishing)
                    <span class="bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold px-3.5 py-1 rounded-full">
                        {{ $property->furnishing }}
                    </span>
                    @endif
                    @if($property->listed_by === 'owner')
                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold px-3.5 py-1 rounded-full">
                        Owner Direct • Zero Brokerage
                    </span>
                    @endif
                </div>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-rnr-dark leading-tight mb-2 break-words">{{ $property->title }}</h1>
                <p class="text-sm sm:text-base text-slate-600 flex items-start gap-1.5 break-words">
                    <svg class="w-4 h-4 text-amber-500 shrink-0 mt-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span>{{ $property->locality }} @if($property->pincode) &mdash; {{ $property->pincode }} @endif</span>
                </p>
            </div>

            <!-- Interactive Main Photo + Thumbnails Gallery (Housing.com style) -->
            <div class="space-y-3">
                <div class="relative h-60 sm:h-[420px] rounded-2xl overflow-hidden shadow-xl bg-slate-900 border border-slate-200">
                    <img id="mainGalleryImg" src="{{ $galleryUrls->first() }}" alt="{{ $property->title }}" class="w-full h-full object-cover transition duration-300" decoding="async" fetchpriority="high">
                    <span class="absolute top-4 left-4 bg-rnr-dark/85 text-white text-xs font-bold uppercase tracking-wider px-3 py-1.5 rounded-lg backdrop-blur">
                        {{ $property->city?->name }} Prime
                    </span>
                    <span class="absolute top-4 right-4 bg-emerald-600 text-white text-xs font-bold px-3 py-1.5 rounded-lg shadow">
                        {{ $property->listing_status_label }}
                    </span>
                </div>
                @if($galleryUrls->count() > 1)
                <div class="flex gap-3 overflow-x-auto pb-1">
                    @foreach($galleryUrls as $i => $url)
                    <button type="button" onclick="document.getElementById('mainGalleryImg').src='{{ $url }}'"
                            class="w-24 h-16 rounded-xl overflow-hidden border-2 border-transparent hover:border-cyan-500 focus:border-cyan-500 shrink-0 shadow-sm transition">
                        <img src="{{ $url }}" alt="View {{ $i+1 }}" class="w-full h-full object-cover" loading="lazy" decoding="async">
                    </button>
                    @endforeach
                </div>
                @endif
            </div>

            @if($property->videos->count() > 0)
            <!-- Property Videos Showcase -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-7 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between gap-2 mb-5">
                    <h2 class="text-xl sm:text-2xl font-extrabold text-rnr-dark pl-3.5 border-l-4 border-cyan-500">
                        Project Walkthrough &amp; Videos ({{ $property->videos->count() }})
                    </h2>
                    <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-cyan-50 text-rnr-teal border border-cyan-200">
                        HD Video Tour
                    </span>
                </div>
                <div class="grid {{ $property->videos->count() > 1 ? 'sm:grid-cols-2' : 'grid-cols-1' }} gap-4">
                    @foreach($property->videos as $vid)
                        @php $embedUrl = $vid->video_type === 'youtube' ? $vid->youtubeEmbedUrl() : null; @endphp
                        <div class="rounded-2xl overflow-hidden border border-slate-200 bg-slate-950 shadow-md">
                            @if($embedUrl)
                                <div class="aspect-video w-full">
                                    <iframe src="{{ $embedUrl }}" title="{{ $vid->title ?: $property->title }}" class="w-full h-full" allowfullscreen loading="lazy"></iframe>
                                </div>
                            @else
                                <video src="{{ $vid->playbackUrl() }}" controls playsinline preload="metadata" class="w-full aspect-video bg-slate-950"></video>
                            @endif
                            @if($vid->title)
                                <div class="px-4 py-2.5 bg-rnr-navy text-white text-sm font-semibold truncate border-t border-white/10">
                                    {{ $vid->title }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Quick Summary Specs Grid -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-7 shadow-sm hover:shadow-md transition">
                <h2 class="text-lg sm:text-2xl font-extrabold text-rnr-dark mb-4 sm:mb-5 pl-3 sm:pl-3.5 border-l-4 border-cyan-500">Quick Property Overview</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
                    <div class="min-w-0 overflow-hidden bg-slate-50 rounded-xl p-3 sm:p-4 border border-slate-100 hover:border-cyan-200 transition">
                        <div class="text-[11px] sm:text-[13px] font-bold uppercase tracking-wide text-slate-500">Starting Price</div>
                        <div class="text-base sm:text-xl font-extrabold text-rnr-teal mt-1 break-words">{{ $property->price_display }}</div>
                    </div>
                    <div class="min-w-0 overflow-hidden bg-slate-50 rounded-xl p-3 sm:p-4 border border-slate-100 hover:border-cyan-200 transition">
                        <div class="text-[11px] sm:text-[13px] font-bold uppercase tracking-wide text-slate-500">Builder / Developer</div>
                        <div class="text-[15px] sm:text-[17px] font-bold text-rnr-dark mt-1 break-words">{{ $property->builder_name ?: 'Tier-1 Developer' }}</div>
                    </div>
                    <div class="min-w-0 overflow-hidden bg-slate-50 rounded-xl p-3 sm:p-4 border border-slate-100 hover:border-cyan-200 transition">
                        <div class="text-[11px] sm:text-[13px] font-bold uppercase tracking-wide text-slate-500">Category</div>
                        <div class="text-[15px] sm:text-[17px] font-bold text-rnr-dark mt-1 break-words">{{ $property->category_label }}</div>
                    </div>
                    <div class="min-w-0 overflow-hidden bg-slate-50 rounded-xl p-3 sm:p-4 border border-slate-100 hover:border-cyan-200 transition">
                        <div class="text-[11px] sm:text-[13px] font-bold uppercase tracking-wide text-slate-500">Unit Sizes</div>
                        <div class="text-[15px] sm:text-[17px] font-bold text-rnr-dark mt-1 break-words">{{ $property->area_display ?: 'On Request' }}</div>
                    </div>
                    <div class="min-w-0 overflow-hidden bg-slate-50 rounded-xl p-3 sm:p-4 border border-slate-100 hover:border-cyan-200 transition">
                        <div class="text-[11px] sm:text-[13px] font-bold uppercase tracking-wide text-slate-500">Possession Status</div>
                        <div class="text-[15px] sm:text-[17px] font-bold text-rnr-dark mt-1 break-words">{{ $property->possession_status }}</div>
                    </div>
                    <div class="col-span-2 sm:col-span-1 min-w-0 overflow-hidden bg-slate-50 rounded-xl p-3 sm:p-4 border border-slate-100 hover:border-cyan-200 transition">
                        <div class="text-[11px] sm:text-[13px] font-bold uppercase tracking-wide text-slate-500">RERA Number</div>
                        <div class="text-[14.5px] sm:text-[17px] font-bold text-emerald-700 mt-1 break-all sm:break-words">{{ $property->rera_number ?: 'Direct Desk' }}</div>
                    </div>
                </div>
            </div>

            <!-- Project Description -->
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 shadow-sm hover:shadow-md transition">
                <h2 class="text-lg sm:text-2xl font-extrabold text-rnr-dark mb-4 pl-3 sm:pl-3.5 border-l-4 border-cyan-500">Project Overview &amp; Investment Rationale</h2>
                <div class="text-[16.5px] sm:text-lg text-slate-700 leading-[1.85] space-y-3 whitespace-pre-line break-words">
                    {{ $property->description }}
                </div>
            </div>

            <!-- Key Highlights -->
            @if(!empty($property->highlights))
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 shadow-sm hover:shadow-md transition">
                <h2 class="text-lg sm:text-2xl font-extrabold text-rnr-dark mb-4 pl-3 sm:pl-3.5 border-l-4 border-cyan-500">Key Investment Highlights</h2>
                <div class="grid sm:grid-cols-2 gap-3.5">
                    @foreach($property->highlights as $hl)
                    <div class="min-w-0 flex items-start gap-3 bg-slate-50 rounded-xl p-3.5 sm:p-4 border border-slate-100 hover:border-cyan-300 hover:bg-cyan-50/40 transition text-[15px] sm:text-base font-medium text-slate-700 leading-relaxed break-words">
                        <svg class="w-5 h-5 text-cyan-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                        <span class="min-w-0">{{ $hl }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Amenities Grid -->
            @if(!empty($property->amenities))
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 shadow-sm hover:shadow-md transition">
                <h2 class="text-lg sm:text-2xl font-extrabold text-rnr-dark mb-4 pl-3 sm:pl-3.5 border-l-4 border-cyan-500">Amenities &amp; Specifications</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 sm:gap-3.5">
                    @foreach($property->amenities as $am)
                    <div class="min-w-0 flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-cyan-400 hover:-translate-y-0.5 hover:shadow-md transition bg-white shadow-sm">
                        <span class="w-9 h-9 rounded-lg bg-cyan-50 text-rnr-teal flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </span>
                        <span class="min-w-0 text-sm sm:text-[15px] font-bold text-rnr-dark leading-snug break-words">{{ $am }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Location Connectivity -->
            @if(!empty($property->location_distances))
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 shadow-sm hover:shadow-md transition">
                <h2 class="text-lg sm:text-2xl font-extrabold text-rnr-dark mb-4 pl-3 sm:pl-3.5 border-l-4 border-cyan-500">Location &amp; Connectivity</h2>
                <ul class="grid sm:grid-cols-2 gap-3.5 text-[15px] sm:text-base font-medium text-slate-700">
                    @foreach($property->location_distances as $dist)
                    <li class="min-w-0 flex items-center gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-100 hover:border-cyan-300 transition break-words">
                        <span class="w-2.5 h-2.5 rounded-full bg-cyan-500 shadow-[0_0_8px_rgba(0,188,212,0.65)] shrink-0"></span>
                        <span class="min-w-0">{{ $dist }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>

        <!-- RIGHT 4 COLUMNS: STICKY LEAD & VIP BOOKING CARD -->
        <aside class="lg:col-span-4 min-w-0 lg:sticky lg:top-24">
            <div class="bg-gradient-to-br from-rnr-navy via-rnr-dark to-rnr-slate text-white rounded-2xl p-5 sm:p-6 shadow-2xl border border-cyan-500/30">
                <span class="inline-block bg-cyan-500/15 text-cyan-300 border border-cyan-500/35 text-[10px] font-bold uppercase tracking-widest px-3 py-1 rounded-full mb-3">
                    {{ $property->listed_by === 'owner' ? 'Owner Direct Listing' : 'Verified Direct Allotment' }}
                </span>
                <h3 class="text-xl font-extrabold mb-1">{{ in_array($property->listing_status, ['for_rent', 'pg'], true) ? 'Schedule Visit & Connect' : 'Book Site Visit & Price Sheet' }}</h3>
                <p class="text-sm text-slate-300 mb-4">{{ $property->contact_name ? 'Contact: '.$property->contact_name.' • Zero brokerage charges.' : 'Direct developer inventory & zero brokerage charges.' }}</p>

                <div class="bg-white/5 border border-white/10 rounded-xl p-4 text-center mb-5">
                    <div class="text-xs uppercase tracking-wider text-slate-400 font-bold">Starting Investment</div>
                    <div class="text-2xl font-extrabold text-cyan-400 mt-0.5">{{ $property->price_display }}</div>
                </div>

                @if(session('inquiry_success'))
                    <div class="mb-4 p-3.5 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-200 text-sm">
                        <strong>&#10003; {{ session('inquiry_success') }}</strong>
                        @if(session('inquiry_wa_url'))
                            <a href="{{ session('inquiry_wa_url') }}" target="_blank" class="block mt-1.5 underline font-bold text-white">Open WhatsApp Summary &rarr;</a>
                        @endif
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 p-3 rounded-xl bg-rose-500/20 border border-rose-400/40 text-rose-100 text-xs">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('inquiries.store') }}" method="POST" class="space-y-3 mb-4">
                    @csrf
                    <input type="hidden" name="property_id" value="{{ $property->id }}">
                    <input type="hidden" name="city" value="{{ $property->city?->name }}">
                    <input type="hidden" name="source" value="property_detail">
                    <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;opacity:0;">
                        <label>Website <input type="text" name="_hp_website" value="" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Your Full Name *"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-rnr-navy/80 border border-white/15 text-white text-sm placeholder:text-slate-400 focus:border-cyan-400 outline-none">
                    <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="WhatsApp / Mobile Number *"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-rnr-navy/80 border border-white/15 text-white text-sm placeholder:text-slate-400 focus:border-cyan-400 outline-none">
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="Email Address (Optional)"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-rnr-navy/80 border border-white/15 text-white text-sm placeholder:text-slate-400 focus:border-cyan-400 outline-none">
                    <textarea name="message" rows="2" placeholder="Unit size / payment plan query..."
                              class="w-full px-3.5 py-2.5 rounded-xl bg-rnr-navy/80 border border-white/15 text-white text-sm placeholder:text-slate-400 focus:border-cyan-400 outline-none">{{ old('message') }}</textarea>

                    <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-600 hover:from-cyan-400 hover:to-teal-500 text-white font-bold text-sm shadow-lg shadow-cyan-500/25 transition">
                        Request Brochure &amp; Callback &rarr;
                    </button>
                </form>

                <div class="grid grid-cols-2 gap-2.5 mb-5">
                    <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode('Hello RNR Infra, I am interested in ' . $property->title) }}" target="_blank"
                       class="py-2.5 px-3 rounded-xl bg-[#25d366] hover:bg-[#1ebe5d] text-white text-sm font-bold text-center transition">
                        WhatsApp
                    </a>
                    <a href="tel:{{ preg_replace('/\s+/', '', $callPhone) }}"
                       class="py-2.5 px-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-sm font-bold text-center transition">
                        Call Now
                    </a>
                </div>

                <ul class="space-y-2 border-t border-white/10 pt-4 text-sm text-slate-300">
                    <li class="flex items-center gap-2"><span class="text-cyan-400">&#10003;</span> Direct Builder Allotment</li>
                    <li class="flex items-center gap-2"><span class="text-cyan-400">&#10003;</span> Zero Brokerage Charges</li>
                    <li class="flex items-center gap-2"><span class="text-cyan-400">&#10003;</span> Assisted Private Site Visit</li>
                    <li class="flex items-center gap-2"><span class="text-cyan-400">&#10003;</span> 40-Point Vetted RERA Title</li>
                </ul>
            </div>
        </aside>
    </div>

    <!-- RELATED PROJECTS -->
    @if($relatedProperties->count() > 0)
    <div class="mt-14 pt-10 border-t border-slate-200">
        <h2 class="text-2xl font-extrabold text-rnr-dark mb-6">Similar Properties in {{ $property->city?->name }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($relatedProperties as $rel)
                @include('partials.property-card', ['property' => $rel])
            @endforeach
        </div>
    </div>
    @endif
</section>
@endsection
