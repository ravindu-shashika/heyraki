@extends('layouts.admin')
@section('title', 'Members')
@section('content')
<p class="text-sm text-zinc-500 mb-6">{{ $members->total() }} registered storefront members</p>
<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs uppercase text-zinc-500">
            <tr>
                <th class="px-5 py-3">Name</th>
                <th class="px-5 py-3">Email</th>
                <th class="px-5 py-3">Phone</th>
                <th class="px-5 py-3">WhatsApp</th>
                <th class="px-5 py-3">Orders</th>
                <th class="px-5 py-3">Registered</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($members as $member)
                <tr class="border-t border-zinc-100 hover:bg-zinc-50/70">
                    <td class="px-5 py-3 font-semibold">{{ $member->name }}</td>
                    <td class="px-5 py-3">{{ $member->email }}</td>
                    <td class="px-5 py-3 tabular-nums">{{ $member->phone }}</td>
                    <td class="px-5 py-3 tabular-nums">{{ $member->whatsapp }}</td>
                    <td class="px-5 py-3 tabular-nums">{{ $member->orders_count }}</td>
                    <td class="px-5 py-3 text-zinc-500">{{ $member->created_at?->format('Y-m-d') }}</td>
                    <td class="px-5 py-3 text-right">
                        @include('admin.partials.action-buttons', [
                            'viewUrl' => route('admin.members.show', $member),
                        ])
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-10 text-center text-zinc-500">No members yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('admin.partials.pagination', ['paginator' => $members])
@endsection
