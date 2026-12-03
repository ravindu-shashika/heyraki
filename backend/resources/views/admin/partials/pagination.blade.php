@if ($paginator->hasPages() || $paginator->total() > 0)
    <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-zinc-600">
            Showing
            <span class="font-semibold text-zinc-900">{{ $paginator->firstItem() ?? 0 }}</span>
            –
            <span class="font-semibold text-zinc-900">{{ $paginator->lastItem() ?? 0 }}</span>
            of
            <span class="font-semibold text-zinc-900">{{ $paginator->total() }}</span>
        </p>

        @if ($paginator->hasPages())
            <nav class="flex flex-wrap items-center gap-1" aria-label="Pagination">
                @if ($paginator->onFirstPage())
                    <span class="px-3 py-2 rounded-lg border border-zinc-200 text-sm text-zinc-400 cursor-not-allowed">Prev</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" class="px-3 py-2 rounded-lg border border-zinc-200 bg-white text-sm font-semibold hover:border-zinc-900">Prev</a>
                @endif

                @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="min-w-10 px-3 py-2 rounded-lg bg-zinc-950 text-white text-sm font-bold text-center">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="min-w-10 px-3 py-2 rounded-lg border border-zinc-200 bg-white text-sm font-semibold text-center hover:border-zinc-900">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" class="px-3 py-2 rounded-lg border border-zinc-200 bg-white text-sm font-semibold hover:border-zinc-900">Next</a>
                @else
                    <span class="px-3 py-2 rounded-lg border border-zinc-200 text-sm text-zinc-400 cursor-not-allowed">Next</span>
                @endif
            </nav>
        @endif
    </div>
@endif
