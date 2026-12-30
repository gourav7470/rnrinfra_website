@php
    $analyticsSettings = \App\Support\Analytics::settings();
    $analyticsPublic = [
        'enabled' => $analyticsSettings['enabled'] && !auth()->user()?->canAccessAdminPanel(),
        'location' => $analyticsSettings['location_enabled'],
        'recommendations' => $analyticsSettings['recommendations_enabled'],
        'consent' => session('analytics_consent'),
        'ga4' => $analyticsSettings['ga4_id'],
        'clarity' => $analyticsSettings['clarity_enabled'] ? $analyticsSettings['clarity_id'] : '',
        'propertyId' => request()->routeIs('properties.show') && isset($property) ? $property->id : null,
        'campaigns' => config('analytics.campaigns'),
        'page' => \App\Support\Analytics::page(request()->path() === '/' ? '/' : '/'.request()->path()),
    ];
@endphp
@if($analyticsPublic['enabled'] || $analyticsPublic['location'] || $analyticsPublic['recommendations'])
<style>
    .rnr-consent-card {
        position: fixed; bottom: 14px; left: 14px; max-width: 440px; width: calc(100vw - 28px);
        z-index: 9998; background: #09121d; color: #e2e8f0;
        border: 1px solid rgba(6, 182, 212, 0.35); border-radius: 16px;
        padding: 16px 18px; box-shadow: 0 20px 45px rgba(9, 18, 29, 0.45);
    }
    .rnr-consent-card[hidden], [hidden] { display: none !important; }
</style>

@if($analyticsPublic['enabled'])
<div id="rnr-consent" class="rnr-consent-card" role="region" aria-label="Privacy choices" @if(session()->has('analytics_consent')) hidden @endif>
    <div class="text-sm font-bold text-white mb-1">Privacy &amp; Location Preferences</div>
    <p class="text-xs text-slate-300 leading-relaxed mb-3">
        Allow optional analytics to help us tailor property insights (anonymous visits, GA4 &amp; masked recordings). Browsing and enquiries always work without tracking.
        <a href="/analytics-privacy" class="text-cyan-400 underline font-semibold">Details</a>
    </p>
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" data-rnr-consent="true"
                class="px-3.5 py-1.5 rounded-lg bg-gradient-to-r from-cyan-500 to-teal-600 text-white text-xs font-bold shadow transition">
            Accept analytics
        </button>
        <button type="button" data-rnr-consent="false"
                class="px-3.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition">
            Reject analytics
        </button>
    </div>
</div>
@endif

<script id="rnr-analytics-config" type="application/json">{!! json_encode($analyticsPublic, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
<script src="{{ asset('js/rnr-analytics.js') }}" defer></script>
@endif
