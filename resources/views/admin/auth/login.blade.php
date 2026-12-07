<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — RNR Infra</title>
    <link rel="icon" type="image/png" sizes="180x180" href="{{ asset('uploads/brand/favicon.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('uploads/brand/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/rnr-tailwind.css') }}?v={{ @filemtime(public_path('css/rnr-tailwind.css')) ?: '1' }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet"></noscript>
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-[#09121d] via-[#0d1b2a] to-[#162a45] flex items-center justify-center p-4">
    @php
        $loginType = request()->query('type') === 'staff' ? 'staff' : 'admin';
    @endphp
    <div class="bg-white rounded-3xl max-w-md w-full p-5 sm:p-8 shadow-2xl border border-white/20">
        <div class="text-center mb-5">
            <img src="{{ asset($siteSettings['logo_dark'] ?? 'uploads/brand/newlogo-1.png') }}" alt="RNR Infra" class="h-12 mx-auto mb-3">
            <span id="loginPortalBadge" class="inline-block text-[10px] font-bold uppercase tracking-widest px-3 py-1 rounded-full {{ $loginType === 'staff' ? 'bg-amber-50 text-amber-700' : 'bg-cyan-50 text-cyan-700' }}">
                {{ $loginType === 'staff' ? 'RNR Staff Portal' : 'RNR Admin Portal' }}
            </span>
            <h1 id="loginHeading" class="text-2xl font-extrabold text-[#0d1b2a] mt-2">
                {{ $loginType === 'staff' ? 'Staff Login' : 'Admin Login' }}
            </h1>
            <p id="loginSubheading" class="text-sm text-slate-500 mt-1">
                {{ $loginType === 'staff' ? 'Sign in with your assigned staff account credentials' : 'Manage Properties, Leads, Blogs & Website Settings cleanly' }}
            </p>
        </div>

        <!-- Separate Admin Login & Staff Login Buttons -->
        <div class="grid grid-cols-2 gap-2.5 p-1.5 bg-slate-100 rounded-2xl mb-5 border border-slate-200">
            <button type="button" id="btnSwitchAdmin" onclick="switchLoginType('admin')"
                    class="py-2.5 px-3 rounded-xl text-sm font-bold transition {{ $loginType === 'admin' ? 'bg-[#09121d] text-white shadow' : 'text-slate-600 hover:text-[#0d1b2a]' }}">
                Admin Login
            </button>
            <button type="button" id="btnSwitchStaff" onclick="switchLoginType('staff')"
                    class="py-2.5 px-3 rounded-xl text-sm font-bold transition {{ $loginType === 'staff' ? 'bg-[#09121d] text-white shadow' : 'text-slate-600 hover:text-[#0d1b2a]' }}">
                Staff Login
            </button>
        </div>

        @if(auth()->check() && auth()->user()->canAccessAdminPanel())
            <div class="mb-4 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold flex items-center justify-between gap-2">
                <span>Signed in as <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->roleLabel() }}). Sign in below to switch account.</span>
                <a href="{{ route('admin.dashboard') }}" class="underline shrink-0">Dashboard &rarr;</a>
            </div>
        @endif

        @if(session('status'))
            <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-semibold">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-semibold">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('admin.login.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label id="loginEmailLabel" class="block text-sm font-bold text-slate-700 mb-1">
                    {{ $loginType === 'staff' ? 'Staff Email' : 'Admin Email' }}
                </label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="Enter your email address"
                       class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base focus:border-cyan-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1">Password</label>
                <div class="relative">
                    <input id="loginPasswordInput" type="password" name="password" required placeholder="••••••••••"
                           class="w-full px-4 py-3 pr-16 rounded-xl border border-slate-300 text-base focus:border-cyan-500 outline-none">
                    <button type="button"
                            aria-label="Toggle password visibility"
                            aria-pressed="false"
                            onclick="(function(btn){ const inp = document.getElementById('loginPasswordInput'); const show = inp.type === 'password'; inp.type = show ? 'text' : 'password'; btn.textContent = show ? 'Hide' : 'Show'; btn.setAttribute('aria-pressed', show ? 'true' : 'false'); })(this)"
                            class="absolute inset-y-0 right-2 my-auto h-8 px-2.5 rounded-lg text-xs font-bold text-slate-500 hover:text-rnr-teal hover:bg-slate-100 transition">
                        Show
                    </button>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                <input type="checkbox" name="remember" class="w-4 h-4 accent-cyan-600"> Keep me signed in
            </label>
            <button type="submit" id="loginSubmitBtn" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-[#09121d] to-[#162a45] hover:from-teal-700 hover:to-cyan-500 text-white font-bold text-base shadow-lg transition">
                {{ $loginType === 'staff' ? 'Sign In as Staff' : 'Sign In as Admin' }} &rarr;
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-slate-100 text-center text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-cyan-600 font-semibold">&larr; Return to Live Website</a>
        </div>
    </div>

    <script>
    function switchLoginType(type) {
        const isStaff = type === 'staff';
        const btnAdmin = document.getElementById('btnSwitchAdmin');
        const btnStaff = document.getElementById('btnSwitchStaff');
        const badge = document.getElementById('loginPortalBadge');
        const heading = document.getElementById('loginHeading');
        const sub = document.getElementById('loginSubheading');
        const emailLabel = document.getElementById('loginEmailLabel');
        const submitBtn = document.getElementById('loginSubmitBtn');

        btnAdmin.className = 'py-2.5 px-3 rounded-xl text-sm font-bold transition ' + (!isStaff ? 'bg-[#09121d] text-white shadow' : 'text-slate-600 hover:text-[#0d1b2a]');
        btnStaff.className = 'py-2.5 px-3 rounded-xl text-sm font-bold transition ' + (isStaff ? 'bg-[#09121d] text-white shadow' : 'text-slate-600 hover:text-[#0d1b2a]');

        badge.className = 'inline-block text-[10px] font-bold uppercase tracking-widest px-3 py-1 rounded-full ' + (isStaff ? 'bg-amber-50 text-amber-700' : 'bg-cyan-50 text-cyan-700');
        badge.textContent = isStaff ? 'RNR Staff Portal' : 'RNR Admin Portal';
        heading.textContent = isStaff ? 'Staff Login' : 'Admin Login';
        sub.textContent = isStaff ? 'Sign in with your assigned staff account credentials' : 'Manage Properties, Leads, Blogs & Website Settings cleanly';
        emailLabel.textContent = isStaff ? 'Staff Email' : 'Admin Email';
        submitBtn.innerHTML = (isStaff ? 'Sign In as Staff' : 'Sign In as Admin') + ' &rarr;';

        const url = new URL(window.location.href);
        url.searchParams.set('type', isStaff ? 'staff' : 'admin');
        window.history.replaceState({}, '', url);
    }
    </script>
</body>
</html>
