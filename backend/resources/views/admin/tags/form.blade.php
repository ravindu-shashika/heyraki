@extends('layouts.admin')
@section('title', $tag->exists ? 'Edit Tag' : 'Add Tag')
@section('content')
<h1 class="text-2xl font-extrabold mb-6">{{ $tag->exists ? 'Edit Tag' : 'Add Tag' }}</h1>
<form method="POST" action="{{ $tag->exists ? route('admin.tags.update', $tag) : route('admin.tags.store') }}" class="max-w-xl bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
    @csrf
    @if ($tag->exists) @method('PUT') @endif
    <div>
        <label class="text-xs font-bold">Name</label>
        <input name="name" value="{{ old('name', $tag->name) }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm uppercase">
        <p class="mt-1 text-[11px] text-zinc-500">Stored in uppercase (e.g. STREET, ACTIVE)</p>
        @error('name')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="text-xs font-bold">Sort order</label>
        <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $tag->sort_order ?? 0) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $tag->is_active ?? true))>
        Active
    </label>
    <button class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save</button>
</form>
@endsection