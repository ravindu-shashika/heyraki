@extends('layouts.storefront')

@section('title', 'Heyraki — Streetwear, Activewear & College Apparel')

@section('content')
<main class="flex-1">
    <section class="max-w-[1380px] mx-auto px-4 sm:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 rounded-3xl bg-hero text-white overflow-hidden min-h-[480px]">
            <div class="lg:col-span-6 p-8 sm:p-12 flex flex-col justify-center gap-5">
                <p class="text-amber-400 text-xs font-bold uppercase tracking-[0.2em]">{{ $hero?->subtitle ?? 'New Season Drop' }}</p>
                <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight leading-tight">{{ $hero?->title ?? 'Engineered for the Street' }}</h1>
                <p class="text-zinc-300 text-sm sm:text-base max-w-md leading-relaxed">{{ $hero?->body ?? 'Heavyweight box-fit tees, performance gym layers, and custom event packs.' }}</p>
                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="{{ $hero?->cta_url ?? route('shop') }}" class="px-6 py-3 rounded-xl bg-white text-zinc-950 font-bold text-sm hover:bg-zinc-200">{{ $hero?->cta_label ?? 'Shop Now' }}</a>
                    <a href="{{ route('shop') }}" class="px-6 py-3 rounded-xl border border-white/30 font-semibold text-sm hover:bg-white/10">Explore Drops</a>
                </div>
            </div>
            <div class="lg:col-span-6 relative min-h-[320px]">
                @if ($hero?->imageUrl())
                    <img src="{{ $hero->imageUrl() }}" alt="{{ $hero->title }}" class="absolute inset-0 w-full h-full object-cover opacity-90">
                @else
                    <div class="absolute inset-0 bg-gradient-to-br from-zinc-800 to-zinc-950"></div>
                @endif
            </div>
        </div>
    </section>

    @if ($secondary)
        <section class="max-w-[1380px] mx-auto px-4 sm:px-8 pb-4">
            <div class="rounded-2xl border border-zinc-200 bg-white p-6 sm:p-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-amber-600">{{ $secondary->subtitle }}</p>
                    <h2 class="text-2xl font-extrabold mt-1">{{ $secondary->title }}</h2>
                    <p class="text-sm text-zinc-600 mt-2 max-w-xl">{{ $secondary->body }}</p>
                </div>
                @if ($secondary->cta_url)
                    <a href="{{ $secondary->cta_url }}" class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">{{ $secondary->cta_label ?? 'Explore' }}</a>
                @endif
            </div>
        </section>
    @endif

    <section class="max-w-[1380px] mx-auto px-4 sm:px-8 py-12">
        <div class="flex items-end justify-between mb-6 gap-4">
            <div>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Featured Collection</h2>
                <p class="text-sm text-zinc-600 mt-1">Latest street and active essentials.</p>
            </div>
            <a href="{{ route('shop') }}" class="text-sm font-bold underline">View all</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-6">
            @foreach ($featured as $product)
                @include('storefront.partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>
</main>
@endsection
