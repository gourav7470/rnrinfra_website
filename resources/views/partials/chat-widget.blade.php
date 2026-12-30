@php
    $chatWaNum = preg_replace('/\D+/', '', $siteSettings['whatsapp_number'] ?? '917011830509');
    $chatCities = \App\Support\PortalCache::navCities();
@endphp

<style>
    #rnrChatToggleBtn { background: linear-gradient(135deg, #0d1b2a, #0e7490); color: #ffffff; border: 1px solid rgba(34, 211, 238, 0.45); box-shadow: 0 12px 30px rgba(9, 18, 29, 0.35); cursor: pointer; touch-action: manipulation; }
    #rnrChatToggleBtn:hover { transform: translateY(-2px); border-color: #22d3ee; }
    #rnrChatPanel { position: fixed; right: 12px; bottom: 78px; width: calc(100vw - 24px); max-width: 365px; max-height: calc(100dvh - 96px); z-index: 75; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 20px; box-shadow: 0 24px 55px rgba(9, 18, 29, 0.32); display: flex; flex-direction: column; overflow: hidden; }
    @media (max-width: 479px) {
        #rnrChatToggleBtn { padding: 8px 12px !important; font-size: 12px !important; }
        #rnrChatPanel { bottom: 74px; }
    }
    #rnrChatPanel.hidden, #rnrChatActiveView.hidden { display: none !important; }
    .rnr-chat-active { display: flex; flex: 1 1 auto; flex-direction: column; min-height: 0; }
    .rnr-chat-head { background: linear-gradient(135deg, #09121d, #0f2942); color: #ffffff; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .rnr-chat-msgs { flex: 1; min-height: 210px; max-height: 300px; overflow-y: auto; padding: 14px; background: #f8fafc; display: flex; flex-direction: column; gap: 10px; }
    .rnr-chat-bubble { max-width: 86%; padding: 9px 12px; border-radius: 14px; font-size: 13px; line-height: 1.45; word-wrap: break-word; }
    .rnr-chat-bot { align-self: flex-start; background: #ffffff; color: #0f172a; border: 1px solid #e2e8f0; border-bottom-left-radius: 4px; }
    .rnr-chat-user { align-self: flex-end; background: #0891b2; color: #ffffff; border-bottom-right-radius: 4px; font-weight: 500; }
    .rnr-chat-chip { padding: 5px 10px; border-radius: 9999px; background: #ecfeff; color: #0e7490; border: 1px solid #a5f3fc; font-size: 11.5px; font-weight: 700; cursor: pointer; transition: all 0.15s ease; }
    .rnr-chat-chip:hover { background: #0891b2; color: #ffffff; border-color: #0891b2; }
</style>

<!-- Chat Launcher Button (Positioned in floating bottom-right stack) -->
<button type="button" id="rnrChatToggleBtn" onclick="toggleRnrChat()"
        aria-expanded="false" aria-controls="rnrChatPanel"
        class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-full text-xs sm:text-sm font-bold transition">
    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 shrink-0"></span>
    <svg class="w-4 h-4 shrink-0 text-cyan-300" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    <span>Chat With Us</span>
</button>

<!-- Interactive Pre-Chat + Property Advisor Panel -->
<div id="rnrChatPanel" class="hidden" role="dialog" aria-label="RNR Infra Live Property Chat">
    <div class="rnr-chat-head">
        <div class="min-w-0">
            <div class="font-extrabold text-sm flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                <span>RNR Property Advisor</span>
            </div>
            <div id="rnrChatSubTitle" class="text-[11px] text-cyan-300 truncate">Buy • Rent • PG • Site Visits</div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" id="rnrChatResetBtn" onclick="resetRnrChat()" class="hidden px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-bold text-slate-200">
                Reset
            </button>
            <button type="button" onclick="toggleRnrChat(false)" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold flex items-center justify-center">&times;</button>
        </div>
    </div>

    <!-- STEP 1: PRE-CHAT DETAILS GATE (Name, Mobile, Location required before chat starts) -->
    <form id="rnrChatPreForm" class="p-4 space-y-3 bg-white">
        <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;opacity:0;">
            <label>Website <input type="text" id="chatGateHp" value="" tabindex="-1" autocomplete="off"></label>
        </div>
        <p class="text-xs font-semibold text-slate-600 leading-relaxed">
            Chat start karne se pehle apna <strong>Name</strong>, <strong>Mobile</strong> aur <strong>Location</strong> enter karein:
        </p>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Your Name *</label>
            <input type="text" id="chatGateName" required maxlength="100" placeholder="e.g. Rahul Sharma"
                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:border-cyan-500 outline-none">
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Mobile / WhatsApp No. *</label>
            <input type="tel" id="chatGatePhone" required maxlength="20" placeholder="10-digit mobile number"
                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:border-cyan-500 outline-none">
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Location / Preferred City *</label>
            <input type="text" id="chatGateLocation" list="rnrChatCityOptions" required maxlength="100"
                   placeholder="e.g. Noida Sector 62, Gurugram, Mumbai"
                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:border-cyan-500 outline-none">
            <datalist id="rnrChatCityOptions">
                @foreach($chatCities as $cc)
                    <option value="{{ $cc->name }}">
                @endforeach
            </datalist>
        </div>

        <div id="rnrChatGateErr" class="hidden p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold"></div>

        <button type="submit" id="rnrChatStartBtn"
                class="w-full py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-600 hover:from-cyan-400 hover:to-teal-500 text-white font-bold text-sm shadow transition">
            Start Chat &rarr;
        </button>
    </form>

    <!-- STEP 2: ACTIVE LIVE CHAT CONVERSATION -->
    <div id="rnrChatActiveView" class="hidden rnr-chat-active">
        <div id="rnrChatMessages" class="rnr-chat-msgs"></div>

        <div class="px-3 py-2 bg-white border-t border-slate-100 flex flex-wrap gap-1.5">
            <button type="button" onclick="sendChatQuick('Buy property')" class="rnr-chat-chip">Buy Property</button>
            <button type="button" onclick="sendChatQuick('Rent flat or office')" class="rnr-chat-chip">On Rent</button>
            <button type="button" onclick="sendChatQuick('PG / Co-living')" class="rnr-chat-chip">PG Rooms</button>
            <button type="button" onclick="sendChatQuick('Post property free')" class="rnr-chat-chip">Post FREE</button>
        </div>

        <form id="rnrChatSendForm" class="p-2.5 bg-white border-t border-slate-200 flex items-center gap-2">
            <input type="text" id="rnrChatMsgInput" autocomplete="off" placeholder="Type your query..."
                   class="flex-1 min-w-0 px-3 py-2 rounded-xl border border-slate-300 text-sm focus:border-cyan-500 outline-none">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-rnr-dark text-white text-xs font-bold hover:bg-cyan-700 transition shrink-0">
                Send
            </button>
        </form>
    </div>
</div>

<script>
(() => {
    const KEY = 'rnr_chat_session_v1';
    const waBase = 'https://wa.me/{{ $chatWaNum }}';
    const panel = document.getElementById('rnrChatPanel');
    const toggleBtn = document.getElementById('rnrChatToggleBtn');
    const preForm = document.getElementById('rnrChatPreForm');
    const activeView = document.getElementById('rnrChatActiveView');
    const msgsBox = document.getElementById('rnrChatMessages');
    const resetBtn = document.getElementById('rnrChatResetBtn');
    const subTitle = document.getElementById('rnrChatSubTitle');
    const errBox = document.getElementById('rnrChatGateErr');
    const locInp = document.getElementById('chatGateLocation');

    function loadState() {
        try { return JSON.parse(sessionStorage.getItem(KEY) || 'null'); } catch { return null; }
    }
    function saveState(st) {
        try { sessionStorage.setItem(KEY, JSON.stringify(st)); } catch {}
    }

    function escHtml(s) {
        return String(s ?? '').replace(/[&<>"']/g, ch => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[ch]));
    }

    function renderMessages(state) {
        if (!msgsBox || !state) return;
        msgsBox.innerHTML = '';
        (state.messages || []).forEach(m => {
            const div = document.createElement('div');
            div.className = 'rnr-chat-bubble ' + (m.from === 'user' ? 'rnr-chat-user' : 'rnr-chat-bot');
            div.innerHTML = m.html || escHtml(m.text);
            msgsBox.appendChild(div);
        });
        msgsBox.scrollTop = msgsBox.scrollHeight;
    }

    function showChatPhase(state) {
        const active = Boolean(state && state.started);
        preForm?.classList.toggle('hidden', active);
        activeView?.classList.toggle('hidden', !active);
        resetBtn?.classList.toggle('hidden', !active);
        if (active && subTitle) {
            subTitle.textContent = state.name + ' • ' + state.location;
            renderMessages(state);
        } else if (subTitle) {
            subTitle.textContent = 'Buy • Rent • PG • Site Visits';
        }
    }

    window.toggleRnrChat = function(force) {
        if (!panel) return;
        const willOpen = typeof force === 'boolean' ? force : panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !willOpen);
        toggleBtn?.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        if (willOpen && locInp && !locInp.value) {
            const detected = window._rnrDetectedCityName || sessionStorage.getItem('rnr-session-city') || '';
            if (detected) locInp.value = detected.charAt(0).toUpperCase() + detected.slice(1);
        }
        showChatPhase(loadState());
    };

    window.resetRnrChat = function() {
        try { sessionStorage.removeItem(KEY); } catch {}
        showChatPhase(null);
    };

    async function handleChatQuery(text) {
        const clean = String(text || '').trim();
        if (!clean) return;
        const state = loadState();
        if (!state || !state.started) return;

        state.messages.push({ from: 'user', text: clean });
        saveState(state);
        renderMessages(state);

        let replyHtml = '';
        const lower = clean.toLowerCase();
        if (lower.includes('post') || lower.includes('free')) {
            replyHtml = `Aap apni property <strong>FREE</strong> list kar sakte hain 👉 <a href="{{ route('member.properties.create') }}" class="underline font-bold text-cyan-700">Post Property FREE</a>`;
        } else {
            try {
                const qs = new URLSearchParams({ q: clean });
                if (state.location) qs.set('city', state.location.toLowerCase().split(/[\s,]+/)[0]);
                const res = await fetch(`{{ route('properties.autocomplete') }}?${qs.toString()}`);
                const items = await res.json();
                if (Array.isArray(items) && items.length) {
                    replyHtml = `<strong>${escHtml(state.location)} matching options:</strong><ul style="margin:6px 0;padding-left:14px;">` +
                        items.slice(0, 3).map(it => `<li style="margin-bottom:4px;"><a href="${escHtml(it.url)}" class="underline font-bold text-cyan-700">${escHtml(it.title)}</a> (${escHtml(it.price)})</li>`).join('') +
                        `</ul>`;
                }
            } catch {}
            if (!replyHtml) {
                const browsePath = lower.includes('pg') ? '{{ route('properties.pg') }}'
                    : (lower.includes('rent') ? '{{ route('properties.rent') }}'
                    : (lower.includes('buy') ? '{{ route('properties.buy') }}' : '{{ route('properties.index') }}'));
                replyHtml = `Aap yahan live options dekh sakte hain 👉 <a href="${browsePath}" class="underline font-bold text-cyan-700">Browse Properties</a>`;
            }
        }

        const waMsg = `Hello RNR Infra, I started a chat.\nName: ${state.name}\nMobile: ${state.phone}\nLocation: ${state.location}\nQuery: ${clean}`;
        replyHtml += `<div style="margin-top:6px;"><a href="${waBase}?text=${encodeURIComponent(waMsg)}" target="_blank" rel="noopener" class="inline-block px-2.5 py-1 rounded-lg bg-[#25d366] text-white text-[11px] font-bold">Continue on WhatsApp &rarr;</a></div>`;

        state.messages.push({ from: 'bot', html: replyHtml });
        saveState(state);
        renderMessages(state);
    }

    window.sendChatQuick = function(msg) { handleChatQuery(msg); };

    preForm?.addEventListener('submit', async function(e) {
        e.preventDefault();
        errBox?.classList.add('hidden');
        const name = document.getElementById('chatGateName')?.value.trim() || '';
        const phone = document.getElementById('chatGatePhone')?.value.trim() || '';
        const location = locInp?.value.trim() || '';
        const hp = document.getElementById('chatGateHp')?.value || '';
        const startBtn = document.getElementById('rnrChatStartBtn');

        if (!name || !phone || !location) {
            if (errBox) { errBox.textContent = 'Name, Mobile aur Location teeno zaroori hain.'; errBox.classList.remove('hidden'); }
            return;
        }
        if (startBtn) { startBtn.disabled = true; startBtn.textContent = 'Starting...'; }
        try {
            const res = await fetch('{{ route('inquiries.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    name, phone, city: location,
                    message: 'Website Live Chat Started (' + location + ')',
                    source: 'website_chat',
                    _hp_website: hp
                })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                const msg = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Please check details.');
                if (errBox) { errBox.textContent = msg; errBox.classList.remove('hidden'); }
                return;
            }
            window.rnrAnalytics?.track('enquiry_start');
            const newState = {
                started: true,
                name,
                phone,
                location,
                messages: [{
                    from: 'bot',
                    html: `Namaste <strong>${escHtml(name)}</strong>! <strong>${escHtml(location)}</strong> me aap Buy, Rent, PG ya Site Visit ke liye kya dekhna chahte hain? Neeche choose karein ya type karein.`
                }]
            };
            saveState(newState);
            showChatPhase(newState);
        } catch {
            if (errBox) { errBox.textContent = 'Network issue — please retry.'; errBox.classList.remove('hidden'); }
        } finally {
            if (startBtn) { startBtn.disabled = false; startBtn.innerHTML = 'Start Chat &rarr;'; }
        }
    });

    document.getElementById('rnrChatSendForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const inp = document.getElementById('rnrChatMsgInput');
        if (!inp || !inp.value.trim()) return;
        const txt = inp.value.trim();
        inp.value = '';
        handleChatQuery(txt);
    });

    const saved = loadState();
    if (saved && saved.started) showChatPhase(saved);
})();
</script>
