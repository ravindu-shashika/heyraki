@php
    $editUrl = $editUrl ?? null;
    $deleteUrl = $deleteUrl ?? null;
    $viewUrl = $viewUrl ?? null;
    $deleteConfirm = $deleteConfirm ?? 'Delete this item?';
@endphp

<div class="inline-flex items-center gap-1.5">
    @if ($viewUrl)
        <a
            href="{{ $viewUrl }}"
            title="View"
            aria-label="View"
            class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-zinc-200 bg-white text-zinc-700 hover:border-zinc-900 hover:text-zinc-950 transition"
        >
            @include('admin.partials.icons', ['name' => 'eye', 'size' => 16])
        </a>
    @endif

    @if ($editUrl)
        <a
            href="{{ $editUrl }}"
            title="Edit"
            aria-label="Edit"
            class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-zinc-200 bg-white text-zinc-700 hover:border-zinc-900 hover:text-zinc-950 transition"
        >
            @include('admin.partials.icons', ['name' => 'edit', 'size' => 16])
        </a>
    @endif

    @if ($deleteUrl)
        <form method="POST" action="{{ $deleteUrl }}" class="inline">
            @csrf
            @method('DELETE')
            <button
                type="button"
                title="Delete"
                aria-label="Delete"
                data-swal-confirm
                data-swal-title="Delete this item?"
                data-swal-text="{{ $deleteConfirm }}"
                data-swal-confirm-text="Yes, delete"
                class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 hover:border-rose-300 transition"
            >
                @include('admin.partials.icons', ['name' => 'trash', 'size' => 16])
            </button>
        </form>
    @endif
</div>
