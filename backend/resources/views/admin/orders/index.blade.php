@extends('layouts.admin')
@section('title', 'Orders')
@section('content')
@include('admin.partials.page-header', [
    'description' => 'COD order pipeline',
])

<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="font-mono">{{ $order->order_number }}</td>
                        <td>
                            <p class="font-semibold">{{ $order->customerFullName() }}</p>
                            <p class="text-xs text-zinc-500">{{ $order->customer_email }}</p>
                        </td>
                        <td class="font-mono">{{ $order->formattedTotal() }}</td>
                        <td class="uppercase text-xs font-semibold tracking-wide">{{ $order->payment_method }}</td>
                        <td>
                            <span class="admin-status-pill bg-zinc-100 text-zinc-700 capitalize">{{ $order->status }}</span>
                        </td>
                        <td class="text-right">
                            @include('admin.partials.action-buttons', [
                                'viewUrl' => route('admin.orders.show', $order),
                            ])
                        </td>
                    </tr>
                @empty
                    @include('admin.partials.empty-state', [
                        'colspan' => 6,
                        'title' => 'No orders yet',
                        'description' => 'Orders will appear here when customers check out.',
                    ])
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('admin.partials.pagination', ['paginator' => $orders])
@endsection
