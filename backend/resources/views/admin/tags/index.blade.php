@extends('layouts.admin')
@section('title', 'Tags')
@section('content')
<div class="flex items-center justify-between mb-6">
    <p class="text-sm text-zinc-500">Manage product tags</p>
    <a href="{{ route('admin.tags.create') }}" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Add tag</a>
</div>
<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs uppercase text-zinc-500">
            <tr>
                <th class="px-5 py-3">Name</th>
                <th class="px-5 py-3">Sort</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tags as $tag)
                <tr class="border-t border-zinc-100 hover:bg-zinc-50/70">
                    <td class="px-5 py-3 font-semibold">{{ $tag->name }}</td>
                    <td class="px-5 py-3 tabular-nums">{{ $tag->sort_order }}</td>
                    <td class="px-5 py-3">{{ $tag->is_active ? 'Active' : 'Hidden' }}</td>
                    <td class="px-5 py-3 text-right">
                        @include('admin.partials.action-buttons', [
                            'editUrl' => route('admin.tags.edit', $tag),
                            'deleteUrl' => route('admin.tags.destroy', $tag),
                            'deleteConfirm' => 'Delete this tag?',
                        ])
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-10 text-center text-zinc-500">No tags yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('admin.partials.pagination', ['paginator' => $tags])
@endsection
