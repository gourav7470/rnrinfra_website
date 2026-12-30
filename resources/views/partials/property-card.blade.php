@php
    $contactPhone = $property->contact_phone ?: ($siteSettings['whatsapp_number'] ?? '917011830509');
    $waNumber = preg_replace('/\D+/', '', $contactPhone);
    if (strlen($waNumber) === 10) {
        $waNumber = '91' . $waNumber;
    }
    $imgSrc = asset($property->featured_image ?: 'uploads/properties/luxury_highrise_towers.webp');
    $galCount = max(1, (int) ($property->images_count ?? $property->images->count()));
    $purposeAttr = ($property->category === 'pg' || $property->listing_status === 'pg')
        ? 'pg'
        : (in_array($property->listing_status, ['for_rent', 'for_lease'], true) ? 'rent' : 'buy');
@endphp

<article class="rnr-card min-w-0 bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col group shadow-sm"
         data-category="{{ $property->category }}"
         data-purpose="{{ $purposeAttr }}"
         data-city="{{ $property->city?->slug }}"
         data-studio="{{ $property->is_studio ? '1' : '0' }}">

    <!-- Image Wrapper (99acres / Housing Card Header) -->
    <div class="relative h-56 w-full overflow-hidden bg-slate-900">
        <a href="{{ route('properties.show', $property->slug) }}" class="block w-full h-full">
            <img src="{{ $imgSrc }}" alt="{{ $property->title }}" class="rnr-card-img w-full h-full object-cover" loading="lazy" decoding="async">
            <div class="rnr-shimmer"></div>
            <div class="absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-slate-950/80 via-slate-950/30 to-transparent pointer-events-none"></div>
        </a>

        <!-- Top Left Badges -->
        <div class="absolute top-3 left-3 flex items-center gap-1.5 flex-wrap">
            <span class="bg-rnr-dark/90 backdrop-blur-sm text-white text-xs font-bold uppercase tracking-wider px-2.5 py-1 rounded-md">
                {{ $property->city?->name }}
            </span>
            @if($purposeAttr === 'rent')
                <span class="bg-indigo-600 text-white text-xs font-bold px-2.5 py-1 rounded-md shadow">For Rent</span>
            @elseif($purposeAttr === 'pg')
                <span class="bg-emerald-600 text-white text-xs font-bold px-2.5 py-1 rounded-md shadow">PG / Co-living</span>
            @endif
            @if($property->listed_by === 'owner')
                <span class="bg-amber-400 text-rnr-navy text-xs font-extrabold px-2 py-1 rounded-md shadow">Owner</span>
            @endif
        </div>

        <!-- Top Right: Save Heart -->
        <button type="button"
                data-save-slug="{{ $property->slug }}"
                aria-label="Shortlist Property"
                aria-pressed="false"
                style="touch-action: manipulation;"
                onclick="toggleSaveProperty('{{ $property->slug }}', @js($property->title), @js($property->price_display), '{{ route('properties.show', $property->slug) }}', '{{ $imgSrc }}', this)"
                class="absolute top-3 right-3 w-9 h-9 rounded-full bg-white/95 text-slate-400 flex items-center justify-center shadow-md transition">
            <svg class="w-4 h-4 pointer-events-none" fill="currentColor" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
        </button>

        <!-- Bottom Overlay: Config Pill & Photo/Video Count -->
        <div class="absolute bottom-3 left-3 right-3 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
            <span class="bg-gradient-to-r from-cyan-600 to-teal-700 text-white text-xs font-bold px-2.5 py-1 rounded-md shadow">
                {{ $property->config_badge ?: $property->category_label }}
            </span>
            <div class="flex items-center gap-1.5">
                @if(($property->videos_count ?? 0) > 0)
                <span class="bg-rnr-navy/85 backdrop-blur-sm text-cyan-300 border border-cyan-400/30 text-xs font-bold px-2 py-1 rounded inline-flex items-center gap-1">
                    &#9654; {{ $property->videos_count }} {{ Str::plural('Video', $property->videos_count) }}
                </span>
                @endif
                <span class="bg-black/65 backdrop-blur-sm text-white text-xs font-semibold px-2.5 py-1 rounded inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    {{ $galCount }} Photos
                </span>
            </div>
        </div>
    </div>

    <!-- Card Body -->
    <div class="p-5 flex flex-col flex-1">
        <div class="flex items-center justify-between gap-2 mb-1.5">
            <span class="text-xs font-bold uppercase tracking-wide text-rnr-teal">{{ $property->builder_name ?: 'RNR Partner' }}</span>
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-100">{{ $property->possession_status }}</span>
        </div>

        <h3 class="text-xl font-bold text-rnr-dark leading-snug mb-1.5 group-hover:text-rnr-teal transition line-clamp-1">
            <a href="{{ route('properties.show', $property->slug) }}">{{ $property->title }}</a>
        </h3>

        <p class="text-sm text-slate-500 flex items-center gap-1.5 mb-3.5 line-clamp-1">
            <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            {{ $property->locality ?: $property->city?->name }}
        </p>

        <!-- Housing/99acres Style Key Specs Box -->
        <div class="grid grid-cols-2 gap-2.5 bg-slate-50 border border-slate-100 rounded-xl p-3.5 mb-3.5">
            <div>
                <span class="block text-xs font-semibold uppercase text-slate-400">Starting Price</span>
                <span class="text-base font-extrabold text-rnr-dark">{{ $property->price_display }}</span>
            </div>
            <div class="text-right">
                <span class="block text-xs font-semibold uppercase text-slate-400">Size / Area</span>
                <span class="text-sm font-bold text-slate-700">{{ $property->area_display ?: 'On Request' }}</span>
            </div>
        </div>

        <p class="text-[15.5px] text-slate-600 leading-relaxed mb-4 line-clamp-2 flex-1">
            {{ $property->short_description }}
        </p>

        <!-- Card Actions Row -->
        <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
            <a href="{{ route('properties.show', $property->slug) }}"
               class="rnr-btn-shine flex-1 bg-rnr-dark hover:bg-gradient-to-r hover:from-teal-700 hover:to-cyan-500 text-white text-center py-2.5 px-3 rounded-xl text-sm font-bold transition inline-flex items-center justify-center gap-1.5 group/btn">
                <span>View Details</span>
                <svg class="w-4 h-4 group-hover/btn:translate-x-1 transition" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
            <button type="button"
                    onclick="openCallbackModal({{ $property->id }}, @js($property->title), @js($property->city?->name))"
                    class="px-3.5 py-2.5 rounded-xl bg-cyan-50 text-rnr-teal hover:bg-cyan-100 text-sm font-bold border border-cyan-200 transition"
                    title="Request Floor Plan / Callback">
                Brochure
            </button>
            <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode('Hello RNR Infra, I am interested in ' . $property->title . ' (' . ($property->city?->name ?? '') . '). Please share details & price sheet.') }}"
               target="_blank" rel="noopener"
               class="w-10 h-10 rounded-xl bg-[#25d366] hover:bg-[#1da851] text-white flex items-center justify-center shrink-0 shadow transition hover:scale-105"
               title="Enquire via WhatsApp">
                @include('partials.whatsapp-icon', ['class' => 'w-4 h-4'])
            </a>
        </div>
    </div>
</article>
