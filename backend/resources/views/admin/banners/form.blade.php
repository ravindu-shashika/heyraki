@extends('layouts.admin')
@section('title', $banner->exists ? 'Edit Banner' : 'Add Banner')
@section('content')
<h1 class="text-2xl font-extrabold mb-6">{{ $banner->exists ? 'Edit Banner' : 'Add Banner' }}</h1>
<form method="POST" enctype="multipart/form-data" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" class="max-w-2xl bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
    @csrf
    @if ($banner->exists) @method('PUT') @endif
    <div>
        <label class="text-xs font-bold">Title</label>
        <input name="title" value="{{ old('title', $banner->title) }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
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
                @foreach (['announcement', 'hero', 'home_secondary'] as $placement)
                    <option value="{{ $placement }}" @selected(old('placement', $banner->placement) === $placement)>{{ $placement }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-xs font-bold">Sort order</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $banner->sort_order ?? 0) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
    </div>
    <div>
        <label class="text-xs font-bold">Image</label>
        <input type="file" name="image" accept="image/*" class="mt-1 block w-full text-sm">
        @if ($banner->imageUrl())
            <img src="{{ $banner->imageUrl() }}" alt="" class="mt-3 rounded-xl max-h-40 object-cover">
        @endif
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active ?? true))> Active</label>
    <button class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save banner</button>
</form>
@endsection
