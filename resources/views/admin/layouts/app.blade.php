<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') — RNR Infra CMS</title>
    <link rel="icon" type="image/png" sizes="180x180" href="{{ asset('uploads/brand/favicon.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('uploads/brand/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/rnr-tailwind.css') }}?v={{ @filemtime(public_path('css/rnr-tailwind.css')) ?: '1' }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    <style>
        html { font-size: 16px; overflow-x: clip; }
        @media (min-width: 640px) { html { font-size: 17.5px; } }
        body { font-family: 'Poppins', system-ui, sans-serif; font-size: 1rem; overflow-x: clip; }
        .rnr-admin-nav > a { font-size: 16px; }
        @media (min-width: 1280px) { .rnr-admin-nav > a { font-size: 17px; } }
        .rnr-admin-subnav a { font-size: 14.5px; }
        .rnr-admin-heading { font-size: 20px; }
        @media (min-width: 640px) { .rnr-admin-heading { font-size: 22px; } }
        #adminDesktopSidebar { width: 16rem; }
        @media (min-width: 1280px) { #adminDesktopSidebar { width: 18rem; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex">

    <!-- DESKTOP SIDEBAR (Laptop & PC >= 1024px) -->
    <aside id="adminDesktopSidebar" class="bg-[#09121d] text-slate-300 flex-col shrink-0 hidden lg:flex min-h-screen sticky top-0 h-screen">
        <div class="p-5 border-b border-white/10 flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                <img src="{{ asset($siteSettings['logo_white'] ?? 'uploads/brand/newlogo_white.png') }}" alt="RNR" class="h-9 w-auto">
                <span class="text-xs font-bold uppercase tracking-widest bg-cyan-500/20 text-cyan-400 px-2.5 py-0.5 rounded">{{ auth()->user()?->roleLabel() ?? 'Admin' }}</span>
            </a>
        </div>

        <nav class="rnr-admin-nav flex-1 p-3.5 space-y-1.5 overflow-y-auto">
            @include('admin.layouts.nav-items')
        </nav>

        <div class="p-4 border-t border-white/10 space-y-2">
            <a href="{{ route('home') }}" target="_blank" class="block text-center py-2.5 px-3 rounded-lg bg-white/10 hover:bg-white/20 text-white text-sm font-bold transition">
                View Live Website &nearr;
            </a>
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2.5 px-3 rounded-lg bg-rose-500/15 hover:bg-rose-500 text-rose-300 hover:text-white text-sm font-bold transition">
                    Sign Out
                </button>
            </form>
        </div>
    </aside>

    <!-- MOBILE & TABLET DRAWER SIDEBAR (< 1024px) -->
    <div id="adminMobileDrawer" class="hidden fixed inset-0 z-50 bg-slate-950/70 lg:hidden flex">
        <div class="w-72 bg-[#09121d] text-slate-300 h-full flex flex-col shadow-2xl">
            <div class="p-5 border-b border-white/10 flex items-center justify-between">
                <span class="font-extrabold text-white text-base">RNR Admin Menu</span>
                <button type="button" onclick="document.getElementById('adminMobileDrawer').classList.add('hidden')" class="w-8 h-8 rounded-lg bg-white/10 text-white font-bold">&times;</button>
            </div>
            <nav class="rnr-admin-nav flex-1 p-3.5 space-y-1.5 overflow-y-auto">
                @include('admin.layouts.nav-items')
            </nav>
            <div class="p-4 border-t border-white/10">
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-2.5 rounded-lg bg-rose-500 text-white text-sm font-bold">Sign Out</button>
                </form>
            </div>
        </div>
        <div class="flex-1" onclick="document.getElementById('adminMobileDrawer').classList.add('hidden')"></div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white border-b border-slate-200 px-3.5 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-4 sticky top-0 z-30">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <button type="button" onclick="document.getElementById('adminMobileDrawer').classList.remove('hidden')" class="lg:hidden p-2 rounded-lg bg-slate-100 text-[#0d1b2a] shrink-0" title="Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <h1 id="adminHeaderPageTitle" class="text-lg sm:text-2xl font-extrabold text-[#0d1b2a] truncate">@yield('page_title', 'Dashboard')</h1>
            </div>
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                @if(auth()->user()?->hasPermission('properties'))
                <a href="{{ route('admin.properties.create') }}" class="px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg bg-[#0d1b2a] hover:bg-cyan-600 text-white text-sm sm:text-base font-bold transition whitespace-nowrap">
                    + New <span class="hidden sm:inline">Property</span>
                </a>
                @endif
                <a href="{{ route('home') }}" target="_blank" class="px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-sm sm:text-base font-bold whitespace-nowrap">Site &nearr;</a>
                <span class="hidden sm:inline-flex items-center gap-1.5 text-[15px] font-medium text-slate-600">
                    <span>{{ auth()->user()?->name }}</span>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ auth()->user()?->isSuperAdmin() ? 'bg-[#09121d] text-amber-300' : 'bg-cyan-100 text-cyan-800' }}">
                        {{ auth()->user()?->roleLabel() }}
                    </span>
                </span>
            </div>
        </header>

        <main class="p-3.5 sm:p-6 flex-1 min-w-0">
            @if(session('success'))
                <div class="mb-5 p-4 rounded-xl bg-emerald-50 border-2 border-emerald-400 text-emerald-900 text-base font-bold flex flex-wrap items-center justify-between gap-3 shadow-sm">
                    <span>&#10003; {{ session('success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 text-sm font-bold px-2">&times;</button>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-5 p-4 rounded-xl bg-rose-50 border-2 border-rose-300 text-rose-900 text-base font-bold">
                    ! {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-5 p-4 rounded-xl bg-rose-50 border-2 border-rose-300 text-rose-900 text-sm">
                    <div class="font-bold text-base mb-1">Please fix the following errors:</div>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
