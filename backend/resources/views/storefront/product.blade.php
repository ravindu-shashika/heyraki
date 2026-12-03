@extends('layouts.storefront')

@section('title', $product->name.' — Heyraki')

@section('content')
@php
    $images = $product->images;
    $primary = $images->firstWhere('is_primary', true) ?: $images->first();
    $secondary = $images->first(fn ($img) => $primary && $img->id !== $primary->id) ?: $primary;
    $sizes = $product->sizes ?? [];
    $gender = $product->category?->gender();
    $division = $product->category?->division();
    $isFav = in_array($product->id, $wishlistIds ?? [], true);
@endphp
<main class="max-w-[1380px] w-full mx-auto px-4 sm:px-8 py-8">
    <nav class="flex flex-wrap items-center gap-3 text-xs sm:text-sm pb-6">
        <a href="{{ route('shop') }}" class="font-bold underline">Back</a>
        <span class="text-zinc-400">·</span>
        @if ($gender)
            <a href="{{ route('shop', ['gender' => $gender->slug]) }}" class="font-semibold underline">{{ $gender->name }}</a>
            <span class="text-zinc-400">·</span>
        @endif
        @if ($division)
            <a href="{{ route('shop', ['division' => $division->slug]) }}" class="font-semibold underline">{{ $division->name }}</a>
            <span class="text-zinc-400">·</span>
        @endif
        @if ($product->category)
            <a href="{{ route('shop', ['subcategory' => $product->category->slug]) }}" class="font-semibold underline">{{ $product->category->name }}</a>
            <span class="text-zinc-400">·</span>
        @endif
        <span class="text-zinc-600 truncate max-w-[260px]">{{ $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div class="lg:col-span-7">
            <div class="grid grid-cols-1 sm:grid-cols-2 rounded-2xl border border-zinc-200/90 bg-white overflow-hidden">
                <div class="aspect-[3/4] border-b sm:border-b-0 sm:border-r border-zinc-200/80 bg-[#F3F0EA]">
                    <img id="gallery-main" src="{{ $primary?->url() ?? asset('images/placeholder-product.svg') }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                </div>
                <div class="aspect-[3/4] bg-[#F3F0EA]">
                    <img id="gallery-alt" src="{{ $secondary?->url() ?? ($primary?->url() ?? asset('images/placeholder-product.svg')) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                </div>
            </div>
            @if ($images->count())
                <div class="grid grid-cols-3 sm:w-3/5 gap-4 mt-4">
                    @foreach ($images as $image)
                        <button type="button" data-url="{{ $image->url() }}" class="gallery-thumb aspect-square bg-[#F3F0EA] rounded-xl overflow-hidden border {{ $image->is_primary ? 'border-zinc-950 ring-2 ring-zinc-950/15' : 'border-zinc-200/90' }}">
                            <img src="{{ $image->url() }}" alt="" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl border border-zinc-200/90 p-6 sm:p-8 shadow-[0_12px_32px_rgba(15,15,20,0.04)] space-y-6">
            <div>
                <p class="text-xs font-mono uppercase tracking-widest text-zinc-500 mb-1.5">{{ $product->tag }} · {{ $product->brand?->name }} · {{ $product->color_name }} · {{ $product->fit }}</p>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $product->name }}</h1>
                <p class="mt-3 text-sm text-zinc-600 leading-relaxed">{{ $product->description }}</p>
            </div>

            <div>
                <p class="text-2xl font-extrabold font-mono tabular-nums">{{ $product->formattedPrice() }}</p>
                <p class="text-[11px] text-zinc-500 mt-1">Cash on Delivery · Free Islandwide Delivery</p>
            </div>

            <form method="POST" action="{{ route('cart.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <div class="space-y-3">
                    <span class="text-xs font-bold uppercase tracking-wider">Select Size</span>
                    @php $defaultSize = in_array('L', $sizes, true) ? 'L' : ($sizes[0] ?? null); @endphp
                    <div class="grid grid-cols-5 gap-2">
                        @foreach ($allSizes as $sz)
                            @php $available = in_array($sz, $sizes, true); @endphp
                            <label class="{{ $available ? 'cursor-pointer' : 'opacity-40 cursor-not-allowed' }}">
                                <input type="radio" name="size" value="{{ $sz }}" class="peer sr-only" {{ $available ? '' : 'disabled' }} @checked($available && $sz === $defaultSize)>
                                <span class="block py-2.5 text-xs font-mono rounded-xl text-center border peer-checked:bg-zinc-950 peer-checked:text-white peer-checked:border-zinc-950 bg-zinc-50 border-zinc-200">{{ $sz }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <button class="w-full py-3.5 px-6 rounded-xl bg-zinc-950 hover:bg-zinc-800 text-white font-bold text-sm">Add to cart</button>
            </form>

            <form method="POST" action="{{ route('wishlist.toggle') }}">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <button class="w-full py-3.5 px-6 rounded-xl border border-zinc-200 bg-zinc-50 hover:bg-zinc-100 font-semibold text-sm">{{ $isFav ? 'Saved in Favourites' : 'Favourite' }}</button>
            </form>

            @if ($product->fabric_details)
                <div class="pt-4 border-t border-zinc-100 space-y-1.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider">Fabric & Engineering</h3>
                    <p class="text-xs text-zinc-600 leading-relaxed">{{ $product->fabric_details }}</p>
                </div>
            @endif
        </div>
    </div>

    @if ($completeTheLook->isNotEmpty())
        <section class="mt-16 pt-12 border-t border-zinc-200/80">
            <h2 class="text-2xl font-extrabold tracking-tight mb-6">Complete The Look</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 max-w-4xl">
                @foreach ($completeTheLook as $item)
                    @include('storefront.partials.product-card', ['product' => $item])
                @endforeach
            </div>
        </section>
    @endif

    @if ($related->isNotEmpty())
        <section class="mt-16 pt-12 border-t border-zinc-200/80">
            <h2 class="text-2xl font-extrabold tracking-tight mb-6">You May Also Like</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach ($related as $item)
                    @include('storefront.partials.product-card', ['product' => $item])
                @endforeach
            </div>
        </section>
    @endif
</main>

<script>
document.querySelectorAll('.gallery-thumb').forEach((btn) => {
    btn.addEventListener('click', () => {
        const main = document.getElementById('gallery-main');
        const alt = document.getElementById('gallery-alt');
        if (!main) return;
        if (alt) alt.src = main.src;
        main.src = btn.dataset.url;
        document.querySelectorAll('.gallery-thumb').forEach((b) => b.classList.remove('border-zinc-950', 'ring-2', 'ring-zinc-950/15'));
        btn.classList.add('border-zinc-950', 'ring-2', 'ring-zinc-950/15');
    });
});
</script>
@endsection
