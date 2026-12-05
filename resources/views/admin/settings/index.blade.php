@extends('admin.layouts.app')

@section('title', 'Global Site Settings')
@section('page_title', 'Global Site Settings (WhatsApp, Addresses & Social Links)')

@section('content')
<form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="max-w-5xl space-y-6">
    @csrf @method('PUT')

    <div class="bg-cyan-50 border border-cyan-200 rounded-2xl p-4 text-sm text-cyan-900 font-medium">
        &#9432; Anything you update here (<strong>WhatsApp Number, Calling Phone, Sector 85 Address, Facebook/Instagram/LinkedIn/YouTube Links, Hero Headlines</strong>) instantly updates across the entire website!
    </div>

    @foreach($settings as $group => $items)
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h2 class="text-lg font-extrabold text-[#0d1b2a] uppercase tracking-wider border-b border-slate-100 pb-2 mb-4">
            {{ ucfirst($group) }} Settings
        </h2>
        <div class="grid sm:grid-cols-2 gap-4">
            @foreach($items as $item)
                @if(in_array($item->key, ['logo_dark', 'logo_white', 'hero_banner_image']))
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <label class="block text-sm font-bold text-slate-700 mb-2">{{ $item->label }}</label>
                    @if($item->value)
                        <img src="{{ asset($item->value) }}" class="h-16 w-auto object-contain bg-slate-800 p-1.5 rounded-lg mb-2" alt="">
                    @endif
                    <input type="file" name="files[{{ $item->key }}]" accept="image/*" class="text-sm w-full">
                </div>
                @else
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">{{ $item->label }}</label>
                    <input type="text" name="settings[{{ $item->key }}]" value="{{ $item->value }}"
                           @if($item->key === 'youtube_url') placeholder="https://www.youtube.com/@yourchannel" @endif
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] focus:border-cyan-500 outline-none">
                </div>
                @endif
            @endforeach
        </div>
    </div>
    @endforeach

    <div class="flex justify-end">
        <button type="submit" class="px-8 py-3.5 rounded-xl bg-gradient-to-r from-[#09121d] to-[#162a45] hover:from-teal-700 hover:to-cyan-500 text-white font-bold text-base shadow-lg transition">
            Save Global Settings &rarr;
        </button>
    </div>
</form>
@endsection
