@extends('layouts.admin')
@section('title', 'Teamwear')
@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <p class="text-sm text-zinc-500">Custom packs for WhatsApp preorders — not shop products.</p>
    <a href="{{ route('admin.teamwear.create') }}" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Add teamwear</a>
</div>

<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-[11px] uppercase tracking-wider text-zinc-500">
            <tr>
                <th class="px-5 py-3 font-bold">Item</th>
                <th class="px-5 py-3 font-bold">From price</th>
                <th class="px-5 py-3 font-bold">Min qty</th>
                <th class="px-5 py-3 font-bold">Status</th>
                <th class="px-5 py-3 font-bold text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-100">
            @forelse ($items as $item)
                <tr>
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            @if ($item->imageUrl())
                                <img src="{{ $item->imageUrl() }}" alt="" class="w-12 h-14 object-cover rounded-lg bg-zinc-100">
                            @else
                                <div class="w-12 h-14 rounded-lg bg-zinc-100"></div>
                            @endif
                            <div>
                                <p class="font-semibold text-zinc-950">{{ $item->name }}</p>
                                <p class="text-xs text-zinc-500">{{ $item->summary }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-3 font-mono">{{ $item->formattedBasePrice() ?? '—' }}</td>
                    <td class="px-5 py-3 tabular-nums">{{ $item->min_quantity }}</td>
                    <td class="px-5 py-3">
                        @if ($item->is_active)
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 text-[11px] font-bold">Active</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-zinc-100 text-zinc-500 text-[11px] font-bold">Inactive</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        <div class="flex justify-end">
                            @include('admin.partials.action-buttons', [
                                'editUrl' => route('admin.teamwear.edit', $item),
                                'deleteUrl' => route('admin.teamwear.destroy', $item),
                                'deleteConfirm' => 'Delete this teamwear item?',
                            ])
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-5 py-10 text-center text-zinc-500">No teamwear items yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($items->hasPages())
    <div class="mt-4">{{ $items->links() }}</div>
@endif
@endsection
