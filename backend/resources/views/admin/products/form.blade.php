@extends('layouts.admin')
@section('title', $product->exists ? 'Edit Product' : 'Add Product')
@section('content')
<h1 class="text-2xl font-extrabold mb-6">{{ $product->exists ? 'Edit Product' : 'Add Product' }}</h1>
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="bg-white rounded-2xl border border-zinc-200 p-6 space-y-5 max-w-4xl">
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
            <label class="text-xs font-bold">Name</label>
            <input name="name" value="{{ old('name', $product->name) }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Brand</label>
            <select name="brand_id" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id) == $brand->id)>{{ $brand->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-xs font-bold">Subcategory</label>
            <select name="category_id" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                @foreach ($subcategories as $cat)
                    <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>
                        {{ $cat->parent?->parent?->name }} / {{ $cat->parent?->name }} / {{ $cat->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-xs font-bold">Price (LKR)</label>
            <input type="number" step="0.01" name="price" value="{{ old('price', $product->price) }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Tag</label>
            <select name="tag" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                @foreach (['STREET', 'ACTIVE', 'LIMITED'] as $tag)
                    <option value="{{ $tag }}" @selected(old('tag', $product->tag) === $tag)>{{ $tag }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-xs font-bold">GSM</label>
            <input name="gsm" value="{{ old('gsm', $product->gsm) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Fit</label>
            <input name="fit" value="{{ old('fit', $product->fit) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Color name</label>
            <input name="color_name" value="{{ old('color_name', $product->color_name) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Stock</label>
            <input type="number" name="stock" value="{{ old('stock', $product->stock ?? 0) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Primary color</label>
            <input name="primary_color" value="{{ old('primary_color', $product->primary_color) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Secondary color</label>
            <input name="secondary_color" value="{{ old('secondary_color', $product->secondary_color) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Accent color</label>
            <input name="accent_color" value="{{ old('accent_color', $product->accent_color) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Drop label</label>
            <input name="drop_label" value="{{ old('drop_label', $product->drop_label) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Series label</label>
            <input name="series_label" value="{{ old('series_label', $product->series_label) }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
    </div>

    <div>
        <label class="text-xs font-bold">Description</label>
        <textarea name="description" rows="3" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">{{ old('description', $product->description) }}</textarea>
    </div>
    <div>
        <label class="text-xs font-bold">Fabric details</label>
        <textarea name="fabric_details" rows="3" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">{{ old('fabric_details', $product->fabric_details) }}</textarea>
    </div>

    <div>
        <p class="text-xs font-bold mb-2">Available sizes</p>
        <div class="flex flex-wrap gap-3">
            @foreach ($allSizes as $sz)
                <label class="text-sm flex items-center gap-1.5">
                    <input type="checkbox" name="sizes[]" value="{{ $sz }}" @checked(in_array($sz, old('sizes', $product->sizes ?? []), true))>
                    {{ $sz }}
                </label>
            @endforeach
        </div>
    </div>

    <div class="flex gap-4">
        <label class="text-sm flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))> Active</label>
        <label class="text-sm flex items-center gap-2"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured ?? false))> Featured on home</label>
    </div>

    @if ($product->exists && $product->images->count())
        <div>
            <p class="text-xs font-bold mb-2">Existing images (select main)</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach ($product->images as $image)
                    <div class="border border-zinc-200 rounded-xl p-2 space-y-2">
                        <img src="{{ $image->url() }}" alt="" class="aspect-[4/5] w-full object-cover rounded-lg bg-zinc-100">
                        <label class="text-xs flex items-center gap-1.5">
                            <input type="radio" name="primary_image_id" value="{{ $image->id }}" @checked($image->is_primary)> Main image
                        </label>
                        <button
                            type="button"
                            form="delete-image-{{ $image->id }}"
                            data-swal-confirm
                            data-swal-title="Remove this image?"
                            data-swal-text="This product image will be permanently deleted."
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
            id="product-image-dropzone"
            for="product-images-input"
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
                id="product-images-input"
                type="file"
                name="images[]"
                accept="image/*"
                multiple
                class="absolute inset-0 opacity-0 cursor-pointer"
            >
        </label>
        <p class="text-xs text-zinc-500 mt-2">Best: <strong>1600×2000</strong> (4:5). Min 800×1000. Subject centered — edges may crop on mobile. First new upload becomes main if none is set.</p>
        <div id="product-image-previews" class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3 hidden"></div>
    </div>

    <button class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-bold">Save product</button>
</form>

@if ($product->exists)
    @foreach ($product->images as $image)
        <form id="delete-image-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" class="hidden">
            @csrf @method('DELETE')
        </form>
    @endforeach
@endif

@push('scripts')
<script>
(() => {
    const input = document.getElementById('product-images-input');
    const dropzone = document.getElementById('product-image-dropzone');
    const previews = document.getElementById('product-image-previews');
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
@endpush
@endsection

