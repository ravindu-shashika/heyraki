@extends('layouts.admin')
@section('title', $member->name)
@section('content')
<div class="flex items-center justify-between mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-extrabold">{{ $member->name }}</h1>
        <p class="text-sm text-zinc-600">Joined {{ $member->created_at?->format('Y-m-d H:i') }}</p>
    </div>
    <a href="{{ route('admin.members.index') }}" class="px-4 py-2 rounded-xl border border-zinc-200 bg-white text-sm font-bold hover:border-zinc-900">← Members</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <div class="bg-white rounded-2xl border border-zinc-200 p-6 space-y-2 text-sm">
        <h2 class="font-extrabold text-base mb-2">Profile</h2>
        <p><span class="text-zinc-500">Email:</span> {{ $member->email }}</p>
        <p><span class="text-zinc-500">Phone:</span> {{ $member->phone }}</p>
        <p><span class="text-zinc-500">WhatsApp:</span> {{ $member->whatsapp }}</p>
        <p><span class="text-zinc-500">Address:</span> {{ $member->address ?: '—' }}</p>
        <p><span class="text-zinc-500">City:</span> {{ $member->city ?: '—' }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-zinc-200 p-6 text-sm">
        <h2 class="font-extrabold text-base mb-2">Orders</h2>
        <p class="text-3xl font-extrabold tabular-nums">{{ $member->orders->count() }}</p>
        <p class="text-zinc-500 mt-1">Linked to this account</p>
    </div>
</div>

<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <div class="px-5 py-4 border-b border-zinc-100">
        <h2 class="font-extrabold">Order history</h2>
    </div>
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs uppercase text-zinc-500">
            <tr>
                <th class="px-5 py-3">Order</th>
                <th class="px-5 py-3">Total</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Date</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($member->orders as $order)
                <tr class="border-t border-zinc-100 hover:bg-zinc-50/70">
                    <td class="px-5 py-3 font-mono">{{ $order->order_number }}</td>
                    <td class="px-5 py-3 font-mono">{{ $order->formattedTotal() }}</td>
                    <td class="px-5 py-3 capitalize">{{ $order->status }}</td>
                    <td class="px-5 py-3 text-zinc-500">{{ $order->created_at?->format('Y-m-d H:i') }}</td>
                    <td class="px-5 py-3 text-right">
                        @include('admin.partials.action-buttons', [
                            'viewUrl' => route('admin.orders.show', $order),
                        ])
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-zinc-500">No orders linked yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
