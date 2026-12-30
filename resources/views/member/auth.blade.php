@extends('layouts.app')

@section('title', ($mode === 'register' ? 'Join Free' : 'Sign In') . ' — List or Find Properties on RNR Infra')

@push('styles')
<style>
    .rnr-auth-tab { flex: 1; padding: 12px 16px; border-radius: 12px; font-weight: 700; font-size: 15px; transition: all 0.2s ease; cursor: pointer; }
    .rnr-auth-tab.is-active { background: #0d1b2a; color: #ffffff; box-shadow: 0 6px 18px rgba(13, 27, 42, 0.2); }
    .rnr-auth-tab:not(.is-active) { color: #475569; background: transparent; }
    .rnr-role-chip { display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 10px; border: 1px solid #cbd5e1; font-size: 13px; font-weight: 600; cursor: pointer; background: #fff; color: #334155; }
    .rnr-role-chip input:checked + span { color: #0891b2; font-weight: 700; }
</style>
@endpush

@section('content')
<section class="min-h-[82vh] bg-gradient-to-br from-rnr-navy via-rnr-dark to-rnr-slate py-10 sm:py-16 px-4">
    <div class="max-w-5xl mx-auto grid lg:grid-cols-12 gap-8 items-center">

        <!-- Left Value Proposition -->
        <div class="lg:col-span-5 text-white space-y-5">
            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-400/15 border border-amber-400/40 text-amber-300 text-xs font-bold uppercase tracking-wider">
                100% Free Listing Portal
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold leading-tight">
                Buy, Rent, PG ya Apni Property <span class="text-cyan-400">FREE List</span> Karein
            </h1>
            <p class="text-slate-300 text-base leading-relaxed">
                Sirf 15 second me apna free account banayein. Flat, Room, Shop, Office ya PG direct buyers aur tenants ke saamne live karein — zero hidden charges.
            </p>
            <div class="space-y-3 pt-2 text-sm text-slate-200">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-cyan-500/20 text-cyan-300 flex items-center justify-center font-bold shrink-0">1</span>
                    <span><strong>Free Account:</strong> Sirf Naam, Mobile &amp; Email se turant Join Free</span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-cyan-500/20 text-cyan-300 flex items-center justify-center font-bold shrink-0">2</span>
                    <span><strong>Easy 1-Page Form:</strong> Rent, Sell ya PG details + photos daalein</span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-300 flex items-center justify-center font-bold shrink-0">3</span>
                    <span><strong>Instant Live &amp; Leads:</strong> Direct call/WhatsApp enquiries paayein</span>
                </div>
            </div>
        </div>

        <!-- Right Interactive Sign In / Join Free Card -->
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 shadow-2xl border border-slate-200">

            @if(session('info'))
                <div class="mb-4 p-3.5 rounded-xl bg-cyan-50 border border-cyan-200 text-cyan-900 text-sm font-semibold">
                    {{ session('info') }}
                </div>
            @endif
            @if(session('member_success'))
                <div class="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-semibold">
                    {{ session('member_success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- 1-Click Switcher Tabs -->
            <div class="bg-slate-100 p-1.5 rounded-2xl flex gap-1.5 mb-6" role="tablist">
                <button type="button" id="tabBtnLogin" onclick="switchMemberAuthTab('login')"
                        class="rnr-auth-tab {{ $mode !== 'register' ? 'is-active' : '' }}">
                    Sign In
                </button>
                <button type="button" id="tabBtnRegister" onclick="switchMemberAuthTab('register')"
                        class="rnr-auth-tab {{ $mode === 'register' ? 'is-active' : '' }}">
                    Join Free <span class="text-xs font-extrabold text-amber-500">• 0₹</span>
                </button>
            </div>

            <!-- SIGN IN FORM -->
            <form id="memberLoginForm" action="{{ route('member.login.post') }}" method="POST"
                  class="space-y-4 {{ $mode === 'register' ? 'hidden' : '' }}">
                @csrf
                <input type="hidden" name="next" value="{{ old('next', $nextUrl) }}">

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Email or Mobile Number *</label>
                    <input type="text" name="login" value="{{ old('login') }}" required autocomplete="username"
                           placeholder="e.g. yourname@email.com or 9876543210"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base focus:border-cyan-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Password *</label>
                    <div class="relative">
                        <input type="password" name="password" id="memberLoginPass" required autocomplete="current-password"
                               placeholder="Enter your password"
                               class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base focus:border-cyan-500 outline-none" style="padding-right: 4rem;">
                        <button type="button" onclick="toggleMemberPass('memberLoginPass', this)"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-500 hover:text-cyan-700 px-2 py-1">
                            Show
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" checked class="w-4 h-4 rounded border-slate-300">
                        <span>Keep me signed in</span>
                    </label>
                    <button type="button" onclick="switchMemberAuthTab('register')" class="font-bold text-rnr-teal hover:underline">
                        New User? Join Free &rarr;
                    </button>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-600 hover:from-cyan-400 hover:to-teal-500 text-white font-bold text-base shadow-lg transition">
                    Sign In &amp; Continue &rarr;
                </button>
            </form>

            <!-- JOIN FREE FORM (Ultra Simple) -->
            <form id="memberRegisterForm" action="{{ route('member.register.post') }}" method="POST"
                  class="space-y-4 {{ $mode === 'register' ? '' : 'hidden' }}">
                @csrf
                <input type="hidden" name="next" value="{{ old('next', $nextUrl) }}">
                <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;opacity:0;">
                    <label>Website <input type="text" name="_hp_website" value="" tabindex="-1" autocomplete="off"></label>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">I am a</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['Owner' => 'Property Owner (Rent / Sell)', 'Buyer / Tenant' => 'Buyer / Tenant / PG Seeker', 'Agent / Builder' => 'Agent / Broker'] as $val => $lbl)
                        <label class="rnr-role-chip">
                            <input type="radio" name="account_type" value="{{ $val }}" {{ old('account_type', 'Owner') === $val ? 'checked' : '' }}>
                            <span>{{ $lbl }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Your Full Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Amit Verma"
                               class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base focus:border-cyan-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Mobile / WhatsApp No. *</label>
                        <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="10-digit mobile number"
                               class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base focus:border-cyan-500 outline-none">
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Email Address *</label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="you@example.com"
                               class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base focus:border-cyan-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Create Password * <span class="font-normal text-xs text-slate-400">(min 6 chars)</span></label>
                        <div class="relative">
                            <input type="password" name="password" id="memberRegPass" required minlength="6" placeholder="Choose a password"
                                   class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base focus:border-cyan-500 outline-none" style="padding-right: 4rem;">
                            <button type="button" onclick="toggleMemberPass('memberRegPass', this)"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-500 hover:text-cyan-700 px-2 py-1">
                                Show
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-xl bg-rnr-dark hover:bg-gradient-to-r hover:from-teal-700 hover:to-cyan-500 text-white font-bold text-base shadow-lg transition">
                    Create Free Account &amp; Continue &rarr;
                </button>

                <p class="text-center text-xs text-slate-500">
                    Already registered?
                    <button type="button" onclick="switchMemberAuthTab('login')" class="font-bold text-rnr-teal hover:underline">Sign In here</button>
                </p>
            </form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
window.switchMemberAuthTab = function(tab) {
    const isReg = tab === 'register';
    document.getElementById('memberLoginForm')?.classList.toggle('hidden', isReg);
    document.getElementById('memberRegisterForm')?.classList.toggle('hidden', !isReg);
    document.getElementById('tabBtnLogin')?.classList.toggle('is-active', !isReg);
    document.getElementById('tabBtnRegister')?.classList.toggle('is-active', isReg);
};
window.toggleMemberPass = function(inputId, btn) {
    const el = document.getElementById(inputId);
    if (!el) return;
    const hidden = el.type === 'password';
    el.type = hidden ? 'text' : 'password';
    btn.textContent = hidden ? 'Hide' : 'Show';
};
</script>
@endpush
