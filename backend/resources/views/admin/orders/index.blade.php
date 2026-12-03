@extends('layouts.admin')
@section('title', 'Orders')
@section('content')
<p class="text-sm text-zinc-500 mb-6">COD order pipeline</p>
<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs uppercase text-zinc-500">
            <tr>
                <th class="px-5 py-3">Order</th>
                <th class="px-5 py-3">Customer</th>
                <th class="px-5 py-3">Total</th>
                <th class="px-5 py-3">Payment</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr class="border-t border-zinc-100 hover:bg-zinc-50/70">
                    <td class="px-5 py-3 font-mono">{{ $order->order_number }}</td>
                    <td class="px-5 py-3">
                        <p class="font-semibold">{{ $order->customerFullName() }}</p>
                        <p class="text-xs text-zinc-500">{{ $order->customer_email }}</p>
                    </td>
                    <td class="px-5 py-3 font-mono">{{ $order->formattedTotal() }}</td>
                    <td class="px-5 py-3 uppercase">{{ $order->payment_method }}</td>
                    <td class="px-5 py-3 capitalize">{{ $order->status }}</td>
                    <td class="px-5 py-3 text-right">
                        @include('admin.partials.action-buttons', [
                            'viewUrl' => route('admin.orders.show', $order),
                        ])
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-10 text-center text-zinc-500">No orders yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('admin.partials.pagination', ['paginator' => $orders])
@endsection
