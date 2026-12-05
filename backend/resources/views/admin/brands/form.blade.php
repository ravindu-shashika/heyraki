@extends('layouts.admin')
@section('title', $brand->exists ? 'Edit Brand' : 'Add Brand')
@section('content')
<h1 class="text-2xl font-extrabold mb-6">{{ $brand->exists ? 'Edit Brand' : 'Add Brand' }}</h1>
<form method="POST" enctype="multipart/form-data" action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}" class="max-w-xl bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
    @csrf
    @if ($brand->exists) @method('PUT') @endif
    <div>
        <label class="text-xs font-bold">Name</label>
        <input name="name" value="{{ old('name', $brand->name) }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>
    <div>
        <label class="text-xs font-bold">Logo</label>
        <label
            class="mt-2 flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-zinc-300 bg-zinc-50 hover:border-zinc-900 px-5 py-8 cursor-pointer text-center transition"
        >
            <span class="text-sm font-extrabold text-zinc-950">Choose brand logo</span>
            <span class="inline-flex flex-col items-center gap-0.5 px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-950">
                <span class="text-[11px] font-bold uppercase tracking-wider">Recommended size</span>
                <span class="text-sm font-extrabold tabular-nums">512 × 512 px</span>
                <span class="text-[11px] text-amber-800">Square PNG (transparent) · web + mobile</span>
            </span>
            <span class="text-[11px] text-zinc-500">PNG / JPG / WebP · max 2 MB</span>
            <input type="file" name="logo" accept="image/*" class="mt-1 block w-full max-w-xs text-sm">
        </label>
        @if ($brand->logoUrl())
            <img src="{{ $brand->logoUrl() }}" alt="" class="mt-2 h-12">
        @endif
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active ?? true))> Active</label>
    <button class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save</button>
</form>
@endsection
