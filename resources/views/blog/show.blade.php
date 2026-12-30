@extends('layouts.app')

@section('title', $post->title . ' — RNR Infra Blog')

@section('content')
<article class="max-w-6xl mx-auto px-3.5 sm:px-4 py-7 sm:py-10">
    <div class="mb-4 text-xs text-slate-500 flex items-center gap-2 min-w-0 overflow-hidden">
        <a href="{{ route('home') }}" class="hover:text-rnr-teal shrink-0">Home</a> /
        <a href="{{ route('blog.index') }}" class="hover:text-rnr-teal shrink-0">Blog</a> /
        <span class="text-rnr-dark font-semibold truncate flex-1 min-w-0">{{ $post->title }}</span>
    </div>

    <div class="grid lg:grid-cols-12 gap-6 sm:gap-8 items-start">
        <div class="lg:col-span-8 min-w-0 bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            @if($post->featured_image)
                <img src="{{ asset($post->featured_image) }}" alt="{{ $post->title }}" class="w-full h-72 sm:h-96 object-cover" decoding="async" fetchpriority="high">
            @endif
            <div class="p-6 sm:p-9">
                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-3">
                    <span class="bg-cyan-50 text-rnr-teal font-bold px-3 py-1 rounded-full uppercase">{{ $post->category }}</span>
                    <span>By {{ $post->author_name }}</span>
                    <span>&bull;</span>
                    <span>{{ $post->published_at?->format('F d, Y') }}</span>
                </div>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-rnr-dark mb-6 leading-tight">{{ $post->title }}</h1>

                <div class="prose prose-slate max-w-none text-base leading-relaxed text-slate-700 space-y-4">
                    {!! $post->content !!}
                </div>
            </div>
        </div>

        <aside class="lg:col-span-4 min-w-0 space-y-6 lg:sticky lg:top-24">
            <div class="bg-gradient-to-br from-rnr-navy to-rnr-slate text-white rounded-2xl p-6 shadow-xl">
                <h3 class="text-lg font-extrabold mb-2">Invest with Confidence</h3>
                <p class="text-xs text-slate-300 mb-4 leading-relaxed">Want curated project sheets matching this market insight? Connect with our advisors today.</p>
                <a href="{{ route('contact') }}" class="block text-center py-3 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-rnr-navy font-bold text-xs transition">
                    Schedule Free Advisory Call &rarr;
                </a>
            </div>

            @if($recentPosts->count() > 0)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <h3 class="font-bold text-rnr-dark mb-4">More Insights</h3>
                <div class="space-y-4">
                    @foreach($recentPosts as $rp)
                    <a href="{{ route('blog.show', $rp->slug) }}" class="flex gap-3 items-center group">
                        <img src="{{ asset($rp->featured_image ?: 'uploads/blog/blog-01.webp') }}" class="w-16 h-14 object-cover rounded-lg shrink-0" alt="" loading="lazy" decoding="async">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-rnr-dark group-hover:text-rnr-teal line-clamp-2 transition">{{ $rp->title }}</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">{{ $rp->published_at?->format('M d, Y') }}</div>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </aside>
    </div>
</article>
@endsection
