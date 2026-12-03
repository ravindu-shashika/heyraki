@php
    $isFav = in_array($product->id, $wishlistIds ?? [], true);
@endphp
<article class="group flex flex-col bg-white rounded-2xl border border-zinc-200/90 hover:border-zinc-900 overflow-hidden shadow-[0_8px_24px_rgba(15,15,20,0.04)] hover:shadow-[0_24px_48px_rgba(15,15,20,0.12)] transition-all duration-300">
    <a href="{{ route('products.show', $product->slug) }}" class="aspect-[4/5] w-full bg-[#F3F0EA] overflow-hidden relative border-b border-zinc-100 block">
        <img src="{{ $product->mainImageUrl() }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500">
    </a>
    <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
        <div class="space-y-1">
            <div class="flex items-center justify-between text-[11px] font-mono text-zinc-500">
                <span class="uppercase tracking-wider">{{ $product->tag }} · {{ $product->gsm }}</span>
                <span>{{ $product->brand?->name }}</span>
            </div>
            <a href="{{ route('products.show', $product->slug) }}" class="text-sm font-bold text-zinc-950 group-hover:text-rose transition-colors line-clamp-2">{{ $product->name }}</a>
            <p class="text-xs text-zinc-500">{{ $product->color_name }} · {{ $product->fit }}</p>
        </div>
        <div class="pt-3 border-t border-zinc-100 flex items-center justify-between gap-2">
            <span class="text-sm font-extrabold font-mono tabular-nums">{{ $product->formattedPrice() }}</span>
            <form method="POST" action="{{ route('wishlist.toggle') }}">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <button class="text-xs font-semibold {{ $isFav ? 'text-rose' : 'text-zinc-600 hover:text-zinc-950' }}">
                    {{ $isFav ? 'Saved' : 'Save' }}
                </button>
            </form>
        </div>
    </div>
</article>
