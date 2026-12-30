@php
    $authUser = auth()->user();
    $analyticsOpen = request()->routeIs('admin.analytics.*');
    $curAnalyticsSection = (string) request()->route('section', 'overview');
    $analyticsMenuItems = [
        'overview' => 'Overview',
        'realtime' => 'Live Visitors',
        'locations' => 'Location Analytics',
        'properties' => 'Property Analytics',
        'sources' => 'Traffic Sources',
        'scores' => 'Lead Scoring',
        'seo' => 'SEO Analytics',
        'export' => 'Export Reports',
        'settings' => 'Analytics Settings',
    ];
    $analyticsActiveParent = [
        'projects' => 'properties',
        'searches' => 'properties',
        'campaigns' => 'sources',
        'devices' => 'sources',
        'behaviour' => 'sources',
        'leads' => 'scores',
        'conversions' => 'scores',
    ][$curAnalyticsSection] ?? $curAnalyticsSection;
@endphp

<a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span>📊</span><span>Dashboard</span>
</a>

@if($authUser?->hasPermission('analytics'))
<div class="pt-3 pb-1 px-3 text-sm font-bold uppercase tracking-widest text-slate-400">Analytics</div>
<div>
    <button type="button"
            onclick="this.nextElementSibling.classList.toggle('hidden'); const arrow = this.querySelector('[data-arrow]'); if(arrow) arrow.textContent = this.nextElementSibling.classList.contains('hidden') ? '▸' : '▾';"
            class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-left {{ $analyticsOpen ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}"
            style="font-size: 16px;">
        <span class="flex items-center gap-3"><span>📈</span><span>Website Analytics</span></span>
        <span data-arrow class="text-xs opacity-80">{{ $analyticsOpen ? '▾' : '▸' }}</span>
    </button>
    <div class="rnr-admin-subnav mt-1.5 pl-4 space-y-1 border-l border-white/10 {{ $analyticsOpen ? '' : 'hidden' }}" style="margin-left: 0.75rem;">
        @foreach($analyticsMenuItems as $secKey => $secLabel)
            @if($secKey !== 'settings' || $authUser->hasPermission('settings'))
            <a href="{{ route('admin.analytics.index', ['section' => $secKey]) }}"
               class="block px-3 py-1.5 rounded-lg transition {{ ($analyticsOpen && $analyticsActiveParent === $secKey) ? 'bg-white/10 text-cyan-400 font-bold' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                {{ $secLabel }}
            </a>
            @endif
        @endforeach
    </div>
</div>
@endif

@if($authUser?->hasAnyPermission(['properties', 'cities']))
<div class="pt-3 pb-1 px-3 text-sm font-bold uppercase tracking-widest text-slate-400">Real Estate</div>
@if($authUser->hasPermission('properties'))
<a href="{{ route('admin.properties.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.properties.index') || request()->routeIs('admin.properties.edit') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span>🏢</span><span>All Properties</span>
</a>
<a href="{{ route('admin.properties.create') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.properties.create') ? 'bg-emerald-500 text-white font-bold' : 'text-emerald-400 hover:bg-white/5 font-semibold' }}">
    <span>➕</span><span>Add New Property</span>
</a>
@endif
@if($authUser->hasPermission('cities'))
<a href="{{ route('admin.cities.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.cities.*') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span>📍</span><span>Cities Manager</span>
</a>
@endif
@endif

@if($authUser?->hasAnyPermission(['inquiries', 'subscribers']))
<div class="pt-3 pb-1 px-3 text-sm font-bold uppercase tracking-widest text-slate-400">CRM &amp; Leads</div>
@if($authUser->hasPermission('inquiries'))
<a href="{{ route('admin.inquiries.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.inquiries.*') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span class="flex items-center gap-3"><span>📞</span><span>Leads / Inquiries</span></span>
    @if(($newLeadsCount ?? 0) > 0)
        <span class="text-xs font-bold bg-rose-500 text-white px-2 py-0.5 rounded-full">{{ $newLeadsCount }}</span>
    @endif
</a>
@endif
@if($authUser->hasPermission('subscribers'))
<a href="{{ route('admin.subscribers.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.subscribers.*') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span>✉️</span><span>Subscribers</span>
</a>
@endif
@if($authUser->hasPermission('inquiries'))
<a href="{{ route('admin.members.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.members.*') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span>🧑‍💼</span><span>Registered Members</span>
</a>
@endif
@endif

@if($authUser?->hasPermission('careers'))
<div class="pt-3 pb-1 px-3 text-sm font-bold uppercase tracking-widest text-slate-400">Careers &amp; Hiring</div>
<a href="{{ route('admin.jobs.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.jobs.*') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span>💼</span><span>Career Jobs</span>
</a>
<a href="{{ route('admin.job-applications.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.job-applications.*') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span class="flex items-center gap-3"><span>📄</span><span>Job Applications</span></span>
    @if(($newJobAppsCount ?? 0) > 0)
        <span class="text-xs font-bold bg-amber-500 text-white px-2 py-0.5 rounded-full">{{ $newJobAppsCount }}</span>
    @endif
</a>
@endif

@if($authUser?->hasAnyPermission(['posts', 'pages', 'settings']))
<div class="pt-3 pb-1 px-3 text-sm font-bold uppercase tracking-widest text-slate-400">Content &amp; Settings</div>
@if($authUser->hasPermission('posts'))
<a href="{{ route('admin.posts.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.posts.*') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span>📝</span><span>Blog Articles</span>
</a>
@endif
@if($authUser->hasPermission('pages'))
<a href="{{ route('admin.pages.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.pages.*') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span>📄</span><span>Company Pages</span>
</a>
@endif
@if($authUser->hasPermission('settings'))
<a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.settings.*') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span>⚙️</span><span>Site Settings (WA/Addr)</span>
</a>
@endif
@endif

@if($authUser?->hasPermission('staff'))
<div class="pt-3 pb-1 px-3 text-sm font-bold uppercase tracking-widest text-slate-400">Team &amp; Access</div>
<a href="{{ route('admin.staff.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.staff.*') ? 'bg-cyan-500 text-[#09121d] font-bold' : 'hover:bg-white/5 hover:text-white' }}">
    <span>👥</span><span>Admin &amp; Staff</span>
</a>
@endif
