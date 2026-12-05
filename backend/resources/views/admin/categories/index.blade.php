@extends('layouts.admin')
@section('title', 'Categories')
@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <p class="text-sm text-zinc-500">Root categories. Add subcategories from the Subcategories menu.</p>
    <a href="{{ route('admin.categories.create') }}" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Add category</a>
</div>

<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-[11px] uppercase tracking-wider text-zinc-500">
            <tr>
                <th class="px-5 py-3 font-bold">Name</th>
                <th class="px-5 py-3 font-bold">Status</th>
                <th class="px-5 py-3 font-bold text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-100">
            @forelse ($categories as $category)
                <tr>
                    <td class="px-5 py-3 font-semibold text-zinc-950">{{ $category->name }}</td>
                    <td class="px-5 py-3">
                        @if ($category->is_active)
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 text-[11px] font-bold">Active</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-zinc-100 text-zinc-500 text-[11px] font-bold">Inactive</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        <div class="flex justify-end">
                            @include('admin.partials.action-buttons', [
                                'editUrl' => route('admin.categories.edit', $category),
                                'deleteUrl' => route('admin.categories.destroy', $category),
                                'deleteConfirm' => 'Delete this category?',
                            ])
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="px-5 py-10 text-center text-zinc-500">No categories yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($categories->hasPages())
    <div class="mt-4">
        {{ $categories->links() }}
    </div>
@endif
@endsection
