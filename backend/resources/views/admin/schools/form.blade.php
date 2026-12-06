@extends('layouts.admin')
@section('title', $school->exists ? 'Edit Team' : 'Add Team')
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $school->exists ? route('admin.schools.update', $school) : route('admin.schools.store') }}" class="admin-card max-w-xl p-6 space-y-4">
    @csrf
    @if ($school->exists) @method('PUT') @endif
    <div>
        <label class="text-xs font-bold">Name</label>
        <input name="name" value="{{ old('name', $school->name) }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="text-xs font-bold">Sort order</label>
        <input type="number" name="sort_order" value="{{ old('sort_order', $school->sort_order ?? 0) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>
    <div>
        <label class="text-xs font-bold">Logo</label>
        <label class="mt-2 flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-zinc-300 bg-zinc-50 hover:border-zinc-900 px-5 py-8 cursor-pointer text-center transition">
            <span class="text-sm font-extrabold text-zinc-950">Choose team logo</span>
            <span class="text-[11px] text-zinc-500">PNG / JPG / WebP · max 2 MB · square preferred</span>
            <input type="file" name="logo" accept="image/*" class="mt-1 block w-full max-w-xs text-sm">
        </label>
        @if ($school->logoUrl())
            <img src="{{ $school->logoUrl() }}" alt="" class="mt-2 h-14 w-14 rounded-xl object-cover border border-zinc-200">
        @endif
        @error('logo')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $school->is_active ?? true))> Active</label>
    @include('admin.partials.form-actions', [
        'saveLabel' => 'Save team',
        'cancelUrl' => route('admin.schools.index'),
    ])
</form>
@endsection
