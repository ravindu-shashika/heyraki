@extends('layouts.storefront')

@section('title', 'Shop — Heyraki')

@section('content')
<main class="max-w-[1380px] w-full mx-auto px-4 sm:px-8 py-8">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b border-zinc-200">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight">Shop</h1>
            <p class="text-sm text-zinc-600 mt-1">{{ $products->total() }} garments</p>
        </div>
        <form method="GET" action="{{ route('shop') }}" class="flex flex-wrap gap-2">
            @foreach (collect($filters)->except(['q', 'sort']) as $key => $value)
                @if ($value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search" class="px-3 py-2 text-sm rounded-xl border border-zinc-200 bg-white">
            <select name="sort" class="px-3 py-2 text-xs font-semibold rounded-xl bg-white border border-zinc-200" onchange="this.form.submit()">
                <option value="featured" @selected(($filters['sort'] ?? '') === 'featured')>Sort: Featured</option>
                <option value="price-asc" @selected(($filters['sort'] ?? '') === 'price-asc')>Price: Low to High</option>
                <option value="price-desc" @selected(($filters['sort'] ?? '') === 'price-desc')>Price: High to Low</option>
            </select>
            <button class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-xs font-bold">Search</button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 pt-8">
        <aside class="hidden lg:block lg:col-span-2">
            <div class="bg-white rounded-2xl border border-zinc-200/90 p-5 sticky top-24 space-y-5">
                <a href="{{ route('shop') }}" class="text-xs font-bold uppercase tracking-wider {{ empty(array_filter($filters)) ? 'text-rose underline' : 'text-zinc-900 hover:underline' }}">All Collections</a>
                @foreach ($genders as $gender)
                    <div>
                        <a href="{{ route('shop', ['gender' => $gender->slug]) }}" class="text-sm font-extrabold {{ ($filters['gender'] ?? '') === $gender->slug ? 'underline' : '' }}">{{ $gender->name }}</a>
                        <div class="mt-2 space-y-3 pl-2 border-l border-zinc-200">
                            @foreach ($gender->children as $division)
                                <div>
                                    <a href="{{ route('shop', ['gender' => $gender->slug, 'division' => $division->slug]) }}" class="text-xs font-bold {{ ($filters['division'] ?? '') === $division->slug ? 'underline' : 'text-zinc-800' }}">{{ $division->name }}</a>
                                    <ul class="mt-1.5 space-y-1.5 pl-2">
                                        @foreach ($division->children as $sub)
                                            <li>
                                                <a href="{{ route('shop', ['gender' => $gender->slug, 'division' => $division->slug, 'subcategory' => $sub->slug]) }}" class="text-xs {{ ($filters['subcategory'] ?? '') === $sub->slug ? 'font-bold underline text-zinc-950' : 'text-zinc-600 hover:text-zinc-950' }}">{{ $sub->name }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="pt-4 border-t border-zinc-200">
                    <p class="text-xs font-bold mb-2">Filter by Size</p>
                    <div class="grid grid-cols-3 gap-1.5">
                        @foreach ($allSizes as $sz)
                            <a href="{{ route('shop', array_merge($filters, ['size' => (($filters['size'] ?? '') === $sz ? null : $sz)])) }}" class="py-1.5 text-xs font-mono rounded-lg border text-center {{ ($filters['size'] ?? '') === $sz ? 'bg-zinc-950 text-white border-zinc-950' : 'bg-zinc-50 text-zinc-700 border-zinc-200' }}">{{ $sz }}</a>
                        @endforeach
                    </div>
                </div>
            </div>
        </aside>

        <div class="lg:col-span-10">
            @if ($products->isEmpty())
                <div class="rounded-2xl border border-zinc-200 bg-white p-12 text-center space-y-3">
                    <p class="font-bold">No garments match the current filters.</p>
                    <a href="{{ route('shop') }}" class="inline-block px-6 py-2.5 bg-zinc-950 text-white text-xs font-bold rounded-xl">Reset Filters</a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-6">
                    @foreach ($products as $product)
                        @include('storefront.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
                <div class="mt-8">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</main>
@endsection
