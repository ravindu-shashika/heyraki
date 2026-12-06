<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::query()
            ->with(['brand', 'tag', 'primaryImage', 'images', 'category.parent', 'storeStocks.store'])
            ->active();

        if ($search = $request->string('q')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('color_name', 'like', "%{$search}%");
            });
        }

        if ($tag = $request->string('tag')->toString()) {
            $tagName = strtoupper($tag);
            $query->whereHas('tag', fn ($q) => $q->where('name', $tagName));
        }

        if ($size = $request->string('size')->toString()) {
            $query->whereJsonContains('sizes', $size);
        }

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        if ($categorySlug = $request->string('category')->toString()) {
            $category = Category::query()->where('type', 'category')
                ->where(function ($q) use ($categorySlug) {
                    $q->where('slug', $categorySlug)->orWhere('name', $categorySlug);
                })
                ->first();

            if ($category) {
                $query->whereIn('category_id', $category->children()->pluck('id'));
            }
        }

        if ($subSlug = $request->string('subcategory')->toString()) {
            $sub = Category::query()->where('type', 'subcategory')
                ->where(function ($q) use ($subSlug) {
                    $q->where('slug', $subSlug)->orWhere('name', $subSlug);
                })
                ->first();

            if ($sub) {
                $query->where('category_id', $sub->id);
            }
        }

        $sort = $request->string('sort')->toString() ?: 'featured';
        match ($sort) {
            'price-asc' => $query->orderBy('price'),
            'price-desc' => $query->orderByDesc('price'),
            default => $query->orderByDesc('is_featured')->latest(),
        };

        if ($request->boolean('paginate', true) && $request->has('page')) {
            return ProductResource::collection($query->paginate($request->integer('per_page', 16)));
        }

        return ProductResource::collection($query->get());
    }

    public function show(string $slug): ProductResource
    {
        $product = Product::query()
            ->with(['brand', 'tag', 'images', 'category.parent', 'storeStocks.store'])
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        return new ProductResource($product);
    }
}
