@extends('layouts.storefront')

@section('title', 'Order Confirmed — Heyraki')

@section('content')
<main class="max-w-[720px] mx-auto px-4 sm:px-8 py-16 text-center space-y-4">
    <p class="text-xs font-bold uppercase tracking-widest text-amber-600">Order placed</p>
    <h1 class="text-3xl font-extrabold">Thank you, {{ $order->customer_first_name }}</h1>
    <p class="text-zinc-600">Your COD order <span class="font-mono font-bold text-zinc-950">{{ $order->order_number }}</span> is confirmed. Check your email at <strong>{{ $order->customer_email }}</strong>.</p>
    <div class="bg-white rounded-2xl border border-zinc-200 p-6 text-left space-y-3">
        <div class="flex justify-between text-sm"><span>Total</span><span class="font-mono font-bold">{{ $order->formattedTotal() }}</span></div>
        <div class="flex justify-between text-sm"><span>Payment</span><span>Cash on Delivery</span></div>
        <div class="text-sm text-zinc-600">{{ $order->customer_address }}, {{ $order->customer_city }}</div>
        <ul class="text-sm space-y-1 pt-2 border-t border-zinc-100">
            @foreach ($order->items as $item)
                <li>{{ $item->product_name }} — {{ $item->size }} × {{ $item->quantity }}</li>
            @endforeach
        </ul>
    </div>
    <a href="{{ route('shop') }}" class="inline-block px-6 py-3 rounded-xl bg-zinc-950 text-white font-bold text-sm">Continue shopping</a>
</main>
@endsection
