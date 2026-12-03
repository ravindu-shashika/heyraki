@extends('layouts.storefront')

@section('title', 'Teamwear — Heyraki')

@section('content')
<main class="max-w-[1380px] mx-auto px-4 sm:px-8 py-12 space-y-8">
    <div class="rounded-3xl bg-hero text-white p-10 sm:p-14">
        <p class="text-amber-400 text-xs font-bold uppercase tracking-[0.2em]">Custom Programs</p>
        <h1 class="text-4xl font-extrabold mt-3">Custom Event T-Shirts & Crew Packs</h1>
        <p class="mt-4 text-zinc-300 max-w-2xl">Festival crews, campus societies, and studio launches — engineered unisex fits with contrast trim options.</p>
        <a href="{{ route('contact') }}" class="inline-block mt-6 px-6 py-3 rounded-xl bg-white text-zinc-950 font-bold text-sm">Request a pack</a>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach ([
            ['280 GSM', 'Heavy Box-Fit Tees', 'Drop-shoulder architectural cuts'],
            ['265 GSM', 'Mineral Wash Editions', 'Pigment-dyed vintage street fits'],
            ['260 GSM', 'Event & Crew Jersey', 'Custom branding ready'],
        ] as $series)
            <div class="bg-white rounded-2xl border border-zinc-200 p-6">
                <p class="font-mono text-xs text-zinc-500">{{ $series[0] }}</p>
                <h2 class="font-extrabold text-lg mt-2">{{ $series[1] }}</h2>
                <p class="text-sm text-zinc-600 mt-2">{{ $series[2] }}</p>
            </div>
        @endforeach
    </div>
</main>
@endsection
