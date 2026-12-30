@extends('layouts.app')
@section('title','Analytics and location privacy — RNR Infra')
@section('content')
<section class="max-w-4xl mx-auto px-4 py-12 space-y-4">
<h1 class="text-3xl font-bold">Analytics and location privacy</h1>
<p>Optional analytics starts only after you accept it. Rejecting analytics does not prevent property browsing or enquiries. Use Privacy choices to withdraw consent or delete analytics associated with your current browser session.</p>
<p>We measure anonymous page and property activity, contact clicks, search location choices, device category and permitted campaign attribution. We do not store your raw IP address or exact GPS coordinates in analytics. A selected city describes your search preference, not your physical location.</p>
<p>Use current location requests browser permission. Coordinates are used in your browser to find the nearest configured city and are not sent to our analytics services. You can always choose a city manually.</p>
<p>When configured, Google Analytics and Microsoft Clarity receive consented activity. Contact forms and page text are masked for recordings. Customer names, emails, phone numbers and precise coordinates are excluded from analytics event payloads. Enquiry details are stored separately in our internal CRM to respond to your request.</p>
<p>Raw analytics retention is {{ \App\Support\Analytics::settings()['retention_days'] }} days, subject to the daily retention task. Your city preference and recently viewed property identifiers are remembered locally only after consent. Contact us for assistance with older browser identifiers or enquiry data.</p>
<div class="flex flex-wrap items-center gap-4 pt-2">
<a href="{{ route('page.privacy') }}" class="underline font-semibold text-cyan-700">Privacy Policy</a>
<a href="{{ route('page.terms') }}" class="underline font-semibold text-cyan-700">Terms &amp; Conditions</a>
<a href="{{ route('contact') }}" class="underline font-semibold text-cyan-700">Contact RNR Infra</a>
<button type="button" id="rnr-delete-data" class="px-3.5 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold hover:bg-rose-100 transition">Delete my analytics data</button>
</div>
</section>
@endsection
