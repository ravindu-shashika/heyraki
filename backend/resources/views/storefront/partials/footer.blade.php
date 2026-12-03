<section class="border-t border-zinc-200/80 bg-white/60">
    <div class="max-w-[1380px] mx-auto px-4 sm:px-8 py-8 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
        <div class="rounded-2xl border border-zinc-200 bg-white p-4">
            <p class="font-bold">Free Islandwide Delivery</p>
            <p class="text-zinc-600 text-xs mt-1">Cash on delivery available across Sri Lanka.</p>
        </div>
        <div class="rounded-2xl border border-zinc-200 bg-white p-4">
            <p class="font-bold">Studio Quality</p>
            <p class="text-zinc-600 text-xs mt-1">Heavyweight street cuts and performance layers.</p>
        </div>
        <div class="rounded-2xl border border-zinc-200 bg-white p-4">
            <p class="font-bold">Easy Support</p>
            <p class="text-zinc-600 text-xs mt-1">support@heyraki.com · +94 77 123 4567</p>
        </div>
    </div>
</section>

<footer class="bg-zinc-950 text-zinc-300">
    <div class="max-w-[1380px] mx-auto px-4 sm:px-8 py-12 grid grid-cols-1 md:grid-cols-4 gap-8">
        <div>
            <p class="font-display italic text-3xl text-white">HEYRAKI</p>
            <p class="text-sm mt-3 text-zinc-400">Streetwear, activewear & collegiate apparel from Colombo.</p>
        </div>
        <div>
            <p class="text-white font-bold mb-3">Shop</p>
            <div class="space-y-2 text-sm">
                <a class="block hover:text-white" href="{{ route('shop') }}">All products</a>
                <a class="block hover:text-white" href="{{ route('teamwear') }}">Teamwear</a>
                <a class="block hover:text-white" href="{{ route('wishlist.index') }}">Favourites</a>
            </div>
        </div>
        <div>
            <p class="text-white font-bold mb-3">Company</p>
            <div class="space-y-2 text-sm">
                <a class="block hover:text-white" href="{{ route('about') }}">About</a>
                <a class="block hover:text-white" href="{{ route('contact') }}">Contact</a>
            </div>
        </div>
        <div>
            <p class="text-white font-bold mb-3">Checkout</p>
            <p class="text-sm text-zinc-400">Payment: Cash on Delivery only. Confirmation emails sent after every order.</p>
        </div>
    </div>
    <div class="border-t border-white/10 text-xs text-zinc-500 py-4 text-center">© {{ date('Y') }} Heyraki Lanka (Pvt) Ltd</div>
</footer>
