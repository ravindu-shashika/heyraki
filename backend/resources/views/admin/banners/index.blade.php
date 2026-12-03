@extends('layouts.admin')
@section('title', 'Banners')
@section('content')
<div class="flex items-center justify-between mb-6">
    <p class="text-sm text-zinc-500">Homepage announcement, hero, and secondary banners</p>
    <a href="{{ route('admin.banners.create') }}" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Add banner</a>
</div>
<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs uppercase text-zinc-500">
            <tr>
                <th class="px-5 py-3">Title</th>
                <th class="px-5 py-3">Placement</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($banners as $banner)
                <tr class="border-t border-zinc-100 hover:bg-zinc-50/70">
                    <td class="px-5 py-3 font-semibold">{{ $banner->title }}</td>
                    <td class="px-5 py-3">{{ $banner->placement }}</td>
                    <td class="px-5 py-3">{{ $banner->is_active ? 'Active' : 'Hidden' }}</td>
                    <td class="px-5 py-3 text-right">
                        @include('admin.partials.action-buttons', [
                            'editUrl' => route('admin.banners.edit', $banner),
                            'deleteUrl' => route('admin.banners.destroy', $banner),
                            'deleteConfirm' => 'Delete this banner?',
                        ])
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-10 text-center text-zinc-500">No banners yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('admin.partials.pagination', ['paginator' => $banners])
@endsection
