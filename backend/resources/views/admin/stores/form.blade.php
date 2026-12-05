@extends('layouts.admin')

@section('title', $store->exists ? 'Edit Store' : 'Add Store')

@section('content')
<h1 class="text-2xl font-extrabold mb-6">{{ $store->exists ? 'Edit Store' : 'Add Store' }}</h1>
<form method="POST" action="{{ $store->exists ? route('admin.stores.update', $store) : route('admin.stores.store') }}" class="max-w-xl bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
    @csrf
    @if ($store->exists) @method('PUT') @endif

    <div>
        <label class="text-xs font-bold">Name</label>
        <input name="name" value="{{ old('name', $store->name) }}" required placeholder="e.g. Colombo Flagship" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        @error('name')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="text-xs font-bold">City</label>
        <input name="city" value="{{ old('city', $store->city) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>

    <div>
        <label class="text-xs font-bold">Address</label>
        <input name="address" value="{{ old('address', $store->address) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>

    <div>
        <label class="text-xs font-bold">Sort order</label>
        <input type="number" name="sort_order" value="{{ old('sort_order', $store->sort_order ?? 0) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $store->is_active ?? true))>
        Active
    </label>

    <label class="flex items-start gap-2 text-sm">
        <input type="checkbox" name="is_online" value="1" class="mt-0.5" @checked(old('is_online', $store->is_online ?? false))>
        <span>
            <span class="font-semibold">Online Warehouse</span>
            <span class="block text-xs text-zinc-500">COD orders decrement stock from this store. Only one allowed.</span>
        </span>
    </label>
    @error('is_online')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror

    <div class="flex gap-3">
        <button class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save</button>
        <a href="{{ route('admin.stores.index') }}" class="px-5 py-2.5 rounded-xl border border-zinc-200 text-sm font-bold">Cancel</a>
    </div>
</form>
@endsection
