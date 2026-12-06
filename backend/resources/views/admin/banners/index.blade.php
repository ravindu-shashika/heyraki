@extends('layouts.admin')
@section('title', 'Banners')
@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <p class="text-sm text-zinc-500">Homepage announcement, hero, archive, and teamwear banners</p>
    <a href="{{ route('admin.banners.create') }}" class="admin-btn-primary">Add banner</a>
</div>

<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Placement</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($banners as $banner)
                    <tr>
                        <td class="font-semibold">{{ $banner->title }}</td>
                        <td><span class="font-mono text-xs">{{ $banner->placement }}</span></td>
                        <td>
                            @if ($banner->is_active)
                                <span class="admin-status-pill bg-emerald-50 text-emerald-700">Active</span>
                            @else
                                <span class="admin-status-pill bg-zinc-100 text-zinc-600">Hidden</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @include('admin.partials.action-buttons', [
                                'editUrl' => route('admin.banners.edit', $banner),
                                'deleteUrl' => route('admin.banners.destroy', $banner),
                                'deleteConfirm' => 'Delete this banner?',
                            ])
                        </td>
                    </tr>
                @empty
                    @include('admin.partials.empty-state', [
                        'colspan' => 4,
                        'title' => 'No banners yet',
                        'description' => 'Upload hero or section banners for the storefront.',
                        'actionUrl' => route('admin.banners.create'),
                        'actionLabel' => 'Add banner',
                    ])
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('admin.partials.pagination', ['paginator' => $banners])
@endsection
