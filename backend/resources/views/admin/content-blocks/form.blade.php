@extends('layouts.admin')
@section('title', 'Edit Content')
@section('content')
@php
    $styles = is_array($block->styles) ? $block->styles : [];
@endphp
<div class="flex items-center justify-between mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-extrabold">{{ $block->label }}</h1>
        <p class="text-sm text-zinc-500 font-mono">{{ $block->key }} · {{ $block->group }}</p>
    </div>
    <a href="{{ route('admin.content-blocks.index') }}" class="px-4 py-2 rounded-xl border border-zinc-200 bg-white text-sm font-bold hover:border-zinc-900">← Content</a>
</div>

<form method="POST" action="{{ route('admin.content-blocks.update', $block) }}" class="max-w-2xl bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
    @csrf
    @method('PUT')

    <div>
        <label class="text-xs font-bold">Admin label</label>
        <input name="label" value="{{ old('label', $block->label) }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>

    <div>
        <label class="text-xs font-bold">Body text</label>
        <textarea name="body" rows="5" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">{{ old('body', $block->body) }}</textarea>
        <p class="mt-1 text-[11px] text-zinc-500">Plain text or simple HTML (&lt;strong&gt;, &lt;br&gt;, links).</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="text-xs font-bold">Font size</label>
            <select name="font_size" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                @php $currentSize = old('font_size', $styles['fontSize'] ?? ''); @endphp
                <option value="">Default</option>
                @foreach (['11px', '12px', '0.75rem', '0.875rem', '1rem', '1.125rem', '1.25rem', '1.5rem', '2rem', '2.25rem', '3rem', '3.5rem'] as $size)
                    <option value="{{ $size }}" @selected($currentSize === $size)>{{ $size }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-xs font-bold">Font weight</label>
            <select name="font_weight" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                @php $currentWeight = old('font_weight', $styles['fontWeight'] ?? ''); @endphp
                <option value="">Default</option>
                @foreach (['400', '500', '600', '700', '800'] as $weight)
                    <option value="{{ $weight }}" @selected($currentWeight === $weight)>{{ $weight }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-xs font-bold">Text color</label>
            <div class="mt-1 flex items-center gap-2">
                <input type="color" value="{{ old('color', $styles['color'] ?? '#09090b') }}" oninput="this.nextElementSibling.value=this.value" class="h-10 w-12 rounded-lg border border-zinc-200 cursor-pointer">
                <input name="color" value="{{ old('color', $styles['color'] ?? '') }}" placeholder="#09090b" class="flex-1 rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-mono">
            </div>
        </div>
        <div>
            <label class="text-xs font-bold">Background color</label>
            <div class="mt-1 flex items-center gap-2">
                <input type="color" value="{{ old('background_color', $styles['backgroundColor'] ?? '#ffffff') }}" oninput="this.nextElementSibling.value=this.value" class="h-10 w-12 rounded-lg border border-zinc-200 cursor-pointer">
                <input name="background_color" value="{{ old('background_color', $styles['backgroundColor'] ?? '') }}" placeholder="optional" class="flex-1 rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-mono">
            </div>
        </div>
        <div>
            <label class="text-xs font-bold">Letter spacing</label>
            <input name="letter_spacing" value="{{ old('letter_spacing', $styles['letterSpacing'] ?? '') }}" placeholder="e.g. 0.22em" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm font-mono">
        </div>
        <div>
            <label class="text-xs font-bold">Sort order</label>
            <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $block->sort_order) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
    </div>

    <button class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save content</button>
</form>
@endsection
