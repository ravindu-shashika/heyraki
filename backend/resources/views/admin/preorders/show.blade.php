@extends('layouts.admin')

@section('title', 'Preorder #'.$preorder->id)

@section('content')
@php
    $filled = $membersCount;
    $remaining = max(0, (int) $preorder->quantity - $filled);
    $enabled = $preorder->collect_fields ?? ['size'];
    $shareUrl = $preorder->shareUrl();
@endphp

<div class="flex flex-wrap items-start justify-between gap-4 mb-6">
    <div>
        <a href="{{ route('admin.preorders.index') }}" class="text-xs font-bold underline text-zinc-600 hover:text-zinc-950">← Preorders</a>
        <h1 class="text-2xl font-extrabold mt-2">Preorder #{{ $preorder->id }}</h1>
        <p class="text-sm text-zinc-600">{{ $preorder->item?->name }} · {{ $preorder->created_at?->format('Y-m-d H:i') }}</p>
    </div>
    <form method="POST" action="{{ route('admin.preorders.status', $preorder) }}" class="flex items-center gap-2">
        @csrf @method('PATCH')
        <select name="status" class="rounded-xl border border-zinc-200 px-3 py-2 text-sm">
            @foreach (['open', 'closed', 'fulfilled'] as $status)
                <option value="{{ $status }}" @selected($preorder->status === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Update status</button>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-2xl border border-zinc-200 p-6 space-y-2 text-sm">
        <h2 class="font-extrabold text-base mb-2">Organizer</h2>
        <p class="font-semibold">{{ $preorder->organizer_name }}</p>
        <p class="font-mono">{{ $preorder->organizer_phone }}</p>
        @if ($preorder->event_name)
            <p>Event / crew: {{ $preorder->event_name }}</p>
        @endif
        @if ($preorder->color)
            <p>Preferred color: {{ $preorder->color }}</p>
        @endif
        @if ($preorder->notes)
            <p class="text-zinc-600 pt-1">Notes: {{ $preorder->notes }}</p>
        @endif
        <p class="pt-2 text-xs text-zinc-500">School: {{ $preorder->item?->school?->name ?? '—' }}</p>
    </div>

    <div class="bg-white rounded-2xl border border-zinc-200 p-6 space-y-4 text-sm">
        <div>
            <h2 class="font-extrabold text-base mb-2">Member link</h2>
            <div class="flex flex-col sm:flex-row gap-2">
                <input id="share-url" readonly value="{{ $shareUrl }}" class="flex-1 rounded-xl border border-zinc-200 px-3 py-2.5 text-xs font-mono bg-zinc-50">
                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('share-url').value)" class="px-4 py-2.5 rounded-xl border border-zinc-200 text-xs font-bold hover:bg-zinc-50">Copy</button>
            </div>
            <p class="text-[11px] text-zinc-500 mt-2">Filled {{ $filled }} / {{ $preorder->quantity }} · {{ $remaining }} slots left</p>
        </div>

        <form method="POST" action="{{ route('admin.preorders.quantity', $preorder) }}" class="space-y-2 border-t border-zinc-100 pt-4">
            @csrf @method('PATCH')
            <label class="text-xs font-bold">Adjust quantity (capacity)</label>
            <div class="flex gap-2 items-center">
                <input type="number" name="quantity" min="{{ $filled }}" value="{{ old('quantity', $preorder->quantity) }}" class="w-32 rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                <button class="px-4 py-2.5 rounded-xl bg-zinc-950 text-white text-xs font-bold">Save qty</button>
            </div>
            @error('quantity')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            <p class="text-[11px] text-zinc-500">Cannot go below filled count ({{ $filled }}).</p>
        </form>
    </div>
</div>

<div class="bg-white rounded-2xl border border-zinc-200 p-6 mb-6">
    <h2 class="font-extrabold text-base mb-3">Member form fields</h2>
    <p class="text-xs text-zinc-500 mb-4">Name and mobile are always required. Toggle extra fields members must fill.</p>
    <form method="POST" action="{{ route('admin.preorders.collect-fields', $preorder) }}">
        @csrf @method('PATCH')
        <div class="flex flex-wrap gap-2 mb-4">
            @foreach ($catalog as $key => $label)
                <label class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm font-bold">
                    <input type="checkbox" name="collect_fields[]" value="{{ $key }}" @checked(in_array($key, $enabled, true))>
                    {{ $label }}
                </label>
            @endforeach
        </div>
        <button class="px-4 py-2.5 rounded-xl bg-zinc-950 text-white text-xs font-bold">Save fields</button>
    </form>
</div>

<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <div class="px-5 py-4 border-b border-zinc-100 flex items-center justify-between">
        <h2 class="font-extrabold">Members</h2>
        <p class="text-xs text-zinc-500 font-mono">{{ $filled }} submitted</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wider text-zinc-500">
                <tr>
                    <th class="px-5 py-3 font-bold">Name</th>
                    <th class="px-5 py-3 font-bold">Phone</th>
                    @foreach ($enabled as $key)
                        <th class="px-5 py-3 font-bold">{{ $catalog[$key] ?? $key }}</th>
                    @endforeach
                    <th class="px-5 py-3 font-bold">Submitted</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($preorder->members as $member)
                    <tr>
                        <td class="px-5 py-3 font-semibold">{{ $member->name }}</td>
                        <td class="px-5 py-3 font-mono">{{ $member->phone }}</td>
                        @foreach ($enabled as $key)
                            <td class="px-5 py-3">{{ $member->answers[$key] ?? '—' }}</td>
                        @endforeach
                        <td class="px-5 py-3 text-zinc-600">{{ $member->created_at?->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 3 + count($enabled) }}" class="px-5 py-10 text-center text-zinc-500">No members yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
