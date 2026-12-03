@extends('layouts.storefront')

@section('title', 'Favourites — Heyraki')

@section('content')
<main class="max-w-[1380px] mx-auto px-4 sm:px-8 py-8">
    <h1 class="text-3xl font-extrabold tracking-tight mb-6">Favourites</h1>
    @if ($products->isEmpty())
        <div class="rounded-2xl border border-zinc-200 bg-white p-12 text-center space-y-4">
            <p class="font-bold">No favourites yet.</p>
            <a href="{{ route('shop') }}" class="inline-block px-6 py-2.5 bg-zinc-950 text-white text-xs font-bold rounded-xl">Browse shop</a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-6">
            @foreach ($products as $product)
                @include('storefront.partials.product-card', ['product' => $product])
            @endforeach
        </div>
    @endif
</main>
@endsection
