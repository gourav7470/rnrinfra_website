@extends('layouts.app')

@section('title', ($page?->title ?: 'Careers at RNR Infra') . ' — RNR Infra')

@section('content')
<!-- CAREERS HERO -->
<section class="bg-gradient-to-br from-rnr-navy via-rnr-dark to-rnr-slate text-white py-14 border-b border-white/10">
    <div class="max-w-5xl mx-auto px-4 text-center">
        <span class="inline-block bg-cyan-500/15 border border-cyan-400/35 text-cyan-300 text-[11px] font-bold uppercase tracking-[2px] px-4 py-1.5 rounded-full mb-4">
            {{ $page?->hero_pill ?: 'JOIN OUR ADVISORY TEAM' }}
        </span>
        <h1 class="text-3xl sm:text-4xl font-extrabold mb-3">{{ $page?->title ?: 'Careers at RNR Infra' }}</h1>
        <p class="text-slate-300 text-sm sm:text-base max-w-3xl mx-auto leading-relaxed">
            {{ $page?->hero_subtitle ?: 'Build an extraordinary career in luxury & institutional real estate across Noida, Gurugram, and pan-India growth corridors.' }}
        </p>
    </div>
</section>

<!-- WHY RNR + OPEN POSITIONS -->
<section class="max-w-6xl mx-auto px-4 pt-12 pb-10">
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-sm mb-10">
        <span class="text-xs font-bold uppercase tracking-widest text-rnr-teal">Work With Us</span>
        <h2 class="text-2xl font-extrabold text-rnr-dark mt-1 mb-3">Why Build Your Career With RNR Infra?</h2>
        <p class="text-slate-600 leading-relaxed text-[15.5px]">
            At RNR Infra, we combine institutional advisory ethics with Tier-1 developer partnerships (M3M, Elan, Godrej, ACE, Prestige). We welcome ambitious real estate consultants, portfolio managers, digital marketers, HR specialists, and operations leaders to grow with our fast-expanding desks.
        </p>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-rnr-teal">Current Openings</span>
            <h2 class="text-2xl font-extrabold text-rnr-dark mt-0.5">Explore Open Positions</h2>
        </div>
        <span class="text-xs font-bold px-3 py-1.5 rounded-full bg-cyan-50 text-rnr-teal border border-cyan-200">
            {{ $jobs->count() }} {{ Str::plural('Open Role', $jobs->count()) }}
        </span>
    </div>

    @if($jobs->count() > 0)
    <div class="grid md:grid-cols-2 gap-6 mb-14">
        @foreach($jobs as $job)
        <article class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:border-cyan-400 transition flex flex-col">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                <div>
                    <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-cyan-50 text-rnr-teal border border-cyan-200 mb-2">
                        {{ $job->department ?: 'General' }}
                    </span>
                    <h3 class="text-lg sm:text-xl font-extrabold text-rnr-dark leading-snug">{{ $job->title }}</h3>
                </div>
                <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                    {{ $job->employment_type }}
                </span>
            </div>

            <div class="flex flex-wrap gap-3 text-xs font-semibold text-slate-500 mb-3">
                <span>&#128205; {{ $job->location ?: 'Noida' }}</span>
                @if($job->experience_required)
                    <span>&#128188; Exp: {{ $job->experience_required }}</span>
                @endif
                @if($job->salary_display)
                    <span>&#8377; {{ $job->salary_display }}</span>
                @endif
            </div>

            @if($job->summary)
                <p class="text-sm text-slate-600 leading-relaxed mb-4 flex-1">{{ $job->summary }}</p>
            @endif

            @if($job->description)
            <div id="jobDetailBox-{{ $job->id }}" class="hidden mb-4 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-600 whitespace-pre-line leading-relaxed">
                {{ $job->description }}
            </div>
            @endif

            <div class="flex flex-wrap items-center gap-2.5 pt-3 border-t border-slate-100" style="margin-top: auto;">
                <button type="button" onclick="selectJobForApplication({{ $job->id }})"
                        class="rnr-btn-shine px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-600 hover:from-cyan-400 hover:to-teal-500 text-white text-xs sm:text-sm font-bold shadow transition">
                    Apply Now &rarr;
                </button>
                @if($job->description)
                <button type="button" onclick="toggleJobDetail({{ $job->id }}, this)"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-rnr-dark text-xs sm:text-sm font-bold transition">
                    View Details
                </button>
                @endif
            </div>
        </article>
        @endforeach
    </div>
    @else
    <div class="bg-white rounded-2xl p-8 border border-slate-200 text-center mb-12 shadow-sm">
        <p class="text-slate-600 text-sm">No specific openings are listed right now, or submit your resume below for upcoming opportunities.</p>
    </div>
    @endif
</section>

<!-- APPLY NOW / JOB APPLICATION FORM (RNR THEME) -->
<section id="jobApplicationForm" class="max-w-4xl mx-auto px-4 pb-16">
    <div class="text-center mb-8">
        <span class="text-xs font-bold uppercase tracking-widest text-rnr-teal">APPLY NOW</span>
        <h2 class="text-3xl sm:text-4xl font-extrabold text-rnr-dark mt-1.5">
            Job <span class="text-cyan-600 underline underline-offset-4">Application</span>
        </h2>
        <p class="text-sm text-slate-500 mt-2">Submit your details &amp; resume directly to our recruitment team.</p>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xl">
        @if(session('career_success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-sm font-bold">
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

        <form action="{{ route('careers.apply') }}" method="POST" enctype="multipart/form-data" class="space-y-5 text-sm">
            @csrf

            <div class="grid sm:grid-cols-2 gap-5">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Your Full Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="full_name" value="{{ old('full_name') }}" required
                           placeholder="Enter your full name"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Your Email Address <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           placeholder="Enter your email address"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Your Mobile No. <span class="text-rose-500">*</span></label>
                    <input type="tel" name="phone" value="{{ old('phone') }}" required
                           placeholder="Enter your mobile number"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Position Applied For <span class="text-rose-500">*</span></label>
                    <select name="career_job_id" id="careerJobSelect" required
                            class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm text-slate-800 bg-white outline-none focus:border-cyan-500 cursor-pointer">
                        <option value="">Select a position</option>
                        @foreach($jobs as $job)
                            <option value="{{ $job->id }}" {{ (string) old('career_job_id', request('job')) === (string) $job->id ? 'selected' : '' }}>
                                {{ $job->display_label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Years of Experience <span class="text-rose-500">*</span></label>
                    <input type="text" name="experience" value="{{ old('experience') }}" required
                           placeholder="e.g., 3-5 years"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Current Company</label>
                    <input type="text" name="current_company" value="{{ old('current_company') }}"
                           placeholder="Enter your current company"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Upload Resume <span class="text-rose-500">*</span></label>
                <label for="careerResumeInput"
                       class="flex flex-wrap items-center gap-3 w-full px-4 py-3 rounded-xl border border-slate-300 bg-white hover:border-cyan-500 cursor-pointer transition">
                    <span class="px-4 py-2 rounded-lg bg-gradient-to-r from-rnr-dark to-rnr-slate text-white text-xs font-bold shrink-0">
                        Choose File
                    </span>
                    <span id="careerResumeFilename" class="text-sm text-slate-500 truncate">No file chosen</span>
                    <input type="file" id="careerResumeInput" name="resume" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                           required class="hidden" onchange="updateResumeFileName(this)">
                </label>
                <p class="text-xs text-slate-400 mt-1.5">Accepted formats: PDF, DOC, DOCX (Max 5MB)</p>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Cover Letter <span class="font-normal text-slate-400">(optional)</span></label>
                <textarea name="cover_letter" rows="4"
                          placeholder="Tell us why you're interested in this position..."
                          class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-cyan-500">{{ old('cover_letter') }}</textarea>
            </div>

            <button type="submit"
                    class="rnr-btn-shine w-full py-3.5 px-6 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-600 hover:from-cyan-400 hover:to-teal-500 text-white font-bold text-base shadow-lg shadow-cyan-500/25 transition">
                Submit Application &rarr;
            </button>
        </form>
    </div>
</section>

@push('scripts')
<script>
function toggleJobDetail(jobId, btn) {
    const box = document.getElementById('jobDetailBox-' + jobId);
    if (!box) return;
    const isHidden = box.classList.contains('hidden');
    box.classList.toggle('hidden', !isHidden);
    if (btn) btn.textContent = isHidden ? 'Hide Details' : 'View Details';
}

function selectJobForApplication(jobId) {
    const sel = document.getElementById('careerJobSelect');
    if (sel) sel.value = String(jobId);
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
