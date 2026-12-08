@extends('admin.layouts.app')

@section('title', 'Edit Page')
@section('page_title', 'Edit Page: ' . $page->title)

@section('content')
<form action="{{ route('admin.pages.update', $page) }}" method="POST" class="max-w-4xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
    @csrf @method('PUT')

    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-base font-bold text-slate-700 mb-1.5">Page Title *</label>
            <input type="text" name="title" value="{{ old('title', $page->title) }}" required class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base font-medium outline-none focus:border-cyan-500">
        </div>
        <div>
            <label class="block text-base font-bold text-slate-700 mb-1.5">Top Hero Pill</label>
            <input type="text" name="hero_pill" value="{{ old('hero_pill', $page->hero_pill) }}" class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base outline-none focus:border-cyan-500">
        </div>
    </div>

    <div>
        <label class="block text-base font-bold text-slate-700 mb-1.5">Hero Subtitle</label>
        <textarea name="hero_subtitle" rows="3" class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base leading-relaxed outline-none focus:border-cyan-500">{{ old('hero_subtitle', $page->hero_subtitle) }}</textarea>
    </div>

    <div>
        <label class="block text-base font-bold text-slate-700 mb-1.5">Page Body HTML *</label>
        <textarea name="content" rows="14" required class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] font-mono leading-relaxed outline-none focus:border-cyan-500">{{ old('content', $page->content) }}</textarea>
    </div>

    <div class="flex justify-end gap-3">
        <a href="{{ route('admin.pages.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-sm font-bold">Back</a>
        <button type="submit" class="px-7 py-2.5 rounded-xl bg-[#0d1b2a] hover:bg-cyan-600 text-white text-sm font-bold">Save Page</button>
    </div>
</form>
@endsection
