@extends('layouts.admin')
@section('title', 'Schools')
@section('content')
<div class="flex items-center justify-between mb-6">
    <p class="text-sm text-zinc-500">Schools for Teamwear packs</p>
    <a href="{{ route('admin.schools.create') }}" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Add school</a>
</div>
<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs uppercase text-zinc-500">
            <tr>
                <th class="px-5 py-3">School</th>
                <th class="px-5 py-3">Sort</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($schools as $school)
                <tr class="border-t border-zinc-100 hover:bg-zinc-50/70">
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            @if ($school->logoUrl())
                                <img src="{{ $school->logoUrl() }}" alt="" class="h-10 w-10 rounded-lg object-cover border border-zinc-200 bg-white">
                            @else
                                <span class="h-10 w-10 rounded-lg bg-zinc-100 border border-zinc-200 inline-flex items-center justify-center text-xs font-bold text-zinc-500">{{ strtoupper(substr($school->name, 0, 1)) }}</span>
                            @endif
                            <span class="font-semibold">{{ $school->name }}</span>
                        </div>
                    </td>
                    <td class="px-5 py-3 tabular-nums">{{ $school->sort_order }}</td>
                    <td class="px-5 py-3">{{ $school->is_active ? 'Active' : 'Hidden' }}</td>
                    <td class="px-5 py-3 text-right">
                        @include('admin.partials.action-buttons', [
                            'editUrl' => route('admin.schools.edit', $school),
                            'deleteUrl' => route('admin.schools.destroy', $school),
                            'deleteConfirm' => 'Delete this school?',
                        ])
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-10 text-center text-zinc-500">No schools yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('admin.partials.pagination', ['paginator' => $schools])
@endsection
