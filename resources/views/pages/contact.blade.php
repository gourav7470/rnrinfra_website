@extends('layouts.app')

@section('title', 'Contact Us — RNR Infra Advisory Desk')

@section('content')
@php
    $waNumber = preg_replace('/\D+/', '', $siteSettings['whatsapp_number'] ?? '917011830509');
    $callPhone = $siteSettings['calling_phone'] ?? '+91 7011830509';
    $corpAddr = $siteSettings['corporate_address'] ?? 'C-12/6, Cotton Jersey, Sector 85, NOIDA';
    $email = $siteSettings['email'] ?? 'info@rnrinfra.in';
@endphp

<!-- HERO -->
<section class="bg-gradient-to-br from-rnr-navy via-rnr-dark to-rnr-slate text-white py-14">
    <div class="max-w-4xl mx-auto px-4 text-center">
        <span class="inline-block bg-cyan-500/15 border border-cyan-400/35 text-cyan-300 text-[11px] font-bold uppercase tracking-[2px] px-4 py-1.5 rounded-full mb-3">
            Direct Advisory Desk
        </span>
        <h1 class="text-3xl sm:text-4xl font-extrabold mb-3">Connect with Our Property Specialists</h1>
        <p class="text-slate-300 text-sm sm:text-base max-w-2xl mx-auto leading-relaxed">
            Whether seeking high-yield pre-leased commercial retail, Grade-A IT offices, or ultra-luxury residences, our investment strategists guide you end-to-end.
        </p>
    </div>
</section>

<section class="max-w-7xl mx-auto px-3.5 sm:px-4 py-8 sm:py-12">
    <!-- TOP 4 CONTACT CARDS -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 mb-10 sm:mb-12 -mt-10 sm:-mt-20 relative z-10">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xl hover:-translate-y-1 transition flex flex-col">
            <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            </div>
            <h3 class="font-bold text-rnr-dark mb-1">Corporate Office</h3>
            <p class="text-xs font-semibold text-slate-700 leading-relaxed mb-4 flex-1">{{ $corpAddr }}</p>
            <a href="https://maps.google.com/?q={{ urlencode($corpAddr) }}" target="_blank" class="text-xs font-bold text-rnr-teal hover:underline">Get Directions &rarr;</a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xl hover:-translate-y-1 transition flex flex-col">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            </div>
            <h3 class="font-bold text-rnr-dark mb-1">Priority Phone Hotline</h3>
            <p class="text-sm font-extrabold text-slate-800 mb-1">{{ $callPhone }}</p>
            <p class="text-[11px] text-slate-500 mb-4 flex-1">{{ $siteSettings['office_hours'] ?? 'Mon - Sun: 9:30 AM - 7:30 PM' }}</p>
            <a href="tel:{{ preg_replace('/\s+/', '', $callPhone) }}" class="text-xs font-bold text-rnr-teal hover:underline">Call Now &rarr;</a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xl hover:-translate-y-1 transition flex flex-col">
            <div class="w-11 h-11 rounded-xl bg-green-50 text-green-600 flex items-center justify-center mb-4">
                @include('partials.whatsapp-icon', ['class' => 'w-5 h-5'])
            </div>
            <h3 class="font-bold text-rnr-dark mb-1">Instant WhatsApp Desk</h3>
            <p class="text-sm font-extrabold text-slate-800 mb-1">+{{ $waNumber }}</p>
            <p class="text-[11px] text-slate-500 mb-4 flex-1">Instant Brochures, Floor Plans &amp; RERA Sheets</p>
            <a href="https://wa.me/{{ $waNumber }}" target="_blank" class="text-xs font-bold text-rnr-teal hover:underline">Chat on WhatsApp &rarr;</a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xl hover:-translate-y-1 transition flex flex-col">
            <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </div>
            <h3 class="font-bold text-rnr-dark mb-1">Official Email</h3>
            <p class="text-sm font-bold text-slate-800 mb-1 break-all">{{ $email }}</p>
            <p class="text-[11px] text-slate-500 mb-4 flex-1">Priority Response within 2 Business Hours</p>
            <a href="mailto:{{ $email }}" class="text-xs font-bold text-rnr-teal hover:underline">Send Email &rarr;</a>
        </div>
    </div>

    <!-- 2-COLUMN FORM + INSTITUTIONAL DESKS -->
    <div class="grid lg:grid-cols-12 gap-6 sm:gap-8 mb-12 sm:mb-14 items-start">
        <div class="lg:col-span-7 min-w-0 bg-white rounded-2xl border border-slate-200 p-5 sm:p-8 shadow-sm">
            <h2 class="text-2xl font-extrabold text-rnr-dark mb-1">Schedule a VIP Consultation</h2>
            <p class="text-xs sm:text-sm text-slate-500 mb-6">Your inquiry is stored in our CRM and connected directly to our senior investment desk.</p>

            @if(session('inquiry_success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                <strong>&#10003; {{ session('inquiry_success') }}</strong>
                @if(session('inquiry_wa_url'))
                    <a href="{{ session('inquiry_wa_url') }}" target="_blank" class="inline-block mt-2 px-4 py-2 rounded-lg bg-[#25d366] text-white font-bold text-xs">Send on WhatsApp Now &rarr;</a>
                @endif
            </div>
            @endif

            @if($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm">
                <div class="font-bold mb-1">Please check the following:</div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <form action="{{ route('inquiries.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="source" value="contact_page">
                <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;opacity:0;">
                    <label>Website <input type="text" name="_hp_website" value="" tabindex="-1" autocomplete="off"></label>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm sm:text-[15px] font-bold text-slate-700 mb-1.5">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Rahul Sharma" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-[15.5px] focus:bg-white focus:border-cyan-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm sm:text-[15px] font-bold text-slate-700 mb-1.5">Phone / WhatsApp *</label>
                        <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="+91 98765 43210" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-[15.5px] focus:bg-white focus:border-cyan-500 outline-none">
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm sm:text-[15px] font-bold text-slate-700 mb-1.5">Email Address</label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-[15.5px] focus:bg-white focus:border-cyan-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm sm:text-[15px] font-bold text-slate-700 mb-1.5">Preferred City</label>
                        @php($oldCity = old('city'))
                        <select name="city" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-[15.5px] focus:bg-white focus:border-cyan-500 outline-none">
                            @foreach(['Noida & Greater Noida', 'Gurugram', 'Mumbai', 'Pune', 'Goa'] as $cityOpt)
                                <option value="{{ $cityOpt }}" {{ $oldCity === $cityOpt ? 'selected' : '' }}>{{ $cityOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm sm:text-[15px] font-bold text-slate-700 mb-1.5">Property Category</label>
                        @php($oldCat = old('category'))
                        <select name="category" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-[15.5px] focus:bg-white focus:border-cyan-500 outline-none">
                            @foreach(['Commercial Retail & Food Court', 'Grade-A IT & Office Spaces', 'Luxury Studio Suites', 'Ultra-Luxury Residential', 'Villa Plots' => 'Villa Plots / Land'] as $catVal => $catLabel)
                                @php($val = is_int($catVal) ? $catLabel : $catVal)
                                <option value="{{ $val }}" {{ $oldCat === $val ? 'selected' : '' }}>{{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm sm:text-[15px] font-bold text-slate-700 mb-1.5">Investment Budget</label>
                        @php($oldBudget = old('budget'))
                        <select name="budget" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-[15.5px] focus:bg-white focus:border-cyan-500 outline-none">
                            @foreach(['₹35 Lac - ₹75 Lac', '₹75 Lac - ₹1.5 Cr', '₹1.5 Cr - ₹3 Cr', '₹3 Cr - ₹10 Cr', '₹10 Cr+ Institutional'] as $budOpt)
                                <option value="{{ $budOpt }}" {{ $oldBudget === $budOpt ? 'selected' : '' }}>{{ $budOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="contactMessageBox" class="block text-sm sm:text-[15px] font-bold text-slate-700 mb-1.5">Message / Specific Project</label>
                    <textarea id="contactMessageBox" name="message" rows="3" maxlength="1500"
                              placeholder="Share your preferred unit size, location, or specific project name (e.g. Elan Epic, M3M Sector 72)..."
                              class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 text-[15.5px] leading-relaxed focus:bg-white focus:border-cyan-500 outline-none">{{ old('message', $prefillSubject) }}</textarea>
                    <p class="text-xs text-slate-400 mt-1">Direct links or HTML tags are not permitted.</p>
                </div>

                <button type="submit" class="rnr-btn-shine w-full py-3.5 rounded-xl bg-gradient-to-r from-rnr-navy to-rnr-slate hover:from-teal-700 hover:to-cyan-500 text-white font-bold text-base shadow-lg transition">
                    Submit Consultation Request &rarr;
                </button>
            </form>
        </div>

        <div class="lg:col-span-5 min-w-0 space-y-6">
            <div class="bg-gradient-to-br from-rnr-navy to-rnr-slate text-white rounded-2xl p-6 border border-cyan-500/30 shadow-xl">
                <h3 class="text-lg font-bold mb-4">Specialized Advisory Desks</h3>
                <div class="space-y-3.5 text-xs">
                    <div class="pb-3 border-b border-white/10">
                        <div class="font-bold text-cyan-400">Commercial Leasing &amp; Pre-Leases</div>
                        <p class="text-slate-300 mt-0.5">Anchor tenant lock-in &amp; 8%–12% rental yield advisory</p>
                    </div>
                    <div class="pb-3 border-b border-white/10">
                        <div class="font-bold text-cyan-400">Luxury Residential Desk</div>
                        <p class="text-slate-300 mt-0.5">Penthouses, resort homes &amp; low-rise Aravalli floors</p>
                    </div>
                    <div class="pb-3 border-b border-white/10">
                        <div class="font-bold text-cyan-400">NRI &amp; Global Investor Cell</div>
                        <p class="text-slate-300 mt-0.5">Virtual walkthroughs, FEMA compliance &amp; remote registry</p>
                    </div>
                    <div>
                        <div class="font-bold text-cyan-400">40-Point Due Diligence Cell</div>
                        <p class="text-slate-300 mt-0.5">RERA escrow checks, builder track record &amp; title vetting</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <h3 class="font-bold text-rnr-dark mb-3">Why Partner with RNR Infra?</h3>
                <ul class="space-y-2.5 text-xs text-slate-700 font-medium">
                    <li class="flex items-center gap-2"><span class="text-emerald-600 font-bold">&#10003;</span> Zero Brokerage on Direct Builder Allotments</li>
                    <li class="flex items-center gap-2"><span class="text-emerald-600 font-bold">&#10003;</span> 100% RERA Certified Clear Legal Titles</li>
                    <li class="flex items-center gap-2"><span class="text-emerald-600 font-bold">&#10003;</span> VIP Priority Unit Selection &amp; Price Protection</li>
                    <li class="flex items-center gap-2"><span class="text-emerald-600 font-bold">&#10003;</span> Complimentary Guided Site Inspection Cabs</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- GOOGLE MAP -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h3 class="font-bold text-rnr-dark">Visit RNR Infra Headquarters</h3>
                <p class="text-xs text-slate-500">{{ $corpAddr }}</p>
            </div>
            <a href="https://maps.google.com/?q={{ urlencode($corpAddr) }}" target="_blank" class="text-xs font-bold text-rnr-teal hover:underline">Open in Google Maps &rarr;</a>
        </div>
        <iframe class="w-full h-80 border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d14019.0!2d77.41!3d28.53!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x390ce88c00000001%3A0x1!2sSector+85+Noida!5e0!3m2!1sen!2sin!4v1710000000000"></iframe>
    </div>
</section>
@endsection
