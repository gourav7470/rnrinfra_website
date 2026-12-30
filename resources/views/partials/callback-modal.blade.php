<!-- VIP CALLBACK / BROCHURE MODAL -->
<div id="rnrCallbackModal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 relative animate-[rnrFadeUp_0.25s_ease]">
        <button type="button" onclick="closeCallbackModal()" class="absolute top-4 right-4 w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center font-bold">&times;</button>

        <span class="inline-block text-xs font-bold uppercase tracking-widest bg-cyan-50 text-rnr-teal px-3 py-1 rounded-full mb-2">Direct Developer Desk</span>
        <h3 id="cbModalHeading" class="text-xl font-extrabold text-rnr-dark mb-1">Request VIP Price Sheet &amp; Brochure</h3>
        <p class="text-sm text-slate-500 mb-5">Get floor plans &amp; zero-brokerage builder allotment details.</p>

        <form id="rnrModalForm" class="space-y-3.5">
            <input type="hidden" id="cbPropertyId" value="">
            <input type="hidden" id="cbCity" value="">
            <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;opacity:0;">
                <label>Website <input type="text" id="cbWebsite" value="" tabindex="-1" autocomplete="off"></label>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Your Name *</label>
                <input type="text" id="cbName" required placeholder="e.g. Rohit Sharma" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-base focus:border-cyan-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Phone / WhatsApp Number *</label>
                <input type="tel" id="cbPhone" required placeholder="+91 98765 43210" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-base focus:border-cyan-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Budget Range</label>
                <select id="cbBudget" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-base bg-white focus:border-cyan-500 outline-none">
                    <option value="">Select Investment Budget</option>
                    <option value="Under ₹50 Lac">Under ₹50 Lac</option>
                    <option value="₹50 Lac - ₹1 Cr">₹50 Lac - ₹1 Cr</option>
                    <option value="₹1 Cr - ₹3 Cr">₹1 Cr - ₹3 Cr</option>
                    <option value="₹3 Cr - ₹5 Cr">₹3 Cr - ₹5 Cr</option>
                    <option value="Above ₹5 Cr">Above ₹5 Cr</option>
                </select>
            </div>
            <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-rnr-dark to-rnr-slate hover:from-teal-700 hover:to-cyan-500 text-white font-bold text-sm shadow-lg transition">
                Get Instant Brochure &amp; Callback &rarr;
            </button>
        </form>

        <div id="cbErrorBox" class="hidden mt-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold"></div>
        <div id="cbSuccessBox" class="hidden mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs leading-relaxed"></div>
    </div>
</div>

<!-- SHORTLIST DRAWER MODAL -->
<div id="rnrSavedDrawer" class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex justify-end">
    <div class="bg-white w-full max-w-sm h-full shadow-2xl p-5 flex flex-col">
        <div class="flex items-center justify-between border-b border-slate-200 pb-4 mb-4">
            <h3 class="font-extrabold text-rnr-dark text-lg">Saved Properties</h3>
            <button onclick="toggleSavedDrawer()" class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 font-bold">&times;</button>
        </div>
        <div id="rnrSavedList" class="flex-1 overflow-y-auto space-y-3"></div>
        <a href="{{ route('properties.index') }}" class="mt-4 block text-center py-3 rounded-xl bg-rnr-dark text-white font-bold text-sm hover:bg-cyan-600 transition">
            Explore More Properties
        </a>
    </div>
</div>

<script>
window.openCallbackModal = function(propId = '', propTitle = '', city = '') {
    document.getElementById('cbPropertyId').value = propId || '';
    document.getElementById('cbCity').value = city || '';
    document.getElementById('cbModalHeading').textContent = propTitle ? 'Enquire: ' + propTitle : 'Request VIP Price Sheet & Callback';
    document.getElementById('cbErrorBox').classList.add('hidden');
    document.getElementById('cbSuccessBox').classList.add('hidden');
    document.getElementById('rnrCallbackModal').classList.remove('hidden');
};
window.closeCallbackModal = function() {
    document.getElementById('rnrCallbackModal').classList.add('hidden');
};
document.getElementById('rnrModalForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const box = document.getElementById('cbSuccessBox');
    const errBox = document.getElementById('cbErrorBox');
    errBox.classList.add('hidden');
    const payload = {
        property_id: document.getElementById('cbPropertyId').value || null,
        city: document.getElementById('cbCity').value || null,
        name: document.getElementById('cbName').value.trim(),
        phone: document.getElementById('cbPhone').value.trim(),
        budget: document.getElementById('cbBudget').value || null,
        _hp_website: document.getElementById('cbWebsite')?.value || '',
        source: 'callback_modal'
    };
    const res = await fetch("{{ route('inquiries.store') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Please enter valid details without HTML or links.');
        errBox.textContent = firstErr;
        errBox.classList.remove('hidden');
        return;
    }
    if (data.ok) {
        if(data.analytics_event_id)document.dispatchEvent(new CustomEvent('rnr:lead-confirmed',{detail:{event_id:data.analytics_event_id}}));
        box.innerHTML = `<strong>&#10003; ${data.message}</strong><br><a href="${data.whatsapp_url}" target="_blank" class="inline-block mt-2 px-3 py-1.5 rounded-lg bg-[#25d366] text-white font-bold">Open Instant WhatsApp Chat &rarr;</a>`;
        box.classList.remove('hidden');
        this.reset();
    }
});
</script>
