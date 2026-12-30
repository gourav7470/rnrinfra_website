@extends('layouts.app')

@section('title', 'My Listed Properties — RNR Infra')

@push('styles')
<style>
    .rnr-member-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; margin-bottom: 1.75rem; }
    @media (min-width: 1024px) { .rnr-member-stats { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; } }
    .rnr-enq-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 0.75rem; }
    @media (min-width: 640px) { .rnr-enq-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .rnr-enq-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (min-width: 1280px) { .rnr-enq-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .rnr-enq-card { border: 1px solid #e2e8f0; border-radius: 0.875rem; background: #fff; padding: 0.75rem 0.9rem; transition: border-color 0.2s ease, box-shadow 0.2s ease; }
    .rnr-enq-card:hover { border-color: #67e8f9; box-shadow: 0 8px 20px -10px rgba(8, 145, 178, 0.2); }
    .rnr-enq-actions { display: flex; flex-wrap: wrap; gap: 0.45rem; margin-top: 0.65rem; }
    .rnr-enq-actions a { flex: 1 1 0%; text-align: center; display: inline-flex; align-items: center; justify-content: center; }
</style>
@endpush

@section('content')
<section class="bg-gradient-to-r from-rnr-navy via-rnr-dark to-rnr-slate text-white py-6 sm:py-8 border-b border-white/10">
    <div class="max-w-7xl mx-auto px-3.5 sm:px-4 flex flex-wrap items-center justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
            <div class="text-xs font-bold uppercase tracking-widest text-cyan-400 mb-1 truncate">Member Account • {{ auth()->user()->name }}</div>
            <h1 class="text-2xl sm:text-3xl font-extrabold">My Properties Dashboard</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
            <a href="#enquiriesInbox"
               class="px-3.5 py-2.5 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-200 border border-cyan-400/30 text-xs sm:text-sm font-bold transition">
                Enquiries ({{ $totalEnquiries }})
            </a>
            <a href="{{ route('member.properties.create') }}"
               style="background: #fbbf24; color: #09121d;"
               class="px-4 sm:px-5 py-2.5 rounded-xl font-extrabold text-xs sm:text-sm shadow-lg transition hover:opacity-90">
                + Post Property FREE
            </a>
            <form action="{{ route('member.logout') }}" method="POST">
                @csrf
                <button type="submit" class="px-3.5 sm:px-4 py-2.5 rounded-xl bg-white/10 hover:bg-rose-500 text-white text-xs sm:text-sm font-bold border border-white/15 transition">
                    Sign Out
                </button>
            </form>
        </div>
    </div>
</section>

<section class="max-w-7xl mx-auto px-3.5 sm:px-4 py-6 sm:py-8">
    @if(session('member_success'))
        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-sm font-semibold flex flex-wrap items-center justify-between gap-3">
            <span>&#10003; {{ session('member_success') }}</span>
            @if(session('published_slug'))
                <a href="{{ route('properties.show', session('published_slug')) }}" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                    View Live Listing &rarr;
                </a>
            @endif
        </div>
    @endif

    <!-- Stats Row (2x2 on mobile, 4 cols on desktop) -->
    <div class="rnr-member-stats">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm">
            <div class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Your Total Listings</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-rnr-dark mt-1">{{ $totalListed }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm">
            <div class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Currently Live</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-emerald-600 mt-1">{{ $liveCount }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm">
            <div class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Total Property Views</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-rnr-teal mt-1">{{ $totalViews }}</div>
        </div>
        <a href="#enquiriesInbox" class="bg-white rounded-2xl border border-cyan-200 p-4 sm:p-5 shadow-sm hover:border-cyan-400 transition block">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Enquiries Received</span>
                @if(($newEnquiriesCount ?? 0) > 0)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300">{{ $newEnquiriesCount }} New</span>
                @endif
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-cyan-700 mt-1">{{ $totalEnquiries }}</div>
            <div class="text-[11px] font-bold text-cyan-700 mt-1">View Customer Leads &darr;</div>
        </a>
    </div>

    @if($properties->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
            @foreach($properties as $prop)
            <div class="min-w-0 bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm flex flex-col">
                <div class="relative h-44 bg-slate-900">
                    <img src="{{ asset($prop->featured_image ?: 'uploads/properties/luxury_highrise_towers.webp') }}"
                         class="w-full h-full object-cover" alt="{{ $prop->title }}" loading="lazy" decoding="async">
                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-md text-xs font-bold {{ $prop->is_active ? 'bg-emerald-600 text-white' : 'bg-slate-700 text-slate-200' }}">
                        {{ $prop->is_active ? 'LIVE' : 'Paused' }}
                    </span>
                    <span class="absolute top-3 right-3 px-2.5 py-1 rounded-md text-xs font-bold bg-rnr-dark/90 text-white">
                        {{ $prop->listing_status_label }}
                    </span>
                </div>
                <div class="p-4 sm:p-5 flex-1 flex flex-col min-w-0">
                    <h2 class="font-bold text-lg text-rnr-dark line-clamp-1 break-words">{{ $prop->title }}</h2>
                    <div class="text-xs text-slate-500 mt-1 truncate">{{ $prop->city?->name }} &bull; {{ $prop->locality }}</div>
                    <div class="text-xl font-extrabold text-rnr-teal mt-2">{{ $prop->price_display }}</div>
                    <div class="text-xs text-slate-600 mt-2.5 flex flex-wrap items-center gap-3">
                        <span>Views: <strong>{{ $prop->views_count }}</strong></span>
                        <a href="{{ route('member.properties.index', ['property_id' => $prop->id]) }}#enquiriesInbox"
                           style="background: {{ $prop->inquiries_count > 0 ? '#ecfeff' : '#f1f5f9' }}; color: {{ $prop->inquiries_count > 0 ? '#0e7490' : '#475569' }}; border: 1px solid {{ $prop->inquiries_count > 0 ? '#a5f3fc' : '#e2e8f0' }};"
                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold hover:opacity-90 transition">
                            <span>Enquiries: {{ $prop->inquiries_count }}</span>
                            <span>&darr;</span>
                        </a>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-4 mt-4 border-t border-slate-100">
                        @if($prop->is_active)
                        <a href="{{ route('properties.show', $prop->slug) }}" class="px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">View</a>
                        @endif
                        <a href="{{ route('member.properties.edit', $prop) }}" class="px-3 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold">Edit</a>
                        <form action="{{ route('member.properties.toggle', $prop) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-2 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-bold">
                                {{ $prop->is_active ? 'Pause' : 'Make Live' }}
                            </button>
                        </form>
                        <form action="{{ route('member.properties.destroy', $prop) }}" method="POST" onsubmit="return confirm('Delete this listing permanently?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $properties->links() }}</div>
    @else
        <div class="bg-white rounded-3xl border border-slate-200 p-8 sm:p-10 text-center shadow-sm">
            <h2 class="text-xl sm:text-2xl font-extrabold text-rnr-dark mb-2">Abhi Tak Koi Property List Nahi Ki Hai</h2>
            <p class="text-slate-500 max-w-md mx-auto mb-6 text-sm sm:text-base">
                Apna Flat, Makan, Dukan, Office ya PG FREE me list karein aur verified buyers aur tenants se direct enquiries paayein.
            </p>
            <a href="{{ route('member.properties.create') }}"
               class="inline-flex items-center gap-2 px-7 py-3.5 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-600 text-white font-extrabold text-base shadow-lg">
                + List Your First Property FREE
            </a>
        </div>
    @endif

    <!-- CUSTOMER ENQUIRIES INBOX FOR THIS MEMBER'S PROPERTIES -->
    <div id="enquiriesInbox" class="mt-10 sm:mt-12 bg-white rounded-3xl border border-slate-200 p-5 sm:p-7 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-5 border-b border-slate-100">
            <div class="min-w-0">
                <span class="text-xs font-bold uppercase tracking-wider text-rnr-teal">Direct Buyer &amp; Tenant Leads</span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-rnr-dark mt-0.5">
                    Customer Enquiries Received ({{ $ownerInquiries->total() }})
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Jab bhi koi customer aapki property page par form bharta hai, lead yahan turant save hoti hai aur aapke registered email par alert bhi jata hai.
                </p>
            </div>
            @if(!empty($selectedPropertyId))
                <a href="{{ route('member.properties.index') }}#enquiriesInbox"
                   class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition shrink-0">
                    Show All Enquiries
                </a>
            @endif
        </div>

        @if($ownerInquiries->count() > 0)
            <div class="rnr-enq-grid">
                @foreach($ownerInquiries as $inq)
                    @php
                        $digitsOnly = preg_replace('/\D+/', '', (string) $inq->phone);
                        $cleanInqPhone = strlen($digitsOnly) === 10 ? ('91' . $digitsOnly) : $digitsOnly;
                        $dialPhone = preg_replace('/[^0-9+]/', '', (string) $inq->phone);
                        if (strlen($digitsOnly) === 10) {
                            $dialPhone = '+91' . $digitsOnly;
                        }
                        $inqPropertyTitle = $inq->property?->title ?? 'Your Property';
                        $inqWaMsg = rawurlencode("Hello {$inq->name}, thanks for your enquiry on RNR Infra for \"{$inqPropertyTitle}\". Kaise help kar sakta hoon?");
                        $istTime = $inq->created_at ? $inq->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') . ' IST' : '';
                    @endphp
                    <div class="rnr-enq-card min-w-0 flex flex-col justify-between">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-sm font-extrabold text-rnr-dark truncate">{{ $inq->name }}</div>
                                    <div class="text-[11px] font-semibold text-rnr-teal mt-0.5 line-clamp-1">
                                        For: {{ $inqPropertyTitle }}
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $inq->status === 'new' ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $inq->status ?: 'New' }}
                                </span>
                            </div>

                            @if($inq->email)
                                <div class="text-[11.5px] text-slate-600 truncate">
                                    <a href="mailto:{{ $inq->email }}" class="hover:text-rnr-teal" title="{{ $inq->email }}">
                                        &#9993; {{ $inq->email }}
                                    </a>
                                </div>
                            @endif

                            @if($inq->message)
                                <div class="px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-100 text-[11.5px] text-slate-600 line-clamp-2 break-words">
                                    "{{ $inq->message }}"
                                </div>
                            @endif

                            <div class="text-[10.5px] text-slate-400 font-medium">
                                {{ $istTime }}
                                @if($inq->city) &bull; {{ $inq->city }} @endif
                            </div>
                        </div>

                        <div class="rnr-enq-actions pt-2.5 border-t border-slate-100">
                            @if($dialPhone !== '')
                                <a href="tel:{{ $dialPhone }}"
                                   class="flex-1 text-center px-3 py-1.5 rounded-lg bg-rnr-dark hover:bg-slate-800 text-white text-[11.5px] font-bold transition whitespace-nowrap">
                                    Call Customer
                                </a>
                            @endif
                            @if($cleanInqPhone !== '')
                                <a href="https://wa.me/{{ $cleanInqPhone }}?text={{ $inqWaMsg }}" target="_blank" rel="noopener"
                                   style="background: #25d366; color: #ffffff;"
                                   class="flex-1 text-center px-3 py-1.5 rounded-lg text-[11.5px] font-bold transition hover:opacity-90 whitespace-nowrap">
                                    WhatsApp &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-6">{{ $ownerInquiries->fragment('enquiriesInbox')->links() }}</div>
        @else
            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-6 text-center">
                <div class="text-base font-bold text-rnr-dark">Abhi koi customer enquiry nahi aayi hai</div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-lg mx-auto">
                    Jab bhi koi buyer ya tenant aapki property page par enquiry submit karega, uska Naam, Message aur 1-click Call/WhatsApp option yahan live dikhega.
                </p>
            </div>
        @endif
    </div>
</section>
@endsection
