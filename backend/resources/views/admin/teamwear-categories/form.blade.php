@extends('layouts.admin')

@section('title', $category->exists ? 'Edit Teamwear Category' : 'Add Teamwear Category')

@section('content')
<h1 class="text-2xl font-extrabold mb-6">{{ $category->exists ? 'Edit Teamwear Category' : 'Add Teamwear Category' }}</h1>
<form method="POST" action="{{ $category->exists ? route('admin.teamwear-categories.update', $category) : route('admin.teamwear-categories.store') }}" class="max-w-xl bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
    @csrf
    @if ($category->exists) @method('PUT') @endif

    <div>
        <label class="text-xs font-bold">Name</label>
        <input name="name" value="{{ old('name', $category->name) }}" required placeholder="e.g. School Kits" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        @error('name')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="text-xs font-bold">Sort order</label>
        <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))>
        Active
    </label>

    <div class="flex gap-3">
        <button class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save</button>
        <a href="{{ route('admin.teamwear-categories.index') }}" class="px-5 py-2.5 rounded-xl border border-zinc-200 text-sm font-bold">Cancel</a>
        @if ($category->exists)
            <button form="delete-form" class="px-5 py-2.5 rounded-xl border border-rose text-rose text-sm font-bold" onclick="return confirm('Delete?')">Delete</button>
        @endif
    </div>
</form>
@if ($category->exists)
    <form id="delete-form" method="POST" action="{{ route('admin.teamwear-categories.destroy', $category) }}" class="hidden">@csrf @method('DELETE')</form>
@endif
@endsection
