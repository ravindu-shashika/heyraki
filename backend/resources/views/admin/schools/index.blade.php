@extends('layouts.admin')
@section('title', 'Teams')
@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <p class="text-sm text-zinc-500">Teams for Teamwear packs</p>
    <a href="{{ route('admin.schools.create') }}" class="admin-btn-primary">Add team</a>
</div>

<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Team</th>
                    <th>Sort</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($schools as $school)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                @if ($school->logoUrl())
                                    <img src="{{ $school->logoUrl() }}" alt="" class="h-10 w-10 rounded-lg object-cover border border-zinc-200 bg-white">
                                @else
                                    <span class="h-10 w-10 rounded-lg bg-zinc-100 border border-zinc-200 inline-flex items-center justify-center text-xs font-bold text-zinc-500">{{ strtoupper(substr($school->name, 0, 1)) }}</span>
                                @endif
                                <span class="font-semibold">{{ $school->name }}</span>
                            </div>
                        </td>
                        <td class="tabular-nums">{{ $school->sort_order }}</td>
                        <td>
                            @if ($school->is_active)
                                <span class="admin-status-pill bg-emerald-50 text-emerald-700">Active</span>
                            @else
                                <span class="admin-status-pill bg-zinc-100 text-zinc-600">Hidden</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @include('admin.partials.action-buttons', [
                                'editUrl' => route('admin.schools.edit', $school),
                                'deleteUrl' => route('admin.schools.destroy', $school),
                                'deleteConfirm' => 'Delete this team?',
                            ])
                        </td>
                    </tr>
                @empty
                    @include('admin.partials.empty-state', [
                        'colspan' => 4,
                        'title' => 'No teams yet',
                        'description' => 'Add a team before assigning teamwear packs.',
                        'actionUrl' => route('admin.schools.create'),
                        'actionLabel' => 'Add team',
                    ])
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('admin.partials.pagination', ['paginator' => $schools])
@endsection
