@extends('layouts.app')

@section('title', $page->meta_title ?: ($page->title . ' — RNR Infra'))
@if($page->meta_description)
@section('meta_description', $page->meta_description)
@endif

@section('content')
<section class="bg-gradient-to-br from-rnr-navy via-rnr-dark to-rnr-slate text-white py-14 border-b border-white/10">
    <div class="max-w-5xl mx-auto px-4 text-center">
        @if($page->hero_pill)
        <span class="inline-block bg-cyan-500/15 border border-cyan-400/35 text-cyan-300 text-[11px] font-bold uppercase tracking-[2px] px-4 py-1.5 rounded-full mb-4">
            {{ $page->hero_pill }}
        </span>
        @endif
        <h1 class="text-3xl sm:text-4xl font-extrabold mb-3">{{ $page->title }}</h1>
        @if($page->hero_subtitle)
        <p class="text-slate-300 text-sm sm:text-base max-w-3xl mx-auto leading-relaxed">{{ $page->hero_subtitle }}</p>
        @endif
    </div>
</section>

<section class="max-w-6xl mx-auto px-4 py-12 rnr-prose">
    {!! $page->content !!}
</section>

@if($featuredProperties->count() > 0)
<section class="max-w-7xl mx-auto px-4 pb-12 pt-8 border-t border-slate-200">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-extrabold text-rnr-dark">Featured Projects</h2>
        <a href="{{ route('properties.index') }}" class="text-base font-bold text-rnr-teal hover:underline">Explore All &rarr;</a>
    </div>
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($featuredProperties as $property)
            @include('partials.property-card', ['property' => $property])
        @endforeach
    </div>
</section>
@endif
@endsection
