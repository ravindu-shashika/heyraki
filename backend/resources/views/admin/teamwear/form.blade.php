@extends('layouts.admin')

@section('title', $item->exists ? 'Edit Teamwear' : 'Add Teamwear')

@section('content')
<h1 class="text-2xl font-extrabold mb-6">{{ $item->exists ? 'Edit Teamwear' : 'Add Teamwear' }}</h1>
<form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('admin.teamwear.update', $item) : route('admin.teamwear.store') }}" class="max-w-3xl bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
    @csrf
    @if ($item->exists) @method('PUT') @endif

    <div>
        <label class="text-xs font-bold">Name</label>
        <input name="name" value="{{ old('name', $item->name) }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="text-xs font-bold">Summary</label>
        <input name="summary" value="{{ old('summary', $item->summary) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>

    <div>
        <label class="text-xs font-bold">Description</label>
        <textarea name="description" rows="4" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">{{ old('description', $item->description) }}</textarea>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="text-xs font-bold">Fabric details</label>
            <input name="fabric_details" value="{{ old('fabric_details', $item->fabric_details) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">GSM</label>
            <input name="gsm" value="{{ old('gsm', $item->gsm) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Fit</label>
            <input name="fit" value="{{ old('fit', $item->fit) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="text-xs font-bold">From price (LKR)</label>
            <input type="number" step="0.01" name="base_price" value="{{ old('base_price', $item->base_price) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Min quantity</label>
            <input type="number" min="1" name="min_quantity" value="{{ old('min_quantity', $item->min_quantity ?? 10) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Lead time (days)</label>
            <input type="number" min="0" name="lead_time_days" value="{{ old('lead_time_days', $item->lead_time_days) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
    </div>

    @php
        $selectedSizes = old('available_sizes', $item->available_sizes ?? []);
        if (! is_array($selectedSizes)) { $selectedSizes = []; }
        $colorText = old('color_options_text', implode("\n", $item->color_options ?? []));
    @endphp
    <div>
        <label class="text-xs font-bold">Available sizes</label>
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach ($allSizes as $sz)
                <label class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm font-bold">
                    <input type="checkbox" name="available_sizes[]" value="{{ $sz }}" @checked(in_array($sz, $selectedSizes, true))>
                    {{ $sz }}
                </label>
            @endforeach
        </div>
    </div>

    <div>
        <label class="text-xs font-bold">Color options</label>
        <textarea name="color_options_text" rows="3" placeholder="One per line or comma-separated" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">{{ $colorText }}</textarea>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="text-xs font-bold">Sort order</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $item->sort_order ?? 0) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div class="flex items-end pb-2">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))>
                Active
            </label>
        </div>
    </div>

    <div>
        <label class="text-xs font-bold">Image</label>
        <input type="file" name="image" accept="image/*" class="mt-1 block w-full text-sm">
        <p class="mt-1 text-[11px] text-zinc-500">Recommended 1200 × 1500 (4:5) · max 4 MB</p>
        @if ($item->imageUrl())
            <img src="{{ $item->imageUrl() }}" alt="" class="mt-3 rounded-xl max-h-40 object-cover">
        @endif
    </div>

    <div class="flex gap-3">
        <button class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save</button>
        <a href="{{ route('admin.teamwear.index') }}" class="px-5 py-2.5 rounded-xl border border-zinc-200 text-sm font-bold">Cancel</a>
    </div>
</form>
@endsection
