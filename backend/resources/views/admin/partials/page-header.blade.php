{{-- Shared list/detail description strip under the layout title. --}}
@php
    $description = $description ?? null;
@endphp
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div class="min-w-0">
        @if ($description)
            <p class="text-sm text-zinc-500 leading-relaxed">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 sm:gap-3 shrink-0">
            {{ $actions }}
        </div>
    @endisset
</div>
