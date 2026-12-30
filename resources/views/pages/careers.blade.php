@extends('layouts.app')

@section('title', ($page?->title ?: 'Careers at RNR Infra') . ' — RNR Infra')

@section('content')
@php
    $jobsMap = $jobs->mapWithKeys(function ($job) {
        return [
            $job->id => [
                'id' => $job->id,
                'title' => $job->title,
                'department' => $job->department ?: 'General',
                'location' => $job->location ?: 'C-12/6, Cotton Jersey, Sector 85, NOIDA',
                'employment_type' => $job->employment_type ?: 'Full-Time',
                'experience_required' => $job->experience_required,
                'salary_display' => $job->salary_display,
                'summary' => $job->summary,
                'description' => $job->description,
                'posted_at' => $job->created_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d/m/Y') ?: now()->format('d/m/Y'),
            ],
        ];
    });
@endphp

<!-- CAREERS HERO -->
<section class="bg-gradient-to-br from-rnr-navy via-rnr-dark to-rnr-slate text-white py-14 border-b border-white/10">
    <div class="max-w-5xl mx-auto px-4 text-center">
        <span class="inline-block bg-cyan-500/15 border border-cyan-400/35 text-cyan-300 text-xs font-bold uppercase tracking-widest px-4 py-1.5 rounded-full mb-4">
            {{ $page?->hero_pill ?: 'JOIN OUR ADVISORY TEAM' }}
        </span>
        <h1 class="text-3xl sm:text-5xl font-extrabold mb-3">{{ $page?->title ?: 'Careers at RNR Infra' }}</h1>
        <p class="text-slate-300 text-base sm:text-lg max-w-3xl mx-auto leading-relaxed">
            {{ $page?->hero_subtitle ?: 'Build an extraordinary career with RNR Infra across high-growth business, digital, advisory, and technology desks.' }}
        </p>
    </div>
</section>

<!-- WHY RNR + OPEN POSITIONS -->
<section class="max-w-7xl mx-auto px-4 pt-12 pb-10">
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-sm mb-10">
        <span class="text-sm font-bold uppercase tracking-widest text-rnr-teal">Work With Us</span>
        <h2 class="text-2xl sm:text-4xl font-extrabold text-rnr-dark mt-1 mb-3">Why Build Your Career With RNR Infra?</h2>
        <p class="text-slate-600 leading-relaxed text-base sm:text-[17px]">
            At RNR Infra, we combine institutional advisory ethics with Tier-1 developer partnerships and fast-scaling operations desks. We welcome ambitious specialists across marketing, client care, HR, lead generation, finance, IT, and technology to grow with us.
        </p>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-3 mb-7">
        <div>
            <span class="text-sm font-bold uppercase tracking-widest text-rnr-teal">Current Openings</span>
            <h2 class="text-2xl sm:text-4xl font-extrabold text-rnr-dark mt-1">Explore Open Positions</h2>
        </div>
        <span class="text-sm font-bold px-4 py-1.5 rounded-full bg-cyan-50 text-rnr-teal border border-cyan-200">
            {{ $jobs->count() }} {{ Str::plural('Open Role', $jobs->count()) }}
        </span>
    </div>

    @if($jobs->count() > 0)
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-14">
        @foreach($jobs as $job)
        <article class="rnr-card rnr-career-card bg-white rounded-2xl p-4 sm:p-6 border border-slate-200 shadow-sm flex flex-col">
            <div class="mb-3">
                <span class="inline-block text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-cyan-50 text-cyan-700 border border-cyan-200 mb-3">
                    {{ strtoupper(str_replace('-', '_', $job->employment_type ?: 'Full-Time')) }}
                </span>
                <h3 class="text-xl font-extrabold text-rnr-dark leading-snug">{{ $job->title }}</h3>
            </div>

            <div class="space-y-1.5 text-sm font-medium text-slate-500 mb-3.5">
                <div class="flex items-center gap-2 min-w-0">
                    <svg class="w-4 h-4 text-cyan-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span class="truncate">{{ $job->location ?: 'C-12/6, Cotton Jersey, Sector 85, NOIDA' }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                    <span>{{ $job->department ?: 'General' }}@if($job->experience_required) &bull; {{ $job->experience_required }}@endif</span>
                </div>
            </div>

            <p class="text-[15.5px] text-slate-600 leading-relaxed mb-5 line-clamp-3 flex-1">
                {{ $job->summary ?: ($job->description ? \Illuminate\Support\Str::limit(strip_tags($job->description), 135) : 'Join our dynamic team and build an impactful career at RNR Infra.') }}
            </p>

            <div class="grid grid-cols-2 gap-2.5 sm:gap-3 pt-4 border-t border-slate-100" style="margin-top: auto;">
                <button type="button" onclick="openJobDetailModal({{ $job->id }})"
                        class="w-full py-2.5 px-2.5 sm:px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-cyan-400 text-rnr-dark text-xs sm:text-sm font-bold whitespace-nowrap transition">
                    View Details
                </button>
                <button type="button" onclick="selectJobForApplication({{ $job->id }})"
                        class="rnr-btn-shine w-full py-2.5 px-2.5 sm:px-3 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-600 hover:from-cyan-400 hover:to-teal-500 text-white text-xs sm:text-sm font-bold whitespace-nowrap shadow transition">
                    Apply Now
                </button>
            </div>
        </article>
        @endforeach
    </div>
    @else
    <div class="bg-white rounded-2xl p-8 border border-slate-200 text-center mb-12 shadow-sm">
        <p class="text-slate-600 text-base">No specific openings are listed right now, or submit your resume below for upcoming opportunities.</p>
    </div>
    @endif
</section>

<!-- APPLY NOW / JOB APPLICATION FORM (RNR THEME) -->
<section id="jobApplicationForm" class="max-w-4xl mx-auto px-4 pb-16">
    <div class="text-center mb-8">
        <span class="text-sm font-bold uppercase tracking-widest text-rnr-teal">APPLY NOW</span>
        <h2 class="text-3xl sm:text-4xl font-extrabold text-rnr-dark mt-1.5">
            Job <span class="text-cyan-600 underline underline-offset-4">Application</span>
        </h2>
        <p class="text-base text-slate-500 mt-2">Submit your details &amp; resume directly to our recruitment team.</p>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xl">
        @if(session('career_success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-base font-bold">
            &#10003; {{ session('career_success') }}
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

        <form action="{{ route('careers.apply') }}" method="POST" enctype="multipart/form-data" class="space-y-5 text-base">
            @csrf
            <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;opacity:0;">
                <label>Website <input type="text" name="_hp_website" value="" tabindex="-1" autocomplete="off"></label>
            </div>

            <div class="grid sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-[15px] font-bold text-slate-700 mb-1.5">Your Full Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="full_name" value="{{ old('full_name') }}" required
                           placeholder="Enter your full name"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">
                </div>

                <div>
                    <label class="block text-[15px] font-bold text-slate-700 mb-1.5">Your Email Address <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           placeholder="Enter your email address"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">
                </div>

                <div>
                    <label class="block text-[15px] font-bold text-slate-700 mb-1.5">Your Mobile No. <span class="text-rose-500">*</span></label>
                    <input type="tel" name="phone" value="{{ old('phone') }}" required
                           placeholder="Enter your mobile number"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">
                </div>

                <div>
                    <label class="block text-[15px] font-bold text-slate-700 mb-1.5">Position Applied For <span class="text-rose-500">*</span></label>
                    <select name="career_job_id" id="careerJobSelect" required onchange="toggleOtherPositionField(this)"
                            class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-slate-800 bg-white outline-none focus:border-cyan-500 cursor-pointer">
                        <option value="">Select a position</option>
                        @foreach($jobs as $job)
                            <option value="{{ $job->id }}" {{ (string) old('career_job_id', request('job')) === (string) $job->id ? 'selected' : '' }}>{{ $job->display_label }}</option>
                        @endforeach
                        <option value="other" {{ old('career_job_id', request('job')) === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                    <div id="otherPositionWrap" class="{{ old('career_job_id', request('job')) === 'other' ? '' : 'hidden' }} mt-2.5">
                        <label for="otherPositionInput" class="block text-sm font-bold text-slate-700 mb-1">Specify Position <span class="font-normal text-slate-400">(optional)</span></label>
                        <input type="text" id="otherPositionInput" name="other_position" value="{{ old('other_position') }}"
                               placeholder="Enter desired role or position title"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-[15px] text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">
                    </div>
                </div>

                <div>
                    <label class="block text-[15px] font-bold text-slate-700 mb-1.5">Years of Experience <span class="text-rose-500">*</span></label>
                    <input type="text" name="experience" value="{{ old('experience') }}" required
                           placeholder="e.g., 3-5 years"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">
                </div>

                <div>
                    <label class="block text-[15px] font-bold text-slate-700 mb-1.5">Current Company</label>
                    <input type="text" name="current_company" value="{{ old('current_company') }}"
                           placeholder="Enter your current company"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">
                </div>
            </div>

            <div>
                <label class="block text-[15px] font-bold text-slate-700 mb-1.5">Upload Resume <span class="text-rose-500">*</span></label>
                <label for="careerResumeInput"
                       class="flex flex-wrap items-center gap-3 w-full px-4 py-3 rounded-xl border border-slate-300 bg-white hover:border-cyan-500 cursor-pointer transition">
                    <span class="px-4 py-2 rounded-lg bg-gradient-to-r from-rnr-dark to-rnr-slate text-white text-sm font-bold shrink-0">
                        Choose File
                    </span>
                    <span id="careerResumeFilename" class="text-[15px] text-slate-500 truncate">No file chosen</span>
                    <input type="file" id="careerResumeInput" name="resume" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                           required class="hidden" onchange="updateResumeFileName(this)">
                </label>
                <p class="text-xs text-slate-400 mt-1.5">Accepted formats: PDF, DOC, DOCX (Max 5MB)</p>
            </div>

            <div>
                <label class="block text-[15px] font-bold text-slate-700 mb-1.5">Cover Letter <span class="font-normal text-slate-400">(optional)</span></label>
                <textarea name="cover_letter" rows="4"
                          placeholder="Tell us why you're interested in this position..."
                          class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">{{ old('cover_letter') }}</textarea>
            </div>

            <button type="submit"
                    class="rnr-btn-shine w-full py-3.5 px-6 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-600 hover:from-cyan-400 hover:to-teal-500 text-white font-bold text-base shadow-lg shadow-cyan-500/25 transition">
                Submit Application &rarr;
            </button>
        </form>
    </div>
</section>

<!-- JOB DETAILS MODAL (RNR Navy & Cyan Theme) -->
<div id="jobDetailsModal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-2.5 sm:p-5"
     style="z-index: 90;"
     role="dialog" aria-modal="true" aria-labelledby="modalJobTitle"
     onclick="if (event.target === this) closeJobDetailModal()">
    <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl overflow-hidden border border-slate-200 flex flex-col" style="max-height: 90dvh;">
        <!-- Dark Navy Modal Header (compact on mobile so middle content has generous room) -->
        <div class="bg-gradient-to-r from-[#09121d] to-[#162a45] text-white p-3.5 sm:p-6 relative shrink-0">
            <button type="button" onclick="closeJobDetailModal()" aria-label="Close Job Details"
                    class="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold flex items-center justify-center transition">
                &times;
            </button>
            <span id="modalJobTypeBadge" class="inline-block text-[10px] sm:text-xs font-bold uppercase tracking-wider px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-400/30 mb-1.5 sm:mb-3">
                FULL_TIME
            </span>
            <h3 id="modalJobTitle" class="text-lg sm:text-2xl font-extrabold leading-snug" style="padding-right: 2.25rem;">Position Title</h3>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 sm:gap-4 text-xs sm:text-sm text-slate-300 mt-1.5 sm:mt-3">
                <span class="inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-cyan-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                    <span id="modalJobDept">General</span>
                </span>
                <span class="inline-flex items-center gap-1.5 min-w-0">
                    <svg class="w-3.5 h-3.5 text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span id="modalJobLocation" class="break-words">Noida</span>
                </span>
            </div>
        </div>

        <!-- Scrollable Modal Body -->
        <div id="modalScrollBody" class="p-3.5 sm:p-6 space-y-3.5 sm:space-y-5 flex-1 overflow-y-auto" style="min-height: 0; overscroll-behavior: contain; -webkit-overflow-scrolling: touch;">
            <div id="modalOverviewBlock">
                <h4 class="text-base sm:text-lg font-extrabold text-rnr-dark mb-1">Role Overview</h4>
                <p id="modalJobSummary" class="text-sm sm:text-[15.5px] text-slate-600 leading-relaxed"></p>
            </div>

            <div class="bg-slate-50 rounded-2xl border border-slate-200 p-3.5 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5 sm:mb-3">
                    <h4 class="text-base sm:text-lg font-extrabold text-rnr-dark">Details &amp; Requirements</h4>
                    <span id="modalJobMeta" class="text-[11px] sm:text-xs font-bold px-2.5 py-0.5 rounded-full bg-cyan-50 text-cyan-700 border border-cyan-200"></span>
                </div>
                <div id="modalJobDescription" class="text-sm sm:text-[15.5px] text-slate-700 leading-relaxed whitespace-pre-line"></div>
            </div>
        </div>

        <!-- Modal Footer (compact single-line buttons) -->
        <div class="px-3.5 py-3 sm:px-6 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <div class="text-xs sm:text-sm text-slate-500 font-medium">
                Posted: <span id="modalJobPosted" class="font-semibold text-slate-700"></span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeJobDetailModal()"
                        class="px-3.5 py-1.5 sm:px-5 sm:py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs sm:text-sm font-bold whitespace-nowrap transition">
                    Close
                </button>
                <button type="button" id="modalApplyNowBtn"
                        class="rnr-btn-shine px-4 py-1.5 sm:px-5 sm:py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-600 hover:from-cyan-400 hover:to-teal-500 text-white text-xs sm:text-sm font-bold whitespace-nowrap shadow transition">
                    Apply Now &rarr;
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const RNR_CAREER_JOBS = @json($jobsMap);

function openJobDetailModal(jobId) {
    const job = RNR_CAREER_JOBS[jobId];
    const modal = document.getElementById('jobDetailsModal');
    if (!job || !modal) return;

    document.getElementById('modalJobTypeBadge').textContent = (job.employment_type || 'Full-Time').toUpperCase().replace(/-/g, '_');
    document.getElementById('modalJobTitle').textContent = job.title || '';
    document.getElementById('modalJobDept').textContent = job.department || 'General';
    document.getElementById('modalJobLocation').textContent = job.location || 'C-12/6, Cotton Jersey, Sector 85, NOIDA';
    document.getElementById('modalJobPosted').textContent = job.posted_at || '';

    const summaryEl = document.getElementById('modalJobSummary');
    const overviewBlock = document.getElementById('modalOverviewBlock');
    if (job.summary) {
        summaryEl.textContent = job.summary;
        overviewBlock.classList.remove('hidden');
    } else {
        overviewBlock.classList.add('hidden');
    }

    const metaBits = [job.experience_required ? 'Exp: ' + job.experience_required : '', job.salary_display || ''].filter(Boolean);
    const metaEl = document.getElementById('modalJobMeta');
    metaEl.textContent = metaBits.join(' • ');
    metaEl.classList.toggle('hidden', metaBits.length === 0);

    document.getElementById('modalJobDescription').textContent = job.description || job.summary || 'Submit your application using the form below.';
    document.getElementById('modalApplyNowBtn').onclick = function() {
        closeJobDetailModal();
        selectJobForApplication(job.id);
    };

    modal.classList.remove('hidden');
    const scrollBody = document.getElementById('modalScrollBody');
    if (scrollBody) scrollBody.scrollTop = 0;
    document.body.style.overflow = 'hidden';
}

function closeJobDetailModal() {
    const modal = document.getElementById('jobDetailsModal');
    if (!modal || modal.classList.contains('hidden')) return;
    modal.classList.add('hidden');
    document.body.style.overflow = '';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeJobDetailModal();
});

function toggleOtherPositionField(selectEl) {
    const wrap = document.getElementById('otherPositionWrap');
    const inp = document.getElementById('otherPositionInput');
    if (!wrap || !selectEl) return;
    const isOther = selectEl.value === 'other';
    wrap.classList.toggle('hidden', !isOther);
    if (isOther && inp) inp.focus();
}

function selectJobForApplication(jobId) {
    const sel = document.getElementById('careerJobSelect');
    if (sel) {
        sel.value = String(jobId);
        toggleOtherPositionField(sel);
    }
    const formSec = document.getElementById('jobApplicationForm');
    if (formSec) formSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function updateResumeFileName(input) {
    const label = document.getElementById('careerResumeFilename');
    if (!label) return;
    label.textContent = input.files && input.files[0] ? input.files[0].name : 'No file chosen';
    label.classList.toggle('text-rnr-dark', Boolean(input.files && input.files[0]));
    label.classList.toggle('font-semibold', Boolean(input.files && input.files[0]));
}
</script>
@endpush
@endsection
