@extends('layouts.admin')
@section('title', 'Subcategories')
@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <p class="text-sm text-zinc-500">Select a category, then add subcategory names.</p>
    <a href="{{ route('admin.subcategories.create') }}" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Add subcategory</a>
</div>

<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-[11px] uppercase tracking-wider text-zinc-500">
            <tr>
                <th class="px-5 py-3 font-bold">Subcategory</th>
                <th class="px-5 py-3 font-bold">Category</th>
                <th class="px-5 py-3 font-bold">Status</th>
                <th class="px-5 py-3 font-bold">Shop Cats</th>
                <th class="px-5 py-3 font-bold">Sub Cats</th>
                <th class="px-5 py-3 font-bold text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-100">
            @forelse ($subcategories as $sub)
                <tr>
                    <td class="px-5 py-3 font-semibold text-zinc-950">{{ $sub->name }}</td>
                    <td class="px-5 py-3 text-zinc-600">{{ $sub->parent?->name ?? '—' }}</td>
                    <td class="px-5 py-3">
                        @if ($sub->is_active)
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 text-[11px] font-bold">Active</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-zinc-100 text-zinc-500 text-[11px] font-bold">Inactive</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        @if ($sub->show_in_footer)
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-sky-50 text-sky-800 text-[11px] font-bold">Footer</span>
                        @else
                            <span class="text-zinc-400 text-[11px]">—</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        @if ($sub->show_in_series)
                            <span class="inline-flex px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 text-[11px] font-bold">Sub Cats</span>
                        @else
                            <span class="text-zinc-400 text-[11px]">—</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        <div class="flex justify-end">
                            @include('admin.partials.action-buttons', [
                                'editUrl' => route('admin.subcategories.edit', $sub),
                                'deleteUrl' => route('admin.subcategories.destroy', $sub),
                                'deleteConfirm' => 'Delete this subcategory?',
                            ])
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-5 py-10 text-center text-zinc-500">No subcategories yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('admin.partials.pagination', ['paginator' => $subcategories])
@endsection
