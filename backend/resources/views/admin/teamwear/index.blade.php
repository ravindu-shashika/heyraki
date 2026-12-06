@extends('layouts.admin')
@section('title', 'Teamwear')
@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <p class="text-sm text-zinc-500">Custom packs for WhatsApp preorders — not shop products.</p>
    <a href="{{ route('admin.teamwear.create') }}" class="admin-btn-primary">Add teamwear</a>
</div>

<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>From price</th>
                    <th>Min qty</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>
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
                        <td class="font-mono">{{ $item->formattedBasePrice() ?? '—' }}</td>
                        <td class="tabular-nums">{{ $item->min_quantity }}</td>
                        <td>
                            @if ($item->is_active)
                                <span class="admin-status-pill bg-emerald-50 text-emerald-700">Active</span>
                            @else
                                <span class="admin-status-pill bg-zinc-100 text-zinc-600">Inactive</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @include('admin.partials.action-buttons', [
                                'editUrl' => route('admin.teamwear.edit', $item),
                                'deleteUrl' => route('admin.teamwear.destroy', $item),
                                'deleteConfirm' => 'Delete this teamwear item?',
                            ])
                        </td>
                    </tr>
                @empty
                    @include('admin.partials.empty-state', [
                        'colspan' => 5,
                        'title' => 'No teamwear items yet',
                        'description' => 'Create a pack to start taking preorders.',
                        'actionUrl' => route('admin.teamwear.create'),
                        'actionLabel' => 'Add teamwear',
                    ])
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('admin.partials.pagination', ['paginator' => $items])
@endsection
