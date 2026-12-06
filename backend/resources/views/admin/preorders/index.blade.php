@extends('layouts.admin')

@section('title', 'Preorders')

@section('content')
@include('admin.partials.page-header', [
    'description' => 'Organizer requests and member fill links',
])

<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Organizer</th>
                    <th>Filled</th>
                    <th>Delivery</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($preorders as $preorder)
                    @php
                        $filled = (int) ($preorder->members_count ?? 0);
                        $remaining = max(0, (int) $preorder->quantity - $filled);
                    @endphp
                    <tr>
                        <td>
                            <p class="font-semibold text-zinc-950">{{ $preorder->item?->name ?? '—' }}</p>
                            <p class="text-xs text-zinc-500">{{ $preorder->item?->school?->name }}</p>
                        </td>
                        <td>
                            <p class="font-semibold">{{ $preorder->organizer_name }}</p>
                            <p class="text-xs text-zinc-500 font-mono">{{ $preorder->organizer_phone }}</p>
                        </td>
                        <td class="font-mono tabular-nums">
                            {{ $filled }} / {{ $preorder->quantity }}
                            <span class="text-xs text-zinc-500">({{ $remaining }} left)</span>
                        </td>
                        <td class="text-zinc-600 font-mono tabular-nums">
                            {{ $preorder->delivery_date?->format('Y-m-d') ?? '—' }}
                        </td>
                        <td>
                            <span class="admin-status-pill
                                {{ $preorder->status === 'open' ? 'bg-emerald-50 text-emerald-700' : ($preorder->status === 'fulfilled' ? 'bg-sky-50 text-sky-700' : 'bg-zinc-100 text-zinc-600') }}">
                                {{ $preorder->status }}
                            </span>
                        </td>
                        <td class="text-zinc-600">{{ $preorder->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="text-right">
                            @include('admin.partials.action-buttons', [
                                'viewUrl' => route('admin.preorders.show', $preorder),
                            ])
                        </td>
                    </tr>
                @empty
                    @include('admin.partials.empty-state', [
                        'colspan' => 7,
                        'title' => 'No preorders yet',
                        'description' => 'Preorders created from the storefront will show up here.',
                    ])
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('admin.partials.pagination', ['paginator' => $preorders])
@endsection
