@extends('layouts.admin')
@section('title', $order->order_number)
@section('content')
<div class="flex items-center justify-between mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-extrabold">{{ $order->order_number }}</h1>
        <p class="text-sm text-zinc-600">{{ $order->created_at?->format('Y-m-d H:i') }}</p>
    </div>
    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex items-center gap-2">
        @csrf @method('PATCH')
        <select name="status" class="rounded-xl border border-zinc-200 px-3 py-2 text-sm">
            @foreach (['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'] as $status)
                <option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Update</button>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-zinc-200 p-6 space-y-2 text-sm">
        <h2 class="font-extrabold text-base mb-2">Customer</h2>
        <p>{{ $order->customerFullName() }}</p>
        <p>{{ $order->customer_email }}</p>
        <p>{{ $order->customer_phone }}</p>
        <p>{{ $order->customer_address }}, {{ $order->customer_city }}</p>
        <p class="pt-2">Payment: <strong class="uppercase">{{ $order->payment_method }}</strong></p>
        @if ($order->notes)
            <p class="pt-2 text-zinc-600">Notes: {{ $order->notes }}</p>
        @endif
    </div>
    <div class="bg-white rounded-2xl border border-zinc-200 p-6">
        <h2 class="font-extrabold mb-3">Items</h2>
        <ul class="space-y-3 text-sm">
            @foreach ($order->items as $item)
                <li class="flex justify-between gap-3 border-b border-zinc-100 pb-3">
                    <div>
                        <p class="font-semibold">{{ $item->product_name }}</p>
                        <p class="text-xs text-zinc-500">{{ $item->size }} × {{ $item->quantity }}</p>
                    </div>
                    <p class="font-mono">Rs. {{ number_format($item->line_total, 2) }}</p>
                </li>
            @endforeach
        </ul>
        <div class="flex justify-between font-extrabold mt-4">
            <span>Total</span>
            <span class="font-mono">{{ $order->formattedTotal() }}</span>
        </div>
    </div>
</div>
@endsection
