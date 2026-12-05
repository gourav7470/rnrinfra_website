@extends('admin.layouts.app')

@section('title', 'Blog Articles')
@section('page_title', 'Blog & Market Insights (' . $posts->total() . ')')

@section('content')
<div class="mb-4 flex justify-end">
    <a href="{{ route('admin.posts.create') }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">+ Write New Article</a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200 text-xs">
                <tr>
                    <th class="px-4 py-3.5">Article Title</th>
                    <th class="px-4 py-3.5">Category</th>
                    <th class="px-4 py-3.5">Published</th>
                    <th class="px-4 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($posts as $post)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3.5 flex items-center gap-3">
                        <img src="{{ asset($post->featured_image ?: 'uploads/blog/blog-01.jpg') }}" class="w-16 h-11 object-cover rounded-lg shrink-0" alt="">
                        <div class="font-bold text-[#0d1b2a] text-[15px]">{{ $post->title }}</div>
                    </td>
                    <td class="px-4 py-3.5 font-semibold text-cyan-700">{{ $post->category }}</td>
                    <td class="px-4 py-3.5 text-slate-500 text-xs">{{ $post->published_at?->format('d M Y') }}</td>
                    <td class="px-4 py-3.5 text-right space-x-2 whitespace-nowrap">
                        <a href="{{ route('blog.show', $post->slug) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold text-xs">View</a>
                        <a href="{{ route('admin.posts.edit', $post) }}" class="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs">Edit</a>
                        @if(auth()->user()?->hasPermission('can_delete'))
                        <form action="{{ route('admin.posts.destroy', $post) }}" method="POST" class="inline" onsubmit="return confirm('Delete post?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white font-bold text-xs transition">Del</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">{{ $posts->links() }}</div>
</div>
@endsection
