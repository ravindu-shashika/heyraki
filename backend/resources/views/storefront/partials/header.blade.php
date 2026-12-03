@php
    $announcement = $announcement ?? \App\Models\Banner::query()->active()->placement('announcement')->first();
@endphp

@if ($announcement)
    <div class="bg-[#EFECE6] text-zinc-900 text-center text-xs sm:text-sm py-2.5 px-4">
        <span class="font-semibold">{{ $announcement->title }}</span>
        @if ($announcement->cta_url)
            <a href="{{ $announcement->cta_url }}" class="underline ml-1 font-bold">{{ $announcement->cta_label ?? 'see more' }}</a>
        @endif
    </div>
@endif

<header class="sticky top-0 z-40 bg-cream/95 backdrop-blur border-b border-zinc-200/80">
    <div class="max-w-[1380px] mx-auto px-4 sm:px-8 h-16 flex items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="font-display italic text-3xl sm:text-4xl tracking-tight text-zinc-950">HEYRAKI</a>

        <nav class="hidden lg:flex items-center gap-6 text-sm font-semibold">
            <a href="{{ route('shop') }}" class="hover:text-rose {{ request()->routeIs('shop') ? 'underline' : '' }}">Shop</a>
            <a href="{{ route('teamwear') }}" class="hover:text-rose">Teamwear</a>
            <a href="{{ route('about') }}" class="hover:text-rose">About</a>
            <a href="{{ route('contact') }}" class="hover:text-rose">Contact</a>
        </nav>

        <div class="flex items-center gap-3 text-sm font-semibold">
            <a href="{{ route('wishlist.index') }}" class="hover:text-rose">Favourites ({{ $wishlistCount ?? 0 }})</a>
            <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-zinc-950 text-white px-3.5 py-2 hover:bg-zinc-800">
                Bag
                <span class="font-mono text-xs">{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>
</header>
