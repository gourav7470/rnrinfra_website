<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(config('analytics.search_console_verification'))<meta name="google-site-verification" content="{{ config('analytics.search_console_verification') }}">@endif
    <title>@yield('title', ($siteSettings['site_name'] ?? 'RNR Infra') . ' — Verified Commercial & Luxury Real Estate')</title>
    <meta name="description" content="@yield('meta_description', $siteSettings['tagline'] ?? 'Trusted RERA-verified Commercial, Residential & Studio real estate investments across Noida, Gurugram, Mumbai, Pune & Goa.')">
    <link rel="icon" type="image/png" sizes="180x180" href="{{ asset('uploads/brand/favicon.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('uploads/brand/favicon.png') }}">
    <link rel="preload" as="image" href="{{ asset($siteSettings['logo_white'] ?? 'uploads/brand/newlogo_white.png') }}" fetchpriority="high">
    <link rel="stylesheet" href="{{ asset('css/rnr-tailwind.css') }}?v={{ @filemtime(public_path('css/rnr-tailwind.css')) ?: '1' }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    <style>
        html { font-size: 16px; overflow-x: clip; }
        @media (min-width: 480px) { html { font-size: 16.5px; } }
        @media (min-width: 640px) { html { font-size: 17.5px; } }
        body { font-family: 'Poppins', system-ui, sans-serif; background: #f8fafc; color: #0f172a; font-size: 1rem; overflow-x: clip; }
        /* No scroll-reveal delay traps: keep images visible immediately */
        img { opacity: 1; }

        /* Critical inline preloader styles for instant 0ms first paint */
        #rnrPageLoader {
            position: fixed; inset: 0; z-index: 9999;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            background: radial-gradient(circle at 50% 42%, #132842 0%, #09121d 68%, #060d16 100%);
            transition: opacity 0.28s cubic-bezier(0.22, 1, 0.36, 1), visibility 0.28s ease;
        }
        #rnrPageLoader.is-hidden { opacity: 0; visibility: hidden; pointer-events: none; }
        .rnr-loader-emblem {
            position: relative; width: 108px; height: 108px;
            display: flex; align-items: center; justify-content: center;
        }
        .rnr-loader-glow {
            position: absolute; inset: -14px; border-radius: 9999px;
            background: radial-gradient(circle, rgba(0, 188, 212, 0.2) 0%, rgba(212, 175, 55, 0.08) 45%, transparent 72%);
        }
        .rnr-loader-ring-outer {
            position: absolute; inset: 0; border-radius: 9999px;
            border: 1px solid rgba(212, 175, 55, 0.22);
        }
        .rnr-loader-ring-spin {
            position: absolute; inset: 6px; border-radius: 9999px;
            border: 2.5px solid rgba(255, 255, 255, 0.08);
            border-top-color: #00bcd4;
            border-right-color: #d4af37;
            animation: rnrLoaderSpin 0.85s linear infinite;
        }
        .rnr-loader-logo {
            position: relative; height: 48px; width: auto; object-fit: contain;
            animation: rnrLogoBreath 1.4s ease-in-out infinite;
            filter: drop-shadow(0 4px 12px rgba(0, 0, 0, 0.45));
        }
        .rnr-loader-title {
            margin-top: 18px; font-size: 11px; font-weight: 700;
            letter-spacing: 0.28em; color: rgba(226, 232, 240, 0.9);
        }
        .rnr-loader-track {
            margin-top: 10px; width: 132px; height: 2.5px; border-radius: 9999px;
            background: rgba(255, 255, 255, 0.12); overflow: hidden;
        }
        .rnr-loader-bar {
            width: 55%; height: 100%; border-radius: 9999px;
            background: linear-gradient(90deg, transparent, #00bcd4, #d4af37, transparent);
            animation: rnrBarSweep 0.9s ease-in-out infinite;
        }
        #rnrTopBar {
            position: fixed; top: 0; left: 0; height: 3px; width: 0%; z-index: 10000; opacity: 0;
            background: linear-gradient(90deg, #00bcd4, #d4af37);
            transition: width 0.35s ease, opacity 0.2s ease; pointer-events: none;
        }
        @keyframes rnrLoaderSpin { to { transform: rotate(360deg); } }
        @keyframes rnrLogoBreath { 0%, 100% { transform: scale(1); opacity: 0.95; } 50% { transform: scale(1.04); opacity: 1; } }
        @keyframes rnrBarSweep { 0% { transform: translateX(-110%); } 100% { transform: translateX(220%); } }
        @keyframes rnrHeroZoom {
            0% { transform: scale(1); }
            100% { transform: scale(1.07); }
        }
        @keyframes rnrGlowFlow {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        @keyframes rnrOrbFloat {
            0%, 100% { transform: translate3d(0, 0, 0) scale(1); opacity: 0.75; }
            50% { transform: translate3d(14px, -16px, 0) scale(1.08); opacity: 1; }
        }
        @keyframes rnrBtnSweep {
            0% { left: -120%; }
            35%, 100% { left: 160%; }
        }
        @keyframes rnrPopUp {
            from { transform: translateY(16px) scale(0.988); }
            to { transform: translateY(0) scale(1); }
        }
        @media (prefers-reduced-motion: reduce) {
            .rnr-loader-ring-spin, .rnr-loader-logo, .rnr-loader-bar, .rnr-hero-kenburns, .rnr-glow-divider, .rnr-orb-float, .rnr-btn-shine::after { animation: none !important; }
        }

        @keyframes rnrShimmerSweep {
            0% { left: -100%; }
            100% { left: 200%; }
        }
        @keyframes rnrPulseRing {
            0% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.45); }
            70% { box-shadow: 0 0 0 12px rgba(37, 211, 102, 0); }
            100% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0); }
        }
        @keyframes rnrFadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .rnr-animate-in { animation: rnrFadeUp 0.6s cubic-bezier(0.22, 1, 0.36, 1) both; }
        .rnr-hero-kenburns { animation: rnrHeroZoom 16s ease-in-out infinite alternate; will-change: transform; }
        .rnr-orb-float { animation: rnrOrbFloat 8s ease-in-out infinite; will-change: transform, opacity; }
        .rnr-glow-divider {
            background: linear-gradient(90deg, #00bcd4, #d4af37, #38bdf8, #d4af37, #00bcd4);
            background-size: 220% 100%;
            animation: rnrGlowFlow 6s ease infinite;
        }
        .rnr-btn-shine { position: relative; overflow: hidden; }
        .rnr-btn-shine::after {
            content: '';
            position: absolute; top: 0; left: -120%; width: 55%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.34), transparent);
            transform: skewX(-22deg); pointer-events: none;
            animation: rnrBtnSweep 4.5s ease-in-out infinite;
        }
        .rnr-btn-shine:hover::after { left: 160%; transition: left 0.55s ease; }
        .rnr-scroll-pop.is-inview { animation: rnrPopUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) both; }

        .rnr-card {
            transition: transform 0.38s cubic-bezier(0.165, 0.84, 0.44, 1), box-shadow 0.38s ease, border-color 0.3s ease;
        }
        .rnr-card:hover {
            transform: translateY(-9px);
            border-color: rgba(0, 188, 212, 0.6);
            box-shadow: 0 26px 50px -12px rgba(9, 18, 29, 0.18), 0 0 0 1px rgba(0, 188, 212, 0.25), 0 0 26px rgba(0, 188, 212, 0.14);
        }
        .rnr-card-img { transition: transform 0.7s cubic-bezier(0.25, 1, 0.5, 1); }
        .rnr-card:hover .rnr-card-img { transform: scale(1.08); }
        .rnr-shimmer {
            position: absolute; top: 0; left: -100%; width: 55%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.32), transparent);
            transform: skewX(-22deg); pointer-events: none; transition: left 0.75s ease;
        }
        .rnr-card:hover .rnr-shimmer,
        .rnr-city-card:hover .rnr-shimmer { left: 200%; }
        .rnr-city-card {
            transition: transform 0.42s cubic-bezier(0.165, 0.84, 0.44, 1), box-shadow 0.42s ease, border-color 0.3s ease;
        }
        .rnr-city-card:hover {
            transform: translateY(-7px);
            border-color: rgba(0, 188, 212, 0.7);
            box-shadow: 0 22px 42px -10px rgba(9, 18, 29, 0.28), 0 0 22px rgba(0, 188, 212, 0.22);
        }
        .rnr-collection-card {
            transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.32s ease, border-color 0.25s ease;
        }
        .rnr-collection-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 36px -10px rgba(9, 18, 29, 0.14), 0 0 18px rgba(0, 188, 212, 0.14);
        }
        .rnr-wa-pulse { animation: rnrPulseRing 2.6s infinite; }

        /* Responsive Header, Topbar & Mega dropdown animations */
        .rnr-nav-dropdown { opacity: 0; visibility: hidden; transform: translateY(10px); transition: all 0.22s ease; }
        .rnr-nav-group:hover .rnr-nav-dropdown { opacity: 1; visibility: visible; transform: translateY(0); }
        #desktopMainNav { gap: 3px; }
        #desktopMainNav > a,
        #desktopMainNav > .rnr-nav-group > a { font-size: 14.5px; font-weight: 600; padding: 0.45rem 0.42rem; white-space: nowrap; }
        @media (min-width: 1220px) {
            #desktopMainNav { gap: 5px; }
            #desktopMainNav > a,
            #desktopMainNav > .rnr-nav-group > a { font-size: 16px; padding: 0.5rem 0.58rem; }
        }
        @media (min-width: 1400px) {
            #desktopMainNav { gap: 7px; }
            #desktopMainNav > a,
            #desktopMainNav > .rnr-nav-group > a { font-size: 17.5px; padding: 0.52rem 0.72rem; }
        }
        .rnr-nav-brand { margin-right: 0.5rem; }
        @media (min-width: 1024px) {
            .rnr-nav-brand { padding-right: 1.35rem; margin-right: 1.15rem; border-right: 1px solid rgba(255,255,255,0.14); }
        }
        @media (min-width: 1280px) {
            .rnr-nav-brand { padding-right: 1.75rem; margin-right: 1.45rem; }
        }
        .rnr-nav-dropdown a { font-size: 15px; }
        #rnrHeaderInner { height: 64px; max-width: 1400px; }
        @media (min-width: 640px) { #rnrHeaderInner { height: 80px; } }
        @media (max-width: 380px) { #rnrBrandLogo { max-width: 92px; } }
        .rnr-free-badge { background: #fbbf24; color: #09121d; font-size: 10px; font-weight: 800; padding: 2px 6px; border-radius: 9999px; letter-spacing: 0.04em; line-height: 1.3; }
        .rnr-list-cta { background: rgba(255,255,255,0.12); border: 1.5px solid #fbbf24; color: #ffffff; }
        .rnr-list-cta:hover { background: rgba(251,191,36,0.22); border-color: #fde68a; }
        .rnr-nav-auth-group { display: none; }
        @media (min-width: 768px) { .rnr-nav-auth-group { display: inline-flex; } }

        /* CMS static page typography fallback (+2px readability) */
        .rnr-prose, .prose { overflow-wrap: anywhere; }
        .rnr-prose img, .rnr-prose iframe, .rnr-prose video, .prose img, .prose iframe, .prose video { max-width: 100%; height: auto; }
        .rnr-prose table, .prose table { display: block; max-width: 100%; overflow-x: auto; }
        .rnr-prose h2 { font-size: 1.65rem; font-weight: 700; color: #0d1b2a; margin-bottom: 0.75rem; }
        .rnr-prose h3 { font-size: 1.32rem; font-weight: 700; color: #0d1b2a; margin-bottom: 0.5rem; }
        .rnr-prose p { color: #475569; line-height: 1.85; font-size: 1.12rem; }

        /* Interactive Desktop Mouse Glow + Card Spotlight */
        @media (hover: hover) and (pointer: fine) {
            #rnrCursorAura {
                position: fixed; top: 0; left: 0; width: 220px; height: 220px;
                border-radius: 9999px; pointer-events: none; z-index: 9996;
                background: radial-gradient(circle, rgba(0, 188, 212, 0.13) 0%, rgba(212, 175, 55, 0.05) 45%, transparent 72%);
                transform: translate3d(-50%, -50%, 0); opacity: 0;
                transition: opacity 0.25s ease;
                will-change: transform, opacity;
            }
            #rnrCursorRing {
                position: fixed; top: 0; left: 0; width: 32px; height: 32px;
                border-radius: 9999px; pointer-events: none; z-index: 9997;
                border: 1.5px solid rgba(0, 188, 212, 0.6);
                box-shadow: 0 0 14px rgba(0, 188, 212, 0.22);
                transform: translate3d(-50%, -50%, 0) scale(1); opacity: 0;
                transition: width 0.22s ease, height 0.22s ease, border-color 0.22s ease, background-color 0.22s ease, opacity 0.25s ease;
                will-change: transform, width, height, opacity;
            }
            #rnrCursorRing.is-active {
                width: 46px; height: 46px;
                border-color: rgba(212, 175, 55, 0.85);
                background-color: rgba(0, 188, 212, 0.08);
            }
            #rnrCursorRing.is-pressed {
                transform: translate3d(-50%, -50%, 0) scale(0.84);
            }
            .rnr-card, .rnr-city-card, .rnr-collection-card {
                position: relative;
            }
            .rnr-card::before, .rnr-career-card::before {
                content: ''; position: absolute; inset: 0; pointer-events: none; z-index: 1;
                border-radius: inherit; opacity: 0; transition: opacity 0.28s ease;
                background: radial-gradient(300px circle at var(--rnr-mx, 50%) var(--rnr-my, 50%), rgba(0, 188, 212, 0.11), transparent 68%);
            }
            .rnr-card:hover::before, .rnr-career-card:hover::before {
                opacity: 1;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            #rnrCursorAura, #rnrCursorRing, .rnr-card::before, .rnr-career-card::before { display: none !important; }
        }

        /* Mobile menu scroll containment & touch shortlist button */
        #mobileMenu {
            max-height: calc(100dvh - 64px);
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
        }
        @media (min-width: 640px) {
            #mobileMenu { max-height: calc(100dvh - 82px); }
        }
        [data-save-slug] {
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }
        @media (hover: hover) and (pointer: fine) {
            [data-save-slug]:hover {
                transform: scale(1.1);
                color: #f43f5e !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="antialiased flex flex-col min-h-screen">
@include('partials.preloader')

@php
    $waNumber = preg_replace('/\D+/', '', $siteSettings['whatsapp_number'] ?? '917011830509');
    $callPhone = $siteSettings['calling_phone'] ?? '+91 7011830509';
    $telHref = 'tel:' . preg_replace('/\s+/', '', $callPhone);
@endphp

<!-- STICKY GLASS-NAVY NAVBAR (Top utility bar & portal login dropdowns removed per request) -->
<header class="sticky top-0 z-50 bg-rnr-dark/95 backdrop-blur-md border-b border-white/10 shadow-lg">
    <div id="rnrHeaderInner" class="mx-auto px-3 sm:px-5 flex items-center justify-between gap-2">
        <!-- Left Group: Logo + Separated Nav Links -->
        <div class="flex items-center min-w-0">
            <a href="{{ route('home') }}" class="rnr-nav-brand flex items-center shrink-0 group">
                <img id="rnrBrandLogo" src="{{ asset($siteSettings['logo_white'] ?? 'uploads/brand/newlogo_white.png') }}"
                     alt="{{ $siteSettings['site_name'] ?? 'RNR Infra' }}"
                     fetchpriority="high"
                     decoding="async"
                     class="h-9 sm:h-10 w-auto max-w-[120px] sm:max-w-none object-contain transition-transform duration-300 group-hover:scale-105">
            </a>

            <!-- Desktop Mega Menu (Home, Commercial, Residential, Buy, Rent, PG, Projects, Careers) -->
        <nav id="desktopMainNav" class="hidden lg:flex items-center gap-1 font-medium text-slate-200">
            <a href="{{ route('home') }}" class="rounded-lg hover:text-cyan-400 hover:bg-white/5 transition whitespace-nowrap {{ request()->routeIs('home') ? 'text-cyan-400 font-bold' : '' }}">Home</a>

            <a href="{{ route('properties.commercial') }}" class="rounded-lg hover:text-cyan-400 hover:bg-white/5 transition whitespace-nowrap {{ request()->routeIs('properties.commercial') ? 'text-cyan-400 font-bold' : '' }}">Commercial</a>

            <a href="{{ route('properties.residential') }}" class="rounded-lg hover:text-cyan-400 hover:bg-white/5 transition whitespace-nowrap {{ request()->routeIs('properties.residential') ? 'text-cyan-400 font-bold' : '' }}">Residential</a>

            <!-- Buy Dropdown -->
            <div class="relative rnr-nav-group">
                <a href="{{ route('properties.buy') }}" class="rounded-lg hover:text-cyan-400 hover:bg-white/5 transition inline-flex items-center gap-1 whitespace-nowrap {{ request()->routeIs('properties.buy') || request('purpose') === 'buy' ? 'text-cyan-400 font-bold' : '' }}">
                    Buy
                    <svg class="w-4 h-4 opacity-75 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </a>
                <div class="rnr-nav-dropdown absolute left-0 top-full pt-2" style="width: min(500px, 92vw);">
                    <div class="bg-white text-slate-800 rounded-2xl shadow-2xl border border-slate-200 p-5 grid grid-cols-2 gap-5">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-rnr-teal mb-2.5">Property Types to Buy</div>
                            <ul class="space-y-1.5 text-sm">
                                <li><a href="{{ route('properties.index', ['purpose' => 'buy', 'category' => 'residential']) }}" class="block py-1 hover:text-cyan-600 font-medium">Flats, Villas &amp; Homes</a></li>
                                <li><a href="{{ route('properties.index', ['purpose' => 'buy', 'category' => 'commercial']) }}" class="block py-1 hover:text-cyan-600 font-medium">Commercial Shops &amp; Offices</a></li>
                                <li><a href="{{ route('properties.index', ['purpose' => 'buy', 'category' => 'studio']) }}" class="block py-1 hover:text-cyan-600 font-medium">Studio Apartments</a></li>
                                <li><a href="{{ route('properties.index', ['status' => 'ready_to_move']) }}" class="block py-1 hover:text-cyan-600">Ready to Move Projects</a></li>
                                <li class="pt-1 border-t border-slate-100"><a href="{{ route('properties.buy') }}" class="font-bold text-rnr-dark hover:text-cyan-600">Explore All Buy &rarr;</a></li>
                            </ul>
                        </div>
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-amber-600 mb-2.5">Buy by City</div>
                            <ul class="space-y-1.5 text-sm">
                                @foreach($navCities as $c)
                                    <li><a href="{{ route('properties.index', ['purpose' => 'buy', 'city' => $c->slug]) }}" class="block py-1 hover:text-cyan-600 transition">Buy in {{ $c->name }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rent Dropdown -->
            <div class="relative rnr-nav-group">
                <a href="{{ route('properties.rent') }}" class="rounded-lg hover:text-cyan-400 hover:bg-white/5 transition inline-flex items-center gap-1 whitespace-nowrap {{ request()->routeIs('properties.rent') || request('purpose') === 'rent' ? 'text-cyan-400 font-bold' : '' }}">
                    Rent
                    <svg class="w-4 h-4 opacity-75 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </a>
                <div class="rnr-nav-dropdown absolute left-0 top-full pt-2" style="width: min(490px, 92vw);">
                    <div class="bg-white text-slate-800 rounded-2xl shadow-2xl border border-slate-200 p-5 grid grid-cols-2 gap-5">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-rnr-teal mb-2.5">Properties on Rent</div>
                            <ul class="space-y-1.5 text-sm">
                                <li><a href="{{ route('properties.index', ['purpose' => 'rent', 'category' => 'residential']) }}" class="block py-1 hover:text-cyan-600 font-medium">Flats &amp; Houses for Rent</a></li>
                                <li><a href="{{ route('properties.index', ['purpose' => 'rent', 'category' => 'commercial']) }}" class="block py-1 hover:text-cyan-600 font-medium">Offices &amp; Shops for Rent</a></li>
                                <li><a href="{{ route('properties.index', ['purpose' => 'rent', 'category' => 'studio']) }}" class="block py-1 hover:text-cyan-600 font-medium">Studio Apartments for Rent</a></li>
                                <li class="pt-1 border-t border-slate-100"><a href="{{ route('properties.rent') }}" class="font-bold text-rnr-dark hover:text-cyan-600">All Rental Properties &rarr;</a></li>
                            </ul>
                        </div>
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-amber-600 mb-2.5">Rent by City</div>
                            <ul class="space-y-1.5 text-sm">
                                @foreach($navCities as $c)
                                    <li><a href="{{ route('properties.index', ['purpose' => 'rent', 'city' => $c->slug]) }}" class="block py-1 hover:text-cyan-600 transition">Rent in {{ $c->name }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <a href="{{ route('properties.pg') }}" class="rounded-lg hover:text-cyan-400 hover:bg-white/5 transition whitespace-nowrap {{ request()->routeIs('properties.pg') || request('purpose') === 'pg' ? 'text-cyan-400 font-bold' : '' }}">PG</a>

            <!-- Projects Mega Dropdown -->
            <div class="relative rnr-nav-group">
                <a href="{{ route('properties.index') }}" class="rounded-lg hover:text-cyan-400 hover:bg-white/5 transition inline-flex items-center gap-1 whitespace-nowrap {{ request()->routeIs('properties.index') && !request('purpose') ? 'text-cyan-400 font-bold' : '' }}">
                    Projects
                    <svg class="w-4 h-4 opacity-75 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </a>
                <div class="rnr-nav-dropdown absolute right-0 top-full pt-2" style="width: min(540px, 92vw);">
                    <div class="bg-white text-slate-800 rounded-2xl shadow-2xl border border-slate-200 p-6 grid grid-cols-3 gap-5">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-rnr-teal mb-2.5 flex items-center gap-1.5">
                                <span class="w-1.5 h-4 bg-cyan-500 rounded"></span> Commercial
                            </div>
                            <ul class="space-y-1.5 text-sm">
                                @foreach($navCities as $c)
                                    <li><a href="{{ route('properties.index', ['category' => 'commercial', 'city' => $c->slug]) }}" class="block py-1 hover:text-cyan-600 hover:translate-x-1 transition">{{ $c->name }} Commercial</a></li>
                                @endforeach
                                <li class="pt-1 border-t border-slate-100"><a href="{{ route('properties.commercial') }}" class="font-bold text-rnr-dark hover:text-cyan-600">All Commercial &rarr;</a></li>
                            </ul>
                        </div>
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-amber-600 mb-2.5 flex items-center gap-1.5">
                                <span class="w-1.5 h-4 bg-amber-500 rounded"></span> Residential
                            </div>
                            <ul class="space-y-1.5 text-sm">
                                @foreach($navCities as $c)
                                    <li><a href="{{ route('properties.index', ['category' => 'residential', 'city' => $c->slug]) }}" class="block py-1 hover:text-cyan-600 hover:translate-x-1 transition">{{ $c->name }} Homes</a></li>
                                @endforeach
                                <li class="pt-1 border-t border-slate-100"><a href="{{ route('properties.residential') }}" class="font-bold text-rnr-dark hover:text-cyan-600">All Residential &rarr;</a></li>
                            </ul>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-100 flex flex-col justify-between">
                            <div>
                                <div class="text-xs font-bold uppercase tracking-wider text-indigo-700 mb-2">More Options</div>
                                <ul class="space-y-1.5 text-sm">
                                    <li><a href="{{ route('properties.studio') }}" class="block py-1 hover:text-cyan-600 font-medium">Studio Apartments</a></li>
                                    <li><a href="{{ route('properties.index', ['status' => 'new_launch']) }}" class="block py-1 hover:text-cyan-600">New Launches</a></li>
                                    <li><a href="{{ route('properties.index') }}" class="block py-1 font-bold text-cyan-700">Explore All</a></li>
                                </ul>
                            </div>
                            <a href="{{ route('member.properties.create') }}" style="background: #fbbf24; color: #09121d;" class="mt-3 text-center text-xs font-bold py-2 px-3 rounded-lg transition hover:opacity-90">
                                Post Property FREE
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <a href="{{ route('page.careers') }}" class="rounded-lg hover:text-cyan-400 hover:bg-white/5 transition whitespace-nowrap {{ request()->routeIs('page.careers') ? 'text-cyan-400 font-bold' : '' }}">Careers</a>
        </nav>
        </div>

        {{-- Right Action Pills --}}
        <div class="flex items-center gap-2 shrink-0">
            <!-- Post Property FREE CTA -->
            <a href="{{ route('member.properties.create') }}"
               class="rnr-list-cta inline-flex items-center gap-1.5 px-2.5 sm:px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold transition whitespace-nowrap shadow-sm">
                <span class="hidden sm:inline">Post Property</span>
                <span class="sm:hidden">+ Post</span>
                <span class="rnr-free-badge">FREE</span>
            </a>

            <!-- Saved / Shortlist Drawer Toggle -->
            <button type="button" onclick="toggleSavedDrawer()" class="relative hidden sm:inline-flex items-center gap-1.5 px-2.5 py-2 rounded-lg bg-white/5 hover:bg-white/10 text-slate-200 border border-white/10 text-sm font-semibold transition" title="Shortlisted Properties">
                <svg class="w-4 h-4 text-rose-400" fill="currentColor" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                <span id="rnrSavedCount" class="bg-cyan-500 text-rnr-navy font-bold text-xs px-1.5 py-0.5 rounded-full">0</span>
            </button>

            {{-- Join Free CTA --}}
            @if(auth()->check() && !auth()->user()->canAccessAdminPanel())
                <div class="rnr-nav-auth-group items-center gap-1.5 shrink-0">
                    <a href="{{ route('member.properties.index') }}"
                       class="px-2.5 py-2 rounded-xl bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-300 border border-cyan-400/30 text-xs sm:text-sm font-bold whitespace-nowrap transition">
                        My Properties
                    </a>
                </div>
            @else
                <div class="rnr-nav-auth-group items-center shrink-0">
                    <a href="{{ route('member.register') }}" style="background: #fbbf24; color: #09121d;" class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-extrabold hover:opacity-90 transition whitespace-nowrap shadow-sm">Join Free</a>
                </div>
            @endif

            <!-- Mobile Hamburger -->
            <button type="button" id="mobileMenuBtn" aria-expanded="false" aria-controls="mobileMenu" aria-label="Toggle Menu"
                    onclick="toggleMobileMenu()" style="touch-action: manipulation;"
                    class="lg:hidden p-2 rounded-lg text-white hover:bg-white/10">
                <svg id="mobileMenuIconOpen" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                <svg id="mobileMenuIconClose" class="w-6 h-6 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
    </div>

    {{-- Mobile Menu --}}
    <div id="mobileMenu" class="hidden lg:hidden bg-rnr-navy border-t border-white/10 px-4 py-4 space-y-3 text-base text-slate-200 shadow-2xl">
        <a href="{{ route('member.properties.create') }}"
           style="background: #fbbf24; color: #09121d;"
           class="w-full py-3 px-4 rounded-xl font-extrabold text-sm flex items-center justify-center gap-2 shadow-lg">
            <span>+ Post Your Property FREE</span>
            <span class="px-2 py-0.5 rounded-full bg-rnr-dark text-amber-300 text-[10px]">Buy • Rent • PG</span>
        </a>

        @if(auth()->check() && !auth()->user()->canAccessAdminPanel())
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('member.properties.index') }}"
                   class="py-2.5 px-3 rounded-xl bg-cyan-500/20 text-cyan-300 border border-cyan-400/30 font-bold text-center text-sm">
                    My Properties
                </a>
                <form action="{{ route('member.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-rose-500/20 text-rose-200 border border-rose-400/30 font-bold text-center text-sm">
                        Sign Out
                    </button>
                </form>
            </div>
        @else
            <a href="{{ route('member.register') }}" style="background: #06b6d4; color: #09121d;" class="block py-2.5 px-3 rounded-xl font-extrabold text-center text-sm">Join Free</a>
        @endif

        <div class="grid grid-cols-2 gap-2">
            <a href="{{ route('home') }}" class="py-2.5 px-3 rounded-xl font-semibold text-center border border-white/10 bg-white/5 hover:bg-white/10 text-white">Home</a>
            <a href="{{ route('properties.buy') }}" class="py-2.5 px-3 rounded-xl font-semibold text-center border border-white/10 bg-white/5 hover:bg-white/10 text-white">Buy</a>
            <a href="{{ route('properties.rent') }}" class="py-2.5 px-3 rounded-xl font-semibold text-center border border-white/10 bg-white/5 hover:bg-white/10 text-white">Rent</a>
            <a href="{{ route('properties.pg') }}" class="py-2.5 px-3 rounded-xl font-semibold text-center border border-white/10 bg-white/5 hover:bg-white/10 text-cyan-300">PG / Co-living</a>
            <a href="{{ route('properties.commercial') }}" class="py-2.5 px-3 rounded-xl font-semibold text-center border border-white/10 bg-white/5 hover:bg-white/10 text-white">Commercial</a>
            <a href="{{ route('properties.residential') }}" class="py-2.5 px-3 rounded-xl font-semibold text-center border border-white/10 bg-white/5 hover:bg-white/10 text-white">Residential</a>
            <a href="{{ route('properties.index') }}" class="py-2.5 px-3 rounded-xl font-semibold text-center border border-white/10 bg-white/5 hover:bg-white/10 text-white">Projects</a>
            <a href="{{ route('page.careers') }}" class="py-2.5 px-3 rounded-xl font-semibold text-center border border-white/10 bg-white/5 hover:bg-white/10 text-white">Careers</a>
        </div>

        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5 px-1">Top Cities</div>
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('properties.city', 'noida') }}" class="py-2 px-3 rounded-lg bg-white/5 hover:bg-white/10 text-xs font-medium">Noida</a>
                <a href="{{ route('properties.city', 'gurugram') }}" class="py-2 px-3 rounded-lg bg-white/5 hover:bg-white/10 text-xs font-medium">Gurugram</a>
                <a href="{{ route('properties.city', 'mumbai') }}" class="py-2 px-3 rounded-lg bg-white/5 hover:bg-white/10 text-xs font-medium">Mumbai</a>
                <a href="{{ route('properties.city', 'goa') }}" class="py-2 px-3 rounded-lg bg-white/5 hover:bg-white/10 text-xs font-medium">Goa</a>
            </div>
        </div>

        <div class="space-y-2 pt-2 border-t border-white/10">
            <button type="button" onclick="closeMobileMenu();toggleSavedDrawer()" style="touch-action: manipulation;"
                    class="w-full py-2.5 px-3 rounded-xl bg-white/5 hover:bg-white/10 text-slate-200 text-sm font-semibold inline-flex items-center justify-center gap-2 border border-white/10">
                <svg class="w-4 h-4 text-rose-400" fill="currentColor" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                <span>View Saved Properties</span>
                <span id="rnrMobileSavedCount" class="bg-cyan-500 text-rnr-navy font-bold text-xs px-2 py-0.5 rounded-full">0</span>
            </button>
        </div>
    </div>
</header>

<!-- PAGE CONTENT -->
<main class="flex-1">
    @include('partials.analytics')
    @yield('content')
</main>

<!-- FOOTER -->
@include('partials.footer')

<!-- FLOATING CHAT & WHATSAPP CONCIERGE -->
<div class="fixed bottom-4 right-4 sm:bottom-5 sm:right-5 z-40 flex flex-col items-end gap-2.5">
    @include('partials.chat-widget')
    <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode('Hello RNR Infra, I would like property recommendations & brochures.') }}"
       target="_blank" rel="noopener"
       class="rnr-wa-pulse w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-[#25d366] text-white flex items-center justify-center shadow-2xl hover:scale-110 transition"
       title="Chat on WhatsApp">
        @include('partials.whatsapp-icon', ['class' => 'w-6 h-6 sm:w-7 sm:h-7'])
    </a>
</div>

<!-- GLOBAL CALLBACK MODAL & SHORTLIST DRAWER -->
@include('partials.callback-modal')

<script>
// Saved / Shortlist property system (Housing/99acres style local wishlist)
(function() {
    const KEY = 'rnr_saved_properties';
    window.getSavedProps = function() {
        try { return JSON.parse(localStorage.getItem(KEY) || '[]'); } catch(e) { return []; }
    };
    window.updateSavedUI = function() {
        const list = window.getSavedProps();
        const badge = document.getElementById('rnrSavedCount');
        const mobileBadge = document.getElementById('rnrMobileSavedCount');
        if (badge) badge.textContent = list.length;
        if (mobileBadge) mobileBadge.textContent = list.length;
        document.querySelectorAll('[data-save-slug]').forEach(btn => {
            const slug = btn.getAttribute('data-save-slug');
            const exists = list.some(i => i.slug === slug);
            btn.classList.toggle('text-rose-500', exists);
            btn.classList.toggle('bg-rose-50', exists);
            btn.classList.toggle('text-slate-400', !exists);
            btn.classList.toggle('bg-white/95', !exists);
            btn.style.color = exists ? '#f43f5e' : '#94a3b8';
            btn.style.backgroundColor = exists ? '#fff1f2' : 'rgba(255, 255, 255, 0.95)';
            btn.setAttribute('aria-pressed', exists ? 'true' : 'false');
        });
    };
    window.renderSavedDrawerList = function() {
        const box = document.getElementById('rnrSavedList');
        if (!box) return;
        const list = window.getSavedProps();
        if (list.length === 0) {
            box.innerHTML = '<div class="text-center py-12 text-slate-400 text-sm">No saved properties yet.<br>Click the heart icon on any card to shortlist!</div>';
            return;
        }
        const escHtml = s => String(s ?? '').replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
        box.innerHTML = list.map(p => `
            <div class="flex gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50 items-center">
                <img src="${escHtml(p.img)}" class="w-16 h-14 object-cover rounded-lg shrink-0" alt="">
                <div class="flex-1 min-w-0">
                    <a href="${escHtml(p.url)}" class="font-bold text-slate-900 text-xs block truncate hover:text-cyan-700">${escHtml(p.title)}</a>
                    <div class="text-xs font-semibold text-teal-700 mt-0.5">${escHtml(p.price)}</div>
                </div>
                <button type="button" data-remove-saved="${escHtml(p.slug)}" style="touch-action: manipulation;" class="text-slate-400 hover:text-rose-600 text-sm font-bold px-2 py-1">&times;</button>
            </div>
        `).join('');
        box.querySelectorAll('[data-remove-saved]').forEach(rmBtn => {
            rmBtn.addEventListener('click', function() {
                window.toggleSaveProperty(this.getAttribute('data-remove-saved'), '', '', '', '');
            });
        });
    };
    window.toggleSaveProperty = function(slug, title, price, url, img, btnEl) {
        let list = window.getSavedProps();
        const idx = list.findIndex(i => i.slug === slug);
        if (idx >= 0) {
            list.splice(idx, 1);
        } else {
            list.unshift({ slug, title, price, url, img });
            window.rnrAnalytics?.track('property_saved');
        }
        localStorage.setItem(KEY, JSON.stringify(list.slice(0, 20)));
        window.updateSavedUI();
        if (btnEl && typeof btnEl.blur === 'function') btnEl.blur();
        const drawer = document.getElementById('rnrSavedDrawer');
        if (drawer && !drawer.classList.contains('hidden')) {
            window.renderSavedDrawerList();
        }
    };
    window.toggleSavedDrawer = function() {
        const drawer = document.getElementById('rnrSavedDrawer');
        if (!drawer) return;
        window.renderSavedDrawerList();
        drawer.classList.toggle('hidden');
    };
    document.addEventListener('DOMContentLoaded', window.updateSavedUI);
})();

window.closeMobileMenu = function() {
    const menu = document.getElementById('mobileMenu');
    const btn = document.getElementById('mobileMenuBtn');
    const iconOpen = document.getElementById('mobileMenuIconOpen');
    const iconClose = document.getElementById('mobileMenuIconClose');
    if (menu) menu.classList.add('hidden');
    if (btn) btn.setAttribute('aria-expanded', 'false');
    if (iconOpen) iconOpen.classList.remove('hidden');
    if (iconClose) iconClose.classList.add('hidden');
    document.body.style.overflow = '';
};

window.toggleMobileMenu = function() {
    const menu = document.getElementById('mobileMenu');
    const btn = document.getElementById('mobileMenuBtn');
    const iconOpen = document.getElementById('mobileMenuIconOpen');
    const iconClose = document.getElementById('mobileMenuIconClose');
    if (!menu) return;
    const willOpen = menu.classList.contains('hidden');
    menu.classList.toggle('hidden', !willOpen);
    if (btn) btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    if (iconOpen) iconOpen.classList.toggle('hidden', willOpen);
    if (iconClose) iconClose.classList.toggle('hidden', !willOpen);
    document.body.style.overflow = willOpen ? 'hidden' : '';
};

window.addEventListener('resize', function() {
    if (window.innerWidth >= 1024) window.closeMobileMenu();
});

document.addEventListener('click', function(e) {
    const menu = document.getElementById('mobileMenu');
    const header = document.querySelector('header');
    if (menu && !menu.classList.contains('hidden') && header && !header.contains(e.target)) {
        window.closeMobileMenu();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') window.closeMobileMenu();
});

// Subtle scroll-triggered transform motion (never hides opacity)
document.addEventListener('DOMContentLoaded', function() {
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const items = document.querySelectorAll('.rnr-scroll-pop');
    if (!items.length) return;
    const io = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-inview');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.06, rootMargin: '60px 0px' });
    items.forEach(el => io.observe(el));
});

// Smooth mouse follow glow + interactive card radial spotlight (desktop fine-pointer only)
document.addEventListener('DOMContentLoaded', function() {
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const aura = document.createElement('div');
    aura.id = 'rnrCursorAura';
    const ring = document.createElement('div');
    ring.id = 'rnrCursorRing';
    document.body.appendChild(aura);
    document.body.appendChild(ring);

    let targetX = -100, targetY = -100;
    let auraX = -100, auraY = -100;
    let ringX = -100, ringY = -100;
    let rafId = null;
    let visible = false;

    function tick() {
        auraX += (targetX - auraX) * 0.14;
        auraY += (targetY - auraY) * 0.14;
        ringX += (targetX - ringX) * 0.28;
        ringY += (targetY - ringY) * 0.28;

        aura.style.left = auraX + 'px';
        aura.style.top = auraY + 'px';
        ring.style.left = ringX + 'px';
        ring.style.top = ringY + 'px';

        if (Math.abs(targetX - auraX) > 0.2 || Math.abs(targetY - auraY) > 0.2) {
            rafId = requestAnimationFrame(tick);
        } else {
            rafId = null;
        }
    }

    document.addEventListener('mousemove', function(e) {
        targetX = e.clientX;
        targetY = e.clientY;
        if (!visible) {
            auraX = ringX = targetX;
            auraY = ringY = targetY;
            aura.style.opacity = '1';
            ring.style.opacity = '1';
            visible = true;
        }
        if (!rafId) rafId = requestAnimationFrame(tick);

        const card = e.target.closest('.rnr-card, .rnr-career-card');
        if (card) {
            const rect = card.getBoundingClientRect();
            card.style.setProperty('--rnr-mx', (e.clientX - rect.left) + 'px');
            card.style.setProperty('--rnr-my', (e.clientY - rect.top) + 'px');
        }

        const interactive = e.target.closest('a, button, select, [role="button"], .rnr-card, .rnr-city-card, .rnr-collection-card');
        ring.classList.toggle('is-active', Boolean(interactive));
    }, { passive: true });

    document.addEventListener('mousedown', function() { ring.classList.add('is-pressed'); });
    document.addEventListener('mouseup', function() { ring.classList.remove('is-pressed'); });
    document.addEventListener('mouseleave', function() {
        aura.style.opacity = '0';
        ring.style.opacity = '0';
        visible = false;
    });
});
</script>
@stack('scripts')
</body>
</html>
