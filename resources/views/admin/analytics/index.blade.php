@extends('admin.layouts.app')

@section('title', 'Website Analytics — ' . ucwords(str_replace('_', ' ', $section)))
@section('page_title', 'Website Analytics — ' . ucwords(str_replace('_', ' ', $section)))

@section('content')
@php
    $canExport = auth()->user()?->hasPermission('can_export') ?? false;
    $canSettings = auth()->user()?->hasPermission('settings') ?? false;
    $reportSlug = in_array($section, ['overview','properties','projects','locations','sources','devices','campaigns','leads','searches','conversions','behaviour'], true) ? $section : 'overview';
    $mainSections = [
        'overview' => 'Overview',
        'realtime' => 'Live Visitors',
        'locations' => 'Locations',
        'properties' => 'Properties',
        'sources' => 'Traffic Sources',
        'scores' => 'Lead Scoring',
        'seo' => 'Google SEO / GA4',
        'export' => 'Export Center',
    ];
    if ($canSettings) {
        $mainSections['settings'] = 'Settings';
    }
    $parentGroup = [
        'projects' => 'properties',
        'searches' => 'properties',
        'campaigns' => 'sources',
        'devices' => 'sources',
        'behaviour' => 'sources',
        'leads' => 'scores',
        'conversions' => 'scores',
    ][$section] ?? $section;
    $drilldowns = match ($parentGroup) {
        'properties' => ['properties' => 'Properties', 'projects' => 'Projects', 'searches' => 'Search Terms'],
        'sources' => ['sources' => 'Traffic Sources', 'campaigns' => 'Campaigns', 'devices' => 'Devices', 'behaviour' => 'Customer Behaviour'],
        'scores' => ['scores' => 'Lead Scoring', 'leads' => 'Lead Attribution', 'conversions' => 'Conversions'],
        default => [],
    };
    $exportReports = [
        'overview' => ['Daily Traffic Summary', 'Sessions and unique visitors grouped by day'],
        'properties' => ['Property Performance', 'Views, unique viewers, WhatsApp/call clicks, brochures & popularity'],
        'projects' => ['Project Performance', 'Project-level view, engagement and enquiry summary'],
        'locations' => ['Location Analytics', 'Country, state, city search demand vs active inventory & enquiries'],
        'sources' => ['Traffic Sources', 'Direct, Google, Social, Referral & Email sessions breakdown'],
        'devices' => ['Device Analytics', 'Mobile vs Desktop session share'],
        'campaigns' => ['Campaign Attribution', 'UTM source/campaign leads and confirmed sales'],
        'leads' => ['Lead Attribution & Scores', 'Attributed leads with source, campaign & Cold/Warm/Hot classification'],
        'searches' => ['Search & Filter Behaviour', 'Searches, location selections, budget/type filters & zero results'],
        'conversions' => ['Conversion Funnel Stages', 'Current CRM lead pipeline counts across stages'],
        'behaviour' => ['Customer Event Behaviour', 'All consented event totals and unique sessions'],
    ];
@endphp

<style>
    .rnr-bar-track { width: 100%; height: 9px; border-radius: 9999px; background: #e2e8f0; overflow: hidden; margin-top: 6px; }
    .rnr-bar-fill { height: 100%; border-radius: 9999px; background: linear-gradient(90deg, #06b6d4, #0d9488); transition: width 0.35s ease; }
    .rnr-kpi-card { transition: transform 0.2s ease, border-color 0.2s ease; }
    .rnr-kpi-card:hover { transform: translateY(-2px); border-color: #06b6d4; }
    .rnr-chart-card { transition: border-color 0.2s ease, box-shadow 0.2s ease; }
    .rnr-chart-card:hover { border-color: #67e8f9; box-shadow: 0 8px 24px -8px rgba(8, 145, 178, 0.14); }
    .rnr-chart-svg { width: 100%; height: auto; display: block; overflow: visible; }
    .rnr-col-bar { transition: opacity 0.2s ease; }
    .rnr-col-bar:hover { opacity: 0.82; }
    .rnr-donut-wrap { display: flex; flex-wrap: wrap; align-items: center; gap: 18px; }
    .rnr-donut-legend { flex: 1 1 185px; min-width: 0; }
    .rnr-donut-slice { transition: opacity 0.2s ease; cursor: pointer; }
    .rnr-donut-slice:hover { opacity: 0.84; }
    .rnr-legend-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 6px 0; border-bottom: 1px solid #f1f5f9; }
    .rnr-legend-row:last-child { border-bottom: none; }
    .rnr-funnel-row { display: grid; grid-template-columns: minmax(95px, 34%) 1fr 54px; align-items: center; gap: 10px; }
    .rnr-badge-mini { font-size: 11px; line-height: 1.25; }
    .rnr-nav-pill:hover { border-color: #22d3ee; }
    .rnr-chart-tooltip { position: fixed; pointer-events: none; z-index: 9999; background: #09121d; color: #f8fafc; font-size: 12px; font-weight: 700; padding: 6px 11px; border-radius: 10px; border: 1px solid rgba(34,211,238,0.4); box-shadow: 0 10px 25px rgba(9,18,29,0.35); transform: translate(-50%, -115%); white-space: nowrap; }
    @media print { nav, aside, form, button, .no-print { display: none !important; } }
</style>

{{-- Horizontal Section Navigation Pills (Main Sections Only) --}}
<div class="bg-white rounded-2xl border border-slate-200 p-3 sm:p-4 mb-5 shadow-sm no-print">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <p class="text-xs sm:text-sm text-slate-500">
            First-party consented tracking only (excludes admins &amp; bots). Active window: <strong>{{ config('analytics.active_minutes') }} min</strong>; Engaged session: <strong>10s+</strong>.
        </p>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $settings['enabled'] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                Tracking: {{ $settings['enabled'] ? 'ON' : 'OFF' }}
            </span>
            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $settings['location_enabled'] ? 'bg-cyan-100 text-cyan-700' : 'bg-slate-100 text-slate-600' }}">
                Location: {{ $settings['location_enabled'] ? 'ON' : 'OFF' }}
            </span>
        </div>
    </div>
    <nav class="flex flex-wrap gap-2" aria-label="Analytics reports">
        @foreach($mainSections as $item => $label)
            <a href="{{ route('admin.analytics.index', ['section' => $item]) }}"
               @if($parentGroup === $item) aria-current="page" @endif
               class="rnr-nav-pill px-4 py-1.5 rounded-xl text-xs sm:text-sm font-semibold transition {{ $parentGroup === $item ? 'bg-[#09121d] text-white shadow-sm' : 'bg-slate-50 text-slate-600 border border-slate-200 hover:text-[#0d1b2a]' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>
    @if(!empty($drilldowns))
    <div class="mt-2.5 pt-2.5 border-t border-slate-100 flex flex-wrap items-center gap-2">
        <span class="rnr-badge-mini font-bold uppercase tracking-wider text-slate-400" style="margin-right: 4px;">View:</span>
        @foreach($drilldowns as $subKey => $subLabel)
            <a href="{{ route('admin.analytics.index', ['section' => $subKey]) }}"
               class="px-3 py-1 rounded-lg text-xs font-semibold transition {{ $section === $subKey ? 'bg-cyan-50 text-cyan-800 border border-cyan-300' : 'text-slate-600 hover:bg-slate-100' }}">
                {{ $subLabel }}
            </a>
        @endforeach
    </div>
    @endif
</div>

@if(!$settings['enabled'] && $section !== 'settings')
<div class="mb-5 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 flex flex-wrap items-center justify-between gap-3 shadow-sm">
    <div class="text-sm font-medium">
        <strong>Analytics collection is currently OFF.</strong> Existing retained data stays visible below. Turn on features anytime from Settings.
    </div>
    @if($canSettings)
    <a href="{{ route('admin.analytics.index', ['section' => 'settings']) }}"
       class="px-4 py-2 rounded-xl bg-[#0d1b2a] text-white text-xs font-bold hover:bg-cyan-600 transition">
        Configure Analytics Settings &rarr;
    </a>
    @endif
</div>
@endif

@if($section === 'settings')
<form method="POST" action="{{ route('admin.analytics.settings') }}" class="max-w-5xl space-y-6">
    @csrf
    @method('PUT')

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h2 class="rnr-admin-heading font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-3 mb-4">
            1. Feature Modules &amp; Privacy Toggles
        </h2>
        <div class="grid sm:grid-cols-2 gap-4">
            @php
                $toggleMeta = [
                    'enabled' => ['Analytics Tracking', 'Collect first-party consented visits, events, funnel & lead attribution.'],
                    'location_enabled' => ['Location Detection & Nearby Filters', 'Enable top city selector, browser geolocation & radius/sector filters.'],
                    'recommendations_enabled' => ['Smart Property Recommendations', 'Show personalized recommendations & trending collections on Homepage/Property pages.'],
                    'clarity_enabled' => ['Microsoft Clarity Session Recordings', 'Load consent-gated Clarity heatmaps with strict form/body masking.'],
                ];
            @endphp
            @foreach(['enabled', 'location_enabled', 'recommendations_enabled', 'clarity_enabled'] as $key)
            <label class="flex items-start gap-3 p-4 rounded-xl border border-slate-200 bg-slate-50 hover:border-cyan-400 cursor-pointer transition">
                <input type="hidden" name="{{ $key }}" value="0">
                <input type="checkbox" name="{{ $key }}" value="1" @checked($settings[$key]) class="mt-1 w-4 h-4 accent-cyan-600">
                <span>
                    <span class="block font-bold text-sm sm:text-base text-[#0d1b2a]">{{ $toggleMeta[$key][0] }}</span>
                    <span class="block text-xs text-slate-500 mt-0.5">{{ $toggleMeta[$key][1] }}</span>
                </span>
            </label>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h2 class="rnr-admin-heading font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-3 mb-4">
            2. GA4, Clarity, Search Console &amp; Retention
        </h2>
        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">GA4 Measurement ID</label>
                <input class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-base text-[#0d1b2a] focus:border-cyan-500 outline-none" name="ga4_id" value="{{ $settings['ga4_id'] }}" placeholder="G-XXXXXXXXXX">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">GA4 Property ID</label>
                <input class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-base text-[#0d1b2a] focus:border-cyan-500 outline-none" name="ga4_property_id" value="{{ $settings['ga4_property_id'] }}" placeholder="123456789">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">Microsoft Clarity Project ID</label>
                <input class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-base text-[#0d1b2a] focus:border-cyan-500 outline-none" name="clarity_id" value="{{ $settings['clarity_id'] }}" placeholder="Clarity project token">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">Data Retention Days (7–365)</label>
                <input type="number" min="7" max="365" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-base text-[#0d1b2a] focus:border-cyan-500 outline-none" name="retention_days" value="{{ $settings['retention_days'] }}">
            </div>
        </div>
        <div class="mt-5">
            <label class="block text-sm font-bold text-slate-700 mb-1.5">Google Search Console Verified Site</label>
            <input class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-base text-[#0d1b2a] focus:border-cyan-500 outline-none" name="search_console_site" value="{{ $settings['search_console_site'] }}" placeholder="https://rnrinfra.in/ or sc-domain:rnrinfra.in">
        </div>
        <p class="text-xs text-slate-500 mt-4">GA4 is loaded directly after visitor consent (disable duplicate GTM tags &amp; automatic enhanced measurement in GA4). Enable strict masking in Microsoft Clarity.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-6">
        @foreach(['scores' => '3. Lead Scoring Point Rules', 'weights' => '4. Recommendation Engine Weights'] as $group => $heading)
        <div>
            <h2 class="rnr-admin-heading font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-2.5 mb-4">{{ $heading }}</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                @foreach($settings[$group] as $key => $value)
                <label class="block bg-slate-50 border border-slate-200 rounded-xl p-3">
                    <span class="block text-xs font-bold uppercase text-slate-500 mb-1">{{ str_replace('_', ' ', $key) }}</span>
                    <input class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-base font-bold text-[#0d1b2a] focus:border-cyan-500 outline-none" type="number" min="0" max="100" name="{{ $group }}[{{ $key }}]" value="{{ $value }}">
                </label>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>

    <div class="flex justify-end">
        <button class="px-7 py-3 rounded-xl bg-gradient-to-r from-[#09121d] to-[#162a45] hover:from-teal-700 hover:to-cyan-500 text-white font-bold text-base shadow-lg transition">
            Save Analytics Settings &rarr;
        </button>
    </div>
</form>

@elseif($section === 'seo')
<div class="space-y-5">
    <div class="bg-cyan-50 border border-cyan-200 rounded-2xl p-4 text-sm text-cyan-900 font-medium">
        Google Search Console &amp; GA4 API reports require an authorized Google Cloud Service Account JSON on the server (`GOOGLE_ANALYTICS_CREDENTIALS`) and site property verification.
    </div>

    <form id="google-report-form" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 items-end">
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Provider</label>
            <select name="type" aria-label="Provider" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                <option value="search-console">Search Console</option>
                <option value="ga4">GA4 Data API</option>
                <option value="sitemaps">Sitemap Status</option>
                <option value="inspection">URL Inspection</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Dimension</label>
            <select name="dimension" aria-label="Dimension" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                <option>date</option><option>country</option><option>device</option><option>query</option><option>page</option><option>city</option><option>region</option><option>deviceCategory</option><option>browser</option><option>operatingSystem</option><option>sessionSourceMedium</option><option>sessionCampaignName</option><option>landingPage</option><option>pagePath</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">From</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">To</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Inspect URL / Offset</label>
            <input name="url" aria-label="URL to inspect" placeholder="https://rnrinfra.in/..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
            <input name="offset" type="hidden" value="0">
        </div>
        <button type="submit" class="px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white text-sm font-bold shadow-sm transition">
            Load Report
        </button>
    </form>

    <pre id="google-report-result" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-xs sm:text-sm text-slate-700" style="white-space:pre-wrap;overflow-wrap:anywhere">Select provider and click Load Report to fetch live Google metrics.</pre>

    <script>
    document.getElementById('google-report-form').addEventListener('submit', async e => {
        e.preventDefault();
        const p = new URLSearchParams(new FormData(e.target)), type = p.get('type');
        p.delete('type');
        if (!p.get('url')) p.delete('url');
        if (['inspection', 'sitemaps'].includes(type)) p.delete('dimension');
        const output = document.getElementById('google-report-result');
        output.textContent = 'Loading Google API report...';
        try {
            const r = await fetch('/api/admin/analytics/google/' + type + '?' + p, { headers: { Accept: 'application/json' } });
            output.textContent = JSON.stringify(await r.json(), null, 2);
        } catch {
            output.textContent = 'Google report unavailable. Verify server credentials and API access.';
        }
    });
    </script>
</div>

@else
{{-- Date & Export Toolbar --}}
<form class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-sm flex flex-wrap items-end justify-between gap-3 no-print" method="GET">
    <div class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Period</label>
            <select name="period" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white text-[#0d1b2a]">
                @foreach(['today'=>'Today','yesterday'=>'Yesterday','7'=>'Last 7 days','30'=>'Last 30 days','90'=>'Last 90 days','month'=>'This month','last_month'=>'Last month','year'=>'This year'] as $key=>$label)
                    <option value="{{ $key }}" @selected(request('period','30') == $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">From</label>
            <input type="date" name="from" value="{{ request('from') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">To</label>
            <input type="date" name="to" value="{{ request('to') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        @if(in_array($section, ['properties', 'projects']))
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Property Search</label>
            <input aria-label="Search properties" name="q" value="{{ request('q') }}" placeholder="Filter property name..." class="px-3 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Sort By</label>
            <select aria-label="Sort" name="sort" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                <option value="views">Views</option>
                <option value="enquiries" @selected(request('sort')==='enquiries')>Enquiries</option>
                <option value="title" @selected(request('sort')==='title')>Name</option>
            </select>
        </div>
        @endif
        <button class="px-4 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white text-sm font-bold transition shadow-sm">Apply</button>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-bold transition">
            Print / PDF
        </button>
        @if($canExport)
        <a href="{{ route('admin.analytics.export', array_merge(request()->only('period','from','to'), ['report' => $reportSlug])) }}"
           class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold transition shadow-sm">
            ↓ CSV
        </a>
        <a href="{{ route('admin.analytics.export', array_merge(request()->only('period','from','to'), ['report' => $reportSlug, 'format' => 'xlsx'])) }}"
           class="px-3.5 py-2 rounded-xl bg-[#0d1b2a] hover:bg-cyan-700 text-white text-xs sm:text-sm font-bold transition shadow-sm">
            ↓ Excel (.xlsx)
        </a>
        @endif
    </div>
</form>

<div class="mb-4 text-xs sm:text-sm text-slate-500">
    Showing data from <strong class="text-[#0d1b2a]">{{ $from->toDateString() }}</strong> to <strong class="text-[#0d1b2a]">{{ $to->toDateString() }}</strong> (comparison shows equal preceding period).
</div>

@if($section === 'export')
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
    @foreach($exportReports as $repKey => [$repTitle, $repDesc])
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
        <div class="mb-4">
            <h3 class="font-bold text-base text-[#0d1b2a]">{{ $repTitle }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $repDesc }}</p>
        </div>
        @if($canExport)
        <div class="flex flex-wrap gap-2 pt-3 border-t border-slate-100">
            <a href="{{ route('admin.analytics.export', array_merge(request()->only('period','from','to'), ['report' => $repKey])) }}"
               class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold hover:bg-emerald-100 transition">
                CSV
            </a>
            <a href="{{ route('admin.analytics.export', array_merge(request()->only('period','from','to'), ['report' => $repKey, 'format' => 'xlsx'])) }}"
               class="px-3 py-1.5 rounded-lg bg-cyan-50 text-cyan-700 border border-cyan-200 text-xs font-bold hover:bg-cyan-100 transition">
                Excel (.xlsx)
            </a>
        </div>
        @else
        <div class="text-xs text-slate-400">Requires Export permission.</div>
        @endif
    </div>
    @endforeach
</div>
@endif

@if($section === 'overview')
@php
    $primaryKpis = [
        'sessions' => 'Sessions',
        'estimated_unique_visitors' => 'Unique Visitors',
        'live_visitors' => 'Live Visitors',
        'page_views' => 'Page Views',
        'property_views' => 'Property Views',
        'whatsapp_clicks' => 'WhatsApp Clicks',
        'call_clicks' => 'Call Clicks',
        'brochure_downloads' => 'Brochures',
        'enquiries' => 'Enquiries',
        'average_engagement_seconds' => 'Avg Engagement',
        'session_conversion_percent' => 'Conversion Rate',
        'engagement_percent' => 'Engagement Rate',
    ];
    $chartDefs = [
        'Daily visitors' => ['line', 'Daily unique sessions trend'],
        'Monthly visitors' => ['column', 'Monthly sessions volume'],
        'Traffic sources' => ['donut', 'Acquisition channels share'],
        'Device distribution' => ['donut', 'Mobile vs desktop sessions'],
        'Hourly traffic' => ['column', 'Sessions by hour of day'],
        'Weekly traffic' => ['column', 'Sessions by day of week'],
        'Sequential journey (session-start cohort)' => ['funnel', 'Step-by-step conversion drop-off'],
        'Selected city demand' => ['bars', 'Most searched locations'],
        'Property popularity' => ['bars', 'Top engaging properties'],
        'Campaign sessions' => ['bars', 'UTM campaign performance'],
    ];
@endphp

<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 mb-4">
    @foreach($primaryKpis as $key => $label)
    @php
        $value = $kpis[$key] ?? 0;
        $prevVal = $previous[$key] ?? 0;
    @endphp
    <div class="rnr-kpi-card bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $label }}</div>
        <div class="text-2xl font-extrabold text-[#0d1b2a] mt-1.5">
            {{ $value }}@if(str_contains($key, 'percent'))%@elseif(str_contains($key, 'seconds'))s @endif
        </div>
        @if($key !== 'live_visitors')
        <div class="text-xs text-slate-500 mt-1">Previous: <strong>{{ $prevVal }}</strong></div>
        @else
        <div class="text-xs text-emerald-600 font-semibold mt-1">Active last {{ config('analytics.active_minutes') }}m</div>
        @endif
    </div>
    @endforeach
</div>

<div class="flex flex-wrap items-center gap-2 mb-6">
    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-600 shadow-sm">New Sessions: <strong class="text-[#0d1b2a]">{{ $kpis['new_sessions'] ?? 0 }}</strong></span>
    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-600 shadow-sm">Returning: <strong class="text-[#0d1b2a]">{{ $kpis['returning_sessions'] ?? 0 }}</strong></span>
    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-600 shadow-sm">Project Views: <strong class="text-[#0d1b2a]">{{ $kpis['project_views'] ?? 0 }}</strong></span>
    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-600 shadow-sm">Site Visit Requests: <strong class="text-[#0d1b2a]">{{ $kpis['site_visit_requests'] ?? 0 }}</strong></span>
    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-600 shadow-sm">Bounce Rate: <strong class="text-[#0d1b2a]">{{ $kpis['bounce_percent'] ?? 0 }}%</strong></span>
</div>

<div class="grid md:grid-cols-2 gap-5 mb-6" id="overviewChartsSection">
    @foreach($chartDefs as $chartTitle => [$chartType, $chartSub])
        @include('admin.analytics._chart', [
            'title' => $chartTitle,
            'subtitle' => $chartSub,
            'type' => $chartType,
            'points' => collect($charts[$chartTitle] ?? []),
        ])
    @endforeach
</div>

<div id="rnrChartTooltip" class="rnr-chart-tooltip hidden"></div>
<script>
(() => {
    const tip = document.getElementById('rnrChartTooltip');
    if (!tip) return;
    document.addEventListener('mouseover', (e) => {
        const target = e.target.closest('[data-rnr-tip]');
        if (!target) return;
        tip.textContent = target.getAttribute('data-rnr-tip');
        tip.classList.remove('hidden');
    });
    document.addEventListener('mousemove', (e) => {
        if (tip.classList.contains('hidden')) return;
        tip.style.left = e.clientX + 'px';
        tip.style.top = e.clientY + 'px';
    });
    document.addEventListener('mouseout', (e) => {
        if (e.target.closest('[data-rnr-tip]')) tip.classList.add('hidden');
    });
})();
</script>
@endif

@if($section === 'locations')
<div class="mb-4 p-4 rounded-2xl bg-sky-50 border border-cyan-200 text-cyan-900 text-sm">
    Shows <strong>selected search locations</strong> vs <strong>active inventory</strong> &amp; <strong>property enquiries</strong>. Visitor physical GPS coordinates are never collected; configure Google Analytics API in SEO tab for GA4 approximate city/country breakdown.
</div>
@endif
@if($section === 'projects')
<div class="mb-4 p-4 rounded-2xl bg-sky-50 border border-cyan-200 text-cyan-900 text-sm">
    Project performance aggregates directly from your active property records in the catalog.
</div>
@endif
@if($section === 'scores')
<div class="mb-4 p-4 rounded-2xl bg-cyan-50 border border-cyan-200 text-cyan-900 text-sm">
    <strong>Lead Score Rules:</strong> Calculated from deduplicated engagement events at enquiry submission (capped at 100). <strong>Cold</strong> &lt; 25, <strong>Warm</strong> 25–59, <strong>Hot</strong> 60+.
</div>
@endif

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    @if($rows->count())
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    @foreach(array_keys((array) $rows->first()) as $key)
                    <th scope="col" class="px-4 py-3 font-semibold whitespace-nowrap">{{ ucwords(str_replace('_', ' ', $key)) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($rows as $row)
                <tr class="hover:bg-slate-50">
                    @foreach((array) $row as $key => $value)
                    <td class="px-4 py-3 text-slate-700">
                        @if($key === 'featured_image' && $value)
                            <img src="{{ asset($value) }}" alt="" loading="lazy" class="w-16 h-12 object-cover rounded-lg border border-slate-200">
                        @elseif($key === 'classification')
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $value === 'Hot' ? 'bg-rose-100 text-rose-700' : ($value === 'Warm' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                {{ $value }}
                            </span>
                        @elseif(is_numeric($value) && str_contains($key, 'seconds'))
                            {{ round((float) $value, 1) }}s
                        @else
                            {{ $value ?? 'Unknown' }}
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="p-8 text-center text-slate-500 text-sm">
        No records for this period. Reports populate automatically from real consented visitor activity.
    </div>
    @endif
</div>

@if($rows->hasPages())
<div class="mt-4">{{ $rows->links() }}</div>
@endif

@if($section === 'realtime')
<script>setTimeout(() => { if (!document.hidden) location.reload(); }, 30000);</script>
@endif
@endif
@endsection
