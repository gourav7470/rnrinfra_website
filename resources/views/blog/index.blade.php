@extends('layouts.app')

@section('title', 'Real Estate Blog & Market Insights — RNR Infra')

@section('content')
<section class="bg-gradient-to-br from-rnr-navy via-rnr-dark to-rnr-slate text-white py-14">
    <div class="max-w-5xl mx-auto px-4 text-center">
        <span class="inline-block bg-cyan-500/15 border border-cyan-400/35 text-cyan-300 text-[11px] font-bold uppercase tracking-[2px] px-4 py-1.5 rounded-full mb-3">
            RNR Knowledge Hub
        </span>
        <h1 class="text-3xl sm:text-4xl font-extrabold mb-3">Real Estate Market Insights &amp; Research</h1>
        <p class="text-slate-300 text-sm sm:text-base max-w-2xl mx-auto">Expert guides on commercial rental yields, infrastructure corridors, RERA safety, and residential trends.</p>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 py-12">
    @if($categories->count() > 0)
    <div class="flex flex-wrap justify-center gap-2 mb-10">
        <a href="{{ route('blog.index') }}" class="px-4 py-2 rounded-full text-xs font-bold border {{ !$category ? 'bg-rnr-dark text-white border-rnr-dark' : 'bg-white text-slate-600 border-slate-200 hover:border-cyan-400' }}">All Articles</a>
        @foreach($categories as $cat)
            <a href="{{ route('blog.index', ['category' => $cat]) }}" class="px-4 py-2 rounded-full text-xs font-bold border {{ $category === $cat ? 'bg-rnr-dark text-white border-rnr-dark' : 'bg-white text-slate-600 border-slate-200 hover:border-cyan-400' }}">{{ $cat }}</a>
        @endforeach
    </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
        @foreach($posts as $post)
        <article class="rnr-card bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col shadow-sm">
            <a href="{{ route('blog.show', $post->slug) }}" class="h-52 overflow-hidden block bg-slate-100">
                <img src="{{ asset($post->featured_image ?: 'uploads/blog/blog-01.webp') }}" alt="{{ $post->title }}" class="rnr-card-img w-full h-full object-cover" loading="lazy" decoding="async">
            </a>
            <div class="p-6 flex flex-col flex-1">
                <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                    <span class="font-bold uppercase text-rnr-teal">{{ $post->category }}</span>
                    <span>{{ $post->published_at?->format('M d, Y') }}</span>
                </div>
                <h2 class="text-xl font-bold text-rnr-dark leading-snug mb-2.5 hover:text-rnr-teal transition">
                    <a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a>
                </h2>
                <p class="text-sm text-slate-600 leading-relaxed mb-4 line-clamp-3 flex-1">{{ $post->excerpt }}</p>
                <a href="{{ route('blog.show', $post->slug) }}" class="text-sm font-bold text-rnr-dark hover:text-cyan-600">Read Full Article &rarr;</a>
            </div>
        </article>
        @endforeach
    </div>

    <div class="mt-10">{{ $posts->links() }}</div>
</section>
@endsection
