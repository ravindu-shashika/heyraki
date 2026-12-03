@extends('layouts.storefront')

@section('title', 'Bag — Heyraki')

@section('content')
<main class="max-w-[1380px] mx-auto px-4 sm:px-8 py-8">
    <h1 class="text-3xl font-extrabold tracking-tight mb-6">Your Bag</h1>

    @if ($items->isEmpty())
        <div class="rounded-2xl border border-zinc-200 bg-white p-12 text-center space-y-4">
            <p class="font-bold">Your bag is empty.</p>
            <a href="{{ route('shop') }}" class="inline-block px-6 py-2.5 bg-zinc-950 text-white text-xs font-bold rounded-xl">Continue shopping</a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-8 space-y-4">
                @foreach ($items as $item)
                    <div class="bg-white rounded-2xl border border-zinc-200 p-4 flex gap-4">
                        <img src="{{ $item['product']->mainImageUrl() }}" alt="" class="w-24 h-28 object-cover rounded-xl bg-[#F3F0EA]">
                        <div class="flex-1 space-y-2">
                            <div class="flex justify-between gap-3">
                                <div>
                                    <a href="{{ route('products.show', $item['product']->slug) }}" class="font-bold hover:text-rose">{{ $item['product']->name }}</a>
                                    <p class="text-xs text-zinc-500 mt-1">Size {{ $item['size'] }} · {{ $item['product']->brand?->name }}</p>
                                </div>
                                <p class="font-mono font-bold text-sm">Rs. {{ number_format($item['line_total'], 2) }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <form method="POST" action="{{ route('cart.update') }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="product_id" value="{{ $item['product_id'] }}">
                                    <input type="hidden" name="size" value="{{ $item['size'] }}">
                                    <input type="number" name="quantity" min="1" max="10" value="{{ $item['quantity'] }}" class="w-16 px-2 py-1.5 text-sm border border-zinc-200 rounded-lg">
                                    <button class="text-xs font-bold underline">Update</button>
                                </form>
                                <form method="POST" action="{{ route('cart.destroy') }}">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="product_id" value="{{ $item['product_id'] }}">
                                    <input type="hidden" name="size" value="{{ $item['size'] }}">
                                    <button class="text-xs font-bold text-rose">Remove</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <aside class="lg:col-span-4">
                <div class="bg-white rounded-2xl border border-zinc-200 p-6 space-y-4 sticky top-24">
                    <div class="flex justify-between text-sm"><span>Subtotal</span><span class="font-mono font-bold">Rs. {{ number_format($subtotal, 2) }}</span></div>
                    <div class="flex justify-between text-sm text-zinc-600"><span>Delivery</span><span>Free</span></div>
                    <div class="flex justify-between text-base font-extrabold border-t border-zinc-100 pt-4"><span>Total</span><span class="font-mono">Rs. {{ number_format($subtotal, 2) }}</span></div>
                    <p class="text-xs text-zinc-500">Payment method: Cash on Delivery</p>
                    <a href="{{ route('checkout.show') }}" class="block text-center w-full py-3.5 rounded-xl bg-zinc-950 text-white font-bold text-sm">Checkout COD</a>
                </div>
            </aside>
        </div>
    @endif
</main>
@endsection
