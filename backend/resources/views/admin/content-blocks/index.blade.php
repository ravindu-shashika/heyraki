@extends('layouts.admin')
@section('title', 'Site Content')
@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-zinc-950">Site Content</h1>
    <p class="text-sm text-zinc-500 mt-1">Pick a page to open the designer — edit all copy, sizes, and colors for that view.</p>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach ($pages as $page)
        <a
            href="{{ route('admin.content-blocks.pages.edit', $page['group']) }}"
            class="group block bg-white rounded-2xl border border-zinc-200 p-5 hover:border-zinc-900 hover:shadow-[0_12px_32px_rgba(15,15,20,0.08)] transition"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-mono uppercase tracking-[0.18em] text-zinc-400">{{ $page['group'] }}</p>
                    <h2 class="text-xl font-extrabold text-zinc-950 mt-1 group-hover:text-[#E11D48] transition">{{ $page['title'] }}</h2>
                </div>
                <span class="inline-flex items-center rounded-lg bg-zinc-100 px-2.5 py-1 text-[11px] font-bold text-zinc-600">
                    {{ $page['count'] }} {{ $page['count'] === 1 ? 'block' : 'blocks' }}
                </span>
            </div>
            <p class="text-sm text-zinc-500 mt-3 leading-relaxed">{{ $page['description'] }}</p>
            <p class="mt-4 text-sm font-bold text-zinc-950 underline underline-offset-4 decoration-zinc-300 group-hover:decoration-zinc-950">
                Edit page →
            </p>
        </a>
    @endforeach
</div>
@endsection
