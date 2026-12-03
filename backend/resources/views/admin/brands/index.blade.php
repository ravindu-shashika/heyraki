@extends('layouts.admin')
@section('title', 'Brands')
@section('content')
<div class="flex items-center justify-between mb-6">
    <p class="text-sm text-zinc-500">Manage product brands</p>
    <a href="{{ route('admin.brands.create') }}" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Add brand</a>
</div>
<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs uppercase text-zinc-500">
            <tr>
                <th class="px-5 py-3">Name</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($brands as $brand)
                <tr class="border-t border-zinc-100 hover:bg-zinc-50/70">
                    <td class="px-5 py-3 font-semibold">{{ $brand->name }}</td>
                    <td class="px-5 py-3">{{ $brand->is_active ? 'Active' : 'Hidden' }}</td>
                    <td class="px-5 py-3 text-right">
                        @include('admin.partials.action-buttons', [
                            'editUrl' => route('admin.brands.edit', $brand),
                            'deleteUrl' => route('admin.brands.destroy', $brand),
                            'deleteConfirm' => 'Delete this brand?',
                        ])
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-5 py-10 text-center text-zinc-500">No brands yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('admin.partials.pagination', ['paginator' => $brands])
@endsection
