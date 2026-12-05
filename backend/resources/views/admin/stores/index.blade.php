@extends('layouts.admin')
@section('title', 'Stores')
@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <p class="text-sm text-zinc-500">Physical shops + Online Warehouse for COD stock.</p>
    <a href="{{ route('admin.stores.create') }}" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Add store</a>
</div>

<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-[11px] uppercase tracking-wider text-zinc-500">
            <tr>
                <th class="px-5 py-3 font-bold">Store</th>
                <th class="px-5 py-3 font-bold">City</th>
                <th class="px-5 py-3 font-bold">Type</th>
                <th class="px-5 py-3 font-bold">Status</th>
                <th class="px-5 py-3 font-bold text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-100">
            @forelse ($stores as $store)
                <tr>
                    <td class="px-5 py-3">
                        <p class="font-semibold text-zinc-950">{{ $store->name }}</p>
                        @if ($store->address)
                            <p class="text-xs text-zinc-500">{{ $store->address }}</p>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-zinc-600">{{ $store->city ?: '—' }}</td>
                    <td class="px-5 py-3">
                        @if ($store->is_online)
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-sky-50 text-sky-800 text-[11px] font-bold">Online</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-zinc-100 text-zinc-600 text-[11px] font-bold">Physical</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        @if ($store->is_active)
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 text-[11px] font-bold">Active</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-zinc-100 text-zinc-500 text-[11px] font-bold">Inactive</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        <div class="flex justify-end">
                            @include('admin.partials.action-buttons', [
                                'editUrl' => route('admin.stores.edit', $store),
                                'deleteUrl' => route('admin.stores.destroy', $store),
                                'deleteConfirm' => 'Delete this store?',
                            ])
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-5 py-10 text-center text-zinc-500">No stores yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($stores->hasPages())
    <div class="mt-4">
        {{ $stores->links() }}
    </div>
@endif
@endsection
