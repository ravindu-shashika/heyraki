<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = (int) $request->integer('per_page', 10);
        $perPage = in_array($perPage, [10, 20, 50], true) ? $perPage : 10;

        $products = Product::query()
            ->with(['brand', 'category', 'tag', 'primaryImage'])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.products.index', compact('products', 'perPage'));
    }

    public function create(): View
    {
        $stores = $this->activeStores();
        $online = $stores->firstWhere('is_online', true);
        $defaultStoreIds = $online ? [$online->id] : $stores->pluck('id')->take(1)->all();
        $tags = Tag::query()->active()->ordered()->get();
        $defaultTagId = $tags->firstWhere('name', 'STREET')?->id ?? $tags->first()?->id;

        return view('admin.products.form', [
            'product' => new Product([
                'is_active' => true,
                'tag_id' => $defaultTagId,
                'sizes' => ['S', 'M', 'L', 'XL'],
                'size_stocks' => ['S' => 0, 'M' => 0, 'L' => 0, 'XL' => 0],
            ]),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'tags' => $tags,
            'categoryTree' => $this->categoryTree(),
            'selectedCategoryPath' => $this->categoryPath(old('category_id')),
            'allSizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
            'stores' => $stores,
            'storesJson' => $this->storesJson($stores),
            'selectedStoreIds' => old('store_ids', $defaultStoreIds),
            'storeStockMatrix' => old('store_stocks', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $sizes, $storeStocks] = $this->validatedStockPayload($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        DB::transaction(function () use ($request, $data, $sizes, $storeStocks) {
            $product = Product::query()->create($data);
            $product->syncStoreStocks($storeStocks, $sizes);
            $this->syncImages($request, $product);
        });

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'category.parent', 'storeStocks']);

        $matrix = [];
        foreach ($product->storeStocks as $row) {
            $matrix[$row->store_id][$row->size] = (int) $row->quantity;
        }

        $stores = $this->activeStores();

        return view('admin.products.form', [
            'product' => $product,
            'brands' => Brand::query()->orderBy('name')->get(),
            'tags' => Tag::query()->ordered()->get(),
            'categoryTree' => $this->categoryTree(),
            'selectedCategoryPath' => $this->categoryPath(old('category_id', $product->category_id)),
            'allSizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
            'stores' => $stores,
            'storesJson' => $this->storesJson($stores),
            'selectedStoreIds' => old('store_ids', $product->storeStocks->pluck('store_id')->unique()->values()->all()),
            'storeStockMatrix' => old('store_stocks', $matrix),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        [$data, $sizes, $storeStocks] = $this->validatedStockPayload($request);

        if ($product->name !== $data['name']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $product->id);
        }

        DB::transaction(function () use ($request, $product, $data, $sizes, $storeStocks) {
            $product->update($data);
            $product->syncStoreStocks($storeStocks, $sizes);
            $this->syncImages($request, $product);
        });

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        Storage::disk('public')->delete($image->path);
        $wasPrimary = $image->is_primary;
        $image->delete();

        if ($wasPrimary) {
            $next = $product->images()->orderBy('sort_order')->first();
            if ($next) {
                $next->update(['is_primary' => true]);
            }
        }

        return back()->with('success', 'Image removed.');
    }

    public function destroyImages(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'image_ids' => ['required', 'array', 'min:1'],
            'image_ids.*' => ['integer'],
        ]);

        $images = $product->images()
            ->whereIn('id', $data['image_ids'])
            ->get();

        if ($images->isEmpty()) {
            return back()->with('error', 'No matching images selected.');
        }

        $removedPrimary = false;
        foreach ($images as $image) {
            Storage::disk('public')->delete($image->path);
            if ($image->is_primary) {
                $removedPrimary = true;
            }
            $image->delete();
        }

        if ($removedPrimary) {
            $next = $product->images()->orderBy('sort_order')->first();
            if ($next) {
                $next->update(['is_primary' => true]);
            }
        }

        $count = $images->count();

        return back()->with('success', $count === 1 ? 'Image removed.' : $count.' images removed.');
    }

    /**
     * @return array{0: array, 1: list<string>, 2: array<int, array<string, int>>}
     */
    private function validatedStockPayload(Request $request): array
    {
        $data = $request->validate([
            'brand_id' => ['required', 'exists:brands,id'],
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'fabric_details' => ['nullable', 'string'],
            'gsm' => ['nullable', 'string', 'max:50'],
            'fit' => ['nullable', 'string', 'max:100'],
            'tag_id' => ['required', 'exists:tags,id'],
            'color_name' => ['nullable', 'string', 'max:100'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'secondary_color' => ['nullable', 'string', 'max:20'],
            'accent_color' => ['nullable', 'string', 'max:20'],
            'sizes' => ['required', 'array', 'min:1'],
            'sizes.*' => ['string', Rule::in(['XS', 'S', 'M', 'L', 'XL', '2XL'])],
            'store_ids' => ['required', 'array', 'min:1'],
            'store_ids.*' => ['integer', 'exists:stores,id'],
            'store_stocks' => ['required', 'array', 'min:1'],
            'store_stocks.*' => ['array'],
            'store_stocks.*.*' => ['nullable', 'integer', 'min:0'],
            'size_chart_json' => ['nullable', 'string'],
            'drop_label' => ['nullable', 'string', 'max:120'],
            'series_label' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:4096'],
            'primary_image_id' => ['nullable', 'integer'],
            'new_primary_index' => ['nullable', 'integer'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        $sizes = array_values(array_unique(array_map('strval', $data['sizes'])));
        $storeIds = array_values(array_unique(array_map('intval', $data['store_ids'])));

        $activeStoreIds = Store::query()->whereIn('id', $storeIds)->where('is_active', true)->pluck('id')->all();
        if (count($activeStoreIds) !== count($storeIds)) {
            throw ValidationException::withMessages([
                'store_ids' => 'Select at least one active store.',
            ]);
        }

        $storeStocks = [];
        $aggregates = array_fill_keys($sizes, 0);

        foreach ($storeIds as $storeId) {
            $sizeMap = [];
            foreach ($sizes as $size) {
                $qty = max(0, (int) data_get($data['store_stocks'], "{$storeId}.{$size}", 0));
                $sizeMap[$size] = $qty;
                $aggregates[$size] += $qty;
            }
            $storeStocks[$storeId] = $sizeMap;
        }

        $data['size_stocks'] = $aggregates;
        $data['sizes'] = $sizes;
        $data['stock'] = array_sum($aggregates);
        $data['size_chart'] = $this->normalizeSizeChart($data['size_chart_json'] ?? null, $sizes);

        unset(
            $data['images'],
            $data['primary_image_id'],
            $data['new_primary_index'],
            $data['store_ids'],
            $data['store_stocks'],
            $data['size_chart_json']
        );

        return [$data, $sizes, $storeStocks];
    }

    /**
     * @param  list<string>  $sizes
     * @return array{unit:string,measures:list<string>,rows:array<string,array<string,string>>}|null
     */
    private function normalizeSizeChart(?string $json, array $sizes): ?array
    {
        if ($json === null || trim($json) === '') {
            return null;
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'size_chart_json' => 'Size chart data is invalid.',
            ]);
        }

        $unit = strtolower((string) ($decoded['unit'] ?? 'in'));
        if (! in_array($unit, ['in', 'cm'], true)) {
            $unit = 'in';
        }

        $rawMeasures = $decoded['measures'] ?? [];
        if (! is_array($rawMeasures)) {
            $rawMeasures = [];
        }
        $measures = [];
        foreach ($rawMeasures as $measure) {
            $label = trim((string) $measure);
            if ($label === '' || in_array($label, $measures, true)) {
                continue;
            }
            $measures[] = mb_substr($label, 0, 40);
        }

        $rawRows = $decoded['rows'] ?? [];
        if (! is_array($rawRows)) {
            $rawRows = [];
        }

        $rows = [];
        foreach ($sizes as $size) {
            $row = $rawRows[$size] ?? [];
            if (! is_array($row)) {
                $row = [];
            }
            $normalizedRow = [];
            $hasValue = false;
            foreach ($measures as $measure) {
                $value = trim((string) ($row[$measure] ?? ''));
                $value = mb_substr($value, 0, 20);
                $normalizedRow[$measure] = $value;
                if ($value !== '') {
                    $hasValue = true;
                }
            }
            if ($hasValue) {
                $rows[$size] = $normalizedRow;
            }
        }

        if ($measures === [] || $rows === []) {
            return null;
        }

        return [
            'unit' => $unit,
            'measures' => $measures,
            'rows' => $rows,
        ];
    }

    private function syncImages(Request $request, Product $product): void
    {
        if ($request->filled('primary_image_id')) {
            $product->images()->update(['is_primary' => false]);
            $product->images()
                ->where('id', $request->integer('primary_image_id'))
                ->update(['is_primary' => true]);
        }

        if (! $request->hasFile('images')) {
            if (! $product->images()->where('is_primary', true)->exists()) {
                $first = $product->images()->orderBy('sort_order')->first();
                $first?->update(['is_primary' => true]);
            }

            return;
        }

        $sortBase = (int) $product->images()->max('sort_order');
        $uploaded = [];
        $newPrimaryIndex = $request->input('new_primary_index');

        foreach ($request->file('images') as $index => $file) {
            $path = $file->store('products', 'public');
            $uploaded[] = ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $path,
                'is_primary' => false,
                'sort_order' => $sortBase + $index + 1,
            ]);
        }

        if ($newPrimaryIndex !== null && isset($uploaded[(int) $newPrimaryIndex])) {
            $product->images()->update(['is_primary' => false]);
            $uploaded[(int) $newPrimaryIndex]->update(['is_primary' => true]);
        } elseif (! $product->images()->where('is_primary', true)->exists() && $uploaded !== []) {
            $uploaded[0]->update(['is_primary' => true]);
        }
    }

    private function activeStores()
    {
        return Store::query()
            ->active()
            ->orderByDesc('is_online')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Store>|\Illuminate\Database\Eloquent\Collection<int, Store>  $stores
     * @return list<array{id:int,name:string,city:?string,is_online:bool}>
     */
    private function storesJson($stores): array
    {
        return $stores
            ->map(fn (Store $store) => [
                'id' => $store->id,
                'name' => $store->name,
                'city' => $store->city,
                'is_online' => (bool) $store->is_online,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id:int,name:string,subcategories:list<array{id:int,name:string}>}>
     */
    private function categoryTree(): array
    {
        return Category::query()
            ->with([
                'children' => fn ($q) => $q->where('type', 'subcategory')
                    ->where('is_active', true)
                    ->orderBy('sort_order'),
            ])
            ->where('type', 'category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'subcategories' => $category->children->map(fn (Category $sub) => [
                    'id' => $sub->id,
                    'name' => $sub->name,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{category_id:?int,subcategory_id:?int}
     */
    private function categoryPath(mixed $subcategoryId): array
    {
        $path = [
            'category_id' => null,
            'subcategory_id' => null,
        ];

        if (! $subcategoryId) {
            return $path;
        }

        $sub = Category::query()
            ->with('parent')
            ->where('type', 'subcategory')
            ->find($subcategoryId);

        if (! $sub) {
            return $path;
        }

        $path['subcategory_id'] = $sub->id;
        $path['category_id'] = $sub->parent?->id;

        return $path;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (
            Product::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
