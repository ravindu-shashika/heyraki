@extends('layouts.admin')

@section('title', $subcategory->exists ? 'Edit Subcategory' : 'Add Subcategory')

@push('head')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.default.min.css">
<style>
    .ts-wrapper.single .ts-control {
        border-radius: 0.75rem;
        border-color: #e4e4e7;
        min-height: 42px;
        padding: 8px 12px;
        font-size: 0.875rem;
        background: #fff;
    }
    .ts-wrapper.single.focus .ts-control {
        border-color: #09090b;
        box-shadow: 0 0 0 1px #09090b;
    }
    .ts-dropdown {
        border-radius: 0.75rem;
        border-color: #e4e4e7;
        overflow: hidden;
        box-shadow: 0 12px 32px rgba(15, 15, 20, 0.12);
    }
    .ts-dropdown .option.active { background: #09090b; color: #fff; }
</style>
@endpush

@section('content')
<h1 class="text-2xl font-extrabold mb-6">{{ $subcategory->exists ? 'Edit Subcategory' : 'Add Subcategory' }}</h1>
<form method="POST" action="{{ $subcategory->exists ? route('admin.subcategories.update', $subcategory) : route('admin.subcategories.store') }}" class="max-w-xl bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
    @csrf
    @if ($subcategory->exists) @method('PUT') @endif

    <div>
        <label class="text-xs font-bold">Category</label>
        <select id="parent-select" name="parent_id" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
            <option value="">Search / select category…</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected(old('parent_id', $subcategory->parent_id) == $cat->id)>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>
        @error('parent_id')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="text-xs font-bold">Subcategory name</label>
        <input name="name" value="{{ old('name', $subcategory->name) }}" required placeholder="e.g. Oversized Tees" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        @error('name')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="text-xs font-bold">Sort order</label>
        <input type="number" name="sort_order" value="{{ old('sort_order', $subcategory->sort_order ?? 0) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $subcategory->is_active ?? true))>
        Active
    </label>

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $subcategory->show_in_footer ?? false))>
        Show in Shop Categories (footer)
    </label>

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="show_in_series" value="1" @checked(old('show_in_series', $subcategory->show_in_series ?? false))>
        Show in Shop Sub Categories (footer)
    </label>

    <div class="flex gap-3">
        <button class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save</button>
        <a href="{{ route('admin.subcategories.index') }}" class="px-5 py-2.5 rounded-xl border border-zinc-200 text-sm font-bold">Cancel</a>
    </div>
</form>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
<script>
(() => {
    const el = document.getElementById('parent-select');
    if (!el || typeof TomSelect === 'undefined') return;
    new TomSelect(el, {
        allowEmptyOption: true,
        create: false,
        sortField: { field: 'text', direction: 'asc' },
        placeholder: 'Search category…',
    });
})();
</script>
@endpush
