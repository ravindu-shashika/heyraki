@extends('layouts.admin')
@section('title', $category->exists ? 'Edit Category' : 'Add Category')
@section('content')
<h1 class="text-2xl font-extrabold mb-6">{{ $category->exists ? 'Edit Category' : 'Add Category' }}</h1>
<form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="max-w-xl bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
    @csrf
    @if ($category->exists) @method('PUT') @endif
    <div>
        <label class="text-xs font-bold">Name</label>
        <input name="name" value="{{ old('name', $category->name) }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>
    <div>
        <label class="text-xs font-bold">Type</label>
        <select name="type" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
            @foreach (['gender', 'division', 'subcategory'] as $type)
                <option value="{{ $type }}" @selected(old('type', $category->type) === $type)>{{ ucfirst($type) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="text-xs font-bold">Parent</label>
        <select name="parent_id" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
            <option value="">None (for gender)</option>
            @foreach ($parents as $parent)
                <option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id) == $parent->id)>{{ $parent->name }} ({{ $parent->type }})</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="text-xs font-bold">Sort order</label>
        <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))> Active</label>
    <div class="flex gap-3">
        <button class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save</button>
        @if ($category->exists)
            <button form="delete-form" class="px-5 py-2.5 rounded-xl border border-rose text-rose text-sm font-bold" onclick="return confirm('Delete?')">Delete</button>
        @endif
    </div>
</form>
@if ($category->exists)
    <form id="delete-form" method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="hidden">@csrf @method('DELETE')</form>
@endif
@endsection
