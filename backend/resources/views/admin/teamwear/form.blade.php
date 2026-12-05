@extends('layouts.admin')

@section('title', $item->exists ? 'Edit Teamwear' : 'Add Teamwear')

@section('content')
<h1 class="text-2xl font-extrabold mb-6">{{ $item->exists ? 'Edit Teamwear' : 'Add Teamwear' }}</h1>
<form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('admin.teamwear.update', $item) : route('admin.teamwear.store') }}" class="max-w-3xl bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
    @csrf
    @if ($item->exists) @method('PUT') @endif

    <div>
        <label class="text-xs font-bold">School</label>
        <select name="school_id" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
            <option value="">— Select school —</option>
            @foreach (($schools ?? []) as $school)
                <option value="{{ $school->id }}" @selected((string) old('school_id', $item->school_id) === (string) $school->id)>
                    {{ $school->name }}{{ $school->is_active ? '' : ' (hidden)' }}
                </option>
            @endforeach
        </select>
        @error('school_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="text-xs font-bold">Name</label>
        <input name="name" value="{{ old('name', $item->name) }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="text-xs font-bold">Summary</label>
        <input name="summary" value="{{ old('summary', $item->summary) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
    </div>

    <div>
        <label class="text-xs font-bold">Description</label>
        <textarea name="description" rows="4" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">{{ old('description', $item->description) }}</textarea>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="text-xs font-bold">Fabric details</label>
            <input name="fabric_details" value="{{ old('fabric_details', $item->fabric_details) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">GSM</label>
            <input name="gsm" value="{{ old('gsm', $item->gsm) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Fit</label>
            <input name="fit" value="{{ old('fit', $item->fit) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="text-xs font-bold">From price (LKR)</label>
            <input type="number" step="0.01" name="base_price" value="{{ old('base_price', $item->base_price) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Min quantity</label>
            <input type="number" min="1" name="min_quantity" value="{{ old('min_quantity', $item->min_quantity ?? 10) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Lead time (days)</label>
            <input type="number" min="0" name="lead_time_days" value="{{ old('lead_time_days', $item->lead_time_days) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
    </div>

    @php
        $selectedSizes = old('available_sizes', $item->available_sizes ?? []);
        if (! is_array($selectedSizes)) { $selectedSizes = []; }
        $colorText = old('color_options_text', implode("\n", $item->color_options ?? []));
    @endphp
    <div>
        <label class="text-xs font-bold">Available sizes</label>
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach ($allSizes as $sz)
                <label class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm font-bold">
                    <input type="checkbox" name="available_sizes[]" value="{{ $sz }}" @checked(in_array($sz, $selectedSizes, true))>
                    {{ $sz }}
                </label>
            @endforeach
        </div>
    </div>

    <div>
        <label class="text-xs font-bold">Color options</label>
        <textarea name="color_options_text" rows="3" placeholder="One per line or comma-separated" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">{{ $colorText }}</textarea>
    </div>

    @php
        $sizeChart = old('size_chart', $item->size_chart);
        if (! is_array($sizeChart)) {
            $sizeChart = [
                'unit' => 'in',
                'measures' => ['Chest', 'Length', 'Shoulder'],
                'rows' => [],
            ];
        }
        $sizeChart['unit'] = $sizeChart['unit'] ?? 'in';
        $sizeChart['measures'] = array_values($sizeChart['measures'] ?? ['Chest', 'Length', 'Shoulder']);
        $sizeChart['rows'] = is_array($sizeChart['rows'] ?? null) ? $sizeChart['rows'] : [];
    @endphp
    <div class="rounded-2xl border border-zinc-200 bg-zinc-50/70 p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold">Size chart</p>
                <p class="text-[11px] text-zinc-500">Shown on teamwear detail and member join pages (same as products).</p>
            </div>
            <div class="flex items-center gap-2">
                <label class="text-[11px] font-bold uppercase tracking-wider text-zinc-500" for="size-chart-unit">Unit</label>
                <select id="size-chart-unit" class="rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm">
                    <option value="in" @selected(($sizeChart['unit'] ?? 'in') === 'in')>Inches (in)</option>
                    <option value="cm" @selected(($sizeChart['unit'] ?? 'in') === 'cm')>Centimetres (cm)</option>
                </select>
            </div>
        </div>
        <div id="size-chart-editor" class="overflow-x-auto"></div>
        <div class="space-y-2">
            <p class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">Quick add measures</p>
            <div class="flex flex-wrap gap-2">
                @foreach (['Sleeve', 'Collar', 'Sleeve opening', 'Armhole'] as $preset)
                    <button
                        type="button"
                        data-size-chart-preset="{{ $preset }}"
                        class="px-3 py-1.5 rounded-lg border border-zinc-300 bg-white text-xs font-bold hover:border-zinc-900"
                    >+ {{ $preset }}</button>
                @endforeach
                <button type="button" id="size-chart-add-measure" class="px-3 py-1.5 rounded-lg border border-dashed border-zinc-300 bg-white text-xs font-bold text-zinc-600 hover:border-zinc-900 hover:text-zinc-950">+ Custom measure</button>
                <button type="button" id="size-chart-clear" class="px-3 py-1.5 rounded-lg border border-zinc-300 bg-white text-xs font-bold text-zinc-600 hover:border-rose-400 hover:text-rose-700">Clear chart</button>
            </div>
        </div>
        <input type="hidden" name="size_chart_json" id="size-chart-json" value="{{ old('size_chart_json', json_encode($sizeChart)) }}">
        @error('size_chart_json')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="text-xs font-bold">Sort order</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $item->sort_order ?? 0) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div class="flex items-end pb-2">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))>
                Active
            </label>
        </div>
    </div>

    @if ($item->exists && $item->images->count())
        <div>
            <p class="text-xs font-bold mb-2">Existing images (select main)</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach ($item->images as $image)
                    <div class="border border-zinc-200 rounded-xl p-2 space-y-2">
                        <img src="{{ $image->url() }}" alt="" class="aspect-[4/5] w-full object-cover rounded-lg bg-zinc-100">
                        <label class="text-xs flex items-center gap-1.5">
                            <input type="radio" name="primary_image_id" value="{{ $image->id }}" @checked($image->is_primary)> Main image
                        </label>
                        <button
                            type="button"
                            form="delete-teamwear-image-{{ $image->id }}"
                            data-swal-confirm
                            data-swal-title="Remove this image?"
                            data-swal-text="This teamwear image will be permanently deleted."
                            data-swal-confirm-text="Yes, remove"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-rose-700 hover:text-rose-800"
                        >
                            @include('admin.partials.icons', ['name' => 'trash', 'size' => 14])
                            Remove
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div>
        <p class="text-xs font-bold mb-2">Upload images</p>
        <label
            id="teamwear-image-dropzone"
            for="teamwear-images-input"
            class="group relative flex flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed border-zinc-300 bg-zinc-50 hover:bg-white hover:border-zinc-900 px-6 py-10 cursor-pointer transition text-center"
        >
            <span class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-zinc-950 text-white shadow-sm group-hover:scale-105 transition">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14"/>
                    <path d="M5 12h14"/>
                    <rect x="3" y="3" width="18" height="18" rx="3" opacity="0.25"/>
                </svg>
            </span>
            <span class="space-y-1">
                <span class="block text-sm font-extrabold text-zinc-950">Choose images to upload</span>
                <span class="block text-xs text-zinc-500">Click or drag & drop · JPG / PNG / WebP · max 4 MB each</span>
            </span>
            <span class="inline-flex flex-col items-center gap-1 px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-950">
                <span class="text-[11px] font-bold uppercase tracking-wider">Recommended size</span>
                <span class="text-sm font-extrabold tabular-nums">1600 × 2000 px</span>
                <span class="text-[11px] text-amber-800">Aspect 4:5 (portrait) · web + mobile</span>
            </span>
            <span class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-zinc-950 text-white text-xs font-bold">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/>
                    <circle cx="12" cy="13" r="3"/>
                </svg>
                Browse files
            </span>
            <input
                id="teamwear-images-input"
                type="file"
                name="images[]"
                accept="image/*"
                multiple
                class="absolute inset-0 opacity-0 cursor-pointer"
            >
        </label>
        <p class="text-xs text-zinc-500 mt-2">Best: <strong>1600×2000</strong> (4:5). Min 800×1000. Shown on teamwear detail + member join. First new upload becomes main if none is set.</p>
        <div id="teamwear-image-previews" class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3 hidden"></div>
    </div>

    <div class="flex gap-3">
        <button class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save</button>
        <a href="{{ route('admin.teamwear.index') }}" class="px-5 py-2.5 rounded-xl border border-zinc-200 text-sm font-bold">Cancel</a>
    </div>
</form>

@if ($item->exists)
    @foreach ($item->images as $image)
        <form id="delete-teamwear-image-{{ $image->id }}" method="POST" action="{{ route('admin.teamwear.images.destroy', [$item, $image]) }}" class="hidden">
            @csrf @method('DELETE')
        </form>
    @endforeach
@endif

<script>
(() => {
    const sizeChartEl = document.getElementById('size-chart-editor');
    const sizeChartJson = document.getElementById('size-chart-json');
    const sizeChartUnit = document.getElementById('size-chart-unit');
    const form = sizeChartJson?.closest('form');

    let sizeChartState = (() => {
        try {
            return JSON.parse(sizeChartJson?.value || '{}') || {};
        } catch {
            return {};
        }
    })();
    if (!Array.isArray(sizeChartState.measures) || sizeChartState.measures.length === 0) {
        sizeChartState.measures = ['Chest', 'Length', 'Shoulder'];
    }
    if (!sizeChartState.rows || typeof sizeChartState.rows !== 'object') {
        sizeChartState.rows = {};
    }
    sizeChartState.unit = sizeChartState.unit === 'cm' ? 'cm' : 'in';

    const sizeToggles = () =>
        Array.from(document.querySelectorAll('input[name="available_sizes[]"]:checked')).map((el) => el.value);

    const syncSizeChartJson = () => {
        if (!sizeChartJson) return;
        sizeChartState.unit = sizeChartUnit?.value === 'cm' ? 'cm' : 'in';
        sizeChartJson.value = JSON.stringify(sizeChartState);
    };

    const readSizeChartFromDom = () => {
        const measures = Array.from(document.querySelectorAll('[data-size-chart-measure]'))
            .map((el) => el.value.trim())
            .filter(Boolean);
        const unique = [];
        measures.forEach((m) => {
            if (!unique.includes(m)) unique.push(m);
        });
        sizeChartState.measures = unique.length ? unique : ['Chest', 'Length', 'Shoulder'];

        const rows = {};
        sizeToggles().forEach((size) => {
            const row = {};
            let hasValue = false;
            sizeChartState.measures.forEach((measure) => {
                const input = document.querySelector(
                    `[data-size-chart-cell="${size}"][data-measure="${CSS.escape(measure)}"]`
                );
                const value = (input?.value || '').trim();
                row[measure] = value;
                if (value) hasValue = true;
            });
            if (hasValue) rows[size] = row;
        });
        sizeChartState.rows = rows;
        syncSizeChartJson();
    };

    const renderSizeChart = ({ skipRead = false } = {}) => {
        if (!sizeChartEl) return;
        // skipRead when measures were just mutated in memory (preset / custom / remove)
        if (!skipRead) {
            readSizeChartFromDom();
        } else {
            syncSizeChartJson();
        }
        const sizes = sizeToggles();
        const measures = sizeChartState.measures;

        if (!sizes.length) {
            sizeChartEl.innerHTML = '<p class="text-xs text-zinc-500">Select sizes above to edit the chart.</p>';
            syncSizeChartJson();
            return;
        }

        const measureHeaders = measures
            .map(
                (measure, idx) => `
            <th class="py-2 px-2">
                <div class="flex items-center gap-1">
                    <input type="text" value="${measure.replace(/"/g, '&quot;')}" data-size-chart-measure data-measure-index="${idx}" class="w-24 rounded-lg border border-zinc-200 px-2 py-1 text-xs font-semibold">
                    <button type="button" data-remove-measure="${idx}" class="text-zinc-400 hover:text-rose-600 text-xs" title="Remove">×</button>
                </div>
            </th>`
            )
            .join('');

        const body = sizes
            .map((size) => {
                const cells = measures
                    .map((measure) => {
                        const value = sizeChartState.rows?.[size]?.[measure] ?? '';
                        return `<td class="py-1.5 px-2"><input type="text" value="${String(value).replace(/"/g, '&quot;')}" data-size-chart-cell="${size}" data-measure="${measure.replace(/"/g, '&quot;')}" class="w-20 rounded-lg border border-zinc-200 px-2 py-1.5 text-xs tabular-nums" placeholder="—"></td>`;
                    })
                    .join('');
                return `<tr class="border-t border-zinc-100"><td class="py-2 px-2 font-bold text-xs">${size}</td>${cells}</tr>`;
            })
            .join('');

        sizeChartEl.innerHTML = `
            <table class="w-full text-left border-collapse bg-white rounded-xl overflow-hidden border border-zinc-200">
                <thead class="bg-zinc-100">
                    <tr>
                        <th class="py-2 px-2 text-[10px] font-bold uppercase tracking-wider text-zinc-500">Size</th>
                        ${measureHeaders}
                    </tr>
                </thead>
                <tbody>${body}</tbody>
            </table>`;

        sizeChartEl.querySelectorAll('[data-size-chart-measure], [data-size-chart-cell]').forEach((el) => {
            el.addEventListener('change', readSizeChartFromDom);
            el.addEventListener('blur', () => {
                readSizeChartFromDom();
                if (el.hasAttribute('data-size-chart-measure')) renderSizeChart();
            });
        });

        sizeChartEl.querySelectorAll('[data-remove-measure]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                readSizeChartFromDom();
                const idx = Number(btn.getAttribute('data-remove-measure'));
                if (sizeChartState.measures.length <= 1) return;
                sizeChartState.measures.splice(idx, 1);
                Object.keys(sizeChartState.rows || {}).forEach((size) => {
                    const row = sizeChartState.rows[size];
                    if (!row) return;
                    const next = {};
                    sizeChartState.measures.forEach((m) => {
                        next[m] = row[m] ?? '';
                    });
                    sizeChartState.rows[size] = next;
                });
                renderSizeChart({ skipRead: true });
            });
        });

        syncSizeChartJson();
    };

    const addMeasureLabel = (label) => {
        readSizeChartFromDom();
        const name = String(label || '').trim();
        if (!name) return;
        if (sizeChartState.measures.includes(name)) return;
        sizeChartState.measures.push(name);
        renderSizeChart({ skipRead: true });
    };

    document.querySelectorAll('[data-size-chart-preset]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            addMeasureLabel(btn.getAttribute('data-size-chart-preset'));
        });
    });

    document.getElementById('size-chart-add-measure')?.addEventListener('click', (e) => {
        e.preventDefault();
        readSizeChartFromDom();
        let n = sizeChartState.measures.length + 1;
        let label = `Measure ${n}`;
        while (sizeChartState.measures.includes(label)) {
            n += 1;
            label = `Measure ${n}`;
        }
        sizeChartState.measures.push(label);
        renderSizeChart({ skipRead: true });
    });

    document.getElementById('size-chart-clear')?.addEventListener('click', (e) => {
        e.preventDefault();
        sizeChartState = { unit: sizeChartUnit?.value === 'cm' ? 'cm' : 'in', measures: ['Chest', 'Length', 'Shoulder'], rows: {} };
        renderSizeChart({ skipRead: true });
    });

    sizeChartUnit?.addEventListener('change', () => {
        sizeChartState.unit = sizeChartUnit.value === 'cm' ? 'cm' : 'in';
        syncSizeChartJson();
    });

    document.querySelectorAll('input[name="available_sizes[]"]').forEach((el) => {
        el.addEventListener('change', renderSizeChart);
    });

    form?.addEventListener('submit', () => {
        readSizeChartFromDom();
        syncSizeChartJson();
    });

    renderSizeChart();
})();

(() => {
    const input = document.getElementById('teamwear-images-input');
    const dropzone = document.getElementById('teamwear-image-dropzone');
    const previews = document.getElementById('teamwear-image-previews');
    if (!input || !dropzone || !previews) return;

    const renderPreviews = (files) => {
        previews.innerHTML = '';
        if (!files.length) {
            previews.classList.add('hidden');
            return;
        }

        previews.classList.remove('hidden');
        Array.from(files).forEach((file, index) => {
            const card = document.createElement('div');
            card.className = 'border border-zinc-200 rounded-xl p-2 bg-white';
            const img = document.createElement('img');
            img.className = 'aspect-[4/5] w-full object-cover rounded-lg bg-zinc-100';
            img.alt = file.name;
            img.src = URL.createObjectURL(file);
            const meta = document.createElement('p');
            meta.className = 'mt-2 text-[11px] text-zinc-500 truncate';
            meta.textContent = index === 0 ? `${file.name} · main candidate` : file.name;
            card.appendChild(img);
            card.appendChild(meta);
            previews.appendChild(card);
        });
    };

    input.addEventListener('change', () => renderPreviews(input.files || []));

    ['dragenter', 'dragover'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            dropzone.classList.add('border-zinc-950', 'bg-white');
        });
    });

    ['dragleave', 'drop'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            dropzone.classList.remove('border-zinc-950', 'bg-white');
        });
    });

    dropzone.addEventListener('drop', (e) => {
        const files = e.dataTransfer?.files;
        if (!files?.length) return;
        const dt = new DataTransfer();
        Array.from(files).forEach((file) => {
            if (file.type.startsWith('image/')) dt.items.add(file);
        });
        input.files = dt.files;
        renderPreviews(input.files);
    });
})();
</script>
@endsection
