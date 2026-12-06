@extends('layouts.admin')
@section('title', $pageTitle.' — Site Content')

@push('head')
<style>
    .designer-editable.is-selected {
        outline: 2px solid #09090b;
        outline-offset: 3px;
        box-shadow: 0 0 0 4px rgba(9, 9, 11, 0.08);
    }
    .designer-editable:hover:not(.is-selected) {
        outline: 1px dashed rgba(9, 9, 11, 0.35);
        outline-offset: 2px;
    }
    #designer-toolbar {
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    #designer-toolbar.is-hidden {
        opacity: 0;
        pointer-events: none;
        transform: translateY(4px);
    }
</style>
@endpush

@section('content')
<div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-5">
    <div>
        <p class="text-[11px] font-mono uppercase tracking-[0.18em] text-zinc-400">Site Content · {{ $group }}</p>
        <h1 class="text-2xl font-extrabold text-zinc-950 mt-1">{{ $pageTitle }} designer</h1>
        <p class="text-sm text-zinc-500 mt-1">Click any text on the live preview to edit. Use the toolbar for size and color, then save.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="{{ route('admin.content-blocks.index') }}" class="px-4 py-2 rounded-xl border border-zinc-200 bg-white text-sm font-bold hover:border-zinc-900">← All pages</a>
        @if ($blocks->isNotEmpty())
            <button type="submit" form="content-designer-form" class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold hover:bg-zinc-800">
                Save {{ $pageTitle }} page
            </button>
        @endif
    </div>
</div>

@if ($blocks->isEmpty())
    <div class="bg-white rounded-2xl border border-zinc-200 p-10 text-center text-zinc-500 text-sm">
        No content blocks for this page. Run <code class="font-mono text-xs">ContentBlockSeeder</code>.
    </div>
@else
<form method="POST" action="{{ route('admin.content-blocks.pages.update', $group) }}" id="content-designer-form" class="space-y-4">
    @csrf
    @method('PUT')

    <div class="hidden" id="designer-hidden-fields" aria-hidden="true">
        @foreach ($blocks as $block)
            @include('admin.content-blocks.partials.block-fields', ['block' => $block])
        @endforeach
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-zinc-200 bg-white px-4 py-3">
        <p class="text-xs text-zinc-500">
            Selected:
            <span id="designer-selected-label" class="font-bold text-zinc-950">None — click text below</span>
        </p>
        <p class="text-[11px] font-mono text-zinc-400" id="designer-selected-key"></p>
    </div>

    {{-- Floating style toolbar --}}
    <div
        id="designer-toolbar"
        class="is-hidden sticky top-2 z-20 flex flex-wrap items-end gap-3 rounded-2xl border border-zinc-200 bg-white/95 backdrop-blur-md px-4 py-3 shadow-[0_12px_32px_rgba(15,15,20,0.12)]"
    >
        <div>
            <label class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Size</label>
            <select id="tb-font-size" class="mt-1 block rounded-xl border border-zinc-200 px-3 py-2 text-sm min-w-[7rem]">
                <option value="">Default</option>
                @foreach ($fontSizes as $size)
                    <option value="{{ $size }}">{{ $size }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Weight</label>
            <select id="tb-font-weight" class="mt-1 block rounded-xl border border-zinc-200 px-3 py-2 text-sm min-w-[6rem]">
                <option value="">Default</option>
                @foreach ($fontWeights as $weight)
                    <option value="{{ $weight }}">{{ $weight }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Color</label>
            <div class="mt-1 flex items-center gap-2">
                <input type="color" id="tb-color-swatch" value="#09090b" class="h-10 w-11 rounded-lg border border-zinc-200 cursor-pointer">
                <input type="text" id="tb-color" placeholder="#09090b" class="w-28 rounded-xl border border-zinc-200 px-3 py-2 text-sm font-mono">
            </div>
        </div>
        <div>
            <label class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Background</label>
            <div class="mt-1 flex items-center gap-2">
                <input type="color" id="tb-bg-swatch" value="#ffffff" class="h-10 w-11 rounded-lg border border-zinc-200 cursor-pointer">
                <input type="text" id="tb-bg" placeholder="optional" class="w-28 rounded-xl border border-zinc-200 px-3 py-2 text-sm font-mono">
            </div>
        </div>
        <div>
            <label class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Letter spacing</label>
            <input type="text" id="tb-letter" placeholder="0.22em" class="mt-1 block w-28 rounded-xl border border-zinc-200 px-3 py-2 text-sm font-mono">
        </div>
        <div id="tb-url-wrap" class="hidden flex-1 min-w-[16rem]">
            <label class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Link URL</label>
            <input type="url" id="tb-url" placeholder="https://…" class="mt-1 block w-full rounded-xl border border-zinc-200 px-3 py-2 text-sm font-mono">
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden shadow-[0_8px_24px_rgba(15,15,20,0.04)]">
        <div class="px-5 py-3 border-b border-zinc-100 flex items-center justify-between gap-3 bg-white">
            <p class="text-xs font-bold uppercase tracking-wider text-zinc-500">Live page preview</p>
            <p class="text-[11px] text-zinc-400">Storefront look · click text to edit</p>
        </div>
        <div id="designer-canvas" class="min-h-[480px] overflow-x-auto">
            @include('admin.content-blocks.partials.canvas-preview')
        </div>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="px-5 py-3 rounded-xl bg-zinc-950 text-white text-sm font-bold hover:bg-zinc-800">
            Save {{ $pageTitle }} page
        </button>
    </div>
</form>
@endif
@endsection

@push('scripts')
<script>
(() => {
    const focusKey = @json($focusKey);
    const editables = Array.from(document.querySelectorAll('.designer-editable[data-preview-key]'));
    const toolbar = document.getElementById('designer-toolbar');
    const labelEl = document.getElementById('designer-selected-label');
    const keyEl = document.getElementById('designer-selected-key');
    if (!editables.length || !toolbar) return;

    let activeKey = null;
    const socialUrlKeys = new Set(['footer.facebook', 'footer.instagram', 'footer.tiktok']);
    const urlWrap = document.getElementById('tb-url-wrap');
    const urlInput = document.getElementById('tb-url');

    const field = (key, name) =>
        document.querySelector(`#designer-hidden-fields input[data-block-key="${key}"][data-field="${name}"]`);

    function setField(key, name, value) {
        const el = field(key, name);
        if (el) el.value = value ?? '';
    }

    function getField(key, name) {
        return field(key, name)?.value ?? '';
    }

    function applyStylesToEditable(el, key) {
        el.style.fontSize = getField(key, 'fontSize') || '';
        el.style.fontWeight = getField(key, 'fontWeight') || '';
        el.style.color = getField(key, 'color') || '';
        el.style.backgroundColor = getField(key, 'backgroundColor') || '';
        el.style.letterSpacing = getField(key, 'letterSpacing') || '';
    }

    function syncToolbarFromFields(key) {
        const size = getField(key, 'fontSize');
        const weight = getField(key, 'fontWeight');
        const color = getField(key, 'color');
        const bg = getField(key, 'backgroundColor');
        const letter = getField(key, 'letterSpacing');
        const showUrl = socialUrlKeys.has(key);

        document.getElementById('tb-font-size').value = size;
        document.getElementById('tb-font-weight').value = weight;
        document.getElementById('tb-color').value = color;
        document.getElementById('tb-bg').value = bg;
        document.getElementById('tb-letter').value = letter;
        document.getElementById('tb-color-swatch').value = /^#[0-9A-Fa-f]{6}$/.test(color) ? color : '#09090b';
        document.getElementById('tb-bg-swatch').value = /^#[0-9A-Fa-f]{6}$/.test(bg) ? bg : '#ffffff';
        if (urlInput) urlInput.value = showUrl ? getField(key, 'url') : '';
        urlWrap?.classList.toggle('hidden', !showUrl);
    }

    function selectKey(key) {
        activeKey = key;
        editables.forEach((el) => {
            const match = el.getAttribute('data-preview-key') === key;
            el.classList.toggle('is-selected', match);
        });
        const selected = editables.find((el) => el.getAttribute('data-preview-key') === key);
        if (labelEl) {
            labelEl.textContent = selected?.getAttribute('data-block-label') || key;
        }
        if (keyEl) {
            keyEl.textContent = key || '';
        }
        toolbar.classList.toggle('is-hidden', !key);
        if (key) {
            syncToolbarFromFields(key);
        }
    }

    function pushToolbarToFields() {
        if (!activeKey) return;
        setField(activeKey, 'fontSize', document.getElementById('tb-font-size').value);
        setField(activeKey, 'fontWeight', document.getElementById('tb-font-weight').value);
        setField(activeKey, 'color', document.getElementById('tb-color').value.trim());
        setField(activeKey, 'backgroundColor', document.getElementById('tb-bg').value.trim());
        setField(activeKey, 'letterSpacing', document.getElementById('tb-letter').value.trim());
        if (socialUrlKeys.has(activeKey) && urlInput) {
            setField(activeKey, 'url', urlInput.value.trim());
        }
        const el = editables.find((e) => e.getAttribute('data-preview-key') === activeKey);
        if (el) applyStylesToEditable(el, activeKey);
    }

    editables.forEach((el) => {
        const key = el.getAttribute('data-preview-key');

        el.addEventListener('focus', () => selectKey(key));
        el.addEventListener('click', () => selectKey(key));

        el.addEventListener('input', () => {
            setField(key, 'body', el.innerText);
        });

        el.addEventListener('blur', () => {
            setField(key, 'body', el.innerText.trimEnd());
        });

        // Prevent Enter from submitting the form accidentally inside contenteditable
        el.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                // allow multi-line with Shift+Enter; plain Enter inserts newline without submit
                e.stopPropagation();
            }
        });
    });

    ['tb-font-size', 'tb-font-weight', 'tb-color', 'tb-bg', 'tb-letter', 'tb-url'].forEach((id) => {
        document.getElementById(id)?.addEventListener('input', pushToolbarToFields);
        document.getElementById(id)?.addEventListener('change', pushToolbarToFields);
    });

    document.getElementById('tb-color-swatch')?.addEventListener('input', (e) => {
        document.getElementById('tb-color').value = e.target.value;
        pushToolbarToFields();
    });
    document.getElementById('tb-bg-swatch')?.addEventListener('input', (e) => {
        document.getElementById('tb-bg').value = e.target.value;
        pushToolbarToFields();
    });

    // Before submit, flush contenteditable text into hidden fields
    document.getElementById('content-designer-form')?.addEventListener('submit', () => {
        editables.forEach((el) => {
            const key = el.getAttribute('data-preview-key');
            setField(key, 'body', el.innerText.trimEnd());
        });
        pushToolbarToFields();
    });

    const initial = focusKey || editables[0]?.getAttribute('data-preview-key');
    if (initial) {
        selectKey(initial);
        const selected = editables.find((el) => el.getAttribute('data-preview-key') === initial);
        selected?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        selected?.focus({ preventScroll: true });
    }
})();
</script>
@endpush
