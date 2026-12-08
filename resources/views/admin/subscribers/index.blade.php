@extends('admin.layouts.app')

@section('title', 'Newsletter Subscribers')
@section('page_title', 'VIP Subscribers (' . $subscribers->total() . ')')

@section('content')
@if(auth()->user()?->hasPermission('can_export'))
<div class="mb-4 flex justify-end">
    <a href="{{ route('admin.subscribers.export') }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">Export Subscribers CSV &darr;</a>
</div>
@endif

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200 text-xs">
                <tr>
                    <th class="px-4 py-3.5">Email Address</th>
                    <th class="px-4 py-3.5">WhatsApp / Phone</th>
                    <th class="px-4 py-3.5">Source</th>
                    <th class="px-4 py-3.5">Subscribed On</th>
                    <th class="px-4 py-3.5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($subscribers as $sub)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3.5 font-bold text-[#0d1b2a]">{{ $sub->email }}</td>
                    <td class="px-4 py-3.5">{{ $sub->phone ?: '—' }}</td>
                    <td class="px-4 py-3.5 uppercase text-xs font-bold text-slate-500">{{ $sub->source }}</td>
                    <td class="px-4 py-3.5 text-slate-500 text-xs">{{ $sub->created_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }} IST</td>
                    <td class="px-4 py-3.5 text-right">
                        @if(auth()->user()?->hasPermission('can_delete'))
                        <form action="{{ route('admin.subscribers.destroy', $sub) }}" method="POST" class="inline" onsubmit="return confirm('Remove subscriber?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white font-bold text-xs transition">Remove</button>
                        </form>
                        @else
                        <span class="text-xs text-slate-400">—</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400 text-base">No subscribers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">{{ $subscribers->links() }}</div>
</div>
@endsection
