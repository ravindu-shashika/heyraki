@extends('layouts.storefront')

@section('title', 'Checkout — Heyraki')

@section('content')
<main class="max-w-[980px] mx-auto px-4 sm:px-8 py-8">
    <h1 class="text-3xl font-extrabold tracking-tight mb-2">Checkout</h1>
    <p class="text-sm text-zinc-600 mb-8">Cash on Delivery — pay when your order arrives.</p>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <form method="POST" action="{{ route('checkout.store') }}" class="lg:col-span-7 bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold">First name</label>
                    <input name="first_name" value="{{ old('first_name') }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                    @error('first_name')<p class="text-xs text-rose mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-xs font-bold">Last name</label>
                    <input name="last_name" value="{{ old('last_name') }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                    @error('last_name')<p class="text-xs text-rose mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="text-xs font-bold">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                @error('email')<p class="text-xs text-rose mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-xs font-bold">Phone</label>
                <input name="phone" value="{{ old('phone') }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                @error('phone')<p class="text-xs text-rose mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-xs font-bold">Address</label>
                <input name="address" value="{{ old('address') }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                @error('address')<p class="text-xs text-rose mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-xs font-bold">City</label>
                <input name="city" value="{{ old('city') }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                @error('city')<p class="text-xs text-rose mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-xs font-bold">Notes (optional)</label>
                <textarea name="notes" rows="3" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">{{ old('notes') }}</textarea>
            </div>
            <button class="w-full py-3.5 rounded-xl bg-zinc-950 text-white font-bold text-sm">Place COD Order</button>
        </form>

        <aside class="lg:col-span-5">
            <div class="bg-white rounded-2xl border border-zinc-200 p-6 space-y-3">
                <h2 class="font-extrabold">Order summary</h2>
                @foreach ($items as $item)
                    <div class="flex justify-between gap-3 text-sm border-b border-zinc-100 pb-3">
                        <div>
                            <p class="font-semibold">{{ $item['product']->name }}</p>
                            <p class="text-xs text-zinc-500">{{ $item['size'] }} × {{ $item['quantity'] }}</p>
                        </div>
                        <p class="font-mono">Rs. {{ number_format($item['line_total'], 2) }}</p>
                    </div>
                @endforeach
                <div class="flex justify-between font-extrabold pt-2">
                    <span>Total</span>
                    <span class="font-mono">Rs. {{ number_format($subtotal, 2) }}</span>
                </div>
                <p class="text-xs text-zinc-500">A confirmation email will be sent after you place the order.</p>
            </div>
        </aside>
    </div>
</main>
@endsection
