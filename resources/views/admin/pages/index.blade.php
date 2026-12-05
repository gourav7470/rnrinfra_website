@extends('admin.layouts.app')

@section('title', 'Company & Research Pages')
@section('page_title', 'Edit Company & Research Pages')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200 text-xs">
                <tr>
                    <th class="px-4 py-3.5">Page Title</th>
                    <th class="px-4 py-3.5">URL Slug</th>
                    <th class="px-4 py-3.5">Hero Pill</th>
                    <th class="px-4 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($pages as $pg)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3.5 font-bold text-[#0d1b2a] text-[15px]">{{ $pg->title }}</td>
                    <td class="px-4 py-3.5 text-slate-500">/{{ $pg->slug }}</td>
                    <td class="px-4 py-3.5 text-cyan-700 font-bold text-xs">{{ $pg->hero_pill }}</td>
                    <td class="px-4 py-3.5 text-right space-x-2 whitespace-nowrap">
                        <a href="{{ url('/'.$pg->slug) }}" target="_blank" class="px-3.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold text-xs">View</a>
                        <a href="{{ route('admin.pages.edit', $pg) }}" class="px-3.5 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs">Edit Content</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
