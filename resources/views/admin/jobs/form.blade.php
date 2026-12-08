@extends('admin.layouts.app')

@php($isEdit = $job->exists)
@section('title', ($isEdit ? 'Edit Job Opening' : 'Post New Job') . ' - Admin')
@section('page_title', $isEdit ? 'Edit Job Opening' : 'Post New Job Opening')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-[15.5px] text-slate-600">
        {{ $isEdit ? 'Update position details shown on the public Careers page.' : 'Create a new job opening to show on the Careers page and Application Form.' }}
    </p>
    <a href="{{ route('admin.jobs.index') }}"
       class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition">
        ← Back to Career Jobs
    </a>
</div>

<div class="max-w-4xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
    <h2 class="rnr-admin-heading font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-3 mb-6">
        Job Position Details
    </h2>

    <form action="{{ $isEdit ? route('admin.jobs.update', $job) : route('admin.jobs.store') }}" method="POST" class="space-y-6">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div>
            <label for="title" class="block text-base font-bold text-slate-700 mb-1.5">
                Job Title <span class="text-rose-600">*</span>
            </label>
            <input type="text" id="title" name="title" required
                   value="{{ old('title', $job->title) }}"
                   placeholder="e.g., B2B Lead Generation Executive"
                   class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base font-medium text-[#0d1b2a] focus:outline-none focus:border-cyan-500">
        </div>

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label for="department" class="block text-[15px] font-bold text-slate-700 mb-1.5">
                    Department / Label
                </label>
                <input type="text" id="department" name="department"
                       value="{{ old('department', $job->department) }}"
                       placeholder="e.g., General, Sales & Advisory"
                       class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-[#0d1b2a] focus:outline-none focus:border-cyan-500">
                <p class="text-xs text-slate-400 mt-1">Leave as General/blank to show only Job Title in dropdown, or enter a custom department.</p>
            </div>

            <div>
                <label for="location" class="block text-[15px] font-bold text-slate-700 mb-1.5">
                    Work Location
                </label>
                <input type="text" id="location" name="location"
                       value="{{ old('location', $job->location) }}"
                       placeholder="e.g., C-12/6, Cotton Jersey, Sector 85, NOIDA"
                       class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-[#0d1b2a] focus:outline-none focus:border-cyan-500">
            </div>

            <div>
                <label for="employment_type" class="block text-[15px] font-bold text-slate-700 mb-1.5">
                    Employment Type <span class="text-rose-600">*</span>
                </label>
                @php($selectedType = old('employment_type', $job->employment_type ?: 'Full-Time'))
                <select id="employment_type" name="employment_type" required
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-[#0d1b2a] bg-white focus:outline-none focus:border-cyan-500">
                    @foreach(['Full-Time', 'Part-Time', 'Internship', 'Contract'] as $typeOption)
                        <option value="{{ $typeOption }}" {{ $selectedType === $typeOption ? 'selected' : '' }}>{{ $typeOption }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="experience_required" class="block text-[15px] font-bold text-slate-700 mb-1.5">
                    Experience Required
                </label>
                <input type="text" id="experience_required" name="experience_required"
                       value="{{ old('experience_required', $job->experience_required) }}"
                       placeholder="e.g., 1-4 Years or Fresher / 0-1 Year"
                       class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-[#0d1b2a] focus:outline-none focus:border-cyan-500">
            </div>

            <div>
                <label for="salary_display" class="block text-[15px] font-bold text-slate-700 mb-1.5">
                    Compensation / Package (Optional)
                </label>
                <input type="text" id="salary_display" name="salary_display"
                       value="{{ old('salary_display', $job->salary_display) }}"
                       placeholder="e.g., Best in Industry / Competitive + Incentives"
                       class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-[#0d1b2a] focus:outline-none focus:border-cyan-500">
            </div>

            <div>
                <label for="sort_order" class="block text-[15px] font-bold text-slate-700 mb-1.5">
                    Display Order
                </label>
                <input type="number" id="sort_order" name="sort_order" min="0"
                       value="{{ old('sort_order', $job->sort_order ?? 0) }}"
                       class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] text-[#0d1b2a] focus:outline-none focus:border-cyan-500">
            </div>
        </div>

        <div>
            <label for="summary" class="block text-base font-bold text-slate-700 mb-1.5">
                Short Summary (Optional)
            </label>
            <textarea id="summary" name="summary" rows="3" maxlength="600"
                      placeholder="Brief overview visible on the Careers card and Role Overview..."
                      class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base leading-relaxed text-[#0d1b2a] focus:outline-none focus:border-cyan-500">{{ old('summary', $job->summary) }}</textarea>
        </div>

        <div>
            <label for="description" class="block text-base font-bold text-slate-700 mb-1.5">
                Full Job Details &amp; Requirements (Optional)
            </label>
            <textarea id="description" name="description" rows="7"
                      placeholder="Key responsibilities, skills required, and qualifications..."
                      class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base leading-relaxed text-[#0d1b2a] focus:outline-none focus:border-cyan-500">{{ old('description', $job->description) }}</textarea>
        </div>

        <div>
            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                <input type="checkbox" name="is_active" value="1"
                       {{ old('is_active', $job->is_active ?? true) ? 'checked' : '' }}
                       class="w-4 h-4 rounded border-slate-300 text-cyan-600">
                <span class="text-base font-semibold text-[#0d1b2a]">Active — Publish on Careers page &amp; allow applications</span>
            </label>
        </div>

        <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('admin.jobs.index') }}"
               class="px-5 py-2.5 rounded-xl border border-slate-200 text-base font-semibold text-slate-600 hover:bg-slate-50 transition">
                Cancel
            </a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-xl bg-cyan-600 text-white text-base font-semibold hover:bg-cyan-700 transition shadow-sm">
                {{ $isEdit ? 'Update Job Opening' : 'Publish Job Opening' }}
            </button>
        </div>
    </form>
</div>
@endsection
