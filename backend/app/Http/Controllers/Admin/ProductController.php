<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = (int) $request->integer('per_page', 10);
        $perPage = in_array($perPage, [10, 20, 50], true) ? $perPage : 10;

        $products = Product::query()
            ->with(['brand', 'category', 'primaryImage'])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.products.index', compact('products', 'perPage'));
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'tag' => 'STREET', 'sizes' => ['S', 'M', 'L', 'XL']]),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'subcategories' => $this->subcategories(),
            'allSizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        DB::transaction(function () use ($request, $data) {
            $product = Product::query()->create($data);
            $this->syncImages($request, $product);
        });

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product): View
    {
        $product->load('images');

        return view('admin.products.form', [
            'product' => $product,
            'brands' => Brand::query()->orderBy('name')->get(),
            'subcategories' => $this->subcategories(),
            'allSizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request);

        if ($product->name !== $data['name']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $product->id);
        }

        DB::transaction(function () use ($request, $product, $data) {
            $product->update($data);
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

    private function validated(Request $request): array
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
            'tag' => ['required', Rule::in(['STREET', 'ACTIVE', 'LIMITED'])],
            'color_name' => ['nullable', 'string', 'max:100'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'secondary_color' => ['nullable', 'string', 'max:20'],
            'accent_color' => ['nullable', 'string', 'max:20'],
            'sizes' => ['required', 'array', 'min:1'],
            'sizes.*' => ['string'],
            'stock' => ['nullable', 'integer', 'min:0'],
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
        $data['stock'] = $data['stock'] ?? 0;

        unset($data['images'], $data['primary_image_id'], $data['new_primary_index']);

        return $data;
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

    private function subcategories()
    {
        return Category::query()
            ->with('parent.parent')
            ->where('type', 'subcategory')
            ->orderBy('sort_order')
            ->get();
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
