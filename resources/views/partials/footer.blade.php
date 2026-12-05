@php
    $waNumber = preg_replace('/\D+/', '', $siteSettings['whatsapp_number'] ?? '917011830509');
    $callPhone = $siteSettings['calling_phone'] ?? '+91 7011830509';
    $telHref = 'tel:' . preg_replace('/\s+/', '', $callPhone);
@endphp

<footer class="bg-gradient-to-b from-[#0c1929] via-[#09121d] to-[#060d16] text-slate-300 relative overflow-hidden mt-12">
    <div class="h-[3px] w-full rnr-glow-divider"></div>
    <div class="pointer-events-none absolute -top-28 -left-24 w-80 h-80 rounded-full bg-cyan-500/10 blur-3xl rnr-orb-float"></div>
    <div class="pointer-events-none absolute -bottom-28 -right-24 w-96 h-96 rounded-full bg-amber-400/10 blur-3xl rnr-orb-float" style="animation-delay: -3.5s;"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 pt-14 pb-10">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">

            <!-- Column 1: Brand & Both Addresses -->
            <div>
                <a href="{{ route('home') }}" class="inline-block mb-4 hover:scale-105 transition">
                    <img src="{{ asset($siteSettings['logo_white'] ?? 'uploads/brand/newlogo_white.png') }}" alt="RNR Infra" class="h-12 w-auto" loading="lazy" decoding="async">
                </a>
                <p class="text-base leading-relaxed text-slate-200 mb-6">
                    {{ $siteSettings['tagline'] ?? "India's Trusted Real Estate Investment Advisory" }} — Delivering Verified Commercial Hubs, High-Street Retail &amp; Luxury Residences.
                </p>

                <ul class="space-y-3.5 mb-6 text-[15.5px]">
                    <li class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-400 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        </span>
                        <div>
                            <span class="block text-xs uppercase tracking-wider text-amber-400 font-bold">Corporate Office</span>
                            <a href="https://maps.google.com/?q={{ urlencode($siteSettings['corporate_address'] ?? 'C-12/6, Sector 85, NOIDA') }}" target="_blank" class="text-slate-100 hover:text-cyan-400 transition">
                                {{ $siteSettings['corporate_address'] ?? 'C-12/6, Cotton Jersey, Sector 85, NOIDA' }}
                            </a>
                        </div>
                    </li>
                    @if(!empty($siteSettings['branch_address']))
                    <li class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-400 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                        </span>
                        <div>
                            <span class="block text-xs uppercase tracking-wider text-amber-400 font-bold">Branch Office</span>
                            <a href="https://maps.google.com/?q={{ urlencode($siteSettings['branch_address']) }}" target="_blank" class="text-slate-100 hover:text-cyan-400 transition">
                                {{ $siteSettings['branch_address'] }}
                            </a>
                        </div>
                    </li>
                    @endif
                    <li class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-400 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        </span>
                        <div>
                            <span class="block text-xs uppercase tracking-wider text-amber-400 font-bold">Advisory Hotline</span>
                            <a href="{{ $telHref }}" class="text-slate-100 hover:text-cyan-400 transition">{{ $callPhone }}</a>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-400 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        </span>
                        <div>
                            <span class="block text-xs uppercase tracking-wider text-amber-400 font-bold">Official Email</span>
                            <a href="mailto:{{ $siteSettings['email'] ?? 'info@rnrinfra.in' }}" class="text-slate-100 hover:text-cyan-400 transition">{{ $siteSettings['email'] ?? 'info@rnrinfra.in' }}</a>
                        </div>
                    </li>
                </ul>

                <div class="text-sm font-bold uppercase tracking-widest text-white mb-3">Follow Us</div>
                <div class="flex items-center gap-2.5">
                    @if(!empty($siteSettings['facebook_url']))
                    <a href="{{ $siteSettings['facebook_url'] }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-white/5 border border-white/15 flex items-center justify-center text-white hover:bg-cyan-500 hover:border-cyan-500 hover:shadow-[0_0_16px_rgba(0,188,212,0.5)] hover:-translate-y-1 transition" title="Facebook">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                    </a>
                    @endif
                    @if(!empty($siteSettings['instagram_url']))
                    <a href="{{ $siteSettings['instagram_url'] }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-white/5 border border-white/15 flex items-center justify-center text-white hover:bg-pink-600 hover:border-pink-600 hover:shadow-[0_0_16px_rgba(219,39,119,0.5)] hover:-translate-y-1 transition" title="Instagram">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                    </a>
                    @endif
                    @if(!empty($siteSettings['linkedin_url']))
                    <a href="{{ $siteSettings['linkedin_url'] }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-white/5 border border-white/15 flex items-center justify-center text-white hover:bg-sky-600 hover:border-sky-600 hover:shadow-[0_0_16px_rgba(2,132,199,0.5)] hover:-translate-y-1 transition" title="LinkedIn">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg>
                    </a>
                    @endif
                    @if(!empty($siteSettings['youtube_url']))
                    <a href="{{ $siteSettings['youtube_url'] }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-white/5 border border-white/15 flex items-center justify-center text-white hover:bg-red-600 hover:border-red-600 hover:shadow-[0_0_16px_rgba(220,38,38,0.5)] hover:-translate-y-1 transition" title="YouTube">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                    </a>
                    @endif
                    <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-400 hover:bg-[#25d366] hover:text-white hover:shadow-[0_0_16px_rgba(37,211,102,0.55)] hover:-translate-y-1 transition" title="WhatsApp">
                        @include('partials.whatsapp-icon', ['class' => 'w-4 h-4'])
                    </a>
                </div>
            </div>

            <!-- Column 2: Useful Links -->
            <div>
                <h3 class="text-white font-bold text-xl pb-3 mb-5 relative">
                    Useful Links
                    <span class="absolute left-0 bottom-0 w-12 h-[3px] rounded rnr-glow-divider"></span>
                </h3>
                <ul class="space-y-3 text-base">
                    <li><a href="{{ route('home') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Home</a></li>
                    <li><a href="{{ route('page.story') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Our Story</a></li>
                    <li><a href="{{ route('page.diligence') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Due Diligence Process</a></li>
                    <li><a href="{{ route('page.knowledge') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Knowledge Centre</a></li>
                    <li><a href="{{ route('page.why-cre') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Why Commercial Real Estate</a></li>
                    <li><a href="{{ route('page.careers') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Careers</a></li>
                    <li><a href="{{ route('blog.index') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Blog &amp; Market Insights</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Contact Us</a></li>
                </ul>
            </div>

            <!-- Column 3: Explore Properties -->
            <div>
                <h3 class="text-white font-bold text-xl pb-3 mb-5 relative">
                    Explore Properties
                    <span class="absolute left-0 bottom-0 w-12 h-[3px] rounded rnr-glow-divider"></span>
                </h3>
                <ul class="space-y-3 text-base">
                    <li><a href="{{ route('properties.index', ['category' => 'commercial', 'city' => 'noida']) }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Commercial in Noida</a></li>
                    <li><a href="{{ route('properties.index', ['category' => 'commercial', 'city' => 'gurugram']) }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Commercial in Gurugram</a></li>
                    <li><a href="{{ route('properties.index', ['category' => 'residential', 'city' => 'noida']) }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Residential in Noida</a></li>
                    <li><a href="{{ route('properties.index', ['category' => 'residential', 'city' => 'gurugram']) }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Residential in Gurugram</a></li>
                    <li><a href="{{ route('properties.studio') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Studio Apartments</a></li>
                    <li><a href="{{ route('properties.city', 'mumbai') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Properties in Mumbai</a></li>
                    <li><a href="{{ route('properties.city', 'pune') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Properties in Pune</a></li>
                    <li><a href="{{ route('properties.city', 'goa') }}" class="hover:text-cyan-400 hover:translate-x-1 inline-flex items-center gap-2 transition"><span class="text-amber-400">&rsaquo;</span> Properties in Goa</a></li>
                </ul>
            </div>

            <!-- Column 4: Live DB Newsletter Subscribe -->
            <div>
                <h3 class="text-white font-bold text-xl pb-3 mb-5 relative">
                    Subscribe
                    <span class="absolute left-0 bottom-0 w-12 h-[3px] rounded rnr-glow-divider"></span>
                </h3>
                <div class="bg-white/5 backdrop-blur-md border border-white/15 rounded-2xl p-5 shadow-xl hover:border-cyan-400/40 transition">
                    <p class="text-[15.5px] text-slate-200 leading-relaxed mb-4">
                        Get priority pre-launch price sheets, updates &amp; commercial ROI benchmarks directly.
                    </p>
                    <form id="footerSubscribeForm" class="space-y-3">
                        <input type="email" id="footerSubEmail" required placeholder="Enter email address *"
                               class="w-full px-3.5 py-2.5 rounded-lg bg-rnr-navy border border-white/15 text-white text-[15px] placeholder:text-slate-400 focus:border-cyan-400 outline-none transition">
                        <input type="tel" id="footerSubPhone" placeholder="WhatsApp / Mobile (Optional)"
                               class="w-full px-3.5 py-2.5 rounded-lg bg-rnr-navy border border-white/15 text-white text-[15px] placeholder:text-slate-400 focus:border-cyan-400 outline-none transition">
                        <button type="submit" class="rnr-btn-shine w-full py-3 px-4 rounded-lg bg-gradient-to-r from-cyan-500 to-teal-600 hover:from-cyan-400 hover:to-teal-500 text-white font-bold text-base shadow-lg shadow-cyan-500/25 transition">
                            Subscribe Now &rarr;
                        </button>
                    </form>
                    <div id="footerSubResult" class="hidden mt-3 p-3 rounded-lg bg-emerald-500/15 border border-emerald-500/35 text-emerald-300 text-sm leading-relaxed"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="relative z-10 border-t border-white/10 bg-black/25">
        <div class="max-w-7xl mx-auto px-4 py-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm text-slate-300">
            <p>&copy; {{ date('Y') }} <strong class="text-white">{{ $siteSettings['site_name'] ?? 'RNR Infra' }}</strong>. All Rights Reserved. | Built with Laravel &amp; MySQL</p>
            <div class="flex items-center gap-4">
                <a href="{{ route('page.diligence') }}" class="hover:text-cyan-400 transition">Due Diligence</a>
                <a href="{{ route('contact') }}" class="hover:text-cyan-400 transition">Support</a>
                <a href="#" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;" class="px-3.5 py-1.5 rounded-full bg-cyan-500/15 text-cyan-400 border border-cyan-500/30 font-semibold hover:bg-cyan-500 hover:text-rnr-navy transition">&uarr; Top</a>
            </div>
        </div>
    </div>
</footer>

<script>
document.getElementById('footerSubscribeForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const email = document.getElementById('footerSubEmail').value.trim();
    const phone = document.getElementById('footerSubPhone').value.trim();
    const box = document.getElementById('footerSubResult');
    try {
        const res = await fetch("{{ route('subscribe.store') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ email, phone })
        });
        const data = await res.json();
        if (data.ok) {
            box.innerHTML = `<strong>&#10003; ${data.message}</strong><br><a href="${data.whatsapp_url}" target="_blank" class="underline font-bold text-white inline-block mt-1">Get Brochure on WhatsApp &rarr;</a>`;
            box.classList.remove('hidden');
            this.reset();
        }
    } catch (err) {
        box.textContent = 'Subscription saved. Thank you!';
        box.classList.remove('hidden');
    }
});
</script>
