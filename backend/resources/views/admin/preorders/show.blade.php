@extends('layouts.admin')

@section('title', 'Preorder #'.$preorder->id)

@section('content')
@php
    $filled = $membersCount;
    $remaining = max(0, (int) $preorder->quantity - $filled);
    $enabled = $preorder->sanitizedCollectFieldKeys();
    $customMap = $preorder->customCollectFieldMap();
    $shareUrl = $preorder->shareUrl();
@endphp

<div class="flex flex-wrap items-start justify-between gap-4 mb-6">
    <div>
        <a href="{{ route('admin.preorders.index') }}" class="text-xs font-bold text-zinc-500 hover:text-zinc-950">← Back to preorders</a>
        <p class="text-sm text-zinc-500 mt-3">{{ $preorder->item?->name }} · Created {{ $preorder->created_at?->format('Y-m-d H:i') }}</p>
    </div>
    <form method="POST" action="{{ route('admin.preorders.status', $preorder) }}" class="admin-card px-4 py-3 flex flex-wrap items-end gap-3">
        @csrf @method('PATCH')
        <div>
            <label class="admin-field-label text-zinc-500">Delivery</label>
            <input
                type="date"
                name="delivery_date"
                value="{{ old('delivery_date', optional($preorder->delivery_date)->format('Y-m-d')) }}"
                class="admin-input !mt-1"
            >
            @error('delivery_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="admin-field-label text-zinc-500">Status</label>
            <select name="status" class="admin-input !mt-1">
                @foreach (['open', 'closed', 'fulfilled'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $preorder->status) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        <button class="admin-btn-primary">Update</button>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <section class="admin-card p-6 space-y-2 text-sm">
        <h2 class="admin-section-title mb-3">Organizer</h2>
        <p class="font-semibold text-base">{{ $preorder->organizer_name }}</p>
        <p class="font-mono text-zinc-700">{{ $preorder->organizer_phone }}</p>
        @if ($preorder->event_name)
            <p class="text-zinc-700">Event / crew: <span class="font-semibold">{{ $preorder->event_name }}</span></p>
        @endif
        @if ($preorder->color)
            <p class="text-zinc-700">Preferred color: <span class="font-semibold">{{ $preorder->color }}</span></p>
        @endif
        @if ($preorder->notes)
            <p class="text-zinc-600 pt-1 border-t border-zinc-100 mt-2">Notes: {{ $preorder->notes }}</p>
        @endif
        <p class="pt-2 text-xs text-zinc-500">Team: {{ $preorder->item?->school?->name ?? '—' }}</p>
    </section>

    <section class="admin-card p-6 space-y-4 text-sm">
        <div>
            <h2 class="admin-section-title mb-3">Member link</h2>
            <div class="flex flex-col sm:flex-row gap-2">
                <input id="share-url" readonly value="{{ $shareUrl }}" class="flex-1 rounded-xl border border-zinc-200 px-3 py-2.5 text-xs font-mono bg-zinc-50">
                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('share-url').value)" class="admin-btn">Copy</button>
            </div>
            <p class="admin-help">Filled {{ $filled }} / {{ $preorder->quantity }} · {{ $remaining }} slots left</p>
        </div>

        <form method="POST" action="{{ route('admin.preorders.quantity', $preorder) }}" class="space-y-2 border-t border-zinc-100 pt-4">
            @csrf @method('PATCH')
            <label class="admin-field-label">Adjust quantity (capacity)</label>
            <div class="flex gap-2 items-center">
                <input type="number" name="quantity" min="{{ $filled }}" value="{{ old('quantity', $preorder->quantity) }}" class="w-32 admin-input !mt-0">
                <button class="admin-btn-primary">Save qty</button>
            </div>
            @error('quantity')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            <p class="admin-help">Cannot go below filled count ({{ $filled }}).</p>
        </form>
    </section>
</div>

<section class="admin-card p-6 mb-6">
    <h2 class="admin-section-title mb-1">Member form fields</h2>
    <p class="admin-help mb-4 !mt-0">Name and mobile are always required. Toggle catalog fields or add your own custom fields.</p>
    <form method="POST" action="{{ route('admin.preorders.collect-fields', $preorder) }}" id="collect-fields-form">
        @csrf @method('PATCH')
        <div class="flex flex-wrap gap-2 mb-5">
            @foreach ($catalog as $key => $label)
                <label class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm font-bold">
                    <input type="checkbox" name="collect_fields[]" value="{{ $key }}" @checked(in_array($key, $enabled, true))>
                    {{ $label }}
                </label>
            @endforeach
        </div>

        <div class="border-t border-zinc-100 pt-4 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-extrabold text-zinc-950">Custom fields</p>
                    <p class="text-[11px] text-zinc-500">Members must fill these as text inputs on the join form.</p>
                </div>
                <button type="button" id="add-custom-field" class="admin-btn">
                    Add field
                </button>
            </div>
            <div id="custom-fields-list" class="space-y-2">
                @forelse ($customMap as $key => $label)
                    <div class="flex flex-col sm:flex-row gap-2 custom-field-row">
                        <input
                            type="text"
                            name="custom_labels[]"
                            value="{{ $label }}"
                            placeholder="Label (e.g. Jersey number)"
                            class="flex-1 admin-input !mt-0"
                        >
                        <input
                            type="text"
                            name="custom_keys[]"
                            value="{{ $key }}"
                            placeholder="Key (optional)"
                            class="sm:w-48 admin-input !mt-0 font-mono"
                        >
                        <button type="button" class="remove-custom-field admin-btn text-rose-700 border-rose-200 hover:bg-rose-50">
                            Remove
                        </button>
                    </div>
                @empty
                @endforelse
            </div>
            @error('custom_labels')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            @error('custom_keys')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        <button class="admin-btn-primary mt-5">Save fields</button>
    </form>
</section>

<template id="custom-field-row-template">
    <div class="flex flex-col sm:flex-row gap-2 custom-field-row">
        <input
            type="text"
            name="custom_labels[]"
            value=""
            placeholder="Label (e.g. Jersey number)"
            class="flex-1 admin-input !mt-0"
        >
        <input
            type="text"
            name="custom_keys[]"
            value=""
            placeholder="Key (optional)"
            class="sm:w-48 admin-input !mt-0 font-mono"
        >
        <button type="button" class="remove-custom-field admin-btn text-rose-700 border-rose-200 hover:bg-rose-50">
            Remove
        </button>
    </div>
</template>

<script>
(function () {
    const list = document.getElementById('custom-fields-list');
    const addBtn = document.getElementById('add-custom-field');
    const tpl = document.getElementById('custom-field-row-template');
    if (!list || !addBtn || !tpl) return;

    const bindRemove = (row) => {
        const btn = row.querySelector('.remove-custom-field');
        if (!btn) return;
        btn.addEventListener('click', () => row.remove());
    };

    list.querySelectorAll('.custom-field-row').forEach(bindRemove);

    addBtn.addEventListener('click', () => {
        list.appendChild(tpl.content.cloneNode(true));
        const row = list.querySelector('.custom-field-row:last-child');
        if (row) bindRemove(row);
        row?.querySelector('input[name="custom_labels[]"]')?.focus();
    });
})();
</script>

<section class="admin-card overflow-hidden">
    <div class="px-5 py-4 border-b border-zinc-100 flex items-center justify-between">
        <h2 class="admin-section-title">Members</h2>
        <p class="text-xs text-zinc-500 font-mono">{{ $filled }} submitted</p>
    </div>
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    @foreach ($enabled as $key)
                        <th>{{ $preorder->labelForCollectKey($key) }}</th>
                    @endforeach
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($preorder->members as $member)
                    <tr>
                        <td class="font-semibold">{{ $member->name }}</td>
                        <td class="font-mono">{{ $member->phone }}</td>
                        @foreach ($enabled as $key)
                            <td>{{ $member->answers[$key] ?? '—' }}</td>
                        @endforeach
                        <td class="text-zinc-600">{{ $member->created_at?->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    @include('admin.partials.empty-state', [
                        'colspan' => 3 + count($enabled),
                        'title' => 'No members yet',
                        'description' => 'Share the member link so people can submit their details.',
                    ])
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
