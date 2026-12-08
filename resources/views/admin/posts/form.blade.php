@extends('admin.layouts.app')

@section('title', $post->exists ? 'Edit Article' : 'New Article')
@section('page_title', $post->exists ? 'Edit: ' . $post->title : '+ Write New Blog Article')

@section('content')
<form action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" method="POST" enctype="multipart/form-data" class="max-w-4xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
    @csrf
    @if($post->exists) @method('PUT') @endif

    <div>
        <label class="block text-base font-bold text-slate-700 mb-1.5">Article Title *</label>
        <input type="text" name="title" value="{{ old('title', $post->title) }}" required class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base font-medium outline-none focus:border-cyan-500">
    </div>

    <div class="grid sm:grid-cols-3 gap-4 items-start">
        <div>
            <label class="block text-sm font-bold text-slate-700 mb-1.5">Category *</label>
            <input type="text" name="category" value="{{ old('category', $post->category) }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
        </div>
        <div>
            <label class="block text-sm font-bold text-slate-700 mb-1.5">Publish Date</label>
            <input type="date" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d')) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
        </div>
        <div>
            <label class="block text-sm font-bold text-slate-700 mb-1.5">Cover Photo</label>
            @if($post->featured_image)
                <img src="{{ asset($post->featured_image) }}" class="h-16 w-28 object-cover rounded-lg border border-slate-200 mb-2" alt="">
            @endif
            <input type="file" name="featured_image_file" accept="image/*" class="w-full text-sm pt-1">
        </div>
    </div>

    <div>
        <label class="block text-base font-bold text-slate-700 mb-1.5">Short Excerpt</label>
        <textarea name="excerpt" rows="3" class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base leading-relaxed outline-none focus:border-cyan-500">{{ old('excerpt', $post->excerpt) }}</textarea>
    </div>

    <div>
        <label class="block text-base font-bold text-slate-700 mb-1.5">Full Article Content (HTML or Text) *</label>
        <textarea name="content" rows="12" required class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] font-mono leading-relaxed outline-none focus:border-cyan-500">{{ old('content', $post->content) }}</textarea>
    </div>

    <label class="flex items-center gap-2 text-sm font-bold">
        <input type="checkbox" name="is_published" value="1" {{ old('is_published', $post->is_published) ? 'checked' : '' }} class="w-4 h-4 accent-emerald-600">
        Published Live
    </label>

    <div class="flex justify-end gap-3 pt-2">
        <a href="{{ route('admin.posts.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-sm font-bold">Back to Articles</a>
        <button type="submit" class="px-7 py-2.5 rounded-xl bg-[#0d1b2a] hover:bg-cyan-600 text-white text-sm font-bold">{{ $post->exists ? 'Update Article' : 'Publish Article' }}</button>
    </div>
</form>
@endsection
