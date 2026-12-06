@extends('layouts.admin')
@section('title', $banner->exists ? 'Edit Banner' : 'Add Banner')
@section('content')
<h1 class="text-2xl font-extrabold mb-6">{{ $banner->exists ? 'Edit Banner' : 'Add Banner' }}</h1>

@if ($errors->any())
    <div class="mb-4 max-w-2xl rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <p class="font-bold mb-1">Could not save banner</p>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" class="max-w-2xl bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
    @csrf
    @if ($banner->exists) @method('PUT') @endif
    <div>
        <label class="text-xs font-bold">Title</label>
        <input name="title" value="{{ old('title', $banner->title) }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        @error('title')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="text-xs font-bold">Subtitle</label>
        <input name="subtitle" value="{{ old('subtitle', $banner->subtitle) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>
    <div>
        <label class="text-xs font-bold">Body</label>
        <textarea name="body" rows="3" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">{{ old('body', $banner->body) }}</textarea>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="text-xs font-bold">CTA label</label>
            <input name="cta_label" value="{{ old('cta_label', $banner->cta_label) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">CTA URL</label>
            <input name="cta_url" value="{{ old('cta_url', $banner->cta_url) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="text-xs font-bold">Placement</label>
            <select name="placement" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                @php
                    $placements = [
                        'announcement' => 'announcement — top text strip (Event T-shirts…)',
                        'hero' => 'hero — homepage slider background (big image)',
                        'home_secondary' => 'home_secondary — Latest Drops side panel',
                        'home_featured' => 'home_featured — Curated Archive section slider',
                        'teamwear' => 'teamwear — Teamwear page slider',
                    ];
                @endphp
                @foreach ($placements as $value => $label)
                    <option value="{{ $value }}" @selected(old('placement', $banner->placement) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-1.5 text-[11px] text-zinc-500 leading-relaxed">
                <strong>hero</strong> = home slider · <strong>home_featured</strong> = Curated Archive slider · <strong>teamwear</strong> = Teamwear slider · <strong>announcement</strong> = thin bar · <strong>home_secondary</strong> = Latest Drops
            </p>
        </div>
        <div>
            <label class="text-xs font-bold">Sort order</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $banner->sort_order ?? 0) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
    </div>
    <div>
        <label class="text-xs font-bold" for="banner-image">Image</label>
        <div class="mt-2 flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-zinc-300 bg-zinc-50 hover:border-zinc-900 px-5 py-8 text-center transition">
            <span class="text-sm font-extrabold text-zinc-950">Choose banner image</span>
            <span class="inline-flex flex-col items-center gap-0.5 px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-950">
                <span class="text-[11px] font-bold uppercase tracking-wider">Where images appear</span>
                <span class="text-xs font-semibold tabular-nums">hero / home_featured / teamwear → <strong>slider background</strong> (1920 × 800)</span>
                <span class="text-xs font-semibold tabular-nums">home_secondary → Latest Drops panel (1600 × 1000)</span>
                <span class="text-xs font-semibold tabular-nums">announcement → text strip only (image optional / unused on storefront)</span>
            </span>
            <span class="text-[11px] text-zinc-500">JPG / PNG / WebP · max 5 MB · use <strong>hero</strong>, <strong>home_featured</strong>, or <strong>teamwear</strong> for sliders</span>
            <input
                id="banner-image"
                type="file"
                name="image"
                accept="image/jpeg,image/png,image/webp,image/gif"
                class="mt-1 block w-full max-w-xs text-sm"
            >
            <p id="banner-image-name" class="hidden text-xs font-semibold text-emerald-700"></p>
        </div>
        @error('image')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
        @if ($banner->imageUrl())
            <div class="mt-3 space-y-1">
                <p class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">Current image</p>
                <img src="{{ $banner->imageUrl() }}" alt="" class="rounded-xl max-h-40 object-cover border border-zinc-200">
            </div>
        @endif
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active ?? true))> Active</label>
    <button type="submit" class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save banner</button>
</form>
@endsection

@push('scripts')
<script>
    (function () {
        const input = document.getElementById('banner-image');
        const label = document.getElementById('banner-image-name');
        if (!input || !label) return;
        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            if (!file) {
                label.classList.add('hidden');
                label.textContent = '';
                return;
            }
            const mb = (file.size / (1024 * 1024)).toFixed(2);
            label.textContent = 'Selected: ' + file.name + ' (' + mb + ' MB)';
            label.classList.toggle('text-rose-600', file.size > 5 * 1024 * 1024);
            label.classList.toggle('text-emerald-700', file.size <= 5 * 1024 * 1024);
            label.classList.remove('hidden');
        });
    })();
</script>
@endpush
